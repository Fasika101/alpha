<?php
include 'header.php';
require_once 'include/auth.php';

// Require login using enhanced auth
$superAuth->requireLogin();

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
                                    <h4 class="page-title">MLM Dashboard - Alpha Planet Bridge</h4>
                                </div>
                            </div>
                        </div>
                        <!-- end page title -->

                        <!-- Charts Row -->
                        <div class="row">

                        
                            <!-- New Member Registrations Chart -->
                            <div class="col-xl-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="header-title">Weekly New Member Registrations</h4>
                                        <div class="mt-3">
                                            <canvas id="memberRegistrationsChart" height="250"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Wallet Transactions Chart -->
                            <div class="col-xl-6">
                                <div class="card">
                                    <div class="card-body">
                                        <h4 class="header-title">Weekly Wallet Transactions</h4>
                                        <div class="mt-3">
                                            <canvas id="walletTransactionsChart" height="250"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- End Charts Row -->

                        <div class="row">                        
                            <!-- Blog Posts Widget -->
                            <div class="col-xxl-3 col-sm-6">
                                <div class="card widget-flat text-bg-primary">
                                    <div class="card-body">
                                        <div class="float-end">
                                            <i class="ri-article-line widget-icon"></i>
                                        </div>
                                        <?php
                                        $query = mysqli_query($connection, "SELECT COUNT(*) as total_posts FROM blog_post WHERE status='published'");
                                        $result = mysqli_fetch_assoc($query);
                                        $blog_posts = $result['total_posts'] ?? 0;
                                        ?>
                                        <h6 class="text-uppercase mt-0" title="Blog Posts">Blog Posts</h6>
                                        <h2 class="my-2"><?php echo number_format($blog_posts); ?> Posts</h2>
                                        <p class="mb-0">
                                            <span class="badge bg-white bg-opacity-25 me-1">Published</span>
                                            <span class="text-nowrap">Active blog posts</span>
                                        </p>
                                    </div>
                                </div>
                            </div> <!-- end col-->

                            <!-- Estimate Requests Widget -->
                            <div class="col-xxl-3 col-sm-6">
                                <div class="card widget-flat text-bg-secondary">
                                    <div class="card-body">
                                        <div class="float-end">
                                            <i class="ri-file-list-3-line widget-icon"></i>
                                        </div>
                                        <?php
                                        $query = mysqli_query($connection, "SELECT COUNT(*) as total_users FROM users WHERE status='active'");
                                        $result = mysqli_fetch_assoc($query);
                                        $total_users = $result['total_users'] ?? 0;
                                        ?>
                                        <h6 class="text-uppercase mt-0" title="Active Members">Active Members</h6>
                                        <h2 class="my-2"><?php echo number_format($total_users); ?> Members</h2>
                                        <p class="mb-0">
                                            <span class="badge bg-white bg-opacity-25 me-1">Active</span>
                                            <span class="text-nowrap">MLM network members</span>
                                        </p>
                                    </div>
                                </div>
                            </div> <!-- end col-->

                            <!-- Contact Messages Widget -->
                            <div class="col-xxl-3 col-sm-6">
                                <div class="card widget-flat text-bg-dark">
                                    <div class="card-body">
                                        <div class="float-end">
                                            <i class="ri-message-3-line widget-icon"></i>
                                        </div>
                                        <?php
                                        $query = mysqli_query($connection, "SELECT SUM(balance) as total_wallet FROM wallets");
                                        $result = mysqli_fetch_assoc($query);
                                        $total_wallet = $result['total_wallet'] ?? 0;
                                        ?>
                                        <h6 class="text-uppercase mt-0" title="Total Wallet Balance">Total Wallet Balance</h6>
                                        <h2 class="my-2">ETB <?php echo number_format($total_wallet, 2); ?></h2>
                                        <p class="mb-0">
                                            <span class="badge bg-white bg-opacity-25 me-1">All Wallets</span>
                                            <span class="text-nowrap">Combined balance</span>
                                        </p>
                                    </div>
                                </div>
                            </div> <!-- end col-->

                        </div>
                        <!-- end row -->

                        <div class="row">
                           
                          
                        </div>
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

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            
    <?php
            // Get weekly new member registrations and wallet transactions data for the last 4 weeks
            $weekly_new_members = array();
            $weekly_transactions = array();
            $weekly_labels = array();
            
            for ($i = 3; $i >= 0; $i--) {
                $start_date = date('Y-m-d', strtotime("-$i week"));
                $end_date = date('Y-m-d', strtotime("-".($i-1)." week"));
                
                // Query for new member registrations this week
                $members_query = mysqli_query($connection, "SELECT COUNT(*) as new_members 
                                                 FROM users 
                                                 WHERE created_at >= '$start_date' 
                                                 AND created_at < '$end_date'");
                $members_result = mysqli_fetch_assoc($members_query);
                $weekly_new_members[] = $members_result['new_members'] ?? 0;

                // Query for wallet transactions this week
                $transactions_query = mysqli_query($connection, "SELECT COUNT(*) as transactions 
                                                 FROM wallet_transactions 
                                                 WHERE created_at >= '$start_date' 
                                                 AND created_at < '$end_date'");
                $transactions_result = mysqli_fetch_assoc($transactions_query);
                $weekly_transactions[] = $transactions_result['transactions'] ?? 0;

                $weekly_labels[] = date('M d', strtotime($start_date)) . ' - ' . date('M d', strtotime("-".($i-1)." week"));
            }

            // Prepare data for JavaScript
            $member_registrations_data = [
                'labels' => $weekly_labels,
                'newMembers' => $weekly_new_members
            ];

            $wallet_transactions_data = [
                'labels' => $weekly_labels,
                'transactions' => $weekly_transactions
            ];
            ?>
            
            <!-- Chart initialization -->
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const chartConfig = {
                        type: 'bar',
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top'
                                }
                            }
                        }
                    };

                    // Check if ticket sales chart exists before creating it
                    const ticketSalesCanvas = document.getElementById('ticketSalesChart');
                    if (ticketSalesCanvas) {
                        const ticketSalesData = <?php echo json_encode($ticket_sales_data ?? ['labels' => [], 'ticketsSold' => []]); ?>;
                        const ticketSalesCtx = ticketSalesCanvas.getContext('2d');
                        new Chart(ticketSalesCtx, {
                            ...chartConfig,
                            data: {
                                labels: ticketSalesData.labels,
                                datasets: [{
                                    label: 'Tickets Sold',
                                    data: ticketSalesData.ticketsSold,
                                    backgroundColor: 'rgba(34, 197, 94, 0.7)',
                                    borderColor: 'rgba(34, 197, 94, 1)',
                                    borderWidth: 1
                                }]
                            }
                        });
                    }

                    // Check if revenue chart exists before creating it
                    const revenueCanvas = document.getElementById('revenueChart');
                    if (revenueCanvas) {
                        const revenueData = <?php echo json_encode($revenue_data ?? ['labels' => [], 'revenue' => []]); ?>;
                        const revenueCtx = revenueCanvas.getContext('2d');
                        new Chart(revenueCtx, {
                            type: 'line',
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: {
                                            callback: function(value) {
                                                return 'ETB ' + value.toLocaleString();
                                            }
                                        }
                                    }
                                },
                                plugins: {
                                    legend: {
                                        display: true,
                                        position: 'top'
                                    },
                                    tooltip: {
                                        callbacks: {
                                            label: function(context) {
                                                return 'Revenue: ETB ' + context.parsed.y.toLocaleString();
                                            }
                                        }
                                    }
                                }
                            },
                            data: {
                                labels: revenueData.labels,
                                datasets: [{
                                    label: 'Weekly Revenue (ETB)',
                                    data: revenueData.revenue,
                                    backgroundColor: 'rgba(251, 191, 36, 0.2)',
                                    borderColor: 'rgba(251, 191, 36, 1)',
                                    borderWidth: 2,
                                    fill: true,
                                    tension: 0.4
                                }]
                            }
                        });
                    }

                    // New Member Registrations Chart
                    const memberRegistrationsData = <?php echo json_encode($member_registrations_data); ?>;
                    const memberRegistrationsCtx = document.getElementById('memberRegistrationsChart').getContext('2d');
                    new Chart(memberRegistrationsCtx, {
                        ...chartConfig,
                        data: {
                            labels: memberRegistrationsData.labels,
                            datasets: [{
                                label: 'New Members',
                                data: memberRegistrationsData.newMembers,
                                backgroundColor: 'rgba(42, 34, 115, 0.7)',
                                borderColor: 'rgba(42, 34, 115, 1)',
                                borderWidth: 2
                            }]
                        }
                    });

                    // Wallet Transactions Chart
                    const walletTransactionsData = <?php echo json_encode($wallet_transactions_data); ?>;
                    const walletTransactionsCanvas = document.getElementById('walletTransactionsChart');
                    if (walletTransactionsCanvas) {
                        const walletTransactionsCtx = walletTransactionsCanvas.getContext('2d');
                        new Chart(walletTransactionsCtx, {
                            ...chartConfig,
                            data: {
                                labels: walletTransactionsData.labels,
                                datasets: [{
                                    label: 'Wallet Transactions',
                                    data: walletTransactionsData.transactions,
                                    backgroundColor: 'rgba(240, 178, 31, 0.7)',
                                    borderColor: 'rgba(240, 178, 31, 1)',
                                    borderWidth: 2
                                }]
                            }
                        });
                    }
                }); 
            </script>

    </body>

    </html>