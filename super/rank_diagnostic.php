<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';
require_once __DIR__ . '/../users/config/config.php';
require_once __DIR__ . '/../users/config/mlm_data.php';

// Basic state
$diagnosticError = '';
$diagnosticMessage = '';
$fixRankMessage = '';
$fixRankError = '';
$targetUser = trim($_POST['target_user'] ?? '');
$rootUser = null;
$downlineIds = [];
$rankRows = [];
$summaryCounts = [
    'Distributor' => 0,
    'Regional Director' => 0,
    'National Director' => 0,
    'International Director' => 0,
    'Global Ambassador' => 0,
    'Royal Crown Diamond' => 0,
    'Presidential Ambassador' => 0,
];
$maxNodes = 5000; // safety limit to avoid runaway traversals

// Handle fix rank request
if (isset($_POST['fix_rank']) && isset($_POST['user_id'])) {
    $userIdToFix = intval($_POST['user_id']);
    
    try {
        $db = getDB();
        $mlmData = new MLMData($db);
        
        // Get username before fixing (to preserve search)
        $userStmt = $db->prepare("SELECT username FROM users WHERE id = ?");
        $userStmt->execute([$userIdToFix]);
        $userData = $userStmt->fetch(PDO::FETCH_ASSOC);
        $usernameToSearch = $userData['username'] ?? $userIdToFix;
        
        // Recalculate rank with new logic and update database
        $newRank = $mlmData->calculateUserRank($userIdToFix, [], false, true);
        
        if ($newRank && isset($newRank['rank'])) {
            $fixRankMessage = "Rank recalculated successfully! New rank: " . htmlspecialchars($newRank['rank']) . " (Level " . ($newRank['level'] ?? 0) . ")";
            
            // Set target_user to refresh the page with updated data
            $targetUser = $usernameToSearch;
            
            // Redirect to refresh the page and show updated rank
            header("Location: rank_diagnostic.php?target_user=" . urlencode($usernameToSearch) . "&fixed=1");
            exit;
        } else {
            $fixRankError = "Failed to recalculate rank for user ID $userIdToFix";
        }
    } catch (Exception $e) {
        $fixRankError = "Error: " . htmlspecialchars($e->getMessage());
    }
}

// Check for fix success message from redirect
if (isset($_GET['fixed']) && isset($_GET['target_user'])) {
    $fixRankMessage = "Rank recalculated successfully! The rank has been updated.";
    $targetUser = trim($_GET['target_user']);
}

// Resolve target user (by ID or username) - also check GET parameter
if (empty($targetUser) && isset($_GET['target_user'])) {
    $targetUser = trim($_GET['target_user']);
}

