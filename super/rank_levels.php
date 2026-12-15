<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';

// Get all ranks with user counts
$ranksQuery = "
    SELECT 
        mr.id,
        mr.rank_name,
        mr.rank_level,
        mr.points_required,
        COUNT(ur.user_id) as user_count
    FROM mlm_ranks mr
    LEFT JOIN user_ranks ur ON mr.id = ur.rank_id
    LEFT JOIN users u ON ur.user_id = u.id AND u.status = 'active'
    GROUP BY mr.id, mr.rank_name, mr.rank_level, mr.points_required
    ORDER BY mr.rank_level ASC
";
$ranksResult = mysqli_query($connection, $ranksQuery);
$ranks = [];
while ($row = mysqli_fetch_assoc($ranksResult)) {
    $ranks[] = $row;
}

// Get selected rank for user list (default to first rank)
$selectedRankId = isset($_GET['rank_id']) ? intval($_GET['rank_id']) : ($ranks[0]['id'] ?? 0);
$selectedRank = null;
$rankUsers = [];

if ($selectedRankId > 0) {
    // Get selected rank info
    foreach ($ranks as $rank) {
        if ($rank['id'] == $selectedRankId) {
            $selectedRank = $rank;
            break;
        }
    }
    
    // Get users with this rank
    if ($selectedRank) {
        $usersQuery = "
            SELECT 
                u.id,
                u.username,
                u.email,
                u.status,
                u.created_at,
                up.first_name,
                up.last_name,
                up.phone,
                ur.points,
                p.total_points as actual_points,
                (SELECT COUNT(*) 
                 FROM users child 
                 WHERE child.position_id = u.id AND child.status = 'active') as children_count,
                (SELECT IFNULL(SUM(child_points.total_points), 0)
                 FROM users child
                 LEFT JOIN points child_points ON child.id = child_points.user_id
                 WHERE child.position_id = u.id AND child.status = 'active') as children_total_points
            FROM user_ranks ur
            JOIN users u ON ur.user_id = u.id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            LEFT JOIN points p ON u.id = p.user_id
            WHERE ur.rank_id = ? AND u.status = 'active'
            ORDER BY ur.points DESC, u.id ASC
        ";
        $usersStmt = mysqli_prepare($connection, $usersQuery);
        mysqli_stmt_bind_param($usersStmt, "i", $selectedRankId);
        mysqli_stmt_execute($usersStmt);
        $usersResult = mysqli_stmt_get_result($usersStmt);
        while ($user = mysqli_fetch_assoc($usersResult)) {
            $rankUsers[] = $user;
        }
        mysqli_stmt_close($usersStmt);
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
                                <h4 class="page-title">Rank Levels & Users</h4>
                                <p class="text-muted">View all ranks and users under each rank level</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Rank Levels Sidebar -->
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Rank Levels</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($ranks as $rank): 
                                            $isActive = $rank['id'] == $selectedRankId;
                                            $badgeClass = $isActive ? 'bg-primary' : 'bg-secondary';
                                        ?>
                                        <a href="?rank_id=<?php echo $rank['id']; ?>" 
                                           class="list-group-item list-group-item-action <?php echo $isActive ? 'active' : ''; ?>">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($rank['rank_name']); ?></h6>
                                                    <small class="text-muted">Level <?php echo $rank['rank_level']; ?></small>
                                                </div>
                                                <span class="badge <?php echo $badgeClass; ?> rounded-pill">
                                                    <?php echo number_format($rank['user_count']); ?>
                                                </span>
                                            </div>
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Users List -->
                        <div class="col-md-9">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">
                                        <?php if ($selectedRank): ?>
                                            Users with Rank: <strong><?php echo htmlspecialchars($selectedRank['rank_name']); ?></strong>
                                            <span class="badge bg-primary"><?php echo number_format(count($rankUsers)); ?> users</span>
                                        <?php else: ?>
                                            Select a rank to view users
                                        <?php endif; ?>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($selectedRank && !empty($rankUsers)): ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Username</th>
                                                        <th>Name</th>
                                                        <th>Email</th>
                                                        <th>Phone</th>
                                                        <th>Rank Points</th>
                                                        <th>Actual Points</th>
                                                        <th>Children</th>
                                                        <th>Children Points</th>
                                                        <th>Joined</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($rankUsers as $user): 
                                                        $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                                                        $childrenCount = (int)($user['children_count'] ?? 0);
                                                        $childrenPoints = (float)($user['children_total_points'] ?? 0);
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $user['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                                        <td><?php echo htmlspecialchars($fullName ?: 'N/A'); ?></td>
                                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                        <td><?php echo htmlspecialchars($user['phone'] ?: 'N/A'); ?></td>
                                                        <td><strong><?php echo number_format($user['points'], 2); ?></strong></td>
                                                        <td><?php echo number_format($user['actual_points'] ?? 0, 2); ?></td>
                                                        <td><span class="badge bg-info"><?php echo $childrenCount; ?></span></td>
                                                        <td><strong><?php echo number_format($childrenPoints, 2); ?></strong></td>
                                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                                        <td>
                                                            <a href="members.php?search=<?php echo urlencode($user['username']); ?>" 
                                                               class="btn btn-sm btn-info" title="View Details">
                                                                <i class="ri-eye-line"></i>
                                                            </a>
                                                            <a href="rank_diagnostic.php?target_user=<?php echo urlencode($user['id']); ?>" 
                                                               class="btn btn-sm btn-primary" title="Check Downline">
                                                                <i class="ri-search-line"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php elseif ($selectedRank && empty($rankUsers)): ?>
                                        <div class="alert alert-info">
                                            <i class="ri-information-line"></i> No users found with rank <strong><?php echo htmlspecialchars($selectedRank['rank_name']); ?></strong>.
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-secondary">
                                            <i class="ri-information-line"></i> Please select a rank from the left sidebar to view users.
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

    <?php include 'footer.php'; ?>
        <!-- Vendor core (includes jQuery) -->
        <script src="assets/js/vendor.min.js"></script>

<!-- Datatables js -->
<script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
<script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
<script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.table').DataTable({
                responsive: true,
                order: [[0, 'asc']],
                pageLength: 25
            });
        });
    </script>
</body>
</html>
