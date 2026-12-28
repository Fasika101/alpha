<?php
require_once 'include/require_auth.php';
require_once __DIR__ . '/../includes/contact_messages.php';
$connection->query(CONTACT_TABLE_SQL);

    $id = intval($_GET['id'] ?? 0);
    
    // Handle status updates
    if (isset($_POST['action']) && $_POST['action'] == 'mark_replied') {
        $update_stmt = $connection->prepare('UPDATE contact_table SET status = ? WHERE id = ?');
        $status = 'replied';
        $update_stmt->bind_param('si', $status, $id);
        if ($update_stmt->execute()) {
            header('Location: view-contact.php?id=' . $id);
            exit;
        }
    }
    
    // Auto-mark as read if status is new
    $check_stmt = $connection->prepare('SELECT status FROM contact_table WHERE id = ?');
    $check_stmt->bind_param('i', $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $check_row = $check_result->fetch_assoc();
    if ($check_row && $check_row['status'] == 'new') {
        $read_stmt = $connection->prepare('UPDATE contact_table SET status = ? WHERE id = ?');
        $read_status = 'read';
        $read_stmt->bind_param('si', $read_status, $id);
        $read_stmt->execute();
    }
    
    $stmt = $connection->prepare('SELECT * FROM contact_table WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    if (!$row) {
        // Deleted or wrong link
        header('Location: contact.php');
        exit;
    }

include 'header.php';
?>

<body>
    <!-- Begin page -->
    <div class="wrapper">
        
        <!-- ========== Left Sidebar Start ========== -->
        <?php include('sidebar.php'); ?>
        <!-- ========== Left Sidebar End ========== -->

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
                                <div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                                        <li class="breadcrumb-item"><a href="contact.php">Contact Messages</a></li>
                                        <li class="breadcrumb-item active">View Contact</li>
                                    </ol>
                                </div>
                                <h4 class="page-title">View Contact Details</h4>
                            </div>
                        </div>
                    </div>     
                    <!-- end page title --> 

                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5 class="card-title">Contact Information</h5>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Full Name:</strong></td>
                                                    <td><?php echo htmlentities($row['name']); ?></td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Email:</strong></td>
                                                    <td>
                                                        <a href="mailto:<?php echo htmlentities($row['email']); ?>">
                                                            <?php echo htmlentities($row['email']); ?>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Phone:</strong></td>
                                                    <td>
                                                        <a href="tel:<?php echo htmlentities($row['phone']); ?>">
                                                            <?php echo htmlentities($row['phone']); ?>
                                                        </a>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Contact Date:</strong></td>
                                                    <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <h5 class="card-title">Service & Status Details</h5>
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Service:</strong></td>
                                                    <td>
                                                        <span class="badge bg-info">
                                                            <?php echo htmlentities(ucfirst(str_replace('-', ' ', $row['service']))); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Status:</strong></td>
                                                    <td>
                                                        <?php
                                                        $status_class = '';
                                                        $status_text = ucfirst($row['status']);
                                                        switch($row['status']) {
                                                            case 'new':
                                                                $status_class = 'badge bg-danger';
                                                                break;
                                                            case 'read':
                                                                $status_class = 'badge bg-warning';
                                                                break;
                                                            case 'replied':
                                                                $status_class = 'badge bg-success';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <h5 class="card-title">Message</h5>
                                            <div class="card bg-light">
                                                <div class="card-body">
                                                    <p class="mb-0" style="white-space: pre-wrap; word-wrap: break-word;"><?php echo htmlentities($row['message']); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <a href="contact.php" class="btn btn-secondary">Back to List</a>
                                            <a href="mailto:<?php echo htmlentities($row['email']); ?>?subject=Re: Contact Form Inquiry" class="btn btn-primary">Send Email Response</a>
                                            <?php if ($row['status'] != 'replied'): ?>
                                            <form method="POST" action="" style="display: inline-block;" onsubmit="return confirm('Are you sure you want to mark this contact as replied?');">
                                                <input type="hidden" name="action" value="mark_replied">
                                                <button type="submit" class="btn btn-success">Mark as Replied</button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- container -->

            </div> <!-- content -->

            <!-- Footer Start -->
            <?php include('footer.php'); ?>
            <!-- end Footer -->

        </div>

        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

    <!-- Vendor js -->
    <script src="assets/js/vendor.min.js"></script>

    <!-- App js -->
    <script src="assets/js/app.min.js"></script>

</body>
</html>


