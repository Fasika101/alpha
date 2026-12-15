<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';
require_once __DIR__ . '/../users/config/mlm_data.php';

// Handle manual processing trigger
$processingMessage = '';
$processingError = '';

if (isset($_POST['process_weekly_commissions'])) {
    // Execute the weekly processing script directly
    $scriptPath = __DIR__ . '/../users/config/process_weekly_commissions.php';
    if (file_exists($scriptPath)) {
        $absolutePath = realpath($scriptPath);
        
        // Capture output and errors
        ob_start();
        try {
            // Temporarily change directory to script location
            $oldDir = getcwd();
            chdir(dirname($absolutePath));
            
            // Include the script directly (better for web environment)
            include $absolutePath;
            
            // Restore directory
            chdir($oldDir);
            
            $output = ob_get_clean();
            
            // Check if processing was successful
            if (empty($output)) {
                $processingError = 'Processing script executed but produced no output. Please check server logs.';
            } elseif (strpos($output, 'Processing complete') !== false || strpos($output, 'Processed:') !== false) {
                $processingMessage = 'Weekly commissions processed successfully!';
                // Extract processed count from output
                if (preg_match('/Processed: (\d+) users/', $output, $matches)) {
                    $processingMessage .= ' (' . $matches[1] . ' users processed)';
                }
                if (preg_match('/Errors: (\d+) users/', $output, $errorMatches)) {
                    if ($errorMatches[1] > 0) {
                        $processingMessage .= ' (' . $errorMatches[1] . ' errors)';
                    }
                }
            } else {
                // Filter out Apache server errors from output
                $cleanOutput = preg_replace('/\[.*?\] .*?AH\d+.*?\n/', '', $output);
                $cleanOutput = trim($cleanOutput);
                
                if (empty($cleanOutput)) {
                    // If output is empty after filtering, check if script actually ran
                    $processingMessage = 'Processing completed. Please check the commissions table to verify.';
                } elseif (strpos($cleanOutput, 'Processing complete') !== false || strpos($cleanOutput, 'Processed:') !== false) {
                    $processingMessage = 'Weekly commissions processed successfully!';
                    if (preg_match('/Processed: (\d+) users/', $cleanOutput, $matches)) {
                        $processingMessage .= ' (' . $matches[1] . ' users processed)';
                    }
                } else {
                    $processingError = 'Processing completed with issues. Check output: ' . htmlspecialchars(substr($cleanOutput, 0, 500));
                }
            }
        } catch (Exception $e) {
            ob_end_clean();
            $processingError = 'Error executing processing script: ' . htmlspecialchars($e->getMessage());
        } catch (Error $e) {
            ob_end_clean();
            $processingError = 'Fatal error in processing script: ' . htmlspecialchars($e->getMessage());
        }
    } else {
        $processingError = 'Processing script not found at: ' . $scriptPath;
    }
}

// Handle approve all action
$approveAllMessage = '';
$approveAllError = '';

