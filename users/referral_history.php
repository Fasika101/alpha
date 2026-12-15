<?php
/**
 * Referral Commission History - All Time
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();
$mlmData = new MLMData();

// Pagination - Get limit from query string or default to 50
$limit = isset($_GET['limit']) ? max(10, min(200, intval($_GET['limit']))) : 50;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get total count of referral commissions (all time)
$totalStmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM points_transactions
    WHERE user_id = ? AND source_type = 'referral_commission'
");
$totalStmt->execute([$currentUser['id']]);
$totalCommissions = $totalStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalCommissions / $limit);

// Get total amount
$totalAmountStmt = $db->prepare("
    SELECT IFNULL(SUM(points), 0) AS total_amount
    FROM points_transactions
    WHERE user_id = ? AND source_type = 'referral_commission'
");
$totalAmountStmt->execute([$currentUser['id']]);
$totalAmount = (float)($totalAmountStmt->fetch()['total_amount'] ?? 0);

// Get referral commissions with pagination
$referralCommissions = [];
$stmt = $db->prepare("
    SELECT 
        id,
        points AS amount,
        description,
        created_at,
        awarded_date,
        processed_at
    FROM points_transactions
    WHERE user_id = ? 
      AND source_type = 'referral_commission'
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $currentUser['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$referralCommissions = $stmt->fetchAll();

$pageTitle = 'Referral History';
$currentPage = 'referral_history';
include 'includes/header.php';
?>
<style>
    .history-header {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .history-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        margin-bottom: 1rem;
    }
    .table-responsive {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
        width: 100%;
        max-width: 100%;
        display: block;
    }
    .table-responsive table {
        min-width: 800px;
        width: 100%;
        margin-bottom: 0;
    }
    .table-responsive table th,
    .table-responsive table td {
        white-space: nowrap;
    }
    /* Custom scrollbar styling */
    .table-responsive::-webkit-scrollbar {
        height: 10px;
    }
    .table-responsive::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    .table-responsive::-webkit-scrollbar-thumb {
        background: #888;
        border-radius: 10px;
    }
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #555;
    }
    /* Firefox scrollbar */
    .table-responsive {
        scrollbar-width: thin;
        scrollbar-color: #888 #f1f1f1;
    }
    .badge-processed {
        background: #28a745;
        color: white;
    }
    .badge-pending {
        background: #ffc107;
        color: #000;
    }
</style>

<!-- Header -->
<div class="history-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-cash-stack"></i> Daily Bonus History
    </h2>
    <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">All-time Daily Bonus records</p>
</div>

<!-- Statistics -->
<div class="row mb-3">
    <div class="col-md-6">
        <div class="stat-card">
            <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">Total Commissions</h5>
            <h3 style="font-size: 1.75rem; color: #28a745; margin: 0;">
                $<?php echo number_format($totalAmount, 2); ?>
            </h3>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card">
            <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">Total Records</h5>
            <h3 style="font-size: 1.75rem; color: #4facfe; margin: 0;">
                <?php echo number_format($totalCommissions); ?>
            </h3>
        </div>
    </div>
</div>

<!-- History Table -->
<div class="history-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-clock-history"></i> Commission Records
        </h5>
        <div class="d-flex align-items-center gap-2">
            <label style="font-size: 0.85rem; color: #6c757d; margin: 0; white-space: nowrap;">Show:</label>
            <select class="form-select form-select-sm" style="width: auto; font-size: 0.85rem;" onchange="updateLimit(this.value)" id="recordsLimit">
                <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200</option>
            </select>
            <span style="font-size: 0.85rem; color: #6c757d; white-space: nowrap;">per page</span>
        </div>
    </div>
    
    <?php if (!empty($referralCommissions)): ?>
        <div class="table-responsive">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="font-size: 0.8rem;">Date & Time</th>
                        <th style="font-size: 0.8rem;">Description</th>
                        <th style="font-size: 0.8rem; text-align: right;">Amount</th>
                        <th style="font-size: 0.8rem;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($referralCommissions as $commission): ?>
                        <tr>
                            <td>
                                <div><?php echo date('M d, Y', strtotime($commission['created_at'])); ?></div>
                                <small style="color: #6c757d; font-size: 0.75rem;">
                                    <?php echo date('h:i A', strtotime($commission['created_at'])); ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($commission['description'] ?? 'Referral Commission'); ?></td>
                            <td style="text-align: right; color: #28a745; font-weight: 600;">
                                $<?php echo number_format($commission['amount'], 2); ?>
                            </td>
                            <td>
                                <?php if ($commission['processed_at']): ?>
                                    <span class="badge badge-processed" style="font-size: 0.7rem;">
                                        <i class="bi bi-check-circle"></i> Processed
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-pending" style="font-size: 0.7rem;">
                                        <i class="bi bi-hourglass-split"></i> Pending
                                    </span>
                                <?php endif; ?>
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
                    Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $totalCommissions); ?> of <?php echo $totalCommissions; ?> records
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&limit=<?php echo $limit; ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&limit=<?php echo $limit; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&limit=<?php echo $limit; ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div style="text-align: center; padding: 3rem;">
            <i class="bi bi-inbox" style="font-size: 3rem; color: #6c757d;"></i>
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No referral commissions found</p>
        </div>
    <?php endif; ?>
</div>

<script>
function updateLimit(newLimit) {
    const url = new URL(window.location.href);
    url.searchParams.set('limit', newLimit);
    url.searchParams.set('page', '1'); // Reset to first page when changing limit
    window.location.href = url.toString();
}
</script>

<?php include 'includes/footer.php'; ?>

