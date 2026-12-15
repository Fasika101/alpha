<?php
/**
 * MLM System Dashboard - New Layout
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();

// Check setup completion
$setupStatus = $mlmData->isSetupCompleted($currentUser['id']);
$showSetup = !$setupStatus['completed'];

// Run migration automatically if needed
try {
    require_once 'config/setup_migration.php';
} catch (Exception $e) {
    // Migration already run or error occurred
}

if ($showSetup) {
    // Show setup interface
    $packages = $mlmData->getPackages();
    $bankAccounts = $mlmData->getBankAccounts();
    $pendingPurchase = $mlmData->getPendingPurchase($currentUser['id']);
    
    // Get user profile for bank info
    $db = getDB();
    $stmt = $db->prepare("SELECT bank_account, bank_name, account_holder_name FROM user_profiles WHERE user_id = ?");
    $stmt->execute([$currentUser['id']]);
    $bankInfo = $stmt->fetch();
    
    $pageTitle = 'Complete Your Setup';
    $currentPage = 'dashboard';
    include 'includes/header.php';
    include 'includes/setup_interface.php';
    include 'includes/footer.php';
    exit;
}

$dashboardData = $mlmData->getDashboardData($currentUser['id']);

if (!$dashboardData) {
    die('Unable to load dashboard data');
}

$profile = $dashboardData['profile'];
$allActivities = $dashboardData['activities'];
// Limit to 3 most recent activities for display
$activities = array_slice($allActivities, 0, 3);
// Get the most recent activity for header notification
$mostRecentActivity = !empty($allActivities) ? $allActivities[0] : null;
$nextRank = $dashboardData['next_rank'];
$rankProgress = $dashboardData['rank_progress'];
$pendingCommissions = $dashboardData['pending_commissions'];

$totalPoints = $mlmData->getUserPoints($currentUser['id']);
$weeklyPoints = $mlmData->getWeeklyPoints($currentUser['id']);
$cWalletBalance = $mlmData->getCWalletBalance($currentUser['id']);

// E Wallet uses C wallet function
$eWalletBalance = $mlmData->getCWalletBalance($currentUser['id']);
// Global Wallet is set to 0
$globalWalletBalance = 0;

// Get week referral and matching bonuses (current week - Sunday to Saturday)
$weekReferralBonus = $mlmData->getCurrentWeekPendingReferralCommission($currentUser['id']);
$weekMatchingBonus = $mlmData->getWeeklyMatchingCommission($currentUser['id']);

// Get totals from commissions table
$paidStmt = $db->prepare("
    SELECT IFNULL(SUM(amount), 0) AS total_earned
    FROM commissions
    WHERE user_id = ? AND status = 'paid'
");
$paidStmt->execute([$currentUser['id']]);
$paidResult = $paidStmt->fetch();
$totalEarned = (float)($paidResult['total_earned'] ?? 0);

$pendingStmt = $db->prepare("
    SELECT IFNULL(SUM(amount), 0) AS total_pending
    FROM commissions
    WHERE user_id = ? AND status = 'pending'
");
$pendingStmt->execute([$currentUser['id']]);
$pendingResult = $pendingStmt->fetch();
$totalPendingCommissions = (float)($pendingResult['total_pending'] ?? 0);

// Get pending matching data (total matches, c_wallet matches, pending commission)
// This also returns the legs array with matching_points, remaining_points, and matched_points
// calculatePendingMatches() simulates matches based on current points (same logic as team_building.php)
$pendingMatches = $mlmData->calculatePendingMatches($currentUser['id']);

// Use the legs from calculatePendingMatches - they already have:
// - matching_points: original points
// - remaining_points: points after simulated matches
// - matched_points: how many points were matched
$directLegs = $pendingMatches['legs'] ?? [];

// Calculate total_matches for each leg based on matched_points (each match = 600 points)
// This is for display purposes to show how many matches each leg participated in
if (!empty($directLegs)) {
    foreach ($directLegs as &$leg) {
        $matchedPoints = (float)($leg['matched_points'] ?? 0);
        $totalMatches = (int)($matchedPoints / 600); // Each match = 600 points
        
        // Store values for display
        $leg['original_matching_points'] = (float)($leg['matching_points'] ?? 0);
        $leg['remaining_points'] = (float)($leg['remaining_points'] ?? 0);
        $leg['matched_points'] = $matchedPoints;
        $leg['total_matches'] = $totalMatches;
    }
    unset($leg); // Break reference
}
$totalPendingMatches = (int)($pendingMatches['total_matches'] ?? 0);
$cWalletMatches = (int)($pendingMatches['c_wallet_matches'] ?? 0);
$regularMatches = (int)($pendingMatches['regular_matches'] ?? 0);
$pendingMatchingBonus = (float)($pendingMatches['commission_amount'] ?? 0);
$cWalletCommissionAmount = (float)($pendingMatches['c_wallet_commission_amount'] ?? 0);

// Count total downlines (all users under this user recursively - all levels)
$totalDownlines = 0;
try {
    // Use the optimized recursive function to count all downlines
    $totalDownlines = $mlmData->countTotalDownlines($currentUser['id']);
} catch (Exception $e) {
    error_log("Error counting downlines: " . $e->getMessage());
    // Fallback: count direct children only if recursive count fails
    try {
        $downlineStmt = $db->prepare("SELECT COUNT(*) as direct_count FROM users WHERE position_id = ? AND status = 'active'");
        $downlineStmt->execute([$currentUser['id']]);
        $downlineResult = $downlineStmt->fetch(PDO::FETCH_ASSOC);
        $totalDownlines = (int)($downlineResult['direct_count'] ?? 0);
    } catch (Exception $e2) {
        error_log("Error counting direct downlines: " . $e2->getMessage());
        $totalDownlines = 0;
    }
}

// Count total referrals (users where sponsor_id = current user's id)
$totalReferrals = 0;
try {
    $referralStmt = $db->prepare("SELECT COUNT(*) as referral_count FROM users WHERE sponsor_id = ? AND status = 'active'");
    $referralStmt->execute([$currentUser['id']]);
    $referralResult = $referralStmt->fetch(PDO::FETCH_ASSOC);
    $totalReferrals = (int)($referralResult['referral_count'] ?? 0);
} catch (Exception $e) {
    error_log("Error counting referrals: " . $e->getMessage());
    $totalReferrals = 0;
}

// Get user's full name and username for display
$fullName = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''));
$username = $profile['username'] ?? $currentUser['username'] ?? '';

// Get user's registration date and calculate expiry date (2 years 6 months = 30 months)
$registrationDate = null;
$expiryDate = null;
try {
    $regStmt = $db->prepare("SELECT created_at FROM users WHERE id = ?");
    $regStmt->execute([$currentUser['id']]);
    $regData = $regStmt->fetch(PDO::FETCH_ASSOC);
    if ($regData && !empty($regData['created_at'])) {
        $registrationDate = new DateTime($regData['created_at']);
        $expiryDate = clone $registrationDate;
        $expiryDate->modify('+30 months'); // Add 2 years and 6 months (30 months)
    }
} catch (Exception $e) {
    error_log("Error getting registration date: " . $e->getMessage());
}

// Count total trainees (total users in the system)
$totalTrainees = 0;
try {
    $traineesStmt = $db->prepare("SELECT COUNT(*) as total_trainees FROM users WHERE status = 'active'");
    $traineesStmt->execute();
    $traineesResult = $traineesStmt->fetch(PDO::FETCH_ASSOC);
    $totalTrainees = (int)($traineesResult['total_trainees'] ?? 0);
} catch (Exception $e) {
    error_log("Error counting total trainees: " . $e->getMessage());
    $totalTrainees = 0;
}

// Get user's current rank from database (fast) - use getUserRank() instead of calculateUserRank() for better performance
try {
    $userRank = $mlmData->getUserRank($currentUser['id']);
    if (!is_array($userRank) || empty($userRank) || !isset($userRank['rank'])) {
        $userRank = ['rank' => 'No Rank', 'level' => 0, 'points' => 0, 'next_rank' => 'Entry Level', 'points_needed' => 0];
    }
} catch (Exception $e) {
    error_log("Error getting user rank: " . $e->getMessage());
    $userRank = ['rank' => 'No Rank', 'level' => 0, 'points' => 0, 'next_rank' => 'Entry Level', 'points_needed' => 0];
}

// Use rank_title from profile (same as profile page) - this comes from getDashboardData()
// which fetches from user_ranks table joined with mlm_ranks
$displayRank = $profile['rank_title'] ?? $userRank['rank'] ?? 'No Rank';

$packages = $mlmData->getPackages();
$bankAccounts = $mlmData->getBankAccounts();
$latestPackageName = $mlmData->getLatestCompletedPackageName($currentUser['id']) ?? 'None';

// Check if user has an approved upgrade key waiting to be activated
$pendingUpgradeKey = null;
try {
    $upgradeKeyStmt = $db->prepare("
        SELECT pp.id, pp.activation_key, pp.package_name, pp.price, pp.points, pp.approved_at
        FROM package_purchases pp
        WHERE pp.user_id = ?
          AND pp.status = 'approved'
          AND pp.activation_key IS NOT NULL
          AND pp.verified_at IS NULL
        ORDER BY pp.approved_at DESC
        LIMIT 1
    ");
    $upgradeKeyStmt->execute([$currentUser['id']]);
    $pendingUpgradeKey = $upgradeKeyStmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error fetching pending upgrade key: " . $e->getMessage());
}

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
include 'includes/header.php';
// include 'includes/sidebar.php';
// include 'includes/navbar.php';
?>
<style>
    .dashboard-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        transition: transform 0.3s ease;
    }
    .stat-card:hover {
        transform: translateY(-5px);
    }
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
        margin-bottom: 0.75rem;
    }
    .stat-value {
        font-size: 1.5rem;
        font-weight: bold;
        margin-bottom: 0.25rem;
    }
    .stat-label {
        color: #6c757d;
        font-size: 0.75rem;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1rem;
    }
    
    /* Responsive Grid - Flexible columns based on screen size */
    @media (min-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (min-width: 992px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    
    @media (min-width: 1200px) {
        .stats-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    @media (min-width: 1600px) {
        .stats-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    /* Make dashboard header texts bolder and darker */
    .dashboard-header h2 {
        color: #1f2937;
        font-weight: 700;
    }
    .dashboard-header .rank-badge {
        color: #111827;
        font-weight: 600;
        background: #eef2ff;
        border: 1px solid #c7d2fe;
    }
    .dashboard-header h4 {
        color: #111827;
        font-weight: 700;
    }
    .dashboard-header p {
        color: #374151;
        font-weight: 600;
    }
    .rank-badge {
        display: inline-block;
        background: rgba(255,255,255,0.2);
        padding: 0.5rem 1.5rem;
        border-radius: 25px;
        font-size: 0.85rem;
        margin-top: 0.5rem;
    }
    
    /* Mobile Responsive - Keep 2 columns */
    @media (max-width: 767px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 0.75rem;
        }
        .dashboard-header {
            padding: 1rem;
        }
        .dashboard-header h2 {
            font-size: 1rem;
        }
        .stat-card {
            padding: 1rem;
        }
        .stat-icon {
            width: 40px;
            height: 40px;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        .stat-value {
            font-size: 1.25rem;
        }
    }
    
    /* Direct Legs Matching Styles */
    .leg-card {
        background: #f8f9fa;
        border-left: 4px solid #f59e0b;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s ease;
    }
    .leg-card:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .leg-number {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: linear-gradient(135deg, #f59e0b, #fbbf24);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.85rem;
        margin-right: 0.75rem;
    }
    .match-badge {
        background: #10b981;
        color: white;
        padding: 0.15rem 0.5rem;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: 600;
        margin-left: 0.5rem;
    }
    .progress-bar-container {
        background: #e5e7eb;
        border-radius: 10px;
        height: 24px;
        overflow: hidden;
        margin-top: 0.5rem;
        position: relative;
    }
    .progress-bar-fill {
        height: 100%;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 0.7rem;
        font-weight: 600;
        transition: width 0.3s ease;
        background: linear-gradient(90deg, #f59e0b, #fbbf24);
    }
    .progress-bar-fill.warning {
        background: linear-gradient(90deg, #f59e0b, #fbbf24);
    }
    .progress-bar-fill:not(.warning) {
        background: linear-gradient(90deg, #10b981, #22c55e);
    }
    
    /* Expiry Date Countdown Styles */
    .countdown-container {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }
    .countdown-item {
        text-align: center;
        flex: 1;
        min-width: 80px;
    }
    .countdown-value {
        font-size: 2rem;
        font-weight: 700;
        color: #ef4444;
        line-height: 1;
        margin-bottom: 0.25rem;
    }
    .countdown-label {
        font-size: 0.75rem;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .expiry-progress-bar {
        background: #e5e7eb;
        border-radius: 10px;
        height: 8px;
        overflow: hidden;
        margin-top: 1rem;
    }
    .expiry-progress-fill {
        height: 100%;
        border-radius: 10px;
        background: linear-gradient(90deg, #ef4444, #f87171);
        transition: width 0.3s ease;
    }
    
    /* Dashboard Dropdown Styles */
    .dashboard-dropdown {
        position: relative;
        margin-bottom: 1rem;
        display: inline-block;
        margin-left: auto;
        margin-right: 0;
    }
    .dashboard-dropdown-btn {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: white;
        padding: 0.5rem 0.75rem;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.85rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        transition: all 0.3s ease;
        width: auto;
        min-width: 150px;
    }
    .dashboard-dropdown-btn:hover {
        background: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.5);
    }
    .dashboard-dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        min-width: 120px;
        width: auto;
        max-height: 400px;
        overflow-y: auto;
        z-index: 1000;
        display: none;
        margin-top: 0.5rem;
    }
    .dashboard-dropdown-menu.show {
        display: block;
    }
    .dashboard-dropdown-item {
        padding: 0.6rem 0.75rem;
        color: #374151;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: background 0.2s ease;
        border-bottom: 1px solid #f3f4f6;
        font-size: 0.85rem;
    }
    .dashboard-dropdown-item:last-child {
        border-bottom: none;
    }
    .dashboard-dropdown-item:hover {
        background: #f3f4f6;
        color: #111827;
    }
    .dashboard-dropdown-item i {
        font-size: 1rem;
        width: 20px;
        text-align: center;
    }
    .dashboard-dropdown-item.active {
        background: #eef2ff;
        color: #4f46e5;
        font-weight: 600;
    }
</style>

<?php if ($pendingUpgradeKey): ?>
<!-- Upgrade Alpha Key Banner -->
<div id="upgradeKeyBanner" style="
    background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
    border: 2px solid #FFD700;
    border-radius: 16px;
    padding: 1.5rem 2rem;
    margin-bottom: 1.5rem;
    position: relative;
    overflow: hidden;
">
    <div style="position: absolute; top: -30px; right: -30px; width: 150px; height: 150px; background: rgba(255,215,0,0.07); border-radius: 50%;"></div>
    <div style="position: absolute; bottom: -40px; left: -20px; width: 120px; height: 120px; background: rgba(255,215,0,0.05); border-radius: 50%;"></div>

    <div class="d-flex align-items-center gap-3 mb-3">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: linear-gradient(135deg, #FFD700, #B8860B); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <i class="bi bi-key-fill" style="font-size: 1.4rem; color: #1a1a2e;"></i>
        </div>
        <div>
            <h5 style="margin: 0; color: #FFD700; font-weight: 700; font-size: 1.1rem;">
                🎉 Your Package Upgrade is Approved!
            </h5>
            <p style="margin: 0; color: #d1d5db; font-size: 0.85rem;">
                Enter your Alpha Key below to activate your 
                <strong style="color: #FFD700;"><?php echo htmlspecialchars($pendingUpgradeKey['package_name']); ?></strong> upgrade
                ($<?php echo number_format($pendingUpgradeKey['price'], 2); ?> &bull; <?php echo number_format($pendingUpgradeKey['points']); ?> pts)
            </p>
        </div>
    </div>

    <div style="background: rgba(255,215,0,0.08); border: 1px solid rgba(255,215,0,0.25); border-radius: 10px; padding: 1rem; margin-bottom: 1rem;">
        <p style="margin: 0 0 0.4rem; color: #9ca3af; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">Your Alpha Key</p>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <code style="font-size: 1.3rem; font-weight: 700; letter-spacing: 3px; color: rgba(255,215,0,0.4); background: rgba(0,0,0,0.3); padding: 0.4rem 0.75rem; border-radius: 8px; user-select: none;">
                <?php
                    // Mask the key — show only dashes in place of characters
                    $rawKey = $pendingUpgradeKey['activation_key'];
                    echo preg_replace('/[A-Za-z0-9]/', '✕', $rawKey);
                ?>
            </code>
        </div>
        <p style="margin: 0.5rem 0 0; color: #9ca3af; font-size: 0.8rem;">
            <i class="bi bi-envelope"></i> Your Alpha Key has been sent to your registered email address by the admin. Check your inbox and enter it below.
        </p>
    </div>

    <div id="upgradeKeyMsg"></div>

    <form id="upgradeKeyForm" onsubmit="submitUpgradeKey(event)">
        <div class="d-flex gap-2 flex-wrap">
            <input type="text" id="upgradeKeyInput"
                   value=""
                   placeholder="Enter the Alpha Key from your email (e.g. APB-XXXXXXXX-XXXX)"
                   style="flex: 1; min-width: 200px; background: rgba(255,255,255,0.07); border: 1.5px solid rgba(255,215,0,0.4); border-radius: 8px; color: #fff; padding: 0.6rem 1rem; font-size: 0.95rem; outline: none;"
                   autocomplete="off"
                   required>
            <button type="submit" id="upgradeKeySubmitBtn" style="background: linear-gradient(135deg, #FFD700, #B8860B); border: none; color: #1a1a2e; font-weight: 700; padding: 0.6rem 1.5rem; border-radius: 8px; cursor: pointer; white-space: nowrap;">
                <i class="bi bi-check-circle"></i> Activate Upgrade
            </button>
        </div>
        <p style="margin: 0.5rem 0 0; color: #9ca3af; font-size: 0.78rem;">
            <i class="bi bi-shield-lock"></i> Type the exact key as received in your email. Keys are case-sensitive.
        </p>
    </form>
</div>

<script>
function submitUpgradeKey(e) {
    e.preventDefault();
    const key = document.getElementById('upgradeKeyInput').value.trim();
    const btn = document.getElementById('upgradeKeySubmitBtn');
    const msgDiv = document.getElementById('upgradeKeyMsg');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Activating...';

    const formData = new FormData();
    formData.append('action', 'verify_key');
    formData.append('activation_key', key);

    fetch('setup_action.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                msgDiv.innerHTML = '<div style="background:rgba(34,197,94,0.15);border:1px solid #22c55e;border-radius:8px;padding:0.75rem;color:#22c55e;margin-bottom:0.75rem;"><i class="bi bi-check-circle-fill"></i> ' + data.message + ' Refreshing...</div>';
                setTimeout(() => location.reload(), 1800);
            } else {
                msgDiv.innerHTML = '<div style="background:rgba(239,68,68,0.15);border:1px solid #ef4444;border-radius:8px;padding:0.75rem;color:#ef4444;margin-bottom:0.75rem;"><i class="bi bi-exclamation-triangle-fill"></i> ' + data.message + '</div>';
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check-circle"></i> Activate Upgrade';
            }
        })
        .catch(() => {
            msgDiv.innerHTML = '<div style="background:rgba(239,68,68,0.15);border:1px solid #ef4444;border-radius:8px;padding:0.75rem;color:#ef4444;margin-bottom:0.75rem;"><i class="bi bi-exclamation-triangle-fill"></i> Network error. Please try again.</div>';
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Activate Upgrade';
        });
}
</script>
<?php endif; ?>

<!-- Dashboard Header -->
<div class="dashboard-header">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-hand-thumbs-up"></i> Welcome, <?php echo htmlspecialchars(!empty($fullName) ? $fullName : ($profile['first_name'] ?? 'User')); ?>!
            </h2>
            <?php if (!empty($username)): ?>
            <p style="margin: 0.25rem 0 0.5rem 0; font-size: 0.75rem; opacity: 0.85;">
                @<?php echo htmlspecialchars($username); ?>
            </p>
            <?php endif; ?>
            <div class="rank-badge">
                <i class="bi bi-award"></i> Package: <?php echo htmlspecialchars($latestPackageName); ?>
            </div>
            <!-- <div style="margin-top: 0.5rem; font-size: 0.9rem; opacity: 0.9;">
                <i class="bi bi-star-fill"></i> <?php echo number_format($profile['points'] ?? 0); ?> Points
            </div> --><br>
            <div class="rank-badge">
                <i class="bi bi-award"></i> <?php echo htmlspecialchars($displayRank); ?>
            </div>
        </div>
        <div class="col-md-4 text-end">
            <div class="dashboard-dropdown">
                <button class="dashboard-dropdown-btn" onclick="toggleDashboardDropdown(event)">
                    <span>Switch Dashboard</span>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="dashboard-dropdown-menu" id="dashboardDropdownMenu">
                    <a href="dashboard.php" class="dashboard-dropdown-item <?php echo ($currentPage ?? '') === 'dashboard' ? 'active' : ''; ?>">
                        <i class="bi bi-speedometer2"></i>
                        <span>Default</span>
                    </a>
                    <a href="team_building.php" class="dashboard-dropdown-item <?php echo ($currentPage ?? '') === 'team_building' ? 'active' : ''; ?>">
                        <i class="bi bi-cash-coin"></i>
                        <span>IBO Generic</span>
                    </a>
                  
                    <a href="stats.php" class="dashboard-dropdown-item <?php echo ($currentPage ?? '') === 'stats' ? 'active' : ''; ?>">
                        <i class="bi bi-bar-chart-line"></i>
                        <span>IBO Graphical</span>
                    </a>
                  
                </div>
            </div>
            <h4 style="font-size: 1.5rem; margin-bottom: 0.25rem; margin-top: 0.5rem;"><?php echo number_format($totalPoints, 2); ?></h4>
            <p style="margin: 0; font-size: 0.85rem;">GPV</p>
        </div>
    </div>
</div> 

<!-- Stats Cards - 2 Column Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #FFD700, #B8860B);">
            <i class="bi bi-cash-coin"></i>
        </div>
        <div class="stat-value text-primary">$<?php echo number_format($totalEarned, 2); ?></div>
        <div class="stat-label">Total Earnings</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">
            <i class="bi bi-cash-stack"></i>
        </div>
        <div class="stat-value text-info">$<?php echo number_format($weekReferralBonus, 2); ?></div>
        <div class="stat-label">Daily Bonus</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
            <i class="bi bi-people-fill"></i>
        </div>
        <div class="stat-value text-success">$<?php echo number_format($weekMatchingBonus, 2); ?></div>
        <div class="stat-label">Weekly Matching Bonus</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #0ea5e9, #0284c7);">
            <i class="bi bi-wallet2"></i>
        </div>
        <div class="stat-value" style="color: #0ea5e9;">$<?php echo number_format($weekReferralBonus + $weekMatchingBonus, 2); ?></div>
        <div class="stat-label">Total Weekly Commision</div>
        <small style="color: #6c757d; font-size: 0.7rem; display: block; margin-top: 0.25rem;">
          Daily Bonus + Matching Bonus
        </small>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #a78bfa);">
            <i class="bi bi-people"></i>
        </div>
        <div class="stat-value" style="color: #8b5cf6;"><?php echo number_format($totalDownlines, 0); ?></div>
        <div class="stat-label">Total Downlines</div>
        <small style="color: #6c757d; font-size: 0.7rem; display: block; margin-top: 0.25rem;">
            All levels
        </small>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #fbbf24);">
            <i class="bi bi-person-plus"></i>
        </div>
        <div class="stat-value" style="color: #f59e0b;"><?php echo number_format($totalReferrals, 0); ?></div>
        <div class="stat-label">Total Referrals</div>
        <small style="color: #6c757d; font-size: 0.7rem; display: block; margin-top: 0.25rem;">
            Direct referrals
        </small>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #22c55e);">
            <i class="bi bi-wallet"></i>
        </div>
        <div class="stat-value" style="color: #10b981;">$<?php echo number_format($eWalletBalance, 2); ?></div>
        <div class="stat-label">M - Monthly Commision</div>
        <small style="color: #6c757d; font-size: 0.7rem; display: block; margin-top: 0.25rem;">
            Total M Wallet
        </small>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #fbbf24, #f59e0b);">
            <i class="bi bi-wallet-fill"></i>
        </div>
        <div class="stat-value" style="color: #fbbf24;">$<?php echo number_format($globalWalletBalance, 2); ?></div>
        <div class="stat-label">Global Share Balance</div>
        <small style="color: #6c757d; font-size: 0.7rem; display: block; margin-top: 0.25rem;">
            Global Share Balance
        </small>
    </div>
  
</div>

<!-- Total Trainees Card - Full Width -->
<div class="row mt-3">
    <div class="col-12">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 style="font-size: 1rem; margin-bottom: 0.5rem;">
                        <i class="bi bi-people-fill"></i> Total Distributors & Investors 
                    </h5>
                    <h3 style="font-size: 2rem; margin-bottom: 0.25rem; color: #10b981;">
                        <?php echo number_format($totalTrainees, 0); ?>
                    </h3>
                    <p style="color: #6c757d; font-size: 0.85rem; margin: 0;">
                        Total active users in the system
                    </p>
                </div>
                <i class="bi bi-people" style="font-size: 4rem; color: #10b981; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</div>

<!-- Expiry Date Card - Full Width -->
<?php if ($expiryDate): ?>
<div class="row mt-3">
    <div class="col-12">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 style="font-size: 1rem; margin-bottom: 0.5rem;">
                        <i class="bi bi-calendar-x"></i> Your Account never expires.
                    </h5>
                    <!-- <h3 style="font-size: 1.75rem; margin-bottom: 0.25rem; color: #ef4444;">
                        <?php echo $expiryDate->format('F d, Y'); ?>
                    </h3> -->
                    <p style="color: #6c757d; font-size: 0.85rem; margin: 0;">
                        Membership Duration: <strong>Lifetime</strong>
                    </p>
                </div>
                <i class="bi bi-calendar-check" style="font-size: 4rem; color: #ef4444; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row mt-3">
    <div class="col-md-12">
        <div class="stat-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-diagram-3"></i> Total Week Matching Commission
            </h5>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h3 style="font-size: 1.5rem; margin-bottom: 0.25rem; color: #10b981;">
                        $<?php echo number_format($pendingMatchingBonus, 2); ?>
                    </h3>
                    <p style="color: #6c757d; font-size: 0.85rem; margin-bottom: 0.25rem;">
                        Pending Matching Bonus
                    </p>
                </div>
                <i class="bi bi-people-fill" style="font-size: 2.5rem; color: #10b981;"></i>
            </div>
            
            <div style="background: #f8f9fa; border-radius: 10px; padding: 1rem; margin-bottom: 1rem;">
                <div class="row">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <div style="text-align: center;">
                            <div style="font-size: 1.75rem; font-weight: 700; color: #3b82f6; margin-bottom: 0.25rem;">
                                <?php echo number_format($totalPendingMatches, 0); ?>
                            </div>
                            <small style="color: #6c757d; font-size: 0.75rem;">Total Matches</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div style="text-align: center;">
                            <div style="font-size: 1.75rem; font-weight: 700; color: #0ea5e9; margin-bottom: 0.25rem;">
                                <?php echo number_format($cWalletMatches, 0); ?>
                            </div>
                            <small style="color: #6c757d; font-size: 0.75rem;">C Wallet Matches</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($cWalletCommissionAmount > 0): ?>
            <div style="background: #e0f7fa; border-left: 4px solid #0ea5e9; border-radius: 8px; padding: 0.75rem; margin-bottom: 1rem;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong style="color: #0ea5e9; font-size: 0.85rem;">C Wallet Commission:</strong>
                        <span style="color: #0ea5e9; font-size: 0.9rem; font-weight: 600;">
                            $<?php echo number_format($cWalletCommissionAmount, 2); ?>
                        </span>
                    </div>
                    <i class="bi bi-wallet2" style="color: #0ea5e9; font-size: 1.25rem;"></i>
                </div>
                <small style="color: #6c757d; font-size: 0.7rem; display: block; margin-top: 0.25rem;">
                    (Every 6th match goes to C Wallet - Not withdrawable)
                </small>
            </div>
            <?php endif; ?>
            
            <a href="team_building.php" class="btn btn-sm btn-outline-primary mt-2">
                View Team Building Details <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-12">
        <div class="stat-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-diagram-3"></i> Direct Legs Matching Progress (600 points required)
            </h5>
            <?php if (!empty($directLegs)): ?>
                <!-- Debug: Total legs found: <?php echo count($directLegs); ?> -->
                <?php foreach ($directLegs as $index => $leg): ?>
                    <?php 
                        // Use values directly from calculatePendingMatches() (same as team_building.php)
                        // calculatePendingMatches() already calculates remaining_points and matched_points
                        $originalPoints = isset($leg['original_matching_points']) ? (float)$leg['original_matching_points'] : (float)($leg['matching_points'] ?? 0);
                        $matchedPoints = isset($leg['matched_points']) ? (float)$leg['matched_points'] : 0;
                        $totalMatches = isset($leg['total_matches']) ? (int)$leg['total_matches'] : 0;
                        
                        // Use remaining_points directly from calculatePendingMatches()
                        // This is already calculated based on simulated matches
                        $matchingPoints = isset($leg['remaining_points']) ? (float)$leg['remaining_points'] : (float)($leg['matching_points'] ?? 0);
                        
                        $pointsRequired = 600;
                        // Calculate progress based on REMAINING points (after subtracting matched points)
                        // This ensures progress bar shows what's left for next match, not total accumulated
                        $progress = ($matchingPoints / $pointsRequired) * 100;
                        // Cap at 100%
                        if ($progress > 100) {
                            $progress = 100;
                        }
                        $isEligible = $matchingPoints >= $pointsRequired;
                        $name = trim(($leg['first_name'] ?? '') . ' ' . ($leg['last_name'] ?? ''));
                        $name = $name !== '' ? $name : 'N/A';
                    ?>
                    <div class="leg-card" style="<?php echo $isEligible ? 'border-left-color: #10b981;' : ''; ?>">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center">
                                <span class="leg-number" style="<?php echo $isEligible ? 'background: linear-gradient(135deg, #10b981, #22c55e);' : ''; ?>">
                                    <?php echo $index + 1; ?>
                                </span>
                                <div>
                                    <strong style="font-size: 0.95rem;">
                                        <?php echo htmlspecialchars($name); ?>
                                        <?php if ($isEligible): ?>
                                            <span class="match-badge">Eligible</span>
                                        <?php endif; ?>
                                    </strong>
                                    <p style="margin: 0; font-size: 0.8rem; color: #6c757d;">
                                        @<?php echo htmlspecialchars($leg['username'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="text-end">
                                <div style="font-size: 1.25rem; font-weight: 700; color: <?php echo $isEligible ? '#10b981' : '#f59e0b'; ?>;">
                                    <?php echo number_format($matchingPoints, 2); ?>
                                </div>
                                <small style="color: #6b7280; font-size: 0.7rem;">
                                    <?php if ($totalMatches > 0): ?>
                                        Remaining Points
                                      
                                    <?php else: ?>
                                        Matching Points
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill <?php echo $isEligible ? '' : 'warning'; ?>" style="width: <?php echo number_format($progress, 2); ?>%;">
                                <?php if ($progress >= 15): ?>
                                    <?php echo number_format($matchingPoints, 0); ?> / <?php echo $pointsRequired; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <small style="color: #6b7280; font-size: 0.7rem; margin-top: 0.25rem; display: block;">
                            <?php if ($isEligible): ?>
                                <span style="color: #10b981;">✓ Ready to match</span>
                            <?php else: ?>
                                <span style="color: #f59e0b;"><?php echo number_format($pointsRequired - $matchingPoints, 2); ?> points needed</span>
                            <?php endif; ?>
                            <?php if ($totalMatches > 0): ?>
                                <br><span style="color: #9ca3af; font-size: 0.65rem;">
                                    Total: <?php echo number_format($originalPoints, 2); ?> pts - 
                                    Matched: <?php echo number_format($matchedPoints, 2); ?> pts = 
                                    Remaining: <?php echo number_format($matchingPoints, 2); ?> pts
                                </span>
                            <?php endif; ?>
                        </small>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #6c757d; font-size: 0.9rem; text-align: center; padding: 2rem;">
                    <i class="bi bi-inbox" style="font-size: 2rem; color: #d1d5db; display: block; margin-bottom: 0.5rem;"></i>
                    No direct legs found yet. Start building your team!
                </p>
            <?php endif; ?>
            <a href="team_building.php" class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.85rem;">
                View Team Building Details <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<!-- Quick Actions -->

<script>
function toggleDashboardDropdown(event) {
    event.stopPropagation();
    const menu = document.getElementById('dashboardDropdownMenu');
    const isShowing = menu.classList.contains('show');
    
    // Close all dropdowns first
    document.querySelectorAll('.dashboard-dropdown-menu').forEach(dropdown => {
        dropdown.classList.remove('show');
    });
    
    // Toggle current dropdown
    if (!isShowing) {
        menu.classList.add('show');
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.querySelector('.dashboard-dropdown');
    const menu = document.getElementById('dashboardDropdownMenu');
    
    if (dropdown && menu && !dropdown.contains(event.target)) {
        menu.classList.remove('show');
    }
});
</script>

<?php include 'includes/footer.php'; ?>




