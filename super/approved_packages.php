<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';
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
                                <h4 class="page-title">Approved Package Purchases</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Info Alert -->
                    <div class="alert alert-info">
                        <i class="ri-information-line"></i> This page shows all accounts where their alpha key has been activated or their package purchase is completed.
                    </div>

                    <!-- Activated/Completed Purchases Table -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Activated/Completed Package Purchases</h4>
                                </div>
                                <div class="card-body">
                                    
                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="approved-table" class="table table-striped table-bordered nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Member</th>
                                                    <th>Package</th>
                                                    <th>Price</th>
                                                    <th>Points</th>
                                                    <th>Payment Screenshot</th>
                                                    <th>Status</th>
                                                    <th>Activation Key</th>
                                                    <th>Admin Notes</th>
                                                    <th>Submitted</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $query = "
                                                    SELECT 
                                                        pp.*,
                                                        u.username,
                                                        u.email,
                                                        up.first_name,
                                                        up.last_name
                                                    FROM package_purchases pp
                                                    LEFT JOIN users u ON pp.user_id = u.id
                                                    LEFT JOIN user_profiles up ON u.id = up.user_id
                                                    WHERE (pp.verified_at IS NOT NULL OR pp.status = 'completed')
                                                    ORDER BY pp.created_at DESC
                                                ";
                                                $result = mysqli_query($connection, $query);
                                                
                                                while ($row = mysqli_fetch_assoc($result)) {
                                                    $firstName = $row['first_name'] ?? '';
                                                    $lastName = $row['last_name'] ?? '';
                                                    $username = $row['username'] ?? 'N/A';
                                                    $memberName = trim($firstName . ' ' . $lastName);
                                                    $memberName = $memberName ?: $username;
                                                    
                                                    $statusBadge = '';
                                                    if ($row['verified_at']) {
                                                        $statusBadge = '<span class="badge bg-success">Activated</span>';
                                                    } elseif ($row['status'] == 'completed') {
                                                        $statusBadge = '<span class="badge bg-success">Completed</span>';
                                                    } else {
                                                        $statusBadge = '<span class="badge bg-info">' . ucfirst($row['status']) . '</span>';
                                                    }
                                                ?>
                                                <tr>
                                                    <td><?php echo $row['id']; ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($memberName); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php
                                                            $packageName = htmlspecialchars($row['package_name'] ?? 'N/A');
                                                            $pkgStmt = mysqli_prepare($connection, "SELECT name, commission_rate FROM packages WHERE name = ? LIMIT 1");
                                                            mysqli_stmt_bind_param($pkgStmt, 's', $row['package_name']);
                                                            mysqli_stmt_execute($pkgStmt);
                                                            $pkgResult = mysqli_stmt_get_result($pkgStmt);
                                                            $pkgDetails = $pkgResult ? mysqli_fetch_assoc($pkgResult) : null;
                                                            mysqli_stmt_close($pkgStmt);
                                                        ?>
                                                        <strong><?php echo $packageName; ?></strong>
                                                        <?php if ($pkgDetails): ?>
                                                            <br><small class="text-muted">Commission Rate: <?php echo number_format($pkgDetails['commission_rate'], 2); ?>%</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>$<?php echo number_format($row['price'] ?? 0, 2); ?></td>
                                                    <td><?php echo number_format($row['points'] ?? 0); ?></td>
                                                    <td>
                                                        <?php if (!empty($row['payment_screenshot'])): ?>
                                                            <span class="badge bg-success">Available</span>
                                                        <?php else: ?>
                                                            <span class="text-muted">No image</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo $statusBadge; ?></td>
                                                    <td>
                                                        <?php if (!empty($row['activation_key'])): ?>
                                                            <?php if (!empty($row['verified_at'])): ?>
                                                                <code style="font-size: 0.85rem; opacity: 0.6; text-decoration: line-through;"><?php echo htmlspecialchars($row['activation_key']); ?></code>
                                                                <span class="badge bg-success">Used</span>
                                                            <?php else: ?>
                                                                <code style="font-size: 0.85rem;"><?php echo htmlspecialchars($row['activation_key']); ?></code>
                                                                <span class="badge bg-warning">Pending</span>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not generated</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($row['admin_notes'])): ?>
                                                            <small><?php echo htmlspecialchars(substr($row['admin_notes'], 0, 50)); ?><?php echo strlen($row['admin_notes']) > 50 ? '...' : ''; ?></small>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                                    <td>
                                                        <a href="view_purchase.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info">
                                                            <i class="ri-eye-line"></i> View
                                                        </a>
                                                    </td>
                                                </tr>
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

    <!-- Initialize Datatable (match package_purchases.php) -->
    <script>
        $(document).ready(function() {
            $('#approved-table').DataTable({
                responsive: false,
                scrollX: true,
                autoWidth: false,
                order: [[0, 'desc']],
                columnDefs: [
                    { width: "60px", targets: 0, className: "text-center" },
                    { width: "220px", targets: 1 },
                    { width: "180px", targets: 2 },
                    { width: "110px", targets: 3, className: "text-end" },
                    { width: "90px", targets: 4, className: "text-center" },
                    { width: "150px", targets: 5 },
                    { width: "110px", targets: 6 },
                    { width: "170px", targets: 7 },
                    { width: "200px", targets: 8 },
                    { width: "150px", targets: 9 },
                    { width: "120px", targets: 10 }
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

