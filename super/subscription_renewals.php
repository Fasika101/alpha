<?php
/**
 * Subscription Renewal approvals (Platinum & Diamond distributors).
 * Super admin checks each payment screenshot and approves or rejects it.
 * Approved members can log in to the member area again. An approval can be revoked.
 */
require_once 'include/require_auth.php';
require_once __DIR__ . '/../users/config/config.php';   // DB credentials (not in git)
require_once __DIR__ . '/../users/config/renewal.php';

$pdo = getDB();
renewalEnsureTables($pdo);
$csrf = $superAuth->generateCSRFToken();
$adminId = (int)($_SESSION['adminid'] ?? 0);

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'subscription_renewals.php?status=' . urlencode($_GET['status'] ?? 'pending');
    if (!$superAuth->validateCSRFToken($_POST['csrf'] ?? '')) {
        $_SESSION['error'] = 'Security token expired. Please try again.';
        header('Location: ' . $back); exit();
    }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $notes = trim($_POST['admin_notes'] ?? '');

    if ($action === 'approve' || $action === 'reject') {
        if ($action === 'reject' && $notes === '') {
            $_SESSION['error'] = 'Please give a reason for rejecting.';
        } else {
            $stmt = $pdo->prepare("UPDATE subscription_renewals
                SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ? AND status = 'pending'");
            $stmt->execute([$action === 'approve' ? 'approved' : 'rejected', $notes ?: null, $adminId, $id]);
            if ($stmt->rowCount()) {
                $_SESSION['success'] = $action === 'approve'
                    ? 'Renewal approved. The member can now log in normally.'
                    : 'Renewal rejected. The member will see your reason and can upload a new proof.';
            } else {
                $_SESSION['error'] = 'This request was already reviewed.';
            }
        }
    } elseif ($action === 'revoke') {
        $newStatus = ($_POST['revoke_to'] ?? '') === 'rejected' ? 'rejected' : 'pending';
        if ($newStatus === 'rejected' && $notes === '') {
            $_SESSION['error'] = 'Please give a reason for rejecting. Nothing was changed.';
        } elseif (renewalRevoke($pdo, $id, $newStatus, $notes, $adminId)) {
            $_SESSION['success'] = $newStatus === 'pending'
                ? 'Approval revoked. The payment is back in Pending and the member is blocked until you approve it.'
                : 'Approval revoked. The member is blocked, will see your reason and must upload a new proof.';
        } else {
            $_SESSION['error'] = 'This renewal is not approved any more, so nothing was changed.';
        }
    } elseif ($action === 'settings') {
        $vals = [
            'enabled'  => isset($_POST['enabled']) ? '1' : '0',
            'cycle'    => preg_replace('/[^A-Za-z0-9_-]/', '', $_POST['cycle'] ?? '2026'),
            'deadline' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['deadline'] ?? '') ? $_POST['deadline'] : '2026-12-31',
        ];
        foreach (['platinum_new', 'platinum_old', 'diamond_new', 'diamond_old'] as $k) {
            $vals[$k] = (string)max(0, (float)($_POST[$k] ?? 0));
            $late = trim($_POST[$k . '_late'] ?? '');
            $vals[$k . '_late'] = $late === '' ? '' : (string)max(0, (float)$late);
        }
        $vals['commission_fees_enabled'] = isset($_POST['commission_fees_enabled']) ? '1' : '0';

        // Commission levels: rows left completely empty are ignored
        $tiers = [];
        $tierError = '';
        foreach ((array)($_POST['tier_min'] ?? []) as $i => $min) {
            $min = trim((string)$min);
            $fee = trim((string)($_POST['tier_fee'][$i] ?? ''));
            $late = trim((string)($_POST['tier_late'][$i] ?? ''));
            if ($min === '' && $fee === '' && $late === '') continue;
            if (!is_numeric($min) || !is_numeric($fee) || (float)$min <= 0 || (float)$fee <= 0 || ($late !== '' && (!is_numeric($late) || (float)$late < 0))) {
                $tierError = 'Each commission level needs a commission amount and a fee above 0.';
            } elseif (isset($tiers[number_format((float)$min, 2, '.', '')])) {
                $tierError = 'Two commission levels have the same commission amount.';
            }
            $tiers[number_format((float)$min, 2, '.', '')] = [
                'min_commission' => (float)$min, 'fee' => (float)$fee, 'late_fee' => (float)$late > 0 ? (float)$late : null,
            ];
        }
        if ($tierError) {
            $_SESSION['error'] = $tierError . ' Nothing was saved.';
        } else {
            renewalSaveSettings($pdo, $vals);
            renewalSaveCommissionTiers($pdo, $tiers);
            $_SESSION['success'] = 'Renewal settings saved.';
        }
    }
    header('Location: ' . $back); exit();
}

