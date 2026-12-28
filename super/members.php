<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en"> 

<?php
include 'header.php';
require_once 'include/require_auth.php';

    // Package filter
    $filter_package = isset($_GET['package']) ? trim($_GET['package']) : 'all';

    // Fetch active packages for filter header
    $packagesResult = mysqli_query($connection, "SELECT name FROM packages WHERE status = 'active' ORDER BY id ASC");
    $packageNames = [];
    if ($packagesResult && mysqli_num_rows($packagesResult) > 0) {
        while ($pkg = mysqli_fetch_assoc($packagesResult)) {
            $packageNames[] = $pkg['name'];
        }
    }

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
            $role = $role === 'user' ? 'member' : $role; // the column has no 'user' value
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
            $role = $role === 'user' ? 'member' : $role; // the column has no 'user' value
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
                                <h4 class="page-title">MLM Members Management</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Package Filter Tabs -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <ul class="nav nav-pills nav-justified">
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($filter_package === 'all') ? 'active' : ''; ?>" href="?package=all">
                                        All Packages
                                    </a>
                                </li>
                                <?php foreach ($packageNames as $pkgName): ?>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo ($filter_package === $pkgName) ? 'active' : ''; ?>" href="?package=<?php echo urlencode($pkgName); ?>">
                                        <?php echo htmlspecialchars($pkgName); ?>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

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
                                    <h4 class="header-title">All Registered Members</h4>
                                </div>
                                <div class="card-body">
                                    
                                    <div style="overflow-x: auto; width: 100%;">
                                        <?php
                                        $membersQuery = ['package' => $filter_package];
                                        include 'include/members_table.php';
                                        ?>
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

    <!-- App js -->
    <script src="assets/js/app.min.js"></script>

<?php include 'footer.php'; ?>



</body>
</html>

