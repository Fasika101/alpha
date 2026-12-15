<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Set error handler to display all errors
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo "<div style='background: #fee; border: 2px solid #f00; padding: 10px; margin: 10px; border-radius: 5px;'>";
    echo "<strong>PHP Error:</strong><br>";
    echo "Error #{$errno}: {$errstr}<br>";
    echo "File: {$errfile} (Line {$errline})<br>";
    echo "</div>";
    return false; // Let PHP handle the error normally too
});

// Catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        echo "<div style='background: #fee; border: 2px solid #f00; padding: 10px; margin: 10px; border-radius: 5px;'>";
        echo "<strong>Fatal Error:</strong><br>";
        echo "Type: " . $error['type'] . "<br>";
        echo "Message: " . $error['message'] . "<br>";
        echo "File: " . $error['file'] . " (Line " . $error['line'] . ")<br>";
        echo "</div>";
    }
});

try {
    require_once 'config/auth.php';
    require_once 'config/mlm_data.php';

    $mlmAuth->requireLogin();
    $currentUser = $mlmAuth->getCurrentUser();

    $mlmData = new MLMData();
    $db = getDB();
} catch (Exception $e) {
    echo "<div style='background: #fee; border: 2px solid #f00; padding: 10px; margin: 10px; border-radius: 5px;'>";
    echo "<strong>Exception Caught:</strong><br>";
    echo "Message: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "File: " . $e->getFile() . " (Line " . $e->getLine() . ")<br>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
    die();
}

// Test output to verify PHP is working
if (isset($_GET['test'])) {
    die("PHP is working! Server time: " . date('Y-m-d H:i:s'));
}

