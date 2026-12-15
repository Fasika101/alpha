<?php
require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();

$mlmData = new MLMData();
$weeklyCommissions = $mlmData->getPendingReferralCommissionsByWeek($currentUser['id']);
$currentWeekTotal = $mlmData->getCurrentWeekPendingReferralCommission($currentUser['id']);

$pageTitle = 'Referral Commissions';
$currentPage = 'referrals';
include 'includes/header.php';
?>
<style>
    .referrals-header {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #fff;
        padding: 1.75rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .referrals-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 5px 15px rgba(15,23,42,0.08);
        margin-bottom: 1rem;
    }
    .week-card {
        background: #f9fafb;
        border-radius: 10px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        border-left: 4px solid #10b981;
        transition: all 0.3s ease;
    }
    .week-card:hover {
        box-shadow: 0 4px 12px rgba(16,185,129,0.15);
        transform: translateY(-2px);
    }
    .week-card.current-week {
        background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
        border-left-color: #10b981;
    }
    .week-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #e5e7eb;
    }
    .week-title {
        font-size: 1.1rem;
        font-weight: 700;
        color: #111827;
    }
    .week-title .badge {
        background: #10b981;
        color: white;
        padding: 0.25rem 0.75rem;
        border-radius: 12px;
        font-size: 0.75rem;
        margin-left: 0.5rem;
    }
    .week-total {
        font-size: 1.5rem;
        font-weight: 700;
        color: #10b981;
    }
    .week-date {
        font-size: 0.85rem;
        color: #6b7280;
        margin-top: 0.25rem;
    }
    .commission-item {
        background: white;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        margin-bottom: 0.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 1px solid #e5e7eb;
    }
    .commission-item:last-child {
        margin-bottom: 0;
    }
    .commission-amount {
        font-size: 1rem;
        font-weight: 600;
        color: #059669;
    }
    .commission-date {
        font-size: 0.75rem;
        color: #6b7280;
    }
    .stat-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }
    .stat-value {
        font-size: 1.75rem;
        font-weight: 700;
        color: #111827;
    }
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #6b7280;
    }
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #d1d5db;
    }
</style>

<!-- Referrals Header -->
<div class="referrals-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">
                <i class="bi bi-cash-stack"></i> Daily Bonus 
            </h2>
            <p style="margin: 0; font-size: 0.9rem; opacity: 0.95;">View your pending daily bonus commissions by week</p>
        </div>
    </div>
</div>

<!-- Current Week Summary -->
<div class="referrals-card">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="stat-label">Total Pending Daily Bonus Commission (Current Week)</div>
            <div class="stat-value" style="color: #10b981;">$<?php echo number_format($currentWeekTotal, 2); ?></div>
            <small style="color: #6b7280; font-size: 0.75rem;">
                <i class="bi bi-info-circle"></i> These commissions will be processed on Saturday and added to your wallet
            </small>
        </div>
        <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #10b981, #059669); display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-cash-coin" style="font-size: 2.5rem; color: white;"></i>
        </div>
    </div>
</div>

<!-- Weekly Commissions -->
<?php if (!empty($weeklyCommissions)): ?>
    <?php 
    // Get current week number (Sunday start) - MySQL YEARWEEK mode 0
    $currentDate = new DateTime();
    $currentYear = (int)$currentDate->format('Y');
    $currentWeekNum = (int)$currentDate->format('W'); // This uses ISO week (Monday start)
    // Calculate Sunday-based week
    $dayOfWeek = (int)$currentDate->format('w'); // 0 = Sunday, 6 = Saturday
    if ($dayOfWeek == 0) {
        // If today is Sunday, we're at the start of the week
        $currentWeekNum = (int)$currentDate->format('W');
    } else {
        // Adjust to get Sunday-based week
        $sundayDate = clone $currentDate;
        $sundayDate->modify('-' . $dayOfWeek . ' days');
        $currentWeekNum = (int)$sundayDate->format('W');
    }
    // Use MySQL YEARWEEK calculation for accurate comparison
    $db = getDB();
    $weekCheckStmt = $db->prepare("SELECT YEARWEEK(CURDATE(), 0) AS current_week, YEAR(CURDATE()) AS current_year");
    $weekCheckStmt->execute();
    $currentWeekData = $weekCheckStmt->fetch();
    $currentWeek = $currentWeekData['current_year'] . str_pad($currentWeekData['current_week'], 2, '0', STR_PAD_LEFT);
    
    foreach ($weeklyCommissions as $week): 
        $weekKey = $week['year'] . str_pad($week['week_number'], 2, '0', STR_PAD_LEFT);
        $isCurrentWeek = ($weekKey == $currentWeek);
    ?>
    <div class="week-card <?php echo $isCurrentWeek ? 'current-week' : ''; ?>">
        <div class="week-header">
            <div>
                <div class="week-title">
                    Week <?php echo $week['week_number']; ?>, <?php echo $week['year']; ?>
                    <?php if ($isCurrentWeek): ?>
                        <span class="badge">Current Week</span>
                    <?php endif; ?>
                </div>
                <div class="week-date">
                    <i class="bi bi-calendar-week"></i> <?php echo date('M d', strtotime($week['week_start'])); ?> (Sun) - <?php echo date('M d, Y', strtotime($week['week_end'])); ?> (Sat)
                </div>
            </div>
            <div class="week-total">
                $<?php echo number_format($week['total_amount'], 2); ?>
            </div>
        </div>
        
        <div style="margin-top: 1rem;">
            <div style="font-size: 0.85rem; color: #6b7280; margin-bottom: 0.75rem;">
                <i class="bi bi-list-ul"></i> <?php echo $week['commission_count']; ?> commission<?php echo $week['commission_count'] != 1 ? 's' : ''; ?>
            </div>
            
            <?php if (!empty($week['commissions'])): ?>
                <?php foreach ($week['commissions'] as $commission): ?>
                <div class="commission-item">
                    <div style="flex: 1;">
                        <div class="commission-amount">$<?php echo number_format($commission['amount'], 2); ?></div>
                        <?php if (!empty($commission['description'])): ?>
                            <div style="font-size: 0.75rem; color: #6b7280; margin-top: 0.25rem;">
                                <?php echo htmlspecialchars($commission['description']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="commission-date">
                            <i class="bi bi-calendar"></i> <?php echo date('M d, Y h:i A', strtotime($commission['created_at'])); ?>
                        </div>
                    </div>
                    <div style="color: #10b981;">
                        <i class="bi bi-hourglass-split"></i> Pending
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="referrals-card">
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h5 style="color: #6b7280; margin-bottom: 0.5rem;">No Pending Daily Bonus</h5>
            <p style="color: #9ca3af; font-size: 0.9rem; margin: 0;">
                You don't have any pending daily bonus yet. Commissions will appear here once your referrals purchase packages.
            </p>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