// ---------- Data ----------
$settings = renewalGetSettings($pdo);
$filter = $_GET['status'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all', 'commission'], true)) $filter = 'pending';

$tiers = renewalCommissionTiers($pdo);
$commissionMembers = renewalCommissionMembers($pdo, $settings);
$currentFees = array_column($commissionMembers, 'fee', 'id');

$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
$stmt = $pdo->prepare("SELECT status, COUNT(*) c, SUM(amount) s FROM subscription_renewals WHERE cycle = ? GROUP BY status");
$stmt->execute([$settings['cycle']]);
$approvedSum = 0;
foreach ($stmt as $r) { $counts[$r['status']] = (int)$r['c']; if ($r['status'] === 'approved') $approvedSum = (float)$r['s']; }

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT pp.user_id) FROM package_purchases pp
    JOIN users u ON u.id = pp.user_id AND u.role <> 'admin'
    WHERE pp.package_id IN (?, ?) AND pp.status IN ('approved','completed')
      AND pp.user_id NOT IN (SELECT user_id FROM subscription_renewals WHERE cycle = ? AND status = 'approved')");
$stmt->execute([RENEWAL_PLATINUM_PACKAGE_ID, RENEWAL_DIAMOND_PACKAGE_ID, $settings['cycle']]);
$notRenewed = (int)$stmt->fetchColumn();

$sql = "SELECT r.*, u.username, u.email, up.first_name, up.last_name, up.phone,
               a.acc_bank, a.acc_no, ad.username AS reviewer
        FROM subscription_renewals r
        JOIN users u ON u.id = r.user_id
        LEFT JOIN user_profiles up ON up.user_id = r.user_id
        LEFT JOIN tbl_account a ON a.id = r.account_id
        LEFT JOIN admin ad ON ad.id = r.reviewed_by
        WHERE r.cycle = ?" . ($filter !== 'all' ? " AND r.status = ?" : "") . "
        ORDER BY r.status = 'pending' DESC, r.created_at DESC";
