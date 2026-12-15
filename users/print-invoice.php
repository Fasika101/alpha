<?php

$data = $_GET['param1']; 

?>
<header>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
<script src="https://stackpath.bootstrapcdn.com/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</header>

<div class="modal fade" id="orderModal" tabindex="-1" aria-labelledby="orderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="orderModalLabel">Order Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">

                        <!-- Pop-up content starts here --> 
                        <div class="container-fluid">
                            <div class="row">
                                <div class="col-12">
                                    <div class="card">
                                        <div class="card-body">
                                            <!-- Invoice Logo-->
                                            <div class="clearfix">
                                                <div class="float-start mb-3">
                                                    <img src="assets/images/logo.png" alt="dark logo" height="70">
                                                </div>
                                            </div>
                                            <!-- Invoice Detail-->
                                            <div class="row">
                                                <div class="col-sm-6">
                                                    <div class="mt-3">
                                                        <p class="fs-13"><strong>Order Date: </strong> &nbsp;&nbsp;&nbsp; Jan 17, 2023</p>
                                                        <p class="fs-13"><strong>Order Status: </strong> <span class="badge bg-success"> Paid</span></p>
                                                        <p class="fs-13"><strong>Order ID: </strong> <span> #123456</span></p>
                                                    </div>
                                                </div><!-- end col -->
                                            </div>
                                            <!-- end row -->
                                            <div class="row mt-4">
                                                <div class="col-6">
                                                    <?php $_GET['id_user'] = $row['order_id'];?>
                                                    
                                                    <h6 class="fs-14">Billing Address</h6>
                                                    <address>
                                                        Lynne K. Higby<?php echo $data;?><br>
                                                        795 Folsom Ave, Suite 600<br>
                                                        San Francisco, CA 94107<br>
                                                        <abbr title="Phone">P:</abbr> (123) 456-7890
                                                    </address>
                                                </div> <!-- end col-->
                                                <div class="col-6">
                                                    <h6 class="fs-14">Shipping Address</h6>
                                                    <address>
                                                        Thomson<br>
                                                        795 Folsom Ave, Suite 600<br>
                                                        San Francisco, CA 94107<br>
                                                        <abbr title="Phone">P:</abbr> (123) 456-7890
                                                    </address>
                                                </div> <!-- end col-->
                                            </div>
                                            <!-- end row -->
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-centered table-hover table-borderless mb-0 mt-3">
                                                            <thead class="border-top border-bottom bg-light-subtle border-light">
                                                                <tr>
                                                                    <th>#</th>
                                                                    <th>Item</th>
                                                                    <th>Quantity</th>
                                                                    <th>Unit Cost</th>
                                                                    <th class="text-end">Total</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td class="">1</td>
                                                                    <td>
                                                                        <b>Laptop</b> <br />
                                                                        Brand Model VGN-TXN27N/B
                                                                        11.1" Notebook PC
                                                                    </td>
                                                                    <td>1</td>
                                                                    <td>$1799.00</td>
                                                                    <td class="text-end">$1799.00</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>2</td>
                                                                    <td>
                                                                        <b>Warranty</b> <br />
                                                                        Two Year Extended Warranty -
                                                                        Parts and Labor
                                                                    </td>
                                                                    <td class="">3</td>
                                                                    <td>$499.00</td>
                                                                    <td class="text-end">$1497.00</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>3</td>
                                                                    <td>
                                                                        <b>LED</b> <br />
                                                                        80cm (32) HD Ready LED TV
                                                                    </td>
                                                                    <td class="">2</td>
                                                                    <td>$412.00</td>
                                                                    <td class="text-end">$824.00</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div> <!-- end table-responsive-->
                                                </div> <!-- end col -->
                                            </div>
                                            <!-- end row -->
                                            <div class="row">
                                                <div class="col-sm-6">
                                                    <div class="clearfix pt-3">
                                                        <h6 class="text-muted fs-14">Notes:</h6>
                                                        <small>
                                                            All accounts are to be paid within 7 days from receipt of
                                                            invoice. To be paid by cheque or credit card or direct payment
                                                            online. If account is not paid within 7 days the credits details
                                                            supplied as confirmation of work undertaken will be charged the
                                                            agreed quoted fee noted above.
                                                        </small>
                                                    </div>
                                                </div> <!-- end col -->
                                                <div class="col-sm-6">
                                                    <div class="float-end mt-3 mt-sm-0">
                                                        <p><b>Sub-total:</b> <span class="float-end">$4120.00</span></p>
                                                        <p><b>VAT (12.5):</b> <span class="float-end">$515.00</span></p>
                                                        <h3>$4635.00 USD</h3>
                                                    </div>
                                                    <div class="clearfix"></div>
                                                </div> <!-- end col -->
                                            </div>
                                            <!-- end row-->
                                            <div class="d-print-none mt-4">
                                                <div class="text-center">
                                                    <a href="javascript:window.print()" class="btn btn-primary"><i class="ri-printer-line"></i> Print</a>
                                                </div>
                                            </div>
                                            <!-- end buttons -->
                                        </div> <!-- end card-body-->
                                    </div> <!-- end card -->
                                </div> <!-- end col-->
                            </div>
                            <!-- end row -->
                        </div> <!-- container -->
                        <!-- Pop-up content ends here -->
                    </div>
                </div>
            </div>
        </div>



