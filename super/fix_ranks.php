<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';
require_once __DIR__ . '/../users/config/config.php';
require_once __DIR__ . '/../users/config/mlm_data.php';

$message = '';
$error = '';

// Get all users with Global Ambassador or higher ranks
$db = getDB();
$highRankUsersStmt = $db->query("
    SELECT 
        u.id,
        u.username,
        mr.rank_name,
        mr.rank_level,
        ur.points,
        ur.rank_title
    FROM user_ranks ur
    JOIN mlm_ranks mr ON ur.rank_id = mr.id
    JOIN users u ON ur.user_id = u.id
    WHERE mr.rank_level >= 6 AND u.status = 'active'
    ORDER BY mr.rank_level DESC, u.id ASC
");
$highRankUsers = $highRankUsersStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle recalculate request
if (isset($_POST['recalculate_user'])) {
    $userId = intval($_POST['user_id']);
    
    try {
        $mlmData = new MLMData($db);
        
        // Recalculate rank with new logic and update database
        $newRank = $mlmData->calculateUserRank($userId, [], false, true);
        
        if ($newRank && isset($newRank['rank'])) {
            $message = "User ID $userId recalculated. New rank: " . $newRank['rank'];
        } else {
            $error = "Failed to recalculate rank for user ID $userId";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle recalculate all high ranks
if (isset($_POST['recalculate_all'])) {
    try {
        $mlmData = new MLMData($db);
        $recalculated = 0;
        
        foreach ($highRankUsers as $user) {
            $newRank = $mlmData->calculateUserRank($user['id'], [], false, true);
            if ($newRank && isset($newRank['rank'])) {
                $recalculated++;
            }
        }
        
        $message = "Recalculated $recalculated users with high ranks. Please refresh the page.";
        header("Location: fix_ranks.php");
        exit;
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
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
                                <h4 class="page-title">Fix Rank Issues</h4>
                                <p class="text-muted">Identify and fix users with incorrect high ranks</p>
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

                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        Users with Global Ambassador or Higher Ranks
                                    </h4>
                                    
                                    <?php if (empty($highRankUsers)): ?>
                                        <div class="alert alert-success">
                                            <i class="ri-check-line"></i> No users found with Global Ambassador or higher ranks.
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">
                                            Found <?php echo count($highRankUsers); ?> user(s) with Global Ambassador or higher ranks.
                                            These may need to be recalculated with the new Distributor logic.
                                        </p>
                                        
                                        <form method="POST" class="mb-3">
                                            <button type="submit" name="recalculate_all" class="btn btn-danger" 
                                                    onclick="return confirm('This will recalculate ALL high-rank users. Continue?');">
                                                <i class="ri-refresh-line"></i> Recalculate All High Ranks
                                            </button>
                                        </form>
                                        
                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Username</th>
                                                        <th>Current Rank</th>
                                                        <th>Level</th>
                                                        <th>Points</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($highRankUsers as $user): ?>
                                                    <tr>
                                                        <td><?php echo $user['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                        <td><strong><?php echo htmlspecialchars($user['rank_name']); ?></strong></td>
                                                        <td><?php echo $user['rank_level']; ?></td>
                                                        <td><?php echo number_format($user['points'], 2); ?></td>
                                                        <td>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                                <button type="submit" name="recalculate_user" class="btn btn-sm btn-primary">
                                                                    <i class="ri-refresh-line"></i> Recalculate
                                                                </button>
                                                            </form>
                                                            <a href="rank_diagnostic.php" class="btn btn-sm btn-info" 
                                                               onclick="document.getElementById('target_user_<?php echo $user['id']; ?>').value='<?php echo $user['id']; ?>'; return true;">
                                                                <i class="ri-search-line"></i> Check Downline
                                                            </a>
                                                        </td>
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
                </div>
            </div>
        </div>
    </div>
    <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

    <!-- Datatables js -->
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
    <?php include 'footer.php'; ?>
</body> 
</html>
