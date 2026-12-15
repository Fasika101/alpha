<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';
?>

<body>
    <!-- Begin page -->
    <div class="wrapper">

        <!-- sidebar --> 
        <?php
        include 'sidebar.php';
        ?>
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
                                <h4 class="page-title">Blog Management</h4>
                                <div class="page-title-right">
                                    <a href="blog-add.php" class="btn btn-primary">
                                        <i class="ri-add-line me-1"></i> Add New Post
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Blog Posts Table -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">Blog Posts</h4>
                                </div>
                                <div class="card-body">
                                    <?php
                                    // Handle delete action
                                    if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
                                        $post_id = intval($_GET['id']);
                                        $delete_query = "DELETE FROM blog_post WHERE id = ?";
                                        $stmt = mysqli_prepare($connection, $delete_query);
                                        mysqli_stmt_bind_param($stmt, "i", $post_id);
                                        
                                        if (mysqli_stmt_execute($stmt)) {
                                            echo '<div class="alert alert-success">Blog post deleted successfully!</div>';
                                        } else {
                                            echo '<div class="alert alert-danger">Error deleting blog post: ' . mysqli_error($connection) . '</div>';
                                        }
                                        mysqli_stmt_close($stmt);
                                    }
                                    
                                    // Fetch all blog posts from mlm_system database
                                    $query = "SELECT id, title, slug, category, author_name, status, views, created_at, updated_at 
                                             FROM blog_post 
                                             ORDER BY created_at DESC";
                                    $result = mysqli_query($connection, $query);
                                    ?>

                                    <div style="overflow-x: auto; width: 100%;">
                                        <table id="blog-datatable" class="table table-striped table-bordered nowrap w-100">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Title</th>
                                                    <th>Category</th>
                                                    <th>Author</th>
                                                    <th>Views</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                    <th>Updated</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                if (mysqli_num_rows($result) > 0) {
                                                    while ($row = mysqli_fetch_assoc($result)) {
                                                        $status_badge = $row['status'] == 'published' ? 'success' : ($row['status'] == 'draft' ? 'warning' : 'secondary');
                                                        $status_text = ucfirst($row['status']);
                                                        $views = isset($row['views']) ? number_format($row['views']) : '0';
                                                        $category = htmlspecialchars($row['category'] ?? 'Uncategorized');
                                                        $author = htmlspecialchars($row['author_name'] ?? 'Admin');
                                                        $created_date = $row['created_at'] ? date('M j, Y', strtotime($row['created_at'])) : 'N/A';
                                                        $updated_date = $row['updated_at'] ? date('M j, Y', strtotime($row['updated_at'])) : 'N/A';
                                                        
                                                        echo '<tr>';
                                                        echo '<td>' . $row['id'] . '</td>';
                                                        echo '<td>' . htmlspecialchars($row['title']) . '</td>';
                                                        echo '<td><span class="badge bg-info">' . $category . '</span></td>';
                                                        echo '<td>' . $author . '</td>';
                                                        echo '<td>' . $views . '</td>';
                                                        echo '<td><span class="badge bg-' . $status_badge . '">' . $status_text . '</span></td>';
                                                        echo '<td>' . $created_date . '</td>';
                                                        echo '<td>' . $updated_date . '</td>';
                                                        echo '<td>';
                                                        echo '<a href="blog-edit.php?id=' . $row['id'] . '" class="bi bi-pencil-square me-3 fs-20" style="color: #0d6efd;" title="Edit Blog Post"></a>';
                                                        echo '<a href="?action=delete&id=' . $row['id'] . '" class="bi bi-trash-fill me-3 fs-20" style="color: red;" title="Delete Blog Post" onclick="return confirm(\'Are you sure you want to delete this blog post?\')"></a>';
                                                        echo '</td>';
                                                        echo '</tr>';
                                                    }
                                                } else {
                                                    echo '<tr><td colspan="9" class="text-center">No blog posts found.</td></tr>';
                                                }
                                                ?>
                                            </tbody>
                                        </table>
                                    </div> <!-- end horizontal scroll wrapper -->
                                </div> <!-- end card body-->
                            </div> <!-- end card -->
                        </div><!-- end col-->
                    </div> <!-- end row-->
                    <!-- end row -->

                </div>
                <!-- container -->

            </div>
            <!-- content -->

            <!-- Footer Start -->
            <?php
            include 'footer.php';
            ?>
            <!-- end Footer -->

        </div>

        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

    <script src="assets/js/vendor.min.js"></script>

    <!-- Datatables js -->
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>

    <!-- Datatable Demo App js -->
    <script src="assets/js/pages/datatable.init.js"></script>

    <!-- App js -->
    <script src="assets/js/app.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#blog-datatable').DataTable({
                responsive: false,
                scrollX: true,
                autoWidth: false,
                order: [[0, 'desc']], // Sort by ID descending
                columnDefs: [
                    { 
                        width: "50px", 
                        targets: 0,
                        className: "text-center"
                    }, // ID column
                    { width: "250px", targets: 1 }, // Title column
                    { width: "120px", targets: 2 }, // Category column
                    { width: "120px", targets: 3 }, // Author column
                    { width: "80px", targets: 4, className: "text-center" }, // Views column
                    { width: "100px", targets: 5 }, // Status column
                    { width: "120px", targets: 6 }, // Created column
                    { width: "120px", targets: 7 }, // Updated column
                    { width: "100px", targets: 8 }  // Actions column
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

</body>

</html>
