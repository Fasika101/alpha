<?php
/**
 * MLM System Commissions
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();

// Get pending commissions from commissions table (already processed)
$pendingStmt = $db->prepare("
    SELECT IFNULL(SUM(amount), 0) AS total_pending
    FROM commissions
    WHERE user_id = ? AND status = 'pending'
");
$pendingStmt->execute([$currentUser['id']]);
$pendingResult = $pendingStmt->fetch();
$pendingFromTable = (float)($pendingResult['total_pending'] ?? 0);

// Get current week pending commissions (real-time calculation for unprocessed week)
$currentWeekReferralCommission = $mlmData->getCurrentWeekPendingReferralCommission($currentUser['id']);
$currentWeekMatchingCommission = $mlmData->getWeeklyMatchingCommission($currentUser['id']);
$currentWeekPending = $currentWeekReferralCommission + $currentWeekMatchingCommission;

// Total pending = processed pending + current week unprocessed
$pendingCommissions = $pendingFromTable + $currentWeekPending;

// Get total earned (paid commissions) from commissions table
$paidStmt = $db->prepare("
    SELECT IFNULL(SUM(amount), 0) AS total_earned
    FROM commissions
    WHERE user_id = ? AND status = 'paid'
");
$paidStmt->execute([$currentUser['id']]);
$paidResult = $paidStmt->fetch();
$totalCommissions = (float)($paidResult['total_earned'] ?? 0);

// Get C wallet balance
$cWalletBalance = $mlmData->getCWalletBalance($currentUser['id']);

// Get paid commissions (withdrawals approved by admin)
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count of paid commissions
$totalWithdrawalsStmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM commissions
    WHERE user_id = ? AND status = 'paid'
");
$totalWithdrawalsStmt->execute([$currentUser['id']]);
$totalWithdrawals = $totalWithdrawalsStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalWithdrawals / $limit);

// Get sorting parameters
$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : 'paid_at';
$sortOrder = isset($_GET['order']) && strtoupper($_GET['order']) === 'ASC' ? 'ASC' : 'DESC';

// Validate sort column
$allowedSortColumns = ['id', 'created_at', 'paid_at', 'amount', 'commission_type', 'transaction_number', 'order_number'];
if (!in_array($sortColumn, $allowedSortColumns)) {
    $sortColumn = 'paid_at';
}

// Build ORDER BY clause
if ($sortColumn === 'order_number') {
    $orderBy = "o.order_number {$sortOrder}";
} elseif ($sortColumn === 'paid_at' || $sortColumn === 'created_at') {
    // For date columns, add secondary sort
    $orderBy = "c.{$sortColumn} {$sortOrder}, c.id DESC";
} else {
    $orderBy = "c.{$sortColumn} {$sortOrder}";
}

// Get paid commissions with pagination - fetch full data
$withdrawals = [];
$withdrawalsStmt = $db->prepare("
    SELECT 
        c.id,
        c.amount,
        c.commission_type,
        c.status,
        c.created_at,
        c.paid_at,
        c.transaction_number,
        c.admin_note,
        c.order_id,
        o.order_number
    FROM commissions c
    LEFT JOIN orders o ON c.order_id = o.id
    WHERE c.user_id = ? 
      AND c.status = 'paid'
    ORDER BY {$orderBy}
    LIMIT ? OFFSET ?
");
$withdrawalsStmt->bindValue(1, $currentUser['id'], PDO::PARAM_INT);
$withdrawalsStmt->bindValue(2, $limit, PDO::PARAM_INT);
$withdrawalsStmt->bindValue(3, $offset, PDO::PARAM_INT);
$withdrawalsStmt->execute();
$withdrawals = $withdrawalsStmt->fetchAll();

// Get pending commissions with full data (for display)
$pendingCommissionsList = [];
$pendingListStmt = $db->prepare("
    SELECT 
        c.id,
        c.amount,
        c.commission_type,
        c.status,
        c.created_at,
        c.paid_at,
        c.transaction_number,
        c.admin_note,
        c.order_id,
        o.order_number
    FROM commissions c
    LEFT JOIN orders o ON c.order_id = o.id
    WHERE c.user_id = ? 
      AND c.status = 'pending'
    ORDER BY c.created_at DESC
    LIMIT 50
");
$pendingListStmt->execute([$currentUser['id']]);
$pendingCommissionsList = $pendingListStmt->fetchAll();

$pageTitle = 'Commissions';
$currentPage = 'commissions';
include 'includes/header.php';
?>
<style>
    .commission-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .commission-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        color: white;
        margin-bottom: 0.5rem;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1rem;
    }
    @media (min-width: 1200px) {
        .stats-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    @media (max-width: 767px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
    .table thead th a {
        transition: color 0.2s;
    }
    .table thead th a:hover {
        color: #667eea !important;
    }
    .table tbody tr:hover {
        background-color: #f8f9fa;
    }
</style>

<!-- Commissions Header -->
<div class="commission-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-cash-coin"></i> Commissions
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Track your earnings and commission details</p>
</div>

<!-- Waiting for Approval This Week (Highlighted) -->
<div class="commission-card" style="background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%); border: 2px solid #ffc107; margin-bottom: 1.5rem;">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h5 style="font-size: 0.9rem; color: #856404; margin-bottom: 0.5rem; font-weight: 600;">
                <i class="bi bi-calendar-week"></i> Waiting for Approval (Sunday - Saturday)
            </h5>
            <h3 style="font-size: 2rem; color: #856404; margin: 0; font-weight: 700;">
                $<?php echo number_format($pendingCommissions, 2); ?>
            </h3>
            <div style="font-size: 0.75rem; color: #856404; margin-top: 0.5rem;">
                <?php if ($currentWeekPending > 0): ?>
                    <div style="margin-bottom: 0.25rem;">
                        <i class="bi bi-cash-stack"></i> Daily Bonus: <strong>$<?php echo number_format($currentWeekReferralCommission, 2); ?></strong>
                    </div>
                    <div style="margin-bottom: 0.25rem;">
                        <i class="bi bi-people-fill"></i> Weekly Matching Bonus: <strong>$<?php echo number_format($currentWeekMatchingCommission, 2); ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ($pendingFromTable > 0): ?>
                    <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid rgba(133, 100, 4, 0.3);">
                        <small>Processed (awaiting approval): <strong>$<?php echo number_format($pendingFromTable, 2); ?></strong></small>
                    </div>
                <?php endif; ?>
            </div>
            <small style="color: #856404; font-size: 0.7rem; display: block; margin-top: 0.5rem;">
                <i class="bi bi-info-circle"></i> Total commission will be added to your wallet on Saturday
            </small>
        </div>
        <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #ffc107, #ff9800); display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-hourglass-split" style="font-size: 2.5rem; color: white;"></i>
        </div>
    </div>
</div>

<!-- Commission Stats -->
<div class="stats-grid">
    <div class="commission-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #FFD700, #B8860B);">
            <i class="bi bi-cash"></i>
        </div>
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.25rem;">Total Earned</h5>
        <h3 style="font-size: 1.5rem; color: #28a745; margin: 0;">$<?php echo number_format($totalCommissions, 2); ?></h3>
        <small style="color: #6c757d; font-size: 0.75rem; display: block; margin-top: 0.25rem;">
        M - Monthly Commision: <strong style="color: #ffc107;">$<?php echo number_format($cWalletBalance, 2); ?></strong> <span style="color: #dc3545;">(Not withdrawable)</span>
        </small>
    </div>
    <div class="commission-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
            <i class="bi bi-hourglass-split"></i>
        </div>
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.25rem;">Waiting for Approval</h5>
        <h3 style="font-size: 1.5rem; color: #ffc107; margin: 0;">$<?php echo number_format($pendingFromTable, 2); ?></h3>
    </div>
</div>

<!-- Pending Commissions Table (if any) -->
<?php if (!empty($pendingCommissionsList)): ?>
<div class="commission-card" style="margin-bottom: 1.5rem;">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-hourglass-split text-warning"></i> Pending Commissions (Awaiting Payment)
    </h5>
    
    <div style="overflow-x: auto;">
        <table class="table table-sm" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th style="font-size: 0.8rem;">ID</th>
                    <th style="font-size: 0.8rem;">Created Date</th>
                    <th style="font-size: 0.8rem;">Type</th>
                    <th style="font-size: 0.8rem; text-align: right;">Amount</th>
                    <th style="font-size: 0.8rem;">Order #</th>
                    <th style="font-size: 0.8rem;">Admin Note</th>
                    <th style="font-size: 0.8rem;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingCommissionsList as $pending): ?>
                    <tr>
                        <td style="font-size: 0.75rem; color: #6c757d;">
                            #<?php echo htmlspecialchars($pending['id']); ?>
                        </td>
                        <td style="font-size: 0.75rem;">
                            <?php echo date('M d, Y', strtotime($pending['created_at'])); ?><br>
                            <small style="color: #6c757d;"><?php echo date('h:i A', strtotime($pending['created_at'])); ?></small>
                        </td>
                        <td>
                            <span class="badge" style="font-size: 0.7rem; background: #fff3cd; color: #856404;">
                                <?php echo ucfirst($pending['commission_type'] ?? 'Commission'); ?>
                            </span>
                        </td>
                        <td style="text-align: right; color: #ffc107; font-weight: 600;">
                            $<?php echo number_format($pending['amount'], 2); ?>
                        </td>
                        <td style="font-size: 0.75rem;">
                            <?php if (!empty($pending['order_number'])): ?>
                                <span style="color: #495057;">
                                    <?php echo htmlspecialchars($pending['order_number']); ?>
                                </span>
                            <?php elseif (!empty($pending['order_id'])): ?>
                                <span style="color: #6c757d;">
                                    Order #<?php echo htmlspecialchars($pending['order_id']); ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #6c757d; font-style: italic;">-</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size: 0.75rem; max-width: 200px;">
                            <?php if (!empty($pending['admin_note'])): ?>
                                <span style="color: #495057;" title="<?php echo htmlspecialchars($pending['admin_note']); ?>">
                                    <?php echo htmlspecialchars(strlen($pending['admin_note']) > 30 ? substr($pending['admin_note'], 0, 30) . '...' : $pending['admin_note']); ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #6c757d; font-style: italic;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-warning" style="font-size: 0.7rem;">
                                <i class="bi bi-hourglass-split"></i> Pending
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Paid Commissions Table -->
<div class="commission-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-check-circle-fill text-success"></i> Paid Commissions
    </h5>
    
    <?php if (!empty($withdrawals)): ?>
        <div style="overflow-x: auto;">
            <table class="table table-sm table-hover" style="font-size: 0.85rem;" id="commissionsTable">
                <thead>
                    <tr>
                        <th style="font-size: 0.8rem;">
                            <a href="?page=<?php echo $page; ?>&sort=id&order=<?php echo ($sortColumn === 'id' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 0.25rem;">
                                ID
                                <?php if ($sortColumn === 'id'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem;">
                            <a href="?page=<?php echo $page; ?>&sort=created_at&order=<?php echo ($sortColumn === 'created_at' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 0.25rem;">
                                Created Date
                                <?php if ($sortColumn === 'created_at'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem;">
                            <a href="?page=<?php echo $page; ?>&sort=paid_at&order=<?php echo ($sortColumn === 'paid_at' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 0.25rem;">
                                Paid Date
                                <?php if ($sortColumn === 'paid_at'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem;">
                            <a href="?page=<?php echo $page; ?>&sort=commission_type&order=<?php echo ($sortColumn === 'commission_type' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 0.25rem;">
                                Type
                                <?php if ($sortColumn === 'commission_type'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem; text-align: right;">
                            <a href="?page=<?php echo $page; ?>&sort=amount&order=<?php echo ($sortColumn === 'amount' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; justify-content: flex-end; gap: 0.25rem;">
                                Amount
                                <?php if ($sortColumn === 'amount'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem;">
                            <a href="?page=<?php echo $page; ?>&sort=transaction_number&order=<?php echo ($sortColumn === 'transaction_number' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 0.25rem;">
                                Transaction #
                                <?php if ($sortColumn === 'transaction_number'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem;">
                            <a href="?page=<?php echo $page; ?>&sort=order_number&order=<?php echo ($sortColumn === 'order_number' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>" 
                               style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 0.25rem;">
                                Order #
                                <?php if ($sortColumn === 'order_number'): ?>
                                    <i class="bi bi-chevron-<?php echo $sortOrder === 'ASC' ? 'up' : 'down'; ?>"></i>
                                <?php endif; ?>
                            </a>
                        </th>
                        <th style="font-size: 0.8rem;">Admin Note</th>
                        <th style="font-size: 0.8rem;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($withdrawals as $withdrawal): ?>
                        <tr>
                            <td style="font-size: 0.75rem; color: #6c757d;">
                                #<?php echo htmlspecialchars($withdrawal['id']); ?>
                            </td>
                            <td style="font-size: 0.75rem;">
                                <?php echo date('M d, Y', strtotime($withdrawal['created_at'])); ?><br>
                                <small style="color: #6c757d;"><?php echo date('h:i A', strtotime($withdrawal['created_at'])); ?></small>
                            </td>
                            <td style="font-size: 0.75rem;">
                                <?php if (!empty($withdrawal['paid_at'])): ?>
                                    <?php echo date('M d, Y', strtotime($withdrawal['paid_at'])); ?><br>
                                    <small style="color: #6c757d;"><?php echo date('h:i A', strtotime($withdrawal['paid_at'])); ?></small>
                                <?php else: ?>
                                    <span style="color: #6c757d; font-style: italic;">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge" style="font-size: 0.7rem; background: #d1ecf1; color: #0c5460;">
                                    <?php echo ucfirst($withdrawal['commission_type'] ?? 'Commission'); ?>
                                </span>
                            </td>
                            <td style="text-align: right; color: #28a745; font-weight: 600;">
                                $<?php echo number_format($withdrawal['amount'], 2); ?>
                            </td>
                            <td style="font-size: 0.75rem;">
                                <?php if (!empty($withdrawal['transaction_number'])): ?>
                                    <span style="color: #495057; font-family: monospace;">
                                        <?php echo htmlspecialchars($withdrawal['transaction_number']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #6c757d; font-style: italic;">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.75rem;">
                                <?php if (!empty($withdrawal['order_number'])): ?>
                                    <span style="color: #495057;">
                                        <?php echo htmlspecialchars($withdrawal['order_number']); ?>
                                    </span>
                                <?php elseif (!empty($withdrawal['order_id'])): ?>
                                    <span style="color: #6c757d;">
                                        Order #<?php echo htmlspecialchars($withdrawal['order_id']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #6c757d; font-style: italic;">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.75rem; max-width: 200px;">
                                <?php if (!empty($withdrawal['admin_note'])): ?>
                                    <span style="color: #495057;" title="<?php echo htmlspecialchars($withdrawal['admin_note']); ?>">
                                        <?php echo htmlspecialchars(strlen($withdrawal['admin_note']) > 30 ? substr($withdrawal['admin_note'], 0, 30) . '...' : $withdrawal['admin_note']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: #6c757d; font-style: italic;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-success" style="font-size: 0.7rem;">
                                    <i class="bi bi-check-circle"></i> Paid
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div style="font-size: 0.85rem; color: #6c757d;">
                    Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $totalWithdrawals); ?> of <?php echo $totalWithdrawals; ?> paid commissions
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php
                        // Build pagination URL with sort parameters
                        $paginationBase = "?sort={$sortColumn}&order={$sortOrder}&";
                        ?>
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $paginationBase; ?>page=<?php echo $page - 1; ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        // Show page numbers
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        if ($startPage > 1) {
                            echo '<li class="page-item"><a class="page-link" href="' . $paginationBase . 'page=1">1</a></li>';
                            if ($startPage > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo $paginationBase; ?>page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php
                        if ($endPage < $totalPages) {
                            if ($endPage < $totalPages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="' . $paginationBase . 'page=' . $totalPages . '">' . $totalPages . '</a></li>';
                        }
                        ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?php echo $paginationBase; ?>page=<?php echo $page + 1; ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 2rem;">
            <i class="bi bi-inbox" style="font-size: 3rem; color: #6c757d;"></i>
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No paid commissions yet</p>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>



