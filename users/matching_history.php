<?php
/**
 * Matching Commission History - All Time
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();
$mlmData = new MLMData();

// Pagination - Get limit from query or default
$limit = isset($_GET['limit']) ? max(10, min(200, intval($_GET['limit']))) : 50;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// C Wallet history limit (separate from main table)
$cWalletLimit = isset($_GET['cwallet_limit']) ? max(10, min(200, intval($_GET['cwallet_limit']))) : 20;

// Get total count of matching history records (all time)
$totalStmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM matching_history
    WHERE parent_id = ?
");
$totalStmt->execute([$currentUser['id']]);
$totalCommissions = $totalStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalCommissions / $limit);

// Get total matches
$totalMatchesStmt = $db->prepare("
    SELECT IFNULL(SUM(match_count), 0) AS total_matches
    FROM matching_history
    WHERE parent_id = ?
");
$totalMatchesStmt->execute([$currentUser['id']]);
$totalMatches = (int)($totalMatchesStmt->fetch()['total_matches'] ?? 0);

// Get C wallet total balance and match count
$cWalletBalance = $mlmData->getCWalletBalance($currentUser['id']);
$cWalletMatchingsCount = $mlmData->getCWalletMatchingsCount($currentUser['id']);

// Calculate commission matches (total matches - C wallet matches)
$commissionMatches = $totalMatches - $cWalletMatchingsCount;

// Get user's package team_building_rate for commission calculation
$packageRateStmt = $db->prepare("
    SELECT p.team_building_rate
    FROM packages p
    INNER JOIN package_purchases pp ON p.id = pp.package_id
    WHERE pp.user_id = ? AND pp.status = 'completed' AND pp.verified_at IS NOT NULL
    ORDER BY pp.verified_at DESC
    LIMIT 1
");
$packageRateStmt->execute([$currentUser['id']]);
$packageRateInfo = $packageRateStmt->fetch();
$teamBuildingRateForCalc = (float)($packageRateInfo['team_building_rate'] ?? 0);

// Calculate total matching commission: commission_matches × (600 points × team_building_rate%)
// Commission per match = 600 × (team_building_rate / 100)
$commissionPerMatchCalc = 600 * ($teamBuildingRateForCalc / 100);
$totalMatchingCommission = $commissionMatches * $commissionPerMatchCalc;

// Get total C wallet history count
$cWalletTotalStmt = $db->prepare("
    SELECT COUNT(*) AS total
    FROM c_wallet
    WHERE user_id = ?
");
$cWalletTotalStmt->execute([$currentUser['id']]);
$cWalletTotal = $cWalletTotalStmt->fetch()['total'] ?? 0;

// Get C wallet history with pagination
$cWalletHistoryStmt = $db->prepare("
    SELECT 
        id,
        amount,
        match_count,
        description,
        created_at
    FROM c_wallet
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT ?
");
$cWalletHistoryStmt->bindValue(1, $currentUser['id'], PDO::PARAM_INT);
$cWalletHistoryStmt->bindValue(2, $cWalletLimit, PDO::PARAM_INT);
$cWalletHistoryStmt->execute();
$cWalletHistory = $cWalletHistoryStmt->fetchAll();

// Get user's current package team_building_rate for display
$packageRateStmt = $db->prepare("
    SELECT p.team_building_rate, p.name AS package_name
    FROM packages p
    INNER JOIN package_purchases pp ON p.id = pp.package_id
    WHERE pp.user_id = ? AND pp.status = 'completed' AND pp.verified_at IS NOT NULL
    ORDER BY pp.verified_at DESC
    LIMIT 1
");
$packageRateStmt->execute([$currentUser['id']]);
$packageInfo = $packageRateStmt->fetch();
$teamBuildingRate = (float)($packageInfo['team_building_rate'] ?? 0);
$packageName = $packageInfo['package_name'] ?? 'No Package';

// Calculate commission per match: 600 points × team_building_rate%
$commissionPerMatch = 600 * ($teamBuildingRate / 100);

// Get matching history with pagination (join with users to get child names)
$matchingCommissions = [];
$stmt = $db->prepare("
    SELECT 
        mh.id,
        mh.match_count,
        mh.week_number,
        mh.year,
        mh.match_date,
        mh.created_at,
        c1.id AS child1_id,
        c1.username AS child1_username,
        up1.first_name AS child1_first_name,
        up1.last_name AS child1_last_name,
        c2.id AS child2_id,
        c2.username AS child2_username,
        up2.first_name AS child2_first_name,
        up2.last_name AS child2_last_name
    FROM matching_history mh
    LEFT JOIN users c1 ON mh.child1_id = c1.id
    LEFT JOIN user_profiles up1 ON c1.id = up1.user_id
    LEFT JOIN users c2 ON mh.child2_id = c2.id
    LEFT JOIN user_profiles up2 ON c2.id = up2.user_id
    WHERE mh.parent_id = ?
    ORDER BY mh.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $currentUser['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$matchingCommissions = $stmt->fetchAll();

$pageTitle = 'Matching History';
$currentPage = 'matching_history';
include 'includes/header.php';
?>
<style>
    .history-header {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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
</style>

<!-- Header -->
<div class="history-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-people-fill"></i> Matching Commission History
    </h2>
    <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">All-time team building matching commission records</p>
    <?php if ($teamBuildingRate > 0): ?>
        <div style="margin-top: 0.75rem; padding: 0.75rem; background: rgba(255,255,255,0.2); border-radius: 8px; font-size: 0.85rem;">
            <strong>Commission Calculation:</strong> 1 Match = 600 points × <?php echo number_format($teamBuildingRate, 2); ?>% = $<?php echo number_format($commissionPerMatch, 2); ?> per match
            <br>
            <small style="opacity: 0.9;">Package: <?php echo htmlspecialchars($packageName); ?> (Team Building Rate: <?php echo number_format($teamBuildingRate, 2); ?>%)</small>
        </div>
    <?php endif; ?>
</div>

<!-- Statistics -->
<div class="row mb-3">
    <div class="col-md-3">
        <div class="stat-card">
            <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">Commission Matches</h5>
            <h3 style="font-size: 1.75rem; color: #28a745; margin: 0;">
                <?php echo number_format($commissionMatches); ?>
            </h3>
            <small style="color: #6c757d; font-size: 0.7rem;">Total: <?php echo number_format($totalMatches); ?> (E Wallet: <?php echo number_format($cWalletMatchingsCount); ?>)</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">Total Commission</h5>
            <h3 style="font-size: 1.75rem; color: #28a745; margin: 0;">
                $<?php echo number_format($totalMatchingCommission, 2); ?>
            </h3>
            <small style="color: #6c757d; font-size: 0.7rem;">USD - Matching bonus</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card" style="border: 2px solid #0ea5e9;">
            <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">
                <i class="bi bi-wallet2"></i> M - Monthly Commision
            </h5>
            <h3 style="font-size: 1.75rem; color: #0ea5e9; margin: 0;">
                $<?php echo number_format($cWalletBalance, 2); ?>
            </h3>
            <small style="color: #6c757d; font-size: 0.7rem;">USD - Not withdrawable</small>
        </div>
    </div>
    <div class="col-md-3">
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
            <label for="limitSelect" style="font-size: 0.85rem; color: #6c757d; margin: 0; white-space: nowrap;">Show:</label>
            <select id="limitSelect" class="form-select form-select-sm" style="width: auto; font-size: 0.85rem;" onchange="updateLimit(this.value)">
                <option value="10" <?php echo $limit == 10 ? 'selected' : ''; ?>>10</option>
                <option value="25" <?php echo $limit == 25 ? 'selected' : ''; ?>>25</option>
                <option value="50" <?php echo $limit == 50 ? 'selected' : ''; ?>>50</option>
                <option value="100" <?php echo $limit == 100 ? 'selected' : ''; ?>>100</option>
                <option value="200" <?php echo $limit == 200 ? 'selected' : ''; ?>>200</option>
            </select>
            <span style="font-size: 0.85rem; color: #6c757d; white-space: nowrap;">per page</span>
        </div>
    </div>
    
    <?php if (!empty($matchingCommissions)): ?>
        <div class="table-responsive">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="font-size: 0.8rem;">Date & Time</th>
                        <th style="font-size: 0.8rem;">Matched Children</th>
                        <th style="font-size: 0.8rem;">Week</th>
                        <th style="font-size: 0.8rem; text-align: center;">Matches</th>
                        <th style="font-size: 0.8rem; text-align: right;">Commission</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($matchingCommissions as $match): ?>
                        <?php 
                            // Calculate commission for this match: match_count × commission_per_match
                            $matchCommission = $match['match_count'] * $commissionPerMatch;
                        ?>
                        <tr>
                            <td>
                                <div><?php echo date('M d, Y', strtotime($match['created_at'])); ?></div>
                                <small style="color: #6c757d; font-size: 0.75rem;">
                                    <?php echo date('h:i A', strtotime($match['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <div style="font-size: 0.85rem;">
                                    <strong>
                                        <?php 
                                            $child1Name = trim(($match['child1_first_name'] ?? '') . ' ' . ($match['child1_last_name'] ?? ''));
                                            echo htmlspecialchars($child1Name ?: $match['child1_username'] ?? 'N/A');
                                        ?>
                                    </strong>
                                    <span style="color: #6c757d; margin: 0 0.5rem;">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </span>
                                    <strong>
                                        <?php 
                                            $child2Name = trim(($match['child2_first_name'] ?? '') . ' ' . ($match['child2_last_name'] ?? ''));
                                            echo htmlspecialchars($child2Name ?: $match['child2_username'] ?? 'N/A');
                                        ?>
                                    </strong>
                                </div>
                                <small style="color: #6c757d; font-size: 0.7rem;">
                                    @<?php echo htmlspecialchars($match['child1_username'] ?? 'N/A'); ?> ↔ @<?php echo htmlspecialchars($match['child2_username'] ?? 'N/A'); ?>
                                </small>
                            </td>
                            <td>
                                <div style="font-size: 0.85rem;">
                                    Week <?php echo $match['week_number']; ?>, <?php echo $match['year']; ?>
                                </div>
                                <small style="color: #6c757d; font-size: 0.7rem;">
                                    <?php echo date('M d, Y', strtotime($match['match_date'])); ?>
                                </small>
                            </td>
                            <td style="text-align: center;">
                                <span class="badge" style="background: #f5576c; color: white; font-size: 0.75rem;">
                                    <?php echo $match['match_count']; ?> match<?php echo $match['match_count'] != 1 ? 'es' : ''; ?>
                                </span>
                                <br>
                                <small style="color: #6c757d; font-size: 0.7rem;">
                                    <?php echo $match['match_count'] * 600; ?> points
                                </small>
                            </td>
                            <td style="text-align: right; color: #28a745; font-weight: 600;">
                                $<?php echo number_format($matchCommission, 2); ?>
                                <br>
                                <small style="color: #6c757d; font-size: 0.7rem;">
                                    (<?php echo $match['match_count']; ?> × $<?php echo number_format($commissionPerMatch, 2); ?>)
                                </small>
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
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>">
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
                                <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>">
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
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No matching commissions found</p>
        </div>
    <?php endif; ?>
</div>

<!-- C Wallet History -->
<div class="history-card" style="border: 2px solid #0ea5e9;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-wallet2 text-primary"></i> M - Monthly Commision
            <small style="color: #6c757d; font-size: 0.75rem; margin-left: 0.5rem;">(Every 6th match goes to M - Monthly Commision - Not withdrawable)</small>
        </h5>
        <div class="d-flex align-items-center gap-2">
            <label style="font-size: 0.85rem; color: #6c757d; margin: 0; white-space: nowrap;">Show:</label>
            <select class="form-select form-select-sm" style="width: auto; font-size: 0.85rem;" onchange="updateCWalletLimit(this.value)" id="cWalletLimit">
                <option value="10" <?php echo $cWalletLimit == 10 ? 'selected' : ''; ?>>10</option>
                <option value="20" <?php echo $cWalletLimit == 20 ? 'selected' : ''; ?>>20</option>
                <option value="50" <?php echo $cWalletLimit == 50 ? 'selected' : ''; ?>>50</option>
                <option value="100" <?php echo $cWalletLimit == 100 ? 'selected' : ''; ?>>100</option>
                <option value="200" <?php echo $cWalletLimit == 200 ? 'selected' : ''; ?>>200</option>
            </select>
            <span style="font-size: 0.85rem; color: #6c757d; white-space: nowrap;">per page</span>
        </div>
    </div>
    
    <?php if (!empty($cWalletHistory)): ?>
        <div class="table-responsive">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="font-size: 0.8rem;">Date & Time</th>
                        <th style="font-size: 0.8rem;">Description</th>
                        <th style="font-size: 0.8rem; text-align: center;">Matches</th>
                        <th style="font-size: 0.8rem; text-align: right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cWalletHistory as $cWallet): ?>
                        <tr>
                            <td>
                                <div><?php echo date('M d, Y', strtotime($cWallet['created_at'])); ?></div>
                                <small style="color: #6c757d; font-size: 0.75rem;">
                                    <?php echo date('h:i A', strtotime($cWallet['created_at'])); ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($cWallet['description'] ?? 'E Wallet Matching'); ?></td>
                            <td style="text-align: center;">
                                <span class="badge" style="background: #0ea5e9; color: white; font-size: 0.75rem;">
                                    <?php echo $cWallet['match_count']; ?> match<?php echo $cWallet['match_count'] != 1 ? 'es' : ''; ?>
                                </span>
                            </td>
                            <td style="text-align: right; color: #0ea5e9; font-weight: 600;">
                                $<?php echo number_format($cWallet['amount'], 2); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 2rem;">
            <i class="bi bi-wallet2" style="font-size: 3rem; color: #0ea5e9;"></i>
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No M - Monthly Commision entries yet</p>
            <small style="color: #6c757d; font-size: 0.75rem;">M - Monthly Commision entries are created when every 6th match is processed</small>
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

function updateCWalletLimit(newLimit) {
    const url = new URL(window.location.href);
    url.searchParams.set('cwallet_limit', newLimit);
    window.location.href = url.toString();
}
</script>

<?php include 'includes/footer.php'; ?>

