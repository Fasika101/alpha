<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';
require_once __DIR__ . '/../includes/contact_messages.php';
$connection->query(CONTACT_TABLE_SQL);
?>

<body> 
    <!-- Begin page -->
    <div class="wrapper">

        <?php
        include 'sidebar.php';
        ?>

        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->

        <div class="content-page">
            <div class="content">
                <div class="row">
                    <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title"></h4>
                                </div>
                                <div class="card-body">
     <div style="overflow-x: auto; width: 100%;">
     <table id="alternative-page-datatable" 
                                         class="table table-striped table-bordered nowrap w-100">
                                         <thead>
                                             <tr>
                                                 <th>ID</th>
                                                 <th>Name</th>
                                                 <th>Email</th>
                                                 <th>Phone</th>
                                                 <th>Service</th>
                                                 <th>Message</th>
                                                 <th>Status</th>
                                                 <th>Date</th>
                                                 <th>Actions</th>
                                             </tr>
                                         </thead>

                                         <tbody>
                                         <?php
                                         // Handle delete action
                                         if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
                                             $contact_id = intval($_GET['id']);
                                             $delete_query = "DELETE FROM contact_table WHERE id = ?";
                                             $stmt = mysqli_prepare($connection, $delete_query);
                                             mysqli_stmt_bind_param($stmt, "i", $contact_id);
                                             
                                             if (mysqli_stmt_execute($stmt)) {
                                                 echo '<div class="alert alert-success">Contact message deleted successfully!</div>';
                                             } else {
                                                 echo '<div class="alert alert-danger">Error deleting contact message: ' . mysqli_error($connection) . '</div>';
                                             }
                                             mysqli_stmt_close($stmt);
                                         }
                                         
                                         // Handle AJAX requests for status updates
                                         if (isset($_POST['action']) && $_POST['action'] == 'update_status') {
                                             header('Content-Type: application/json');
                                             $id = intval($_POST['id']);
                                             $status = $_POST['status'];
                                             if (in_array($status, ['new', 'read', 'replied'])) {
                                                 $update_stmt = $connection->prepare('UPDATE contact_table SET status = ? WHERE id = ?');
                                                 $update_stmt->bind_param('si', $status, $id);
                                                 if ($update_stmt->execute()) {
                                                     echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
                                                 } else {
                                                     echo json_encode(['success' => false, 'message' => 'Failed to update status: ' . $connection->error]);
                                                 }
                                             } else {
                                                 echo json_encode(['success' => false, 'message' => 'Invalid status value']);
                                             }
                                             exit;
                                         }

                                         // Handle GET requests for status updates (fallback)
                                         if (isset($_GET['update_status']) && isset($_GET['id'])) {
                                             $id = intval($_GET['id']);
                                             $status = $_GET['update_status'];
                                             if (in_array($status, ['new', 'read', 'replied'])) {
                                                 $update_stmt = $connection->prepare('UPDATE contact_table SET status = ? WHERE id = ?');
                                                 $update_stmt->bind_param('si', $status, $id);
                                                 $update_stmt->execute();
                                                 echo '<script>window.location.href = "contact.php";</script>';
                                                 exit;
                                             }
                                         }

                                         // Only show contacts that are not replied (new or read status)
                                         $query = mysqli_query($connection, "SELECT * FROM contact_table WHERE status != 'replied' ORDER BY created_at DESC");
                                         $cnt = 1;
                                         while($row = mysqli_fetch_array($query)) {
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
                                             <tr>
                                                 <td><?php echo $row['id']; ?></td>
                                                 <td><?php echo htmlentities($row['name']); ?></td>
                                                 <td><?php echo htmlentities($row['email']); ?></td>
                                                 <td><?php echo htmlentities($row['phone']); ?></td>
                                                 <td>
                                                     <span class="badge bg-info"><?php echo htmlentities(ucfirst(str_replace('-', ' ', $row['service']))); ?></span>
                                                 </td>
                                                 <td>
                                                     <div style="max-width: 300px; word-wrap: break-word;">
                                                         <?php 
                                                         $words = explode(' ', strip_tags($row['message']));
                                                         $word_count = count($words);
                                                         $display_words = array_slice($words, 0, 5);
                                                         echo htmlspecialchars(implode(' ', $display_words));
                                                         if ($word_count > 5): ?>
                                                             <span class="text-muted">...</span>
                                                         <?php endif; ?>
                                                     </div>
                                                 </td>
                                                 <td>
                                                     <span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                 </td>
                                                 <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                                 <td>
                                                        <a href="view-contact.php?id=<?php echo $row['id']; ?>" class="bi bi-eye me-3 fs-20" title="View Details">
                                                          
                                                        </a>
                                                     
                                                     <?php if ($row['status'] != 'replied'): ?>
                                                     <?php endif; ?>
                                                     <a href="?action=delete&id=<?php echo $row['id']; ?>" class="bi bi-trash-fill me-3 fs-20" style="color: red;" title="Delete Contact" onclick="return confirm('Are you sure you want to delete this contact message?')"></a>
                                                 </td>
                                             </tr>
                                             <?php 
                                             $cnt++;
                                             } 
                                             ?>
                                         </tbody>
                                     </table>
     </div> <!-- end horizontal scroll wrapper -->
    </div> <!-- end card body-->
                            </div> <!-- end card -->
                        </div><!-- end col-->
                    </div> <!-- end row-->
                </div> <!-- container -->
            </div> <!-- content -->
            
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

    <!-- Vendor js -->
    <script src="assets/js/vendor.min.js"></script>

    <!-- Datatables js -->
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-fixedcolumns-bs5/js/fixedColumns.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-fixedheader/js/dataTables.fixedHeader.min.js"></script>
    <script src="assets/vendor/datatables.net-buttons/js/dataTables.buttons.min.js"></script>
    <script src="assets/vendor/datatables.net-buttons-bs5/js/buttons.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-buttons/js/buttons.html5.min.js"></script>
    <script src="assets/vendor/datatables.net-buttons/js/buttons.flash.min.js"></script>
    <script src="assets/vendor/datatables.net-buttons/js/buttons.print.min.js"></script>
    <script src="assets/vendor/datatables.net-keytable/js/dataTables.keyTable.min.js"></script>
    <script src="assets/vendor/datatables.net-select/js/dataTables.select.min.js"></script>

    <!-- App js -->
    <script src="assets/js/app.min.js"></script>
 <script>
 // JavaScript functions for contact management
 function updateStatus(id, status) {
     fetch('contact.php', {
         method: 'POST',
         headers: {
             'Content-Type': 'application/x-www-form-urlencoded',
         },
         body: 'action=update_status&id=' + id + '&status=' + status
     })
     .then(response => response.json())
     .then(data => {
         if (data.success) {
             location.reload();
         } else {
             alert('Error: ' + data.message);
         }
     })
     .catch(error => {
         console.error('Error:', error);
         alert('An error occurred while updating the status.');
     });
 }

 $(document).ready(function(){
     // Destroy existing DataTable instance if it exists to prevent reinitialization warning
     if ($.fn.DataTable.isDataTable('#alternative-page-datatable')) {
         $('#alternative-page-datatable').DataTable().destroy();
     }
     
     $('#alternative-page-datatable').DataTable({
         responsive: false,
         scrollX: true,
         autoWidth: false,
         order: [[7, 'desc']], // Sort by date column descending
         columnDefs: [
             { 
                 width: "30px", 
                 targets: 0,
                 className: "text-center"
             }, // ID column - minimal width
             { width: "100px", targets: 1 }, // Name
             { width: "140px", targets: 2 }, // Email
             { width: "100px", targets: 3 }, // Phone
             { width: "90px", targets: 4 }, // Service
             { width: "200px", targets: 5 }, // Message
             { width: "80px", targets: 6 },  // Status
             { width: "120px", targets: 7 }, // Date
             { width: "120px", targets: 8 }   // Actions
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