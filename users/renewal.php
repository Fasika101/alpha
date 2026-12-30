<?php
/**
 * Membership Renewal page for Platinum & Diamond distributors.
 * Shown instead of the member area until the super admin approves the payment.
 */

require_once 'config/auth.php';
$mlmAuth->requireLogin();

$db = getDB();
$userId = (int)$_SESSION['user_id'];
$req = renewalRequirement($db, $userId, $_SESSION['role'] ?? null);

// Nothing to renew (or already approved) -> into the member area
if ($req === null) {
    $_SESSION['renewal_ok'] = $renewalStamp; // from config/auth.php
    header('Location: dashboard.php');
    exit();
}

$settings = $req['settings'];
$latest   = $req['latest'];
$errors   = [];

// Active company bank accounts
$accounts = $db->query("SELECT id, acc_name, acc_no, acc_bank, acc_type, instructions
                        FROM tbl_account WHERE status = 'active' ORDER BY id")->fetchAll();
$accountIds = array_map('intval', array_column($accounts, 'id'));

if (empty($_SESSION['renewal_csrf'])) {
    $_SESSION['renewal_csrf'] = bin2hex(random_bytes(16));
}

// ---- Handle payment proof upload ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['renewal_csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    } elseif ($latest && $latest['status'] === 'pending') {
        $errors[] = 'You already have a payment under review.';
    } else {
        $accountId = (int)($_POST['account_id'] ?? 0);
        $txRef = trim(substr($_POST['transaction_ref'] ?? '', 0, 100));

        if ($accounts && !in_array($accountId, $accountIds, true)) {
            $errors[] = 'Please choose the bank account you paid to.';
        }

        $file = $_FILES['payment_screenshot'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Please upload a screenshot of your payment.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload failed. Please try again (max 5 MB).';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'The screenshot is too large. Maximum size is 5 MB.';
        } else {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
                $errors[] = 'Only image files (JPG, PNG, WEBP, GIF) are allowed.';
            }
        }

        if (!$errors) {
            $uploadDir = __DIR__ . '/../super/uploads/renewals/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $fileName = 'renewal_' . $userId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
                $stmt = $db->prepare("INSERT INTO subscription_renewals
                    (user_id, package_id, package_name, distributor_type, amount, commission_total, cycle, account_id, transaction_ref, payment_screenshot)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $userId, $req['package_id'], $req['package_label'], $req['type'], $req['amount'],
                    $req['tier'] ? $req['commission']['total'] : null,
                    $settings['cycle'], $accountId ?: null, $txRef ?: null, 'super/uploads/renewals/' . $fileName,
                ]);
                $_SESSION['renewal_flash'] = 'Payment proof submitted! We will review it shortly.';
                header('Location: renewal.php');
                exit();
            }
            $errors[] = 'Could not save the screenshot. Please try again.';
        }
    }
}

$flash = $_SESSION['renewal_flash'] ?? '';
unset($_SESSION['renewal_flash']);

// Display info
$profile   = $mlmAuth->getUserProfile($userId);
$fullName  = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')) ?: $_SESSION['username'];
$isDiamond = $req['package_key'] === 'diamond';
$tierName  = $isDiamond ? 'Diamond' : 'Platinum';
$isNew     = $req['type'] === 'new';
$amount    = $req['amount'];
$deadlineTs = strtotime(($settings['deadline'] ?: '2026-12-31') . ' 23:59:59');
$isLate    = renewalIsLate($settings);
$latePrice = $req['late_amount'] > $amount ? $req['late_amount'] : null;
$byCommission = $req['tier'] !== null;   // charged by commission received, not by package
$isPending  = $latest && $latest['status'] === 'pending';
if ($isPending) $amount = (float)$latest['amount'];   // what they already paid
$isRejected = $latest && $latest['status'] === 'rejected';

