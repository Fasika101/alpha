<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en"> 

<?php
include 'header.php';
require_once 'include/require_auth.php';

    // Handle user status update
    if (isset($_POST['update_status'])) {
        $user_id = intval($_POST['user_id']);
        $status = trim($_POST['status']);
        
        if ($user_id > 0 && in_array($status, ['active', 'inactive', 'suspended'])) {
            $stmt = $connection->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $user_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "User status updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating user status: " . mysqli_error($connection);
            }
            $stmt->close();
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }

    // Handle user role update
    if (isset($_POST['update_role'])) {
        $user_id = intval($_POST['user_id']);
        $role = trim($_POST['role']);
        
        if ($user_id > 0 && in_array($role, ['admin', 'user'])) {
            $stmt = $connection->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param("si", $role, $user_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "User role updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating user role: " . mysqli_error($connection);
            }
            $stmt->close();
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }
    
    // Handle update both status and role
    if (isset($_POST['update_both'])) {
        $user_id = intval($_POST['user_id']);
        $status = trim($_POST['status']);
        $role = trim($_POST['role']);
        
        if ($user_id > 0 && in_array($status, ['active', 'inactive', 'suspended']) && in_array($role, ['admin', 'user'])) {
            $stmt = $connection->prepare("UPDATE users SET status = ?, role = ? WHERE id = ?");
            $stmt->bind_param("ssi", $status, $role, $user_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "User status and role updated successfully!";
            } else {
                $_SESSION['error'] = "Error updating user: " . mysqli_error($connection);
            }
            $stmt->close();
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        }
    }
    
    // Handle user deletion - only if user has no package purchases
    if (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['user_id']);
        
        if ($user_id > 0) {
            // Check if user has any package purchases
            $packageCheck = mysqli_query($connection, "
                SELECT COUNT(*) as package_count 
                FROM package_purchases 
                WHERE user_id = {$user_id}
            ");
            $packageData = mysqli_fetch_assoc($packageCheck);
            $hasPackages = $packageData['package_count'] > 0;
            
            if ($hasPackages) {
                $_SESSION['error'] = "Cannot delete user: User has package purchase(s).";
            } else {
                // Delete user and related data (cascade should handle most, but we'll be explicit)
                mysqli_query($connection, "DELETE FROM user_profiles WHERE user_id = {$user_id}");
                mysqli_query($connection, "DELETE FROM user_ranks WHERE user_id = {$user_id}");
                mysqli_query($connection, "DELETE FROM points WHERE user_id = {$user_id}");
                mysqli_query($connection, "DELETE FROM wallets WHERE user_id = {$user_id}");
                mysqli_query($connection, "DELETE FROM c_wallet WHERE user_id = {$user_id}");
                mysqli_query($connection, "DELETE FROM commissions WHERE user_id = {$user_id}");
                mysqli_query($connection, "DELETE FROM wallet_transactions WHERE wallet_id IN (SELECT id FROM wallets WHERE user_id = {$user_id})");
                
                // Finally delete the user
                $deleteStmt = $connection->prepare("DELETE FROM users WHERE id = ?");
                $deleteStmt->bind_param("i", $user_id);
                if ($deleteStmt->execute()) {
                    $_SESSION['success'] = "User deleted successfully!";
                } else {
                    $_SESSION['error'] = "Error deleting user: " . mysqli_error($connection);
                }
                $deleteStmt->close();
            }
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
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
                                <h4 class="page-title">New Members (Zero Points)</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Display Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Members Table -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">New Members with Zero Points</h4>
                                </div>
                                <div class="card-body">
                                    
                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="members-table" class="table table-striped table-bordered nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Username</th>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Phone</th>
                                                    <th>Country</th>
                                                    <th>Package</th>
                                                    <th>Points</th>
                                                    <th>Status</th>
                                                    <th>Role</th>
                                                    <th>Joined</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Build members query for users with zero points
                                                $query = "
                                                    SELECT 
                                                        u.id, 
                                                        u.username, 
                                                        u.email, 
                                                        u.status, 
                                                        u.role,
                                                        u.created_at,
                                                        up.first_name,
                                                        up.middle_name,
                                                        up.last_name,
                                                        up.phone,
                                                        IFNULL(p.total_points, 0) AS total_points,
                                                        ur.rank_title,
                                                        c.name as country_name,
                                                        (
                                                            SELECT pp2.package_name
                                                            FROM package_purchases pp2
                                                            WHERE pp2.user_id = u.id
                                                              AND pp2.status = 'completed'
                                                              AND pp2.verified_at IS NOT NULL
                                                            ORDER BY pp2.verified_at DESC, pp2.id DESC
                                                            LIMIT 1
                                                        ) AS latest_package
                                                    FROM users u
                                                    LEFT JOIN user_profiles up ON u.id = up.user_id
                                                    LEFT JOIN user_ranks ur ON u.id = ur.user_id
                                                    LEFT JOIN points p ON u.id = p.user_id
                                                    LEFT JOIN countries c ON up.country_id = c.id
                                                    WHERE IFNULL(p.total_points, 0) = 0
                                                    ORDER BY u.created_at DESC
                                                ";
                                                
                                                $result = mysqli_query($connection, $query);
                                                
                                                while ($row = mysqli_fetch_assoc($result)) {
                                                    $fullName = $row['first_name'];
                                                    if (!empty($row['middle_name'])) {
                                                        $fullName .= ' ' . $row['middle_name'];
                                                    }
                                                    $fullName .= ' ' . $row['last_name'];
                                                    $fullName = trim($fullName);
                                                    
                                                    // Check if package is completed
                                                    $packageCheck = mysqli_query($connection, "
                                                        SELECT COUNT(*) as has_completed 
                                                        FROM package_purchases 
                                                        WHERE user_id = {$row['id']} AND status = 'completed' AND verified_at IS NOT NULL
                                                    ");
                                                    $packageData = mysqli_fetch_assoc($packageCheck);
                                                    $hasCompletedPackage = $packageData['has_completed'] > 0;
                                                    
                                                    // Check if user has ANY package purchases (for delete button)
                                                    $anyPackageCheck = mysqli_query($connection, "
                                                        SELECT COUNT(*) as package_count 
                                                        FROM package_purchases 
                                                        WHERE user_id = {$row['id']}
                                                    ");
                                                    $anyPackageData = mysqli_fetch_assoc($anyPackageCheck);
                                                    $hasAnyPackages = $anyPackageData['package_count'] > 0;
                                                    
                                                    $displayRank = $hasCompletedPackage ? ($row['rank_title'] ?: 'Bronze') : 'Bronze';
                                                    $displayPoints = (float)($row['total_points'] ?? 0);
                                                    $displayPackage = $row['latest_package'] ?: 'None';
                                                    
                                                    $statusBadge = '';
                                                    switch($row['status']) {
                                                        case 'active':
                                                            $statusBadge = '<span class="badge bg-success">Active</span>';
                                                            break;
                                                        case 'inactive':
                                                            $statusBadge = '<span class="badge bg-secondary">Inactive</span>';
                                                            break;
                                                        case 'suspended':
                                                            $statusBadge = '<span class="badge bg-danger">Suspended</span>';
                                                            break;
                                                    }
                                                    
                                                    $roleBadge = $row['role'] == 'admin' 
                                                        ? '<span class="badge bg-primary">Admin</span>' 
                                                        : '<span class="badge bg-info">User</span>';
                                                ?>
                                                <tr>
                                                    <td><?php echo $row['id']; ?></td>
                                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                                    <td><?php echo htmlspecialchars($fullName ?: 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['phone'] ?: 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($row['country_name'] ?: 'N/A'); ?></td>
                                                    <td><?php echo htmlspecialchars($displayPackage); ?></td>
                                                    <td><?php echo number_format($displayPoints); ?></td>
                                                    <td><?php echo $statusBadge; ?></td>
                                                    <td><?php echo $roleBadge; ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#statusModal<?php echo $row['id']; ?>">
                                                                <i class="ri-settings-3-line"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#viewModal<?php echo $row['id']; ?>">
                                                                <i class="ri-eye-line"></i>
                                                            </button>
                                                            <?php if (!$hasAnyPackages): ?>
                                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $row['id']; ?>">
                                                                <i class="ri-delete-bin-line"></i>
                                                            </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                
                                                <!-- Status Update Modal -->
                                                <div class="modal fade" id="statusModal<?php echo $row['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Update Status & Role - <?php echo htmlspecialchars($row['username']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Status</label>
                                                                        <select name="status" class="form-select" required>
                                                                            <option value="active" <?php echo $row['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                                            <option value="inactive" <?php echo $row['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                                            <option value="suspended" <?php echo $row['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Role</label>
                                                                        <select name="role" class="form-select" required>
                                                                            <option value="user" <?php echo $row['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                                                            <option value="admin" <?php echo $row['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                                        </select>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" name="update_both" class="btn btn-primary">Update Both</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- View Details Modal -->
                                                <div class="modal fade" id="viewModal<?php echo $row['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog modal-lg">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Member Details - <?php echo htmlspecialchars($row['username']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <?php
                                                                // Get full user details
                                                                $detailQuery = "
                                                                    SELECT 
                                                                        u.*,
                                                                        up.*,
                                                                        ur.*,
                                                                        IFNULL(p.total_points, 0) AS total_points,
                                                                        c.name as country_name,
                                                                        b.name as branch_name,
                                                                        r.name as region_name,
                                                                        z.name as zone_name,
                                                                        w.balance,
                                                                        w.total_earned
                                                                    FROM users u
                                                                    LEFT JOIN user_profiles up ON u.id = up.user_id
                                                                    LEFT JOIN user_ranks ur ON u.id = ur.user_id
                                                                    LEFT JOIN points p ON u.id = p.user_id
                                                                    LEFT JOIN countries c ON up.country_id = c.id
                                                                    LEFT JOIN branches b ON up.branch_id = b.id
                                                                    LEFT JOIN regions r ON up.region_id = r.id
                                                                    LEFT JOIN zones z ON up.zone_id = z.id
                                                                    LEFT JOIN wallets w ON u.id = w.user_id
                                                                    WHERE u.id = {$row['id']}
                                                                ";
                                                                $detailResult = mysqli_query($connection, $detailQuery);
                                                                $details = mysqli_fetch_assoc($detailResult);
                                                                
                                                                // Get referral info
                                                                $referralQuery = mysqli_query($connection, "
                                                                    SELECT u2.username, u2.email 
                                                                    FROM users u
                                                                    LEFT JOIN users u2 ON u.referral_id = u2.id
                                                                    WHERE u.id = {$row['id']}
                                                                ");
                                                                $referralInfo = mysqli_fetch_assoc($referralQuery);
                                                                
                                                                // Get position info
                                                                $positionQuery = mysqli_query($connection, "
                                                                    SELECT u2.username, u2.email 
                                                                    FROM users u
                                                                    LEFT JOIN users u2 ON u.position_id = u2.id
                                                                    WHERE u.id = {$row['id']}
                                                                ");
                                                                $positionInfo = mysqli_fetch_assoc($positionQuery);
                                                                ?>
                                                                <div class="row">
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Username:</strong> <?php echo htmlspecialchars($row['username']); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Full Name:</strong> <?php echo htmlspecialchars($fullName ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Phone:</strong> <?php echo htmlspecialchars($details['phone'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Country:</strong> <?php echo htmlspecialchars($details['country_name'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Branch:</strong> <?php echo htmlspecialchars($details['branch_name'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Region:</strong> <?php echo htmlspecialchars($details['region_name'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Zone:</strong> <?php echo htmlspecialchars($details['zone_name'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Bank Account:</strong> <?php echo htmlspecialchars($details['bank_account'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Bank Name:</strong> <?php echo htmlspecialchars($details['bank_name'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Account Holder:</strong> <?php echo htmlspecialchars($details['account_holder_name'] ?: 'N/A'); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Referral ID:</strong> <?php echo $referralInfo ? htmlspecialchars($referralInfo['username'] . ' (' . $referralInfo['email'] . ')') : 'N/A'; ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Position ID:</strong> <?php echo $positionInfo ? htmlspecialchars($positionInfo['username'] . ' (' . $positionInfo['email'] . ')') : 'N/A'; ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Rank:</strong> <?php echo htmlspecialchars($displayRank); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Points (GPV):</strong> <?php echo number_format((float)($details['total_points'] ?? 0), 2); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Wallet Balance:</strong> $<?php echo number_format($details['balance'] ?: 0, 2); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Total Earned:</strong> $<?php echo number_format($details['total_earned'] ?: 0, 2); ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Status:</strong> <?php echo $statusBadge; ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Role:</strong> <?php echo $roleBadge; ?>
                                                                    </div>
                                                                    <div class="col-md-6 mb-3">
                                                                        <strong>Member Since:</strong> <?php echo date('F d, Y H:i', strtotime($row['created_at'])); ?>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Delete Confirmation Modal -->
                                                <?php if (!$hasAnyPackages): ?>
                                                <div class="modal fade" id="deleteModal<?php echo $row['id']; ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Delete User - <?php echo htmlspecialchars($row['username']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                                                    <div class="alert alert-warning">
                                                                        <i class="ri-alert-line"></i> <strong>Warning:</strong> This action cannot be undone!
                                                                    </div>
                                                                    <p>Are you sure you want to delete user <strong><?php echo htmlspecialchars($row['username']); ?></strong>?</p>
                                                                    <p class="text-muted">This will permanently delete:</p>
                                                                    <ul class="text-muted">
                                                                        <li>User account</li>
                                                                        <li>User profile</li>
                                                                        <li>All associated data (points, wallets, commissions, etc.)</li>
                                                                    </ul>
                                                                    <p class="text-success"><i class="ri-check-line"></i> This user has no package purchases, so deletion is allowed.</p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" name="delete_user" class="btn btn-danger">Delete User</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                <?php
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> <!-- container -->
            </div> <!-- content -->
        </div> <!-- content-page -->
    </div> <!-- wrapper -->

    <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

    <!-- Datatables js -->
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>

    <!-- Initialize Datatable -->
    <script>
        $(document).ready(function() {
            $('#members-table').DataTable({
                responsive: false,
                scrollX: true,
                autoWidth: false,
                order: [[0, 'desc']],
                columnDefs: [
                    { width: "60px", targets: 0, className: "text-center" },   // ID
                    { width: "150px", targets: 1 },                            // Username
                    { width: "200px", targets: 2 },                            // Name
                    { width: "220px", targets: 3 },                            // Email
                    { width: "140px", targets: 4 },                            // Phone
                    { width: "140px", targets: 5 },                            // Country
                    { width: "160px", targets: 6 },                            // Package
                    { width: "100px", targets: 7, className: "text-center" }, // Points
                    { width: "110px", targets: 8 },                            // Status
                    { width: "100px", targets: 9 },                            // Role
                    { width: "140px", targets: 10 },                           // Joined
                    { width: "120px", targets: 11 }                            // Actions
                ],
                language: {
                    paginate: {
                        previous: "<i class='ri-arrow-left-s-line'></i>",
                        next: "<i class='ri-arrow-right-s-line'></i>"
                    }
                },
                drawCallback: function () {
                    $(".dataTables_paginate > .pagination").addClass("pagination-rounded")
                }
            });
        });
    </script>

    <!-- App js -->
    <script src="assets/js/app.min.js"></script>

<?php include 'footer.php'; ?>



</body>
</html>