$stmt = $pdo->prepare($sql);
$rows = [];
if ($filter !== 'commission') {
    $stmt->execute($filter !== 'all' ? [$settings['cycle'], $filter] : [$settings['cycle']]);
    $rows = $stmt->fetchAll();
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

include 'header.php';
?>
<body>
<div class="wrapper">
    <?php include 'sidebar.php'; ?>
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="page-title-box d-flex justify-content-between align-items-center">
                            <h4 class="page-title">Subscription Renewals <span class="badge bg-primary-subtle text-primary ms-1">Cycle <?php echo h($settings['cycle']); ?></span></h4>
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#renewalSettings">
                                <i class="ri-settings-3-line"></i> Prices &amp; deadline
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?php echo h($_SESSION['success']); unset($_SESSION['success']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?php echo h($_SESSION['error']); unset($_SESSION['error']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>
                <?php if ($settings['enabled'] !== '1'): ?>
                    <div class="alert alert-warning"><i class="ri-error-warning-line"></i> Renewal requirement is <strong>turned off</strong>: Platinum and Diamond members can log in without renewing.</div>
                <?php endif; ?>

                <!-- Settings -->
                <div class="collapse mb-3" id="renewalSettings">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
                                <input type="hidden" name="action" value="settings">
                                <div class="row g-3 align-items-end mb-3">
                                    <div class="col-md-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="enabled" id="enabled" <?php echo $settings['enabled'] === '1' ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="enabled">Require renewal to log in</label>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Renewal cycle</label>
                                        <input type="text" name="cycle" class="form-control" value="<?php echo h($settings['cycle']); ?>">
                                        <small class="text-muted">Changing it makes everyone renew again.</small>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Normal price deadline</label>
                                        <input type="date" name="deadline" class="form-control" value="<?php echo h($settings['deadline']); ?>">
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-3">
                                        <thead class="table-light"><tr><th>Distributor</th><th>Price until deadline ($)</th><th>Price after deadline ($)</th></tr></thead>
                                        <tbody>
                                        <?php foreach (['platinum_new' => 'New Platinum', 'platinum_old' => 'Old Platinum', 'diamond_new' => 'New Diamond', 'diamond_old' => 'Old Diamond'] as $k => $label): ?>
                                            <tr>
                                                <td class="fw-semibold"><?php echo $label; ?></td>
                                                <td><input type="number" step="0.01" min="0" name="<?php echo $k; ?>" class="form-control" value="<?php echo h($settings[$k]); ?>" required></td>
                                                <td><input type="number" step="0.01" min="0" name="<?php echo $k; ?>_late" class="form-control" value="<?php echo h($settings[$k . '_late']); ?>" placeholder="Not set yet"></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <h5 class="mt-4">Fees by commission received</h5>
                                <p class="text-muted mb-2">
                                    Members whose paid Direct + Team Building commission reaches a level pay that fee <strong>instead of</strong> the package price above.
                                    A level applies until the next one starts. Below the first level, the package price applies.
                                </p>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="commission_fees_enabled" id="commissionFees" <?php echo $settings['commission_fees_enabled'] === '1' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="commissionFees">Charge by commission received</label>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-2">
                                        <thead class="table-light"><tr><th>Commission from ($)</th><th>Fee until deadline ($)</th><th>Fee after deadline ($)</th><th style="width:60px"></th></tr></thead>
                                        <tbody id="tierRows">
                                        <?php foreach ($tiers as $t): ?>
                                            <tr>
                                                <td><input type="number" step="0.01" min="0.01" name="tier_min[]" aria-label="Commission from" class="form-control" value="<?php echo (float)$t['min_commission']; ?>" required></td>
                                                <td><input type="number" step="0.01" min="0.01" name="tier_fee[]" aria-label="Fee until deadline" class="form-control" value="<?php echo (float)$t['fee']; ?>" required></td>
                                                <td><input type="number" step="0.01" min="0" name="tier_late[]" aria-label="Fee after deadline" class="form-control" value="<?php echo $t['late_fee'] !== null ? (float)$t['late_fee'] : ''; ?>" placeholder="Same fee"></td>
                                                <td><button type="button" class="btn btn-sm btn-outline-danger remove-tier" title="Remove level" aria-label="Remove level"><i class="ri-delete-bin-line"></i></button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <template id="tierTemplate">
                                    <tr>
                                        <td><input type="number" step="0.01" min="0.01" name="tier_min[]" aria-label="Commission from" class="form-control" required></td>
                                        <td><input type="number" step="0.01" min="0.01" name="tier_fee[]" aria-label="Fee until deadline" class="form-control" required></td>
                                        <td><input type="number" step="0.01" min="0" name="tier_late[]" aria-label="Fee after deadline" class="form-control" placeholder="Same fee"></td>
                                        <td><button type="button" class="btn btn-sm btn-outline-danger remove-tier" title="Remove level" aria-label="Remove level"><i class="ri-delete-bin-line"></i></button></td>
                                    </tr>
                                </template>
                                <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addTier"><i class="ri-add-line"></i> Add level</button>
                                <div><button class="btn btn-primary"><i class="ri-save-line"></i> Save settings</button></div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="row">
                    <?php foreach ([
                        ['Pending review', $counts['pending'], 'ri-time-line', 'warning'],
                        ['Approved', $counts['approved'], 'ri-checkbox-circle-line', 'success'],
                        ['Rejected', $counts['rejected'], 'ri-close-circle-line', 'danger'],
                        ['Collected (approved)', '$' . number_format($approvedSum, 2), 'ri-money-dollar-circle-line', 'primary'],
                        ['Not renewed yet', $notRenewed, 'ri-user-unfollow-line', 'secondary'],
                    ] as $s): ?>
                    <div class="col-sm-6 col-xl">
                        <div class="card">
                            <div class="card-body d-flex align-items-center gap-3">
                                <div class="avatar-sm rounded bg-<?php echo $s[3]; ?>-subtle text-<?php echo $s[3]; ?> d-flex align-items-center justify-content-center fs-3" style="width:48px;height:48px"><i class="<?php echo $s[2]; ?>"></i></div>
                                <div><div class="text-muted small"><?php echo $s[0]; ?></div><h4 class="mb-0"><?php echo h($s[1]); ?></h4></div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Filter -->
                <ul class="nav nav-pills mb-3">
                    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All', 'commission' => 'Charged by commission'] as $k => $label): ?>
                        <li class="nav-item"><a class="nav-link <?php echo $filter === $k ? 'active' : ''; ?>" href="?status=<?php echo $k; ?>"><?php echo $label; ?><?php $n = $k === 'commission' ? count($commissionMembers) : ($counts[$k] ?? null); if ($n !== null): ?> <span class="badge bg-light text-dark ms-1"><?php echo $n; ?></span><?php endif; ?></a></li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($filter === 'commission'): ?>
                <div class="card">
                    <div class="card-body">
                        <p class="text-muted">Platinum and Diamond members who pay by commission received. The list updates by itself when commissions are paid or fees change.</p>
                        <table id="commission-table" class="table table-striped table-hover dt-responsive nowrap w-100 align-middle">
                            <thead><tr><th>Member</th><th>Direct</th><th>Team Building</th><th>Total received</th><th>Level</th><th>Fee</th><th>This cycle</th></tr></thead>
                            <tbody>
                            <?php foreach ($commissionMembers as $m):
                                $name = trim(($m['first_name'] ?? '') . ' ' . ($m['last_name'] ?? '')); ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?php echo h($name ?: $m['username']); ?></div>
                                        <div class="small text-muted"><?php echo h($m['username']); ?> &middot; ID <?php echo (int)$m['id']; ?><?php echo $m['phone'] ? ' &middot; ' . h($m['phone']) : ''; ?></div>
                                    </td>
                                    <?php foreach (['direct', 'team', 'total'] as $k): ?>
                                        <td data-order="<?php echo $m['commission'][$k]; ?>">$<?php echo number_format($m['commission'][$k], 2); ?></td>
                                    <?php endforeach; ?>
                                    <td data-order="<?php echo (float)$m['tier']['min_commission']; ?>">From $<?php echo number_format((float)$m['tier']['min_commission']); ?></td>
                                    <td class="fw-bold" data-order="<?php echo $m['fee']; ?>">$<?php echo number_format($m['fee'], 2); ?></td>
                                    <td>
                                        <?php if ($m['renewal_status']): ?>
                                            <span class="badge bg-<?php echo ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$m['renewal_status']]; ?>"><?php echo ucfirst($m['renewal_status']); ?></span>
                                            <span class="small text-muted">$<?php echo number_format((float)$m['renewal_amount'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not paid yet</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <table id="renewals-table" class="table table-striped table-hover dt-responsive nowrap w-100 align-middle">
                            <thead>
                            <tr>
                                <th>#</th><th>Member</th><th>Package</th><th>Type</th><th>Amount</th>
                                <th>Paid to</th><th>Reference</th><th>Screenshot</th><th>Submitted</th><th>Status</th><th class="all">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $r):
                                $name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                                $img = '../' . $r['payment_screenshot'];
                                $badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$r['status']];
                            ?>
                                <tr>
                                    <td><?php echo (int)$r['id']; ?></td>
                                    <td>
                                        <div class="fw-semibold"><?php echo h($name ?: $r['username']); ?></div>
                                        <div class="small text-muted"><?php echo h($r['username']); ?> &middot; ID <?php echo (int)$r['user_id']; ?></div>
                                        <div class="small text-muted"><?php echo h($r['email']); ?><?php echo $r['phone'] ? ' &middot; ' . h($r['phone']) : ''; ?></div>
                                    </td>
                                    <td>
                                        <?php if ((int)$r['package_id'] === RENEWAL_DIAMOND_PACKAGE_ID): ?>
                                            <span class="badge bg-info"><i class="ri-vip-diamond-line"></i> Diamond</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="ri-medal-line"></i> Platinum</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $r['distributor_type'] === 'new' ? '<span class="badge bg-primary-subtle text-primary">New</span>' : '<span class="badge bg-dark-subtle text-dark">Old</span>'; ?></td>
                                    <td>
                                        <strong>$<?php echo number_format((float)$r['amount'], 2); ?></strong>
                                        <?php if ($r['commission_total'] !== null): ?>
                                            <div class="small text-muted">Commission: $<?php echo number_format((float)$r['commission_total'], 2); ?></div>
                                        <?php endif; ?>
                                        <?php $feeNow = $currentFees[$r['user_id']] ?? null;
                                        if ($r['status'] === 'pending' && $feeNow !== null && (float)$r['amount'] < $feeNow): ?>
                                            <div class="small text-danger fw-semibold">Fee is now $<?php echo number_format($feeNow, 2); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $r['acc_bank'] ? h($r['acc_bank']) . '<div class="small text-muted">' . h($r['acc_no']) . '</div>' : '<span class="text-muted">-</span>'; ?></td>
                                    <td><?php echo $r['transaction_ref'] ? h($r['transaction_ref']) : '<span class="text-muted">-</span>'; ?></td>
                                    <td>
                                        <a href="#" class="view-shot" data-img="<?php echo h($img); ?>" data-title="<?php echo h(($name ?: $r['username']) . ' - $' . number_format((float)$r['amount'], 2)); ?>">
                                            <img src="<?php echo h($img); ?>" alt="proof" style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #ddd">
                                        </a>
                                    </td>
                                    <td data-order="<?php echo h($r['created_at']); ?>"><?php echo date('d M Y H:i', strtotime($r['created_at'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $badge; ?>"><?php echo ucfirst($r['status']); ?></span>
                                        <?php if ($r['reviewed_at']): ?>
                                            <div class="small text-muted"><?php echo h($r['reviewer'] ?: 'admin'); ?>, <?php echo date('d M H:i', strtotime($r['reviewed_at'])); ?></div>
                                        <?php endif; ?>
                                        <?php if ($r['admin_notes']): ?>
                                            <div class="small text-muted text-wrap" style="max-width:200px"><?php echo h($r['admin_notes']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($r['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-success review-btn" data-action="approve" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($name ?: $r['username']); ?>" data-amount="<?php echo number_format((float)$r['amount'], 2); ?>"><i class="ri-check-line"></i> Approve</button>
                                            <button class="btn btn-sm btn-danger review-btn" data-action="reject" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($name ?: $r['username']); ?>" data-amount="<?php echo number_format((float)$r['amount'], 2); ?>"><i class="ri-close-line"></i> Reject</button>
                                        <?php elseif ($r['status'] === 'approved'): ?>
                                            <button class="btn btn-sm btn-outline-danger review-btn" data-action="revoke" data-id="<?php echo (int)$r['id']; ?>" data-name="<?php echo h($name ?: $r['username']); ?>" data-amount="<?php echo number_format((float)$r['amount'], 2); ?>"><i class="ri-arrow-go-back-line"></i> Revoke</button>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Screenshot modal -->
<div class="modal fade" id="shotModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="shotTitle">Payment screenshot</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body text-center">
                <img id="shotImg" src="" alt="Payment screenshot" class="img-fluid rounded">
                <div class="mt-2"><a id="shotLink" href="#" target="_blank" rel="noopener">Open full size</a></div>
            </div>
        </div>
    </div>
</div>

<!-- Approve / reject / revoke modal -->
<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            <input type="hidden" name="csrf" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" id="rvAction">
            <input type="hidden" name="id" id="rvId">
            <div class="modal-header"><h5 class="modal-title" id="rvTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p id="rvText" class="mb-3"></p>
                <div id="rvRevoke" class="mb-3 d-none">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="radio" name="revoke_to" id="rvToPending" value="pending" checked>
                        <label class="form-check-label" for="rvToPending"><strong>Move back to Pending</strong><br><span class="text-muted small">Approved by mistake. You can check the same screenshot again.</span></label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="revoke_to" id="rvToRejected" value="rejected">
                        <label class="form-check-label" for="rvToRejected"><strong>Reject the payment</strong><br><span class="text-muted small">The member sees your reason and must upload a new proof.</span></label>
                    </div>
                </div>
                <label class="form-label" id="rvLabel"></label>
                <textarea name="admin_notes" id="rvNotes" class="form-control" rows="3"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn" id="rvSubmit"></button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/vendor.min.js"></script>
<script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
<script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
<script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
<script>
$(function () {
    $('#renewals-table, #commission-table').DataTable({ order: [], pageLength: 25, responsive: true });

    $('#addTier').on('click', function () {
        $('#tierRows').append(document.getElementById('tierTemplate').content.cloneNode(true)).find('tr:last input:first').trigger('focus');
    });
    $('#tierRows').on('click', '.remove-tier', function () { $(this).closest('tr').remove(); });

    $(document).on('click', '.view-shot', function (e) {
        e.preventDefault();
        $('#shotImg').attr('src', $(this).data('img'));
        $('#shotLink').attr('href', $(this).data('img'));
        $('#shotTitle').text($(this).data('title'));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('shotModal')).show();
    });

    // Rejecting needs a reason, everything else has an optional note
    function setReasonNeeded(needed) {
        $('#rvLabel').text(needed ? 'Reason (shown to the member)' : 'Note (optional)');
        $('#rvNotes').prop('required', needed);
    }
    $('input[name=revoke_to]').on('change', function () { setReasonNeeded(this.value === 'rejected'); });

    $(document).on('click', '.review-btn', function () {
        var b = $(this), action = b.data('action');
        var t = {
            approve: { title: 'Approve renewal', text: 'Confirm you received', end: '? The member will be able to log in normally.', button: 'Approve', css: 'btn-success' },
            reject:  { title: 'Reject renewal', text: 'Reject the payment of', end: '?', button: 'Reject', css: 'btn-danger' },
            revoke:  { title: 'Revoke approval', text: 'Take back the approval of', end: '? The member loses access to the member area right away.', button: 'Revoke', css: 'btn-danger' }
        }[action];
        $('#rvAction').val(action);
        $('#rvId').val(b.data('id'));
        $('#rvTitle').text(t.title);
        $('#rvText').empty().append(document.createTextNode(t.text + ' '), $('<strong>').text('$' + b.data('amount')), ' from ', $('<strong>').text(b.data('name')), document.createTextNode(t.end));
        $('#rvRevoke').toggleClass('d-none', action !== 'revoke');
        $('#rvToPending').prop('checked', true);
        $('#rvNotes').val('');
        setReasonNeeded(action === 'reject');
        $('#rvSubmit').text(t.button).attr('class', 'btn ' + t.css);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('reviewModal')).show();
    });
});
</script>
<script src="assets/js/app.min.js"></script>
<?php include 'footer.php'; ?>
</body>
</html>