function money($v) { return '$' . rtrim(rtrim(number_format((float)$v, 2), '0'), '.'); }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Renewal - Alpha Planet Bridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --gold: #FFD700; --gold-dark: #B8860B;
            --tier-1: <?php echo $isDiamond ? '#4facfe' : '#bdc3c7'; ?>;
            --tier-2: <?php echo $isDiamond ? '#6a3df0' : '#6c7a89'; ?>;
        }
        body { background: #f4f5fb; min-height: 100vh; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .topbar { background: linear-gradient(135deg, var(--gold), var(--gold-dark)); color: #fff; padding: .9rem 0; box-shadow: 0 4px 20px rgba(184,134,11,.25); }
        .topbar a { color: #fff; text-decoration: none; }
        .hero { background: linear-gradient(135deg, var(--tier-1), var(--tier-2)); color: #fff; border-radius: 24px; padding: 2.2rem; position: relative; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,.15); }
        .hero::after { content: ""; position: absolute; right: -60px; top: -60px; width: 260px; height: 260px; border-radius: 50%; background: rgba(255,255,255,.12); }
        .hero .tier-icon { font-size: 3.5rem; line-height: 1; filter: drop-shadow(0 6px 12px rgba(0,0,0,.2)); }
        .badge-soft { background: rgba(255,255,255,.22); color: #fff; border-radius: 30px; padding: .45rem 1rem; font-weight: 600; letter-spacing: .3px; }
        .amount-box { background: #fff; color: #222; border-radius: 20px; padding: 1.4rem 1.6rem; text-align: center; min-width: 220px; position: relative; z-index: 1; }
        .amount-box .amt { font-size: 3rem; font-weight: 800; background: linear-gradient(135deg, var(--tier-1), var(--tier-2)); -webkit-background-clip: text; background-clip: text; color: transparent; line-height: 1.1; }
        .card-x { background: #fff; border: 0; border-radius: 20px; box-shadow: 0 8px 30px rgba(0,0,0,.06); }
        .section-title { font-weight: 700; font-size: 1.1rem; }
        .step-num { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, var(--gold), var(--gold-dark)); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
        .countdown { background: linear-gradient(135deg, #ff6b6b, #ee5a24); color: #fff; border-radius: 20px; }
        .countdown .unit { background: rgba(255,255,255,.18); border-radius: 12px; padding: .5rem .2rem; min-width: 64px; }
        .countdown .unit b { font-size: 1.6rem; display: block; line-height: 1.1; }
        .bank-card { border-radius: 18px; padding: 1.3rem; color: #fff; background: linear-gradient(135deg, #1e3c72, #2a5298); position: relative; overflow: hidden; cursor: pointer; transition: transform .2s, box-shadow .2s; border: 3px solid transparent; }
        .bank-card:nth-child(2n) { background: linear-gradient(135deg, #134e5e, #2a9d8f); }
        .bank-card:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(0,0,0,.18); }
        .bank-card.selected { border-color: var(--gold); box-shadow: 0 0 0 4px rgba(255,215,0,.35); }
        .bank-card .chip { width: 42px; height: 30px; border-radius: 6px; background: linear-gradient(135deg, #ffe680, #d4a017); }
        .bank-card .acc-no { font-family: "Courier New", monospace; font-size: 1.35rem; letter-spacing: 2px; font-weight: 700; }
        .bank-card .check { position: absolute; top: 12px; right: 14px; font-size: 1.4rem; display: none; color: var(--gold); }
        .bank-card.selected .check { display: block; }
        .btn-copy { background: rgba(255,255,255,.2); border: 0; color: #fff; border-radius: 8px; padding: .2rem .6rem; font-size: .8rem; }
        .btn-copy:hover { background: rgba(255,255,255,.35); color: #fff; }
        .dropzone { border: 2px dashed #cfd4e0; border-radius: 18px; padding: 2rem 1rem; text-align: center; cursor: pointer; transition: all .2s; background: #fafbff; }
        .dropzone.drag, .dropzone:hover { border-color: var(--gold-dark); background: #fffbea; }
        .dropzone img { max-height: 260px; border-radius: 12px; box-shadow: 0 6px 20px rgba(0,0,0,.12); }
        .btn-gold { background: linear-gradient(135deg, var(--gold), var(--gold-dark)); color: #fff; border: 0; border-radius: 14px; padding: .9rem; font-weight: 700; font-size: 1.05rem; }
        .btn-gold:hover { color: #fff; filter: brightness(1.05); box-shadow: 0 8px 20px rgba(184,134,11,.35); }
        .review-icon { width: 90px; height: 90px; border-radius: 50%; background: #fff4d6; color: var(--gold-dark); display: inline-flex; align-items: center; justify-content: center; font-size: 2.6rem; animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100% { box-shadow: 0 0 0 0 rgba(184,134,11,.35); } 50% { box-shadow: 0 0 0 16px rgba(184,134,11,0); } }
        .price-table td { padding: .55rem .75rem; }
        .price-table tr.mine { background: #fff8db; font-weight: 700; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="fw-bold fs-5"><i class="bi bi-shield-lock"></i> Alpha Planet Bridge</div>
        <div class="d-flex align-items-center gap-3">
            <span class="d-none d-sm-inline"><i class="bi bi-person-circle"></i> <?php echo e($fullName); ?></span>
            <a href="config/logout.php" class="btn btn-sm btn-light text-dark fw-semibold"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </div>
</div>

<div class="container py-4 py-md-5" style="max-width: 1080px;">

    <?php if ($flash): ?>
        <div class="alert alert-success border-0 rounded-4 shadow-sm"><i class="bi bi-check-circle-fill"></i> <?php echo e($flash); ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $err): ?>
        <div class="alert alert-danger border-0 rounded-4 shadow-sm"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo e($err); ?></div>
    <?php endforeach; ?>

    <!-- HERO -->
    <div class="hero mb-4">
        <div class="row align-items-center g-4">
            <div class="col-md-7" style="position: relative; z-index: 1;">
                <div class="tier-icon mb-3"><i class="bi <?php echo $isDiamond ? 'bi-gem' : 'bi-award-fill'; ?>"></i></div>
                <span class="badge-soft"><i class="bi bi-star-fill"></i> <?php echo $isNew ? 'New' : 'Existing'; ?> <?php echo $tierName; ?> Distributor</span>
                <h1 class="fw-bold mt-3 mb-2">Membership Renewal</h1>
                <p class="mb-0 opacity-75 fs-6">
                    Hello <?php echo e($fullName); ?>, your <?php echo $tierName; ?> membership needs to be
                    <?php echo $isNew ? 'renewed' : 'reactivated'; ?> for <?php echo e($settings['cycle']); ?>.
                    <?php if ($byCommission && !$isPending): ?>
                        Your fee is based on the <strong><?php echo money($req['commission']['total']); ?></strong> in Direct and Team Building Commission you received from the company.
                    <?php endif; ?>
                    Pay the amount below to one of our bank accounts and upload your payment screenshot.
                    Once approved, you will regain full access to your account.
                </p>
            </div>
            <div class="col-md-5 d-flex justify-content-md-end">
                <div class="amount-box shadow">
                    <div class="text-muted small text-uppercase fw-semibold">Amount to pay</div>
                    <div class="amt"><?php echo money($amount); ?></div>
                    <div class="small text-muted"><?php echo $isNew ? 'Membership renewal' : 'Membership reactivation'; ?></div>
                    <?php if ($req['is_late_price']): ?>
                        <span class="badge bg-danger mt-2">Late renewal price</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isPending): ?>
        <!-- UNDER REVIEW -->
        <div class="card-x p-4 p-md-5 text-center mb-4">
            <div class="review-icon mb-3 mx-auto"><i class="bi bi-hourglass-split"></i></div>
            <h3 class="fw-bold">Your payment is under review</h3>
            <p class="text-muted mx-auto" style="max-width: 560px;">
                Thank you! We received your payment proof on
                <strong><?php echo date('d M Y, H:i', strtotime($latest['created_at'])); ?></strong>.
                Our team is verifying it. You will be able to log in normally as soon as it is approved.
            </p>
            <div class="row justify-content-center g-3 mt-2">
                <div class="col-6 col-md-3"><div class="bg-light rounded-4 p-3"><div class="small text-muted">Amount</div><div class="fw-bold fs-5"><?php echo money($latest['amount']); ?></div></div></div>
                <div class="col-6 col-md-3"><div class="bg-light rounded-4 p-3"><div class="small text-muted">Package</div><div class="fw-bold fs-6"><?php echo e($latest['package_name']); ?></div></div></div>
                <?php if ($latest['transaction_ref']): ?>
                <div class="col-6 col-md-3"><div class="bg-light rounded-4 p-3"><div class="small text-muted">Reference</div><div class="fw-bold fs-6 text-break"><?php echo e($latest['transaction_ref']); ?></div></div></div>
                <?php endif; ?>
                <div class="col-6 col-md-3"><div class="bg-light rounded-4 p-3"><div class="small text-muted">Status</div><div class="fw-bold fs-6 text-warning"><i class="bi bi-clock"></i> Pending</div></div></div>
            </div>
            <a href="renewal.php" class="btn btn-outline-secondary rounded-pill mt-4 px-4"><i class="bi bi-arrow-clockwise"></i> Check status</a>
        </div>
    <?php else: ?>

        <?php if ($isRejected): ?>
            <div class="alert alert-danger border-0 rounded-4 shadow-sm p-4">
                <h5 class="fw-bold mb-1"><i class="bi bi-x-octagon-fill"></i> Your previous payment proof was rejected</h5>
                <?php if ($latest['admin_notes']): ?>
                    <div class="mb-1"><strong>Reason:</strong> <?php echo e($latest['admin_notes']); ?></div>
                <?php endif; ?>
                <div class="small">Please check the details and submit a new payment screenshot below.</div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- LEFT: deadline + pricing -->
            <div class="col-lg-5">
                <?php if (!$isLate): ?>
                <div class="countdown p-4 mb-4 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi bi-alarm-fill fs-4"></i>
                        <div class="fw-bold">Pay before <?php echo date('d F Y', $deadlineTs); ?></div>
                    </div>
                    <p class="small mb-3 opacity-90">
                        <?php if ($byCommission && !$latePrice): ?>
                            Please reactivate your account before the end of <?php echo date('Y', $deadlineTs); ?>.
                        <?php else: ?>
                            If you do not renew before the end of <?php echo date('Y', $deadlineTs); ?>, the renewal price will increase<?php
                            echo $latePrice ? ' to <strong>' . money($latePrice) . '</strong>' : ''; ?>.
                        <?php endif; ?>
                    </p>
                    <div class="d-flex gap-2 text-center" id="countdown" data-deadline="<?php echo $deadlineTs * 1000; ?>">
                        <div class="unit flex-fill"><b data-u="d">0</b><small>Days</small></div>
                        <div class="unit flex-fill"><b data-u="h">0</b><small>Hours</small></div>
                        <div class="unit flex-fill"><b data-u="m">0</b><small>Min</small></div>
                        <div class="unit flex-fill"><b data-u="s">0</b><small>Sec</small></div>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-warning border-0 rounded-4 shadow-sm">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    The normal renewal deadline (<?php echo date('d F Y', $deadlineTs); ?>) has passed.
                    <?php echo $req['is_late_price'] ? 'The late renewal price applies.' : ''; ?>
                </div>
                <?php endif; ?>

                <?php if ($byCommission): ?>
                <div class="card-x p-4">
                    <div class="section-title mb-2"><i class="bi bi-info-circle"></i> Why do I pay <?php echo money($amount); ?>?</div>
                    <p class="small text-muted">
                        Members who received Direct Commission and Team Building Commission from the company
                        reactivate their account with a fee based on the total they received.
                    </p>
                    <table class="table price-table mb-4 align-middle">
                        <tr><td>Direct Commission</td><td class="text-end"><?php echo money($req['commission']['direct']); ?></td></tr>
                        <tr><td>Team Building Commission</td><td class="text-end"><?php echo money($req['commission']['team']); ?></td></tr>
                        <tr class="fw-bold"><td>Total you received</td><td class="text-end"><?php echo money($req['commission']['total']); ?></td></tr>
                    </table>

                    <div class="section-title mb-2"><i class="bi bi-receipt"></i> Reactivation fees</div>
                    <table class="table price-table mb-3 align-middle">
                        <thead><tr class="small text-muted"><th>Commission received</th><th class="text-end">Fee</th></tr></thead>
                        <?php foreach ($req['tiers'] as $i => $t):
                            $next = $req['tiers'][$i + 1]['min_commission'] ?? null;
                            $mine = $t['min_commission'] === $req['tier']['min_commission']; ?>
                        <tr class="<?php echo $mine ? 'mine' : ''; ?>">
                            <td>
                                <?php echo money($t['min_commission']) . ($next !== null ? ' to less than ' . money($next) : ' and above'); ?>
                                <?php if ($mine): ?><span class="badge bg-warning text-dark ms-1">You</span><?php endif; ?>
                            </td>
                            <td class="text-end"><?php echo money(renewalTierFee($settings, $t)); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <p class="small text-muted mb-0">
                        Only Direct Commission and Team Building Commission are counted. Monthly profit and all other bonuses are not included.
                        Amounts come from the company's official records.
                    </p>
                </div>
                <?php else: ?>
                <div class="card-x p-4">
                    <div class="section-title mb-3"><i class="bi bi-receipt"></i> <?php echo $tierName; ?> Renewal Prices</div>
                    <table class="table price-table mb-3 align-middle">
                        <tr class="<?php echo $isNew ? 'mine' : ''; ?>">
                            <td><i class="bi bi-person-plus"></i> New <?php echo $tierName; ?> Distributor <?php if ($isNew): ?><span class="badge bg-warning text-dark ms-1">You</span><?php endif; ?></td>
                            <td class="text-end"><?php echo money(renewalPrice($settings, $req['package_key'], 'new')); ?></td>
                        </tr>
                        <tr class="<?php echo !$isNew ? 'mine' : ''; ?>">
                            <td><i class="bi bi-person-check"></i> Existing <?php echo $tierName; ?> Distributor <?php if (!$isNew): ?><span class="badge bg-warning text-dark ms-1">You</span><?php endif; ?></td>
                            <td class="text-end"><?php echo money(renewalPrice($settings, $req['package_key'], 'old')); ?></td>
                        </tr>
                    </table>
                    <p class="small text-muted mb-0">
                        <?php if ($isNew): ?>
                            You are a <strong>new <?php echo $tierName; ?> Distributor</strong>: you have not yet received company commissions or bonuses,
                            so you renew your membership for <strong><?php echo money($amount); ?></strong>.
                        <?php else: ?>
                            You are an <strong>existing <?php echo $tierName; ?> Distributor</strong> who has received company commissions or bonuses,
                            so you reactivate your membership for <strong><?php echo money($amount); ?></strong>.
                        <?php endif; ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT: steps, banks, upload -->
            <div class="col-lg-7">
                <form method="POST" enctype="multipart/form-data" class="card-x p-4" id="renewalForm">
                    <input type="hidden" name="csrf" value="<?php echo e($_SESSION['renewal_csrf']); ?>">
                    <input type="hidden" name="account_id" id="account_id" value="<?php echo count($accounts) === 1 ? (int)$accounts[0]['id'] : ''; ?>">

                    <div class="d-flex gap-3 mb-3">
                        <span class="step-num">1</span>
                        <div>
                            <div class="section-title">Send <?php echo money($amount); ?> to one of these accounts</div>
                            <div class="small text-muted">Tap the account you paid to. Use the copy button for the account number.</div>
                        </div>
                    </div>

                    <?php if (!$accounts): ?>
                        <div class="alert alert-warning">No bank account is available right now. Please contact support.</div>
                    <?php endif; ?>
                    <div class="d-grid gap-3 mb-4">
                        <?php foreach ($accounts as $acc): ?>
                            <div class="bank-card <?php echo count($accounts) === 1 ? 'selected' : ''; ?>" data-id="<?php echo (int)$acc['id']; ?>">
                                <i class="bi bi-check-circle-fill check"></i>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <div class="small opacity-75 text-uppercase">Bank</div>
                                        <div class="fw-bold fs-5"><i class="bi bi-bank2"></i> <?php echo e($acc['acc_bank']); ?></div>
                                    </div>
                                    <div class="chip"></div>
                                </div>
                                <div class="small opacity-75 text-uppercase">Account number</div>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="acc-no"><?php echo e($acc['acc_no']); ?></span>
                                    <button type="button" class="btn-copy" data-copy="<?php echo e($acc['acc_no']); ?>"><i class="bi bi-clipboard"></i> Copy</button>
                                </div>
                                <div class="small opacity-75 text-uppercase">Account name</div>
                                <div class="fw-semibold"><?php echo e($acc['acc_name']); ?></div>
                                <?php if (!empty($acc['instructions'])): ?>
                                    <div class="small mt-2 opacity-90"><i class="bi bi-info-circle"></i> <?php echo e($acc['instructions']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <span class="step-num">2</span>
                        <div>
                            <div class="section-title">Upload your payment screenshot</div>
                            <div class="small text-muted">JPG, PNG, WEBP or GIF &middot; max 5 MB</div>
                        </div>
                    </div>
                    <label class="dropzone d-block mb-3" id="dropzone">
                        <input type="file" name="payment_screenshot" id="screenshot" accept="image/*" class="d-none" required>
                        <div id="dzEmpty">
                            <i class="bi bi-cloud-arrow-up" style="font-size: 2.8rem; color: var(--gold-dark);"></i>
                            <div class="fw-semibold mt-2">Click or drag your screenshot here</div>
                        </div>
                        <img id="dzPreview" class="d-none mx-auto" alt="Preview">
                        <div id="dzName" class="small text-muted mt-2"></div>
                    </label>
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Transaction reference (optional)</label>
                        <input type="text" name="transaction_ref" maxlength="100" class="form-control rounded-3" placeholder="e.g. transaction ID shown on your receipt">
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <span class="step-num">3</span>
                        <div>
                            <div class="section-title">Submit and wait for approval</div>
                            <div class="small text-muted">Our team checks your payment, then you can log in normally.</div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-gold w-100" <?php echo $accounts ? '' : 'disabled'; ?>>
                        <i class="bi bi-send-check"></i> Submit payment proof
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Countdown to the price-increase deadline
(function () {
    var el = document.getElementById('countdown');
    if (!el) return;
    var end = parseInt(el.dataset.deadline, 10);
    function tick() {
        var diff = Math.max(0, end - Date.now()) / 1000;
        var v = { d: Math.floor(diff / 86400), h: Math.floor(diff % 86400 / 3600), m: Math.floor(diff % 3600 / 60), s: Math.floor(diff % 60) };
        el.querySelectorAll('[data-u]').forEach(function (b) { b.textContent = v[b.dataset.u]; });
    }
    tick(); setInterval(tick, 1000);
})();

// Bank account selection + copy
document.querySelectorAll('.bank-card').forEach(function (card) {
    card.addEventListener('click', function () {
        document.querySelectorAll('.bank-card').forEach(function (c) { c.classList.remove('selected'); });
        card.classList.add('selected');
        document.getElementById('account_id').value = card.dataset.id;
    });
});
document.querySelectorAll('.btn-copy').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        var text = btn.dataset.copy;
        var done = function () { btn.innerHTML = '<i class="bi bi-check2"></i> Copied'; setTimeout(function () { btn.innerHTML = '<i class="bi bi-clipboard"></i> Copy'; }, 1500); };
        if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done); }
        else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done(); }
    });
});

// Screenshot drop zone with preview
(function () {
    var dz = document.getElementById('dropzone'), input = document.getElementById('screenshot');
    if (!dz) return;
    function show(file) {
        if (!file) return;
        var img = document.getElementById('dzPreview');
        img.src = URL.createObjectURL(file); img.classList.remove('d-none');
        document.getElementById('dzEmpty').classList.add('d-none');
        document.getElementById('dzName').textContent = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
    }
    input.addEventListener('change', function () { show(input.files[0]); });
    ['dragenter', 'dragover'].forEach(function (e) { dz.addEventListener(e, function (ev) { ev.preventDefault(); dz.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (e) { dz.addEventListener(e, function (ev) { ev.preventDefault(); dz.classList.remove('drag'); }); });
    dz.addEventListener('drop', function (ev) { if (ev.dataTransfer.files.length) { input.files = ev.dataTransfer.files; show(input.files[0]); } });

    document.getElementById('renewalForm').addEventListener('submit', function (ev) {
        if (document.querySelectorAll('.bank-card').length && !document.getElementById('account_id').value) {
            ev.preventDefault();
            alert('Please tap the bank account you paid to.');
        }
    });
})();
</script>
</body>
</html>