if (isset($_POST['approve_all'])) {
    $transactionNumber = '123';
    $adminNote = 'Bulk approval - All pending commissions approved';
    
    // Update all pending commissions
    $updateStmt = $connection->prepare("
        UPDATE commissions 
        SET status = 'paid', 
            paid_at = NOW(),
            transaction_number = ?,
            admin_note = ?
        WHERE status = 'pending'
    ");
    
    if ($updateStmt) {
        $updateStmt->bind_param("ss", $transactionNumber, $adminNote);
        
        if ($updateStmt->execute()) {
            $affectedRows = $updateStmt->affected_rows;
            $approveAllMessage = "Successfully approved {$affectedRows} commission(s) with transaction ID 123.";
        } else {
            $approveAllError = 'Error approving commissions: ' . $connection->error;
        }
        $updateStmt->close();
    } else {
        $approveAllError = 'Error preparing statement: ' . $connection->error;
    }
    
    // Refresh the page to show updated data
    if (!empty($approveAllMessage)) {
        header("Location: commission_approval.php?approved=" . urlencode($approveAllMessage));
        exit;
    }
}

// Check for approval success message from redirect
if (isset($_GET['approved'])) {
    $approveAllMessage = urldecode($_GET['approved']);
}

// Note: Commission approval is now handled in commission_approval_detail.php

// Get pending commissions
$pendingQuery = "
    SELECT 
        c.id,
        c.user_id,
        c.amount,
        c.commission_type,
        c.status,
        c.created_at,
        u.username,
        u.email,
        up.first_name,
        up.last_name,
        up.phone,
        up.bank_account,
        up.bank_name,
        up.account_holder_name
    FROM commissions c
    LEFT JOIN users u ON c.user_id = u.id
    LEFT JOIN user_profiles up ON u.id = up.user_id
    WHERE c.status = 'pending'
    ORDER BY c.created_at DESC
";
$pendingResult = mysqli_query($connection, $pendingQuery);
$pendingCommissions = [];
if ($pendingResult) {
    $pendingCommissions = mysqli_fetch_all($pendingResult, MYSQLI_ASSOC);
}

// Get statistics for pending commissions (already processed, awaiting approval)
$statsQuery = "
    SELECT 
        COUNT(*) AS total_pending,
        SUM(amount) AS total_pending_amount,
        COUNT(DISTINCT user_id) AS total_users
    FROM commissions
    WHERE status = 'pending'
";
$statsResult = mysqli_query($connection, $statsQuery);
$stats = mysqli_fetch_assoc($statsResult);
$totalPending = $stats['total_pending'] ?? 0;
$totalPendingAmount = $stats['total_pending_amount'] ?? 0.00;
$totalUsers = $stats['total_users'] ?? 0;

// Get statistics for paid commissions (all-time)
$paidStatsQuery = "
    SELECT 
        COUNT(DISTINCT user_id) AS total_users_earned,
        SUM(amount) AS total_paid_amount,
        COUNT(*) AS total_paid_count
    FROM commissions
    WHERE status = 'paid'
";
$paidStatsResult = mysqli_query($connection, $paidStatsQuery);
$paidStats = mysqli_fetch_assoc($paidStatsResult);
$totalUsersEarned = $paidStats['total_users_earned'] ?? 0;
$totalPaidAmount = $paidStats['total_paid_amount'] ?? 0.00;
$totalPaidCount = $paidStats['total_paid_count'] ?? 0;

// Calculate current week's pending commissions (not yet processed)
// This week = Sunday to Saturday (current week)
$mlmData = new MLMData();
$currentWeekPendingReferral = 0;
$currentWeekPendingMatching = 0;
$usersExpectingPayout = 0;

// Get current week boundaries (Sunday to Saturday)
$now = new DateTime();
$currentDay = (int)$now->format('w'); // 0 = Sunday, 6 = Saturday

// Find the start of current week (Sunday)
$weekStart = clone $now;
if ($currentDay == 0) {
    // Today is Sunday, week starts today
    $weekStart->setTime(0, 0, 0);
} else {
    // Go back to Sunday
    $daysBack = $currentDay;
    $weekStart->modify('-' . $daysBack . ' days');
    $weekStart->setTime(0, 0, 0);
}

// Find the end of current week (Saturday)
$weekEnd = clone $weekStart;
$weekEnd->modify('+6 days');
$weekEnd->setTime(23, 59, 59);

$weekStartStr = $weekStart->format('Y-m-d');
$weekEndStr = $weekEnd->format('Y-m-d');

// Get all active users
$usersQuery = "SELECT id FROM users WHERE status = 'active'";
$usersResult = mysqli_query($connection, $usersQuery);
$allUsers = [];
if ($usersResult) {
    $allUsers = mysqli_fetch_all($usersResult, MYSQLI_ASSOC);
}

// Calculate pending commissions for current week
foreach ($allUsers as $user) {
    $userId = $user['id'];
    
    // Get current week pending referral commission
    try {
        $refStmt = mysqli_prepare($connection, "
            SELECT IFNULL(SUM(points), 0) AS total_referral
            FROM points_transactions
            WHERE user_id = ?
              AND source_type = 'referral_commission'
              AND DATE(created_at) >= ?
              AND DATE(created_at) <= ?
              AND processed_at IS NULL
        ");
        mysqli_stmt_bind_param($refStmt, "iss", $userId, $weekStartStr, $weekEndStr);
        mysqli_stmt_execute($refStmt);
        $refResult = mysqli_stmt_get_result($refStmt);
        $refRow = mysqli_fetch_assoc($refResult);
        $userReferralCommission = (float)($refRow['total_referral'] ?? 0);
        mysqli_stmt_close($refStmt);
        
        // Get current week pending matching commission
        $pendingMatches = $mlmData->calculatePendingMatches($userId);
        $userMatchingCommission = (float)($pendingMatches['commission_amount'] ?? 0);
        
        // Add to totals
        $currentWeekPendingReferral += $userReferralCommission;
        $currentWeekPendingMatching += $userMatchingCommission;
        
        // Count users expecting payout (have any pending commission)
        if ($userReferralCommission > 0 || $userMatchingCommission > 0) {
            $usersExpectingPayout++;
        }
    } catch (Exception $e) {
        error_log("Error calculating pending commissions for user {$userId}: " . $e->getMessage());
        continue;
    }
}

$currentWeekTotalPending = $currentWeekPendingReferral + $currentWeekPendingMatching;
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
                                <h4 class="page-title">Commission Approval</h4>
                                <div class="page-title-right">
                                    <form method="POST" style="display: inline-block; margin-right: 10px;">
                                        <button type="submit" name="process_weekly_commissions" class="btn btn-primary" onclick="return confirm('This will process all weekly commissions. Continue?');">
                                            <i class="ri-play-line me-1"></i> Process Weekly Commissions
                                        </button>
                                    </form>
                                    <?php if ($totalPending > 0): ?>
                                    <form method="POST" style="display: inline-block;">
                                        <button type="submit" name="approve_all" class="btn btn-success" onclick="return confirm('This will approve ALL pending commissions. Continue?');">
                                            <i class="ri-check-line me-1"></i> Approve All
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Messages -->
                    <?php if (!empty($processingMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="ri-check-line me-1"></i> <?php echo htmlspecialchars($processingMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($processingError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-1"></i> <?php echo htmlspecialchars($processingError); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($approveAllMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="ri-check-line me-1"></i> <?php echo htmlspecialchars($approveAllMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($approveAllError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-1"></i> <?php echo htmlspecialchars($approveAllError); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <!-- All-Time Statistics -->
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card" style="border: 2px solid #28a745;">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">Total Users Earned</h5>
                                            <h3 class="my-2" style="color: #28a745; font-weight: 700;"><?php echo number_format($totalUsersEarned); ?></h3>
                                            <p class="mb-0 text-muted">
                                                <span class="text-success me-2">All-time</span>
                                            </p>
                                            <small class="text-muted">Users who have received paid commissions</small>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-success align-self-center">
                                                <span class="avatar-title bg-success rounded-circle">
                                                    <i class="ri-group-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card" style="border: 2px solid #17a2b8;">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">Total Paid Commissions</h5>
                                            <h3 class="my-2" style="color: #17a2b8; font-weight: 700;">$<?php echo number_format($totalPaidAmount, 2); ?></h3>
                                            <p class="mb-0 text-muted" style="font-size: 0.85rem;">
                                                <span class="text-info me-2"><?php echo number_format($totalPaidCount); ?> transactions</span>
                                            </p>
                                            <small class="text-muted">Referral + Matching (All-time paid)</small>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-info align-self-center">
                                                <span class="avatar-title bg-info rounded-circle">
                                                    <i class="ri-money-dollar-circle-fill font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Week Pending Commissions -->
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card" style="border: 2px solid #0d6efd;">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">Pending This Week</h5>
                                            <h3 class="my-2" style="color: #0d6efd; font-weight: 700;">$<?php echo number_format($currentWeekTotalPending, 2); ?></h3>
                                            <p class="mb-0 text-muted" style="font-size: 0.85rem;">
                                                <span class="text-info me-2">Referral: $<?php echo number_format($currentWeekPendingReferral, 2); ?></span><br>
                                                <span class="text-success me-2">Matching: $<?php echo number_format($currentWeekPendingMatching, 2); ?></span>
                                            </p>
                                            <small class="text-muted">Week: <?php echo date('M d', strtotime($weekStartStr)); ?> - <?php echo date('M d, Y', strtotime($weekEndStr)); ?></small>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-primary align-self-center">
                                                <span class="avatar-title bg-primary rounded-circle">
                                                    <i class="ri-calendar-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card" style="border: 2px solid #ffc107;">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">Users Expecting Payout</h5>
                                            <h3 class="my-2" style="color: #ffc107; font-weight: 700;"><?php echo number_format($usersExpectingPayout); ?></h3>
                                            <p class="mb-0 text-muted">
                                                <span class="text-warning me-2">This week</span>
                                            </p>
                                            <small class="text-muted">Users with pending commissions (Sunday - Saturday)</small>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-warning align-self-center">
                                                <span class="avatar-title bg-warning rounded-circle">
                                                    <i class="ri-user-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    

                    <!-- Pending Commissions Table -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">Pending Commissions</h4>
                                    
                                    <?php if (empty($pendingCommissions)): ?>
                                        <div class="alert alert-info">
                                            <i class="ri-information-line me-1"></i> No pending commissions at this time.
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table id="commissionsTable" class="table table-striped table-bordered dt-responsive nowrap" style="border-collapse: collapse; border-spacing: 0; width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>User</th>
                                                        <th>Name</th>
                                                        <th>Email</th>
                                                        <th>Amount</th>
                                                        <th>Type</th>
                                                        <th>Created Date</th>
                                                        <th>Customer Info</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($pendingCommissions as $commission): ?>
                                                    <tr>
                                                        <td><?php echo $commission['id']; ?></td>
                                                        <td><?php echo htmlspecialchars($commission['username'] ?? 'N/A'); ?></td>
                                                        <td>
                                                            <?php 
                                                            $name = trim(($commission['first_name'] ?? '') . ' ' . ($commission['last_name'] ?? ''));
                                                            echo htmlspecialchars($name ?: 'N/A'); 
                                                            ?>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($commission['email'] ?? 'N/A'); ?></td>
                                                        <td><strong>$<?php echo number_format($commission['amount'], 2); ?></strong></td>
                                                        <td>
                                                            <span class="badge bg-primary">
                                                                <?php echo ucfirst($commission['commission_type'] ?? 'direct'); ?>
                                                            </span>
                                                        </td>
                                                        <td><?php echo date('M d, Y h:i A', strtotime($commission['created_at'])); ?></td>
                                                        <td>
                                                            <a href="commission_approval_detail.php?id=<?php echo $commission['id']; ?>" class="btn btn-sm btn-info">
                                                                <i class="ri-user-line"></i> View Info
                                                            </a>
                                                        </td>
                                                        <td>
                                                            <a href="commission_approval_detail.php?id=<?php echo $commission['id']; ?>" class="btn btn-sm btn-success">
                                                                <i class="ri-check-line"></i> Approve
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- container -->

            </div> <!-- content -->

            <?php include 'footer.php'; ?>
                <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

        </div>
        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

    <!-- DataTables -->
    <script>
        $(document).ready(function() {
            $('#commissionsTable').DataTable({
                "order": [[6, "desc"]], // Sort by created date descending
                "pageLength": 25,
                "responsive": true
            });
        });
    </script>

</body>
</html>

