<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
if (strlen($_SESSION['adminid'] == 0)) {
    header('location:auth-login.php');
} else {
    
    if(isset($_POST['update_acc']))
{

$username=$_POST['Username']; 
$name=$_POST['FullName']; 

$oldpassword=md5($_POST['currentpassword']); 
$newpassword=md5($_POST['newpassword']);
$sql=mysqli_query($connection,"SELECT password FROM admin where password='$oldpassword'");
$num=mysqli_fetch_array($sql);
if($num>0)
{
$adminid=$_SESSION['adminid'];
$ret=mysqli_query($connection,"update admin set password='$newpassword' , username='$username', name='$name' where id='$adminid'");
echo "<script>alert('Password Changed Successfully !!');</script>";
echo "<script type='text/javascript'> document.location = 'account.php'; </script>";
}
else
{
echo "<script>alert('Old Password doesn't match !!');</script>";
echo "<script type='text/javascript'> document.location = 'account.php'; </script>";
}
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
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="card p-0">
                                <div class="card-body p-0">
                                    <div class="profile-content">
                                        <ul class="nav nav-underline nav-justified gap-0">


                                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" data-bs-target="#edit-profile" type="button" role="tab" aria-controls="home" aria-selected="true" href="#edit-profile">Account Setup</a></li>

                                        </ul>

                                        <div class="tab-content m-0 p-4">



                                            <!-- settings -->
                                            <div class="tab-k">
                                                <div class="user-profile-content">
                                                    <form method="post">
                                                        <div class="row row-cols-sm-2 row-cols-1">
                                                            <div class="mb-2">
                                                                <label class="form-label" for="FullName">Company 
                                                                    Name</label>
                                                                <input type="text"  id="FullName" name="FullName" class="form-control">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label" for="Username">Username</label>
                                                                <input type="text"  id="Username" name="Username" class="form-control">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label" for="Password">Old Passowrd</label>
                                                                <input type="password" placeholder="6 - 15 Characters" id="currentpassword" name="currentpassword" class="form-control">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label" for="Password">Password</label>
                                                                <input type="password" placeholder="6 - 15 Characters" id="newpassword" name="newpassword" class="form-control">
                                                            </div>
                                                            

                                                        </div>
                                                        <button class="btn btn-primary" name="update_acc" type="submit"><i class="ri-save-line me-1 fs-16 lh-1"></i> Update</button>
                                                    </form>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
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

        <!-- Datatable Demo Aapp js -->
        <script src="assets/js/pages/datatable.init.js"></script>

        <!-- App js -->
        <script src="assets/js/app.min.js"></script>

    </body>

</html>
<?php } ?>



