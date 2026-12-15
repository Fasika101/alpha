<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en"> 

<?php
include 'header.php';
require_once 'include/require_auth.php';

// Get all ranks with user counts
$ranksQuery = "
    SELECT 
        mr.id as rank_id,
        mr.rank_name,
        mr.rank_level,
        mr.points_required,
        COUNT(DISTINCT ur.user_id) as user_count
    FROM mlm_ranks mr
    LEFT JOIN user_ranks ur ON mr.id = ur.rank_id
    LEFT JOIN users u ON ur.user_id = u.id AND u.status = 'active'
    GROUP BY mr.id, mr.rank_name, mr.rank_level, mr.points_required
    ORDER BY mr.rank_level ASC
";
$ranksResult = mysqli_query($connection, $ranksQuery);
$allRanks = [];
while ($row = mysqli_fetch_assoc($ranksResult)) {
    $allRanks[] = $row;
}

// Get users for a specific rank if requested
$selectedRankId = isset($_GET['rank_id']) ? intval($_GET['rank_id']) : null;
$rankUsers = [];
$selectedRankName = '';

if ($selectedRankId) {
    $rankUsersQuery = "
        SELECT 
            u.id,
            u.username,
            u.email,
            u.status,
            ur.points,
            ur.rank_title,
            up.first_name,
            up.last_name,
            up.phone
        FROM user_ranks ur
        JOIN users u ON ur.user_id = u.id
        LEFT JOIN user_profiles up ON u.id = up.user_id
        WHERE ur.rank_id = ? AND u.status = 'active'
        ORDER BY ur.points DESC, u.id ASC
    ";
    $stmt = $connection->prepare($rankUsersQuery);
    $stmt->bind_param("i", $selectedRankId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rankUsers[] = $row;
    }
    $stmt->close();
    
    // Get rank name
    $rankNameStmt = $connection->prepare("SELECT rank_name FROM mlm_ranks WHERE id = ?");
    $rankNameStmt->bind_param("i", $selectedRankId);
    $rankNameStmt->execute();
    $rankNameResult = $rankNameStmt->get_result();
    $rankNameRow = $rankNameResult->fetch_assoc();
    $selectedRankName = $rankNameRow['rank_name'] ?? '';
    $rankNameStmt->close();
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
                                <h4 class="page-title">Rank Overview</h4>
                                <p class="text-muted mb-0">View all ranks, levels, and users under each rank</p>
                            </div>
                        </div>
                    </div>

                    <!-- Ranks Summary Cards -->
                    <div class="row">
                        <?php foreach ($allRanks as $rank): ?>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="card <?php echo $selectedRankId == $rank['rank_id'] ? 'border-primary' : ''; ?>" 
                                 style="cursor: pointer; transition: all 0.3s;" 
                                 onclick="window.location.href='?rank_id=<?php echo $rank['rank_id']; ?>'"
                                 onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.2)';"
                                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                <div class="card-body text-center">
                                    <h5 class="card-title mb-2" style="color: #2a2273;">
                                        <?php echo htmlspecialchars($rank['rank_name']); ?>
                                    </h5>
                                    <h2 class="mb-1" style="color: #f0b21f; font-weight: 700;">
                                        <?php echo number_format($rank['user_count']); ?>
                                    </h2>
                                    <p class="text-muted mb-0" style="font-size: 0.85rem;">
                                        Level <?php echo $rank['rank_level']; ?>
                                        <?php if ($rank['points_required'] > 0): ?>
                                            <br>Requires: <?php echo number_format($rank['points_required']); ?> pts
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Users Table for Selected Rank -->
                    <?php if ($selectedRankId && !empty($selectedRankName)): ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">
                                        <i class="ri-group-line"></i> Users with Rank: <?php echo htmlspecialchars($selectedRankName); ?>
                                        <span class="badge bg-primary ms-2"><?php echo count($rankUsers); ?> users</span>
                                    </h4>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($rankUsers)): ?>
                                        <div class="alert alert-info">
                                            <i class="ri-information-line"></i> No users found with this rank.
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-striped table-bordered table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Username</th>
                                                        <th>Name</th>
                                                        <th>Email</th>
                                                        <th>Phone</th>
                                                        <th>Points</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($rankUsers as $user): ?>
                                                    <tr>
                                                        <td><?php echo $user['id']; ?></td>
                                                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                                        <td>
                                                            <?php 
                                                            $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                                                            echo htmlspecialchars($name ?: 'N/A'); 
                                                            ?>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                        <td><?php echo htmlspecialchars($user['phone'] ?: 'N/A'); ?></td>
                                                        <td><strong><?php echo number_format($user['points'], 2); ?></strong></td>
                                                        <td>
                                                            <?php if ($user['status'] == 'active'): ?>
                                                                <span class="badge bg-success">Active</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-secondary"><?php echo ucfirst($user['status']); ?></span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <a href="members.php?search=<?php echo urlencode($user['username']); ?>" 
                                                               class="btn btn-sm btn-info" title="View Member">
                                                                <i class="ri-eye-line"></i>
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
                    <?php else: ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="ri-information-line" style="font-size: 3rem; color: #6c757d; opacity: 0.5;"></i>
                                    <p class="text-muted mt-3">Click on a rank card above to view users with that rank.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <?php include 'footer.php'; ?>
    </div>
    <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

    <!-- Datatables js -->
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
</body>
</html>
