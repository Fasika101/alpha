<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';
require_once '../../users/config/config.php';
require_once '../../users/config/mlm_data.php';

// Find Global Ambassador users
$db = getDB();
$gaStmt = $db->prepare("
    SELECT u.id, u.username, ur.rank_title, ur.points, mr.rank_level
    FROM users u
    JOIN user_ranks ur ON u.id = ur.user_id
    JOIN mlm_ranks mr ON ur.rank_id = mr.id
    WHERE mr.rank_name = 'Global Ambassador' AND u.status = 'active'
");
$gaStmt->execute();
$globalAmbassadors = $gaStmt->fetchAll(PDO::FETCH_ASSOC);

$mlmData = new MLMData($db);
?>

<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="content-page">
            <div class="content">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box">
                                <h4 class="page-title">Global Ambassador Analysis</h4>
                            </div>
                        </div>
                    </div>

                    <?php if (empty($globalAmbassadors)): ?>
                        <div class="alert alert-success">
                            <i class="ri-check-line"></i> No Global Ambassador users found in the system.
                        </div>
                    <?php else: ?>
                        <?php foreach ($globalAmbassadors as $ga): ?>
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h5>Global Ambassador: <?php echo htmlspecialchars($ga['username']); ?> (ID: <?php echo $ga['id']; ?>)</h5>
                                </div>
                                <div class="card-body">
                                    <h6>Current Database Rank:</h6>
                                    <p><strong><?php echo htmlspecialchars($ga['rank_title']); ?></strong> (Level <?php echo $ga['rank_level']; ?>)</p>
                                    
                                    <h6>Recalculated Rank:</h6>
                                    <?php
                                    $recalculated = $mlmData->calculateUserRank($ga['id']);
                                    ?>
                                    <p><strong><?php echo htmlspecialchars($recalculated['rank']); ?></strong> (Level <?php echo $recalculated['level']; ?>)</p>
                                    
                                    <?php if ($recalculated['rank'] !== 'Global Ambassador'): ?>
                                        <div class="alert alert-warning">
                                            <i class="ri-alert-line"></i> <strong>Mismatch!</strong> Database shows Global Ambassador, but recalculation shows <?php echo htmlspecialchars($recalculated['rank']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h6>User's Points:</h6>
                                    <p><?php echo number_format($ga['points'], 2); ?> points</p>
                                    
                                    <h6>Direct Children:</h6>
                                    <?php
                                    $childrenStmt = $db->prepare("
                                        SELECT u.id, u.username, IFNULL(p.total_points, 0) AS total_points
                                        FROM users u
                                        LEFT JOIN points p ON u.id = p.user_id
                                        WHERE u.position_id = ? AND u.status = 'active'
                                    ");
                                    $childrenStmt->execute([$ga['id']]);
                                    $children = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    $childrenPointsSum = 0;
                                    foreach ($children as $child) {
                                        $childrenPointsSum += (float)($child['total_points'] ?? 0);
                                    }
                                    $totalCombinedPoints = (float)$ga['points'] + $childrenPointsSum;
                                    ?>
                                    <p>Total Children: <?php echo count($children); ?></p>
                                    <p>Parent Points: <?php echo number_format($ga['points'], 2); ?></p>
                                    <p>Children Points Sum: <?php echo number_format($childrenPointsSum, 2); ?></p>
                                    <p><strong>Total Combined Points: <?php echo number_format($totalCombinedPoints, 2); ?></strong></p>
                                    
                                    <?php if (count($children) != 4): ?>
                                        <div class="alert alert-danger">
                                            <i class="ri-error-warning-line"></i> User has <?php echo count($children); ?> direct children, but needs exactly 4 for Distributor rank!
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $qualifiedLegs = array_filter($children, function($child) {
                                        return (float)($child['total_points'] ?? 0) >= 200;
                                    });
                                    ?>
                                    <p>Children with >= 200 points: <?php echo count($qualifiedLegs); ?> / <?php echo count($children); ?></p>
                                    
                                    <?php if (count($qualifiedLegs) != 4): ?>
                                        <div class="alert alert-danger">
                                            <i class="ri-error-warning-line"></i> Only <?php echo count($qualifiedLegs); ?> children have >= 200 points. Need exactly 4!
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h6>International Directors in Downline:</h6>
                                    <?php
                                    $intlDirCount = $mlmData->countUsersWithRankInDownline($ga['id'], 'International Director', []);
                                    ?>
                                    <p>Found: <?php echo $intlDirCount; ?> International Directors (need 4 for Global Ambassador)</p>
                                    
                                    <?php if ($intlDirCount < 4): ?>
                                        <div class="alert alert-danger">
                                            <i class="ri-error-warning-line"></i> User only has <?php echo $intlDirCount; ?> International Directors in downline. Needs 4 for Global Ambassador!
                                        </div>
                                    <?php endif; ?>
                                    
                                    <h6>International Directors List:</h6>
                                    <?php
                                    // Get all users in downline with International Director rank
                                    $intlDirStmt = $db->prepare("
                                        SELECT u.id, u.username, ur.rank_title
                                        FROM users u
                                        JOIN user_ranks ur ON u.id = ur.user_id
                                        JOIN mlm_ranks mr ON ur.rank_id = mr.id
                                        WHERE mr.rank_name = 'International Director'
                                        AND u.id IN (
                                            SELECT id FROM (
                                                SELECT id FROM users WHERE position_id = ?
                                                UNION
                                                SELECT id FROM users WHERE position_id IN (SELECT id FROM users WHERE position_id = ?)
                                                UNION
                                                SELECT id FROM users WHERE position_id IN (SELECT id FROM users WHERE position_id IN (SELECT id FROM users WHERE position_id = ?))
                                            ) AS downline
                                        )
                                    ");
                                    $intlDirStmt->execute([$ga['id'], $ga['id'], $ga['id']]);
                                    $intlDirs = $intlDirStmt->fetchAll(PDO::FETCH_ASSOC);
                                    ?>
                                    
                                    <?php if (empty($intlDirs)): ?>
                                        <p class="text-muted">No International Directors found in downline.</p>
                                    <?php else: ?>
                                        <ul>
                                            <?php foreach ($intlDirs as $intlDir): ?>
                                                <li>
                                                    <?php echo htmlspecialchars($intlDir['username']); ?> (ID: <?php echo $intlDir['id']; ?>)
                                                    - Rank: <?php echo htmlspecialchars($intlDir['rank_title']); ?>
                                                    <?php
                                                    // Recalculate this user's rank
                                                    $recalcIntl = $mlmData->calculateUserRank($intlDir['id']);
                                                    if ($recalcIntl['rank'] !== 'International Director') {
                                                        echo " <span class='badge bg-warning'>Recalc: " . htmlspecialchars($recalcIntl['rank']) . "</span>";
                                                    }
                                                    ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3">
                                        <form method="POST" action="api/process_ranks.php" style="display: inline;">
                                            <input type="hidden" name="mode" value="specific">
                                            <input type="hidden" name="user_id" value="<?php echo $ga['id']; ?>">
                                            <button type="submit" class="btn btn-primary">Recalculate This User's Rank</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
