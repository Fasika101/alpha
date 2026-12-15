<?php
/**
 * Package Upgrade Page
 * Users can upgrade their package (no downgrade allowed)
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';
 
$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();
$mlmData = new MLMData();

$message = '';
$error = '';

// Check for success/error messages from redirect
if (isset($_GET['success'])) {
    $message = urldecode($_GET['success']);
}
if (isset($_GET['error'])) {
    $error = urldecode($_GET['error']);
}

// Get user's current completed package
$currentPackageStmt = $db->prepare("
    SELECT pp.*, p.name as package_name, p.price as package_price, p.points as package_points
    FROM package_purchases pp
    JOIN packages p ON pp.package_id = p.id
    WHERE pp.user_id = ? 
      AND pp.status = 'completed' 
      AND pp.verified_at IS NOT NULL
    ORDER BY pp.verified_at DESC, pp.id DESC
    LIMIT 1
");
$currentPackageStmt->execute([$currentUser['id']]);
$currentPackage = $currentPackageStmt->fetch(PDO::FETCH_ASSOC);

// Get all active packages
$allPackages = $mlmData->getPackages();

// Filter packages - only show upgrades (higher price than current)
$availableUpgrades = [];
if ($currentPackage) {
    $currentPrice = (float)$currentPackage['package_price'];
    foreach ($allPackages as $package) {
        $packagePrice = (float)$package['price'];
        if ($packagePrice > $currentPrice) {
            $upgradeAmount = $packagePrice - $currentPrice;
            $availableUpgrades[] = [
                'id' => $package['id'],
                'name' => $package['name'],
                'price' => $packagePrice,
                'points' => $package['points'],
                'upgrade_amount' => $upgradeAmount
            ];
        }
    }
    // Sort by price ascending
    usort($availableUpgrades, function($a, $b) {
        return $a['price'] <=> $b['price'];
    });
} else {
    // User has no package - show all packages
    foreach ($allPackages as $package) {
        $availableUpgrades[] = [
            'id' => $package['id'],
            'name' => $package['name'],
            'price' => (float)$package['price'],
            'points' => $package['points'],
            'upgrade_amount' => (float)$package['price']
        ];
    }
}

// Check for any in-progress upgrade (pending = awaiting admin review, approved = key generated, not yet activated)
$pendingUpgradeStmt = $db->prepare("
    SELECT pp.*, p.name as package_name
    FROM package_purchases pp
    LEFT JOIN packages p ON pp.package_id = p.id
    WHERE pp.user_id = ?
      AND pp.status IN ('pending', 'approved')
      AND pp.verified_at IS NULL
    ORDER BY pp.created_at DESC
    LIMIT 1
");
$pendingUpgradeStmt->execute([$currentUser['id']]);
$pendingUpgrade = $pendingUpgradeStmt->fetch(PDO::FETCH_ASSOC);

// Get bank accounts for deposit instructions
$bankAccounts = $mlmData->getBankAccounts();

$pageTitle = 'Package Upgrade';
$currentPage = 'package_upgrade';
include 'includes/header.php';
?>

<style>
    .package-card {
        border: 2px solid #e0e0e0;
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
        background: white;
    }
    .package-card:hover {
        border-color: #FFD700;
        box-shadow: 0 5px 15px rgba(255,215,0,0.3);
        transform: translateY(-3px);
    }
    .package-card.selected {
        border-color: #FFD700;
        background: #fffef5;
    }
    .current-package-badge {
        background: linear-gradient(135deg, #FFD700, #B8860B);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
        margin-bottom: 1rem;
    }
    .upgrade-amount {
        font-size: 1.5rem;
        font-weight: bold;
        color: #B8860B;
    }
    .package-price {
        font-size: 2rem;
        font-weight: bold;
        color: #FFD700;
    }
    .bank-account-card {
        border: 2px solid #e8e0c0;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        background: #fff;
        transition: all 0.2s ease;
    }
    .bank-account-card:hover {
        border-color: #FFD700;
        box-shadow: 0 4px 12px rgba(255,215,0,0.25);
    }
    .bank-account-card .bank-name {
        font-size: 1rem;
        font-weight: 700;
        color: #B8860B;
        border-bottom: 1px solid #f0e8c0;
        padding-bottom: 0.5rem;
        margin-bottom: 0.75rem;
    }
    .bank-account-card .copy-btn {
        cursor: pointer;
        font-size: 0.75rem;
        padding: 2px 8px;
        border: 1px solid #FFD700;
        border-radius: 4px;
        color: #B8860B;
        background: #fffef5;
        transition: all 0.2s;
    }
    .bank-account-card .copy-btn:hover {
        background: #FFD700;
        color: white;
    }
    .steps-section {
        background: linear-gradient(135deg, #fffef0, #fff8dc);
        border: 1.5px solid #FFD700;
        border-radius: 14px;
        padding: 1.5rem 2rem;
    }
    .step-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        margin-bottom: 1rem;
    }
    .step-item:last-child { margin-bottom: 0; }
    .step-num {
        width: 30px;
        height: 30px;
        min-width: 30px;
        border-radius: 50%;
        background: linear-gradient(135deg, #FFD700, #B8860B);
        color: white;
        font-weight: 700;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Package Upgrade</h4>
                <p class="text-muted">Upgrade your package to unlock more features and benefits</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Current Package -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="bi bi-box-seam"></i> Your Current Package
                    </h5>
                    <?php if ($currentPackage): ?>
                        <div class="current-package-badge">
                            <?php echo htmlspecialchars($currentPackage['package_name']); ?>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <p class="mb-1"><strong>Price:</strong> $<?php echo number_format($currentPackage['package_price'], 2); ?></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-1"><strong>Points:</strong> <?php echo number_format($currentPackage['package_points']); ?></p>
                            </div>
                            <div class="col-md-4">
                                <p class="mb-1"><strong>Status:</strong> <span class="badge bg-success">Active</span></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">You don't have an active package yet. Select a package below to get started.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Upgrade Alert -->
    <?php if ($pendingUpgrade): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-warning">
                <h5><i class="bi bi-clock-history"></i> Pending Upgrade</h5>
                <p class="mb-0">
                    You have a pending upgrade request for <strong><?php echo htmlspecialchars($pendingUpgrade['package_name']); ?></strong> 
                    (Amount: $<?php echo number_format($pendingUpgrade['price'], 2); ?>).
                    <br>Please wait for admin approval.
                </p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- How to Pay + Bank Accounts -->
    <div class="row mb-4">
        <!-- Step-by-step guide -->
        <div class="col-lg-4 col-md-12 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i class="bi bi-info-circle" style="color:#FFD700;"></i> How to Upgrade
                    </h5>
                    <div class="steps-section">
                        <div class="step-item">
                            <div class="step-num">1</div>
                            <div><strong>Choose a package</strong> below that you want to upgrade to.</div>
                        </div>
                        <div class="step-item">
                            <div class="step-num">2</div>
                            <div><strong>Deposit the required amount</strong> to one of the bank accounts listed on the right.</div>
                        </div>
                        <div class="step-item">
                            <div class="step-num">3</div>
                            <div><strong>Take a screenshot</strong> of your payment confirmation.</div>
                        </div>
                        <div class="step-item">
                            <div class="step-num">4</div>
                            <div><strong>Click "Upgrade Now"</strong> on your chosen package and upload the screenshot.</div>
                        </div>
                        <div class="step-item">
                            <div class="step-num">5</div>
                            <div><strong>Wait for admin approval</strong> — you'll be notified once your upgrade is confirmed.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bank Accounts -->
        <div class="col-lg-8 col-md-12">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3">
                        <i class="bi bi-bank" style="color:#FFD700;"></i> Deposit to One of These Accounts
                    </h5>
                    <?php if (empty($bankAccounts)): ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle"></i> No bank accounts configured yet. Please contact support for payment details.
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($bankAccounts as $account): ?>
                            <div class="col-md-6">
                                <div class="bank-account-card">
                                    <div class="bank-name">
                                        <i class="bi bi-bank"></i> <?php echo htmlspecialchars($account['acc_bank']); ?>
                                        <span class="badge ms-1" style="background:#f0e8c0; color:#B8860B; font-size:0.7rem; vertical-align:middle;">
                                            <?php echo ucfirst(htmlspecialchars($account['acc_type'])); ?>
                                        </span>
                                    </div>
                                    <div class="mb-1 small">
                                        <span class="text-muted">Account Name</span><br>
                                        <strong><?php echo htmlspecialchars($account['acc_name']); ?></strong>
                                    </div>
                                    <div class="mb-2 small">
                                        <span class="text-muted">Account Number</span><br>
                                        <code class="fs-6" id="accno-<?php echo $account['id']; ?>"><?php echo htmlspecialchars($account['acc_no']); ?></code>
                                        <span class="copy-btn ms-1" onclick="copyText('accno-<?php echo $account['id']; ?>', this)">Copy</span>
                                    </div>
                                    <?php if (!empty($account['instructions'])): ?>
                                    <div class="mt-2 p-2 rounded small" style="background:#fffef5; border:1px solid #f0e8c0;">
                                        <i class="bi bi-info-circle text-warning"></i> <?php echo htmlspecialchars($account['instructions']); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Available Upgrades OR In-Progress Notice -->
    <div class="row">
        <div class="col-12">

        <?php if ($pendingUpgrade): ?>

            <?php
                $isApproved  = $pendingUpgrade['status'] === 'approved';
                $isPending   = $pendingUpgrade['status'] === 'pending';
                $pkgName     = htmlspecialchars($pendingUpgrade['package_name'] ?? 'Package');
                $pkgPrice    = number_format($pendingUpgrade['price'] ?? 0, 2);
                $submittedAt = !empty($pendingUpgrade['created_at']) ? date('M d, Y H:i', strtotime($pendingUpgrade['created_at'])) : 'N/A';
            ?>

            <!-- Upgrade In-Progress Card -->
            <div class="card" style="border: 2px solid <?php echo $isApproved ? '#22c55e' : '#f0b21f'; ?>; border-radius: 16px; overflow: hidden;">
                <div style="background: <?php echo $isApproved ? 'linear-gradient(135deg,#14532d,#166534)' : 'linear-gradient(135deg,#1c1400,#2d1f00)'; ?>; padding: 2rem 2rem 1.5rem;">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div style="width: 52px; height: 52px; border-radius: 14px; background: <?php echo $isApproved ? '#22c55e' : '#FFD700'; ?>; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                            <i class="bi <?php echo $isApproved ? 'bi-check-circle-fill' : 'bi-hourglass-split'; ?>" style="font-size:1.6rem; color:<?php echo $isApproved ? '#fff' : '#1a1400'; ?>;"></i>
                        </div>
                        <div>
                            <h4 style="margin:0; color:#fff; font-weight:700;">
                                <?php echo $isApproved ? '✅ Upgrade Approved — Activate Your Key' : '⏳ Upgrade In Progress'; ?>
                            </h4>
                            <p style="margin:0; color:rgba(255,255,255,0.7); font-size:0.88rem;">
                                <?php echo $isApproved
                                    ? 'Your upgrade to <strong style="color:#86efac;">' . $pkgName . '</strong> has been approved. Go to your dashboard to activate the Alpha Key.'
                                    : 'Your upgrade request for <strong style="color:#FFD700;">' . $pkgName . '</strong> is under review. Other packages are locked until this is resolved.'; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div style="background:#f8f9fa; border-radius:10px; padding:1rem; text-align:center;">
                                <div style="font-size:0.75rem; color:#6c757d; text-transform:uppercase; letter-spacing:.5px; margin-bottom:.25rem;">Package</div>
                                <div style="font-weight:700; color:#B8860B;"><?php echo $pkgName; ?></div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div style="background:#f8f9fa; border-radius:10px; padding:1rem; text-align:center;">
                                <div style="font-size:0.75rem; color:#6c757d; text-transform:uppercase; letter-spacing:.5px; margin-bottom:.25rem;">Amount</div>
                                <div style="font-weight:700; color:#B8860B;">$<?php echo $pkgPrice; ?></div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div style="background:#f8f9fa; border-radius:10px; padding:1rem; text-align:center;">
                                <div style="font-size:0.75rem; color:#6c757d; text-transform:uppercase; letter-spacing:.5px; margin-bottom:.25rem;">Status</div>
                                <div>
                                    <?php if ($isApproved): ?>
                                        <span class="badge bg-success fs-6">Approved</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark fs-6">Pending Review</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($isApproved): ?>
                    <!-- Approved: show activation prompt linking to dashboard -->
                    <div style="background:rgba(34,197,94,0.08); border:1.5px solid #22c55e; border-radius:12px; padding:1.25rem;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-key-fill text-success fs-5"></i>
                            <strong style="color:#166534;">Your Alpha Key is ready on your dashboard</strong>
                        </div>
                        <p style="color:#4b5563; margin:0 0 1rem; font-size:0.9rem;">
                            The admin has generated your Alpha Key. Head to your dashboard to see the activation banner and activate your upgrade with one click.
                        </p>
                        <a href="dashboard.php" class="btn btn-success fw-bold">
                            <i class="bi bi-speedometer2"></i> Go to Dashboard &amp; Activate
                        </a>
                    </div>

                    <?php else: ?>
                    <!-- Pending: waiting for admin -->
                    <div style="background:#fffbeb; border:1.5px solid #f0b21f; border-radius:12px; padding:1.25rem;">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-clock-history text-warning fs-5"></i>
                            <strong style="color:#92400e;">Waiting for admin review</strong>
                        </div>
                        <p style="color:#4b5563; margin:0; font-size:0.9rem;">
                            Your payment screenshot has been submitted on <strong><?php echo $submittedAt; ?></strong>. 
                            The admin will review your payment and either approve or reject the request. 
                            You will receive your Alpha Key by email once approved.
                        </p>
                    </div>
                    <?php endif; ?>

                    <p class="text-muted mt-3 mb-0" style="font-size:0.82rem;">
                        <i class="bi bi-lock-fill"></i> Other package upgrades are <strong>locked</strong> until this request is approved or rejected.
                    </p>
                </div>
            </div>

        <?php else: ?>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-arrow-up-circle"></i> Available Package Upgrades
                    </h5>

                    <?php if (empty($availableUpgrades)): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> No upgrade packages available. You already have the highest package!
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($availableUpgrades as $upgrade): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="package-card" id="package-<?php echo $upgrade['id']; ?>">
                                    <h5 class="text-primary mb-3"><?php echo htmlspecialchars($upgrade['name']); ?></h5>

                                    <div class="mb-3">
                                        <div class="package-price">$<?php echo number_format($upgrade['price'], 2); ?></div>
                                        <small class="text-muted">Package Price</small>
                                    </div>

                                    <div class="mb-3">
                                        <div class="upgrade-amount">+$<?php echo number_format($upgrade['upgrade_amount'], 2); ?></div>
                                        <small class="text-muted">Upgrade Amount</small>
                                    </div>

                                    <div class="mb-3">
                                        <p class="mb-0"><strong>Points:</strong> <?php echo number_format($upgrade['points']); ?></p>
                                    </div>

                                    <form method="POST" action="package_upgrade_payment.php">
                                        <input type="hidden" name="package_id"    value="<?php echo $upgrade['id']; ?>">
                                        <input type="hidden" name="package_name"  value="<?php echo htmlspecialchars($upgrade['name']); ?>">
                                        <input type="hidden" name="package_price" value="<?php echo $upgrade['price']; ?>">
                                        <input type="hidden" name="upgrade_amount" value="<?php echo $upgrade['upgrade_amount']; ?>">
                                        <button type="submit" class="btn w-100" style="background:linear-gradient(135deg,#FFD700,#B8860B);border:none;color:white;font-weight:600;">
                                            <i class="bi bi-arrow-up-circle"></i> Upgrade Now
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php endif; ?>

        </div>
    </div>
</div>

<script>
function copyText(elementId, btn) {
    const text = document.getElementById(elementId).innerText;
    navigator.clipboard.writeText(text).then(() => {
        btn.textContent = 'Copied!';
        btn.style.background = '#FFD700';
        btn.style.color = 'white';
        setTimeout(() => { btn.textContent = 'Copy'; btn.style.background = ''; btn.style.color = ''; }, 2000);
    });
}
</script>

<?php include 'includes/footer.php'; ?>