if (!empty($targetUser)) {
    $stmt = $connection->prepare("
        SELECT id, username 
        FROM users 
        WHERE (id = ? OR username = ?) 
          AND status = 'active' 
        LIMIT 1
    ");
    
    if ($stmt) {
        $stmt->bind_param("ss", $targetUser, $targetUser);
        $stmt->execute();
        $rootResult = $stmt->get_result();
        $rootUser = $rootResult->fetch_assoc();
        $stmt->close();
        
        if (!$rootUser) {
            $diagnosticError = 'User not found or not active.';
        }
    } else {
        $diagnosticError = 'Error preparing user lookup: ' . htmlspecialchars($connection->error);
    }
    
    // Traverse downline (BFS) to gather all descendant user IDs
    if ($rootUser && empty($diagnosticError)) {
        $visited = [];
        $queue = [$rootUser['id']];
        
        while (!empty($queue) && count($downlineIds) < $maxNodes) {
            $currentId = array_shift($queue);
            
            if (in_array($currentId, $visited, true)) {
                continue;
            }
            $visited[] = $currentId;
            $downlineIds[] = (int)$currentId;
            
            // Fetch direct children
            $childStmt = $connection->prepare("
                SELECT id 
                FROM users 
                WHERE position_id = ? 
                  AND status = 'active'
            ");
            if ($childStmt) {
                $childStmt->bind_param("i", $currentId);
                $childStmt->execute();
                $childResult = $childStmt->get_result();
                while ($child = $childResult->fetch_assoc()) {
                    $childId = (int)$child['id'];
                    if (!in_array($childId, $visited, true)) {
                        $queue[] = $childId;
                    }
                }
                $childStmt->close();
            } else {
                $diagnosticError = 'Error preparing child lookup: ' . htmlspecialchars($connection->error);
                break;
            }
        }
        
        if (count($downlineIds) >= $maxNodes) {
            $diagnosticMessage = "Reached safety limit of {$maxNodes} nodes. Results may be truncated.";
        }
    }
    
    // Fetch ranks for all gathered IDs (uses cached ranks in user_ranks)
    if ($rootUser && empty($diagnosticError) && !empty($downlineIds)) {
        $idList = implode(',', array_map('intval', $downlineIds));
        $rankQuery = "
            SELECT 
                u.id,
                u.username,
                COALESCE(mr.rank_name, ur.rank_title, 'No Rank') AS rank_name,
                mr.rank_level
            FROM users u
            LEFT JOIN user_ranks ur ON ur.user_id = u.id
            LEFT JOIN mlm_ranks mr ON mr.id = ur.rank_id
            WHERE u.id IN ($idList)
            ORDER BY mr.rank_level DESC, u.id ASC
        ";
        $rankResult = mysqli_query($connection, $rankQuery);
        if ($rankResult) {
            while ($row = mysqli_fetch_assoc($rankResult)) {
                $rankRows[] = $row;
                $rankName = $row['rank_name'] ?? 'No Rank';
                if (array_key_exists($rankName, $summaryCounts)) {
                    $summaryCounts[$rankName]++;
                }
            }
        } else {
            $diagnosticError = 'Error fetching ranks: ' . htmlspecialchars($connection->error);
        }
    }
    
    // Analyze top ranks in each direct leg (child)
    $legAnalysis = [];
    if ($rootUser && empty($diagnosticError)) {
        // Get direct children
        $directChildrenStmt = $connection->prepare("
            SELECT id, username 
            FROM users 
            WHERE position_id = ? AND status = 'active'
            ORDER BY id ASC
        ");
        $directChildrenStmt->bind_param("i", $rootUser['id']);
        $directChildrenStmt->execute();
        $directChildrenResult = $directChildrenStmt->get_result();
        $directChildren = [];
        while ($child = $directChildrenResult->fetch_assoc()) {
            $directChildren[] = $child;
        }
        $directChildrenStmt->close();
        
        // For each direct child, analyze their downline
        foreach ($directChildren as $legIndex => $directChild) {
            $legNumber = $legIndex + 1;
            $legId = (int)$directChild['id'];
            $legUsername = $directChild['username'];
            
            // Traverse this leg's downline
            $legDownlineIds = [];
            $legVisited = [];
            $legQueue = [$legId];
            
            while (!empty($legQueue) && count($legDownlineIds) < $maxNodes) {
                $currentId = array_shift($legQueue);
                
                if (in_array($currentId, $legVisited, true)) {
                    continue;
                }
                $legVisited[] = $currentId;
                $legDownlineIds[] = (int)$currentId;
                
                // Fetch children
                $childStmt = $connection->prepare("
                    SELECT id 
                    FROM users 
                    WHERE position_id = ? AND status = 'active'
                ");
                if ($childStmt) {
                    $childStmt->bind_param("i", $currentId);
                    $childStmt->execute();
                    $childResult = $childStmt->get_result();
                    while ($child = $childResult->fetch_assoc()) {
                        $childId = (int)$child['id'];
                        if (!in_array($childId, $legVisited, true)) {
                            $legQueue[] = $childId;
                        }
                    }
                    $childStmt->close();
                }
            }
            
            // Get ranks in this leg's downline
            $legRankCounts = [];
            $legTopRank = null;
            $legTopRankLevel = 0;
            
            if (!empty($legDownlineIds)) {
                $legIdList = implode(',', array_map('intval', $legDownlineIds));
                $legRankQuery = "
                    SELECT 
                        u.id,
                        u.username,
                        COALESCE(mr.rank_name, ur.rank_title, 'No Rank') AS rank_name,
                        mr.rank_level
                    FROM users u
                    LEFT JOIN user_ranks ur ON ur.user_id = u.id
                    LEFT JOIN mlm_ranks mr ON mr.id = ur.rank_id
                    WHERE u.id IN ($legIdList)
                    ORDER BY mr.rank_level DESC
                ";
                $legRankResult = mysqli_query($connection, $legRankQuery);
                if ($legRankResult) {
                    while ($legRow = mysqli_fetch_assoc($legRankResult)) {
                        $rankName = $legRow['rank_name'] ?? 'No Rank';
                        $rankLevel = (int)($legRow['rank_level'] ?? 0);
                        
                        // Count ranks
                        if (!isset($legRankCounts[$rankName])) {
                            $legRankCounts[$rankName] = 0;
                        }
                        $legRankCounts[$rankName]++;
                        
                        // Track top rank
                        if ($rankLevel > $legTopRankLevel && $rankName !== 'No Rank' && $rankName !== 'Entry Level') {
                            $legTopRank = $rankName;
                            $legTopRankLevel = $rankLevel;
                        }
                    }
                }
            }
            
            $legAnalysis[] = [
                'leg_number' => $legNumber,
                'leg_id' => $legId,
                'leg_username' => $legUsername,
                'downline_size' => count($legDownlineIds),
                'top_rank' => $legTopRank ?? 'No Rank',
                'top_rank_level' => $legTopRankLevel,
                'rank_counts' => $legRankCounts
            ];
        }
    }
}
?>

<body>
    <!-- Begin page -->
    <div class="wrapper">
        <!-- sidebar --> 
        <?php include 'sidebar.php'; ?>
        
        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->
        <div class="content-page">
            <div class="content">
                <!-- Start Content-->
                <div class="container-fluid">
                    <!-- start page title -->
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box">
                                <h4 class="page-title">Rank Diagnostic</h4>
                                <p class="text-muted mb-0">Inspect a user’s downline ranks using cached rank data.</p>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Messages -->
                    <?php if (!empty($diagnosticMessage)): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="ri-information-line me-1"></i> <?php echo htmlspecialchars($diagnosticMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($diagnosticError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-1"></i> <?php echo htmlspecialchars($diagnosticError); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($fixRankMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="ri-check-line me-1"></i> <?php echo $fixRankMessage; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($fixRankError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-1"></i> <?php echo $fixRankError; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <!-- Form Card -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-search-line"></i> Check Downline Ranks
                                    </h4>
                                    <p class="text-muted">
                                        Enter a user ID or username to scan their entire downline. Results use cached ranks from <code>user_ranks</code>.
                                    </p>
                                    <form method="POST" class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">User ID or Username</label>
                                            <input type="text" name="target_user" class="form-control" placeholder="e.g., 42 or johndoe" value="<?php echo htmlspecialchars($targetUser); ?>" required>
                                        </div>
                                        <div class="col-md-6 d-flex align-items-end">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="ri-search-line me-1"></i> Run Diagnostic
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($rootUser && empty($diagnosticError)): ?>
                    <!-- Summary Cards -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="text-muted">Target User</h6>
                                    <h4 class="mb-0">
                                        <?php echo htmlspecialchars($rootUser['username']); ?> (ID: <?php echo (int)$rootUser['id']; ?>)
                                    </h4>
                                    <div class="mt-2">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="target_user" value="<?php echo htmlspecialchars($targetUser); ?>">
                                            <input type="hidden" name="user_id" value="<?php echo (int)$rootUser['id']; ?>">
                                            <button type="submit" name="fix_rank" class="btn btn-sm btn-warning" onclick="return confirm('This will recalculate and update the rank for <?php echo htmlspecialchars($rootUser['username']); ?>. Continue?');">
                                                <i class="ri-tools-line me-1"></i> Fix Rank
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="text-muted">Downline Size (incl. root)</h6>
                                    <h4 class="mb-0"><?php echo number_format(count($downlineIds)); ?></h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="text-muted">Intl Director+</h6>
                                    <h4 class="mb-0">
                                        <?php 
                                            $intlPlus = $summaryCounts['International Director'] 
                                                + $summaryCounts['Global Ambassador'] 
                                                + $summaryCounts['Royal Crown Diamond'] 
                                                + $summaryCounts['Presidential Ambassador'];
                                            echo number_format($intlPlus);
                                        ?>
                                    </h4>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="text-muted">Global Ambassador+</h6>
                                    <h4 class="mb-0">
                                        <?php 
                                            $gaPlus = $summaryCounts['Global Ambassador'] 
                                                + $summaryCounts['Royal Crown Diamond'] 
                                                + $summaryCounts['Presidential Ambassador'];
                                            echo number_format($gaPlus);
                                        ?>
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Top Ranks by Leg -->
                    <?php if (!empty($legAnalysis)): ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-stack-line"></i> Top Ranks by Direct Leg
                                    </h4>
                                    <p class="text-muted mb-3">
                                        Shows the highest rank found in each of the 4 direct legs (children).
                                    </p>
                                    <div class="row">
                                        <?php foreach ($legAnalysis as $leg): ?>
                                        <div class="col-md-3 mb-3">
                                            <div class="card border-primary">
                                                <div class="card-body">
                                                    <h6 class="text-muted mb-2">Leg <?php echo $leg['leg_number']; ?></h6>
                                                    <h5 class="mb-1">
                                                        <a href="?target_user=<?php echo urlencode($leg['leg_username']); ?>" class="text-decoration-none">
                                                            <?php echo htmlspecialchars($leg['leg_username']); ?>
                                                        </a>
                                                    </h5>
                                                    <p class="text-muted small mb-2">ID: <?php echo $leg['leg_id']; ?></p>
                                                    
                                                    <div class="mb-2">
                                                        <strong class="text-primary">Top Rank:</strong><br>
                                                        <span class="badge bg-primary fs-6">
                                                            <?php echo htmlspecialchars($leg['top_rank']); ?>
                                                            <?php if ($leg['top_rank_level'] > 0): ?>
                                                                <small>(Level <?php echo $leg['top_rank_level']; ?>)</small>
                                                            <?php endif; ?>
                                                        </span>
                                                    </div>
                                                    
                                                    <div class="mb-2">
                                                        <strong class="text-muted">Downline Size:</strong><br>
                                                        <span class="badge bg-secondary"><?php echo number_format($leg['downline_size']); ?> users</span>
                                                    </div>
                                                    
                                                    <?php if (!empty($leg['rank_counts'])): ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted"><strong>Rank Breakdown:</strong></small>
                                                        <ul class="list-unstyled mb-0 small">
                                                            <?php 
                                                            // Sort by rank level (highest first)
                                                            $sortedRanks = $leg['rank_counts'];
                                                            arsort($sortedRanks);
                                                            foreach ($sortedRanks as $rankName => $count): 
                                                                if ($rankName !== 'No Rank' && $rankName !== 'Entry Level'):
                                                            ?>
                                                            <li>
                                                                <span class="badge bg-info"><?php echo htmlspecialchars($rankName); ?>:</span>
                                                                <strong><?php echo $count; ?></strong>
                                                            </li>
                                                            <?php 
                                                                endif;
                                                            endforeach; 
                                                            ?>
                                                        </ul>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Rank Counts -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-bar-chart-box-line"></i> Summary by Rank (cached)
                                    </h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Rank</th>
                                                    <th class="text-end">Count</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($summaryCounts as $rankName => $count): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($rankName); ?></td>
                                                    <td class="text-end"><?php echo number_format($count); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <p class="text-muted mt-2 mb-0">
                                        Uses <code>user_ranks</code> (cached). If counts look off, rerun rank processing to refresh cache.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- High-Rank Table -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-trophy-line"></i> International Director and Above
                                    </h4>
                                    <?php
                                        $highRanks = array_filter($rankRows, function($row) {
                                            return (int)($row['rank_level'] ?? 0) >= 5;
                                        });
                                    ?>
                                    <?php if (empty($highRanks)): ?>
                                        <div class="alert alert-info mb-0">
                                            <i class="ri-information-line me-1"></i> No International Director or higher ranks found in this downline.
                                        </div>
                                    <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0">
                                            <thead>
                                                <tr>
                                                    <th>User ID</th>
                                                    <th>Username</th>
                                                    <th>Rank</th>
                                                    <th>Level</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($highRanks as $row): ?>
                                                <tr>
                                                    <td><?php echo (int)$row['id']; ?></td>
                                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                    <td><strong><?php echo htmlspecialchars($row['rank_name']); ?></strong></td>
                                                    <td><?php echo (int)($row['rank_level'] ?? 0); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div> <!-- container -->

            </div> <!-- content -->
    <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

    <!-- Datatables js -->
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
            <?php include 'footer.php'; ?>
        </div>
        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

</body>
</html>
