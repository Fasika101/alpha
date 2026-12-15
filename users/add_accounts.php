<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
if (strlen($_SESSION['adminid'] == 0)) {
    header('location:auth-login.php');
} else {

 
    if (isset($_POST['add_account'])) {

        $bank_name = $_POST['bank_name'];
        $acc_name = $_POST['account_holder_name'];
        $acc_number = $_POST['account_number'];
        $acc_type = $_POST['account_type'];

        //insert data into acocunt table
        $userStmt = $connection->prepare("INSERT INTO tbl_account (acc_name, acc_no, acc_bank, acc_type) VALUES (?, ?, ?, ?)");
        $userStmt->bind_param("ssss", $acc_name, $acc_number, $bank_name, $acc_type);
        $userStmt->execute();
        $userStmt->close();

    header("Location: ".$_SERVER['PHP_SELF']);
    exit();

    }

// Handle Deletions
if (isset($_POST['delete_account'])) {
    $accId = $_POST['acc_id'];
    
    // First delete associated subservices
    $deleteAcc = mysqli_query($connection, 
        "DELETE FROM tbl_account WHERE id = $accId"
    );
    
    if ($deleteAcc) {
        $_SESSION['success'] = "Bank Account deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting Bank Account: " . mysqli_error($connection);
    }
       
    }
  

    // Fetch all services with their subservices
    $accounts = [];


    // Get services
    $bankQuery = "SELECT * FROM tbl_account";
    $bankResult = mysqli_query($connection, $bankQuery);
    while ($row = mysqli_fetch_assoc($bankResult)) {
        $accounts[] = $row;
    }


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

                    <!-- Start Content-->
                    <div class="container-fluid">

                        <!-- start page title -->
                        <div class="row">
                            <div class="col-12">
                                <div class="page-title-box">
                                    <h4 class="page-title">Bank Account Details</h4>
                                </div>
                            </div>
                        </div>
                        <!-- end page title -->

                        <div class="row">
                           
                        </div><!-- end row -->
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h1 class="header-title">Add New Account</h1>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-6">

                                                <?php if (isset($subServiceSuccess)): ?>
                                                    <div class="message success"><?= $subServiceSuccess ?></div>
                                                <?php elseif (isset($subServiceError)): ?>
                                                    <div class="message error"><?= $subServiceError ?></div>
                                                <?php endif; ?>


                                                <form method="POST">

                                                <div class="mb-3">
                                                    <label for="simpleinput" class="form-label">Bank Name</label>
                                                    <input type="text" class="form-control" name="bank_name" placeholder="Bank Name" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="simpleinput" class="form-label">Account Holder Name</label>
                                                    <input type="text" class="form-control" name="account_holder_name" placeholder="Account Holder Name" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="simpleinput" class="form-label">Account Number</label>
                                                    <input type="text" class="form-control" name="account_number" placeholder="Account Number" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="example-select" class="form-label">Account Type</label>
                                                    <select class="form-select"   name="account_type">
                                                      
                                                            <option value=""> Choose</option>
                                                            <option value="personal"> Personal Account</option>
                                                            <option value="company"> Company Account</option>
                                                          
                                                  
                                                        
                                                    </select>
                                                </div>

                                                    <button class="btn btn-primary" name="add_account" type="submit">Update Price</button>
                                                </form>
                                            </div> <!-- end col -->


                                        </div>
                                        <!-- end row-->
                                    </div> <!-- end card-body -->
                                </div> <!-- end card -->
                            </div><!-- end col -->
                        </div><!-- end row -->

                        <!-- Services Table -->
                          <!-- fetch account table data -->
                    <div class="row">
                    <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="header-title">   Services</h4>
                                </div>
                                <div class="card-body">
    <div style="overflow-x: auto; width: 100%;">
    <table id="alternative-page-datatable" 
                                        class="table table-striped dt-responsive nowrap w-100">
                                        <thead>
                                            <tr>
                                            <th>ID</th>
                                            <th>Bank Name</th>
                                            <th>Acc Holder Name</th>
                                            <th>Account Number</th>
                                            <th>Action</th>
                                                <!-- <th>Type</th> -->
                                            </tr>
                                        </thead>


                                        <tbody>
                                        <?php
                                           $i = 1; foreach ($accounts as $account): ?>
                                             <tr>
                                             <td><?php echo $i++; ?></td>
                                                <td><?= htmlspecialchars($account['acc_bank']) ?></td>
                                                <td><?= htmlspecialchars($account['acc_name']) ?></td>
                                                <td><?= htmlspecialchars($account['acc_no']) ?></td>
                                                <td><?= htmlspecialchars($account['acc_type']) ?></td>
                                                <td>
                                                    <form method="POST" onsubmit="return confirm('Delete this Bank Account info from system?');">
                                                        <input type="hidden" name="acc_id" value="<?= $account['id'] ?>">
                                                        <button type="submit" class="btn btn-danger" name="delete_account" class="delete-btn">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
    </div> <!-- end horizontal scroll wrapper -->
    </div> <!-- end card body-->
                            </div> <!-- end card -->
                        </div><!-- end col-->
                    </div> <!-- end row-->

                    <!-- end fetch account table data -->
             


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

            <!-- App js -->
            <script src="assets/js/app.min.js"></script>

    </body>

</html>
<?php } ?>