try {
// Get dashboard data for rank and profile
$dashboardData = $mlmData->getDashboardData($currentUser['id']);
$profile = $dashboardData['profile'] ?? [];
$nextRank = $dashboardData['next_rank'] ?? null;

// Get user rank
$userRank = $mlmData->getUserRank($currentUser['id']);
$displayRank = $profile['rank_title'] ?? $userRank['rank'] ?? 'No Rank';
$nextRankName = $nextRank['rank_name'] ?? 'Entry Level';

// Get GPV (Group Point Volume)
$totalPoints = $mlmData->getUserPoints($currentUser['id']);

// Count total downlines
$totalDownlines = $mlmData->countTotalDownlines($currentUser['id']);

// Get weekly and total commissions
$weekReferralBonus = $mlmData->getCurrentWeekPendingReferralCommission($currentUser['id']);
$weekMatchingBonus = $mlmData->getWeeklyMatchingCommission($currentUser['id']);
$weeklyCommission = $weekReferralBonus + $weekMatchingBonus;

$paidStmt = $db->prepare("
    SELECT IFNULL(SUM(amount), 0) AS total_earned
    FROM commissions
    WHERE user_id = ? AND status = 'paid'
");
$paidStmt->execute([$currentUser['id']]);
$paidResult = $paidStmt->fetch();
$totalCommission = (float)($paidResult['total_earned'] ?? 0);

// Get global commission (referral + team building)
$globalReferral = $weekReferralBonus; // Current week referral
$globalTeamBuilding = $weekMatchingBonus; // Current week matching/team building
$globalCommission = $globalReferral + $globalTeamBuilding;

// Get wallet balances
$cWalletBalance = $mlmData->getCWalletBalance($currentUser['id']);
$walletStmt = $db->prepare("SELECT balance, total_earned FROM wallets WHERE user_id = ?");
$walletStmt->execute([$currentUser['id']]);
$wallet = $walletStmt->fetch();
$eWalletBalance = (float)($wallet['balance'] ?? 0);
$globalWalletBalance = (float)($wallet['total_earned'] ?? 0);

// Get pending matches for downlines - show ALL direct legs
$pendingMatches = $mlmData->calculatePendingMatches($currentUser['id']);
$directLegs = $pendingMatches['legs'] ?? [];

// Prepare all direct legs for display (no filtering, show all)
$allDirectLegs = [];
foreach ($directLegs as $leg) {
    $matchingPoints = isset($leg['remaining_points']) ? (float)$leg['remaining_points'] : (float)($leg['matching_points'] ?? 0);
    $allDirectLegs[] = [
        'username' => $leg['username'] ?? 'N/A',
        'name' => trim(($leg['first_name'] ?? '') . ' ' . ($leg['last_name'] ?? '')) ?: 'N/A',
        'points' => $matchingPoints,
        'required' => 600
    ];
}
} catch (Exception $e) {
    echo "<div style='background: #fee; border: 2px solid #f00; padding: 10px; margin: 10px; border-radius: 5px;'>";
    echo "<strong>Error during page execution:</strong><br>";
    echo "Message: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "File: " . $e->getFile() . " (Line " . $e->getLine() . ")<br>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
    die();
}

$pageTitle = 'Team Building';
$currentPage = 'team_building';

try {
    include 'includes/header.php';
} catch (Exception $e) {
    echo "<div style='background: #fee; border: 2px solid #f00; padding: 10px; margin: 10px; border-radius: 5px;'>";
    echo "<strong>Error including header:</strong><br>";
    echo "Message: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "File: " . $e->getFile() . " (Line " . $e->getLine() . ")<br>";
    echo "</div>";
}
?>

<style>
    .team-building-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 1rem;
    }
    .rank-card {
        background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%);
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        color: white;
        position: relative;
        overflow: hidden;
    }
    .rank-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
    }
    .rank-trophy {
        font-size: 4rem;
        text-align: center;
        margin-bottom: 0.5rem;
    }
    .rank-title {
        font-size: 1.5rem;
        font-weight: 700;
        text-align: center;
        text-transform: uppercase;
        color: #DC2626;
        margin-bottom: 0.5rem;
    }
    .rank-progress-bar {
        background: rgba(255,255,255,0.3);
        border-radius: 10px;
        height: 20px;
        margin: 1rem 0;
        overflow: hidden;
    }
    .rank-progress-fill {
        background: linear-gradient(90deg, #10b981, #22c55e);
        height: 100%;
        border-radius: 10px;
        transition: width 0.3s ease;
    }
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
        text-align: center;
    }
    .stat-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        font-weight: 600;
    }
    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #DC2626;
    }
    .stat-value-small {
        font-size: 1.5rem;
        font-weight: 700;
        color: #DC2626;
    }
    .downlines-pending-card {
        background: white;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .downlines-pending-header {
        font-size: 0.9rem;
        font-weight: 700;
        color: #DC2626;
        text-transform: uppercase;
        margin-bottom: 1rem;
    }
    .downline-item {
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .downline-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    .downline-username {
        font-weight: 600;
        color: #111827;
        margin-bottom: 0.5rem;
    }
    .downline-progress-container {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .downline-progress-bar {
        background: #fef3c7;
        border-radius: 8px;
        height: 24px;
        overflow: hidden;
        position: relative;
        flex: 1;
    }
    .downline-progress-fill {
        background: linear-gradient(90deg, #f59e0b, #fbbf24);
        height: 100%;
        border-radius: 8px;
        transition: width 0.3s ease;
    }
    .downline-progress-text {
        font-size: 0.75rem;
        font-weight: 600;
        color: #374151;
        white-space: nowrap;
        display: flex;
        align-items: center;
    }
    .commission-card {
        background: white;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .commission-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        font-weight: 600;
    }
    .commission-value {
        font-size: 1.75rem;
        font-weight: 700;
        color: #DC2626;
    }
    .wallet-section {
        background: white;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .wallet-header {
        font-size: 1rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 1rem;
    }
    .wallet-item {
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e5e7eb;
    }
    .wallet-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    .wallet-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 0.5rem;
    }
    .wallet-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #DC2626;
        margin-bottom: 0.5rem;
    }
    .wallet-progress-bar {
        background: #e5e7eb;
        border-radius: 8px;
        height: 20px;
        overflow: hidden;
        margin-bottom: 0.5rem;
    }
    .wallet-progress-fill {
        height: 100%;
        border-radius: 8px;
        transition: width 0.3s ease;
    }
    .wallet-progress-fill.gray {
        background: #9ca3af;
    }
    .wallet-progress-fill.green {
        background: linear-gradient(90deg, #10b981, #22c55e);
    }
    .wallet-progress-fill.yellow {
        background: linear-gradient(90deg, #fbbf24, #f59e0b);
    }
    .wallet-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }
    .wallet-btn {
        flex: 1;
        min-width: 120px;
        padding: 0.5rem 1rem;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    .wallet-btn-orange {
        background: #f59e0b;
        color: white;
    }
    .wallet-btn-green {
        background: #10b981;
        color: white;
    }
    .wallet-btn-yellow {
        background: #fbbf24;
        color: white;
    }
    .wallet-btn:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }
    .icon-bg {
        position: absolute;
        opacity: 0.1;
        font-size: 6rem;
        right: -20px;
        top: 50%;
        transform: translateY(-50%);
    }
</style>

<div class="team-building-container">
    <div class="row">
        <!-- Left Column -->
        <div class="col-md-6">
            <!-- Achieved Rank Card -->
            <div class="rank-card">
                <div style="position: relative; z-index: 1;">
                    <div style="text-align: center; margin-bottom: 0.5rem;">
                        <i class="bi bi-check-circle-fill" style="font-size: 1.2rem; margin-right: 0.5rem;"></i>
                        <span style="font-weight: 600;">Achieved Rank:</span>
                    </div>
                    <div class="rank-trophy">
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                    <div class="rank-title"><?php echo htmlspecialchars($displayRank); ?></div>
                    <div class="rank-progress-bar">
                        <div class="rank-progress-fill" style="width: 65%;"></div>
                    </div>
                    <div style="text-align: center; margin-top: 0.5rem;">
                        <a href="ranking.php" style="color: white; text-decoration: none; font-size: 0.9rem;">
                            <i class="bi bi-circle-fill" style="font-size: 0.5rem; margin-right: 0.25rem;"></i>
                            Click To Check Rank
                        </a>
                    </div>
                    <div style="text-align: center; margin-top: 0.75rem; font-size: 0.9rem;">
                        <i class="bi bi-arrow-repeat" style="color: #DC2626; margin-right: 0.25rem;"></i>
                        <?php echo htmlspecialchars($nextRankName); ?>
                    </div>
                </div>
            </div>

            <!-- GPV and Downlines Card -->
            <div class="stat-card">
                <div style="position: relative;">
                    <div class="stat-label">GPV</div>
                    <div class="stat-value"><?php echo number_format($totalPoints, 0); ?> pts</div>
                    <i class="bi bi-hand-index" style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); font-size: 3rem; opacity: 0.2; color: #DC2626;"></i>
                </div>
            </div>

            <div class="stat-card">
                <div style="position: relative;">
                    <div class="stat-label">Downlines</div>
                    <div class="stat-value"><?php echo number_format($totalDownlines, 0); ?></div>
                </div>
            </div>

            <!-- Direct Legs Card - Show ALL available legs -->
            <div class="downlines-pending-card">
                <div class="downlines-pending-header">Direct Legs</div>
                <div style="position: relative; margin-bottom: 1rem;">
                    <i class="bi bi-people-fill" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 4rem; opacity: 0.15; color: #DC2626;"></i>
                </div>
                <?php if (!empty($allDirectLegs)): ?>
                    <?php foreach ($allDirectLegs as $downline): 
                        $progress = ($downline['points'] / $downline['required']) * 100;
                    ?>
                    <div class="downline-item">
                        <div class="downline-username"><?php echo htmlspecialchars($downline['username']); ?></div>
                        <div class="downline-progress-container">
                            <div class="downline-progress-bar">
                                <div class="downline-progress-fill" style="width: <?php echo min($progress, 100); ?>%;"></div>
                            </div>
                            <div class="downline-progress-text">
                                <?php echo number_format($downline['points'], 0); ?> / <?php echo $downline['required']; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #6b7280;">
                        <i class="bi bi-inbox" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.5;"></i>
                        No direct legs found yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-md-6">
            <!-- Weekly Commission Card -->
            <div class="commission-card">
                <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                    <i class="bi bi-phone" style="font-size: 2rem; color: #10b981; margin-right: 0.75rem;"></i>
                    <i class="bi bi-credit-card" style="font-size: 1.5rem; color: #10b981;"></i>
                </div>
                <div class="commission-label">Weekly Commission</div>
                <div class="commission-value">$<?php echo number_format($weeklyCommission, 2); ?></div>
                <div class="commission-label" style="margin-top: 1rem;">Total Commission</div>
                <div class="commission-value">$<?php echo number_format($totalCommission, 2); ?></div>
            </div>

            <!-- Global Commission Card -->
            <div class="commission-card">
                <div class="commission-label">Global Commission</div>
                <div style="margin-bottom: 0.75rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span style="color: #6b7280; font-size: 0.9rem;">Daily Bonus</span>
                        <span class="commission-value" style="font-size: 1.25rem;">$<?php echo number_format($globalReferral, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span style="color: #6b7280; font-size: 0.9rem;">Weekly Matching Bonus</span>
                        <span class="commission-value" style="font-size: 1.25rem;">$<?php echo number_format($globalTeamBuilding, 2); ?></span>
                    </div>
                </div>
                <div style="border-top: 2px solid #e5e7eb; padding-top: 0.75rem; margin-top: 0.75rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span style="font-weight: 700; color: #111827;">Total</span>
                        <span class="commission-value" style="font-size: 1.5rem;">$<?php echo number_format($globalCommission, 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Wallet Balances Section -->
            <div class="wallet-section">
                <div class="wallet-header">Wallet Balances</div>
                
                <!-- C-Wallet -->
                <div class="wallet-item">
                    <div class="wallet-label">Total Weekly Commision</div>
                    <div class="wallet-value">$<?php echo number_format($globalCommission, 2); ?></div>
                    <div class="wallet-progress-bar">
                        <div class="wallet-progress-fill gray" style="width: 0%;"></div>
                    </div> 
                </div>

                <!-- E-Wallet -->
                <div class="wallet-item">
                    <div class="wallet-label">M - Monthly Commision</div>
                    <div class="wallet-value">$<?php echo number_format($cWalletBalance, 2); ?></div>
                   
                    <div class="wallet-progress-bar">
                        <div class="wallet-progress-fill green" style="width: <?php echo min($cWalletBalance, 100); ?>%;"></div>
                    </div>
                </div>

                <!-- Global Wallet -->
                <div class="wallet-item">
                    <div class="wallet-label">Global Share Balance</div>
                    <div class="wallet-value">$ 0</div>
                   
                    <div class="wallet-progress-bar">
                        <div class="wallet-progress-fill yellow" style="width:%;"></div>
                    </div>
                </div>

                <!-- Wallet Buttons -->
                <div class="wallet-buttons">
                    <button class="wallet-btn wallet-btn-orange" onclick="window.location.href='commissions.php'">
                      View Total Weekly Commision
                    </button>
                    <button class="wallet-btn wallet-btn-green" onclick="window.location.href='wallet.php'">
                    M - Monthly Commision
                    </button>
                    <button class="wallet-btn wallet-btn-yellow" onclick="window.location.href='commissions.php'">
                    Global Share Balance
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
