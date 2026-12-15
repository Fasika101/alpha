<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';

$successMessage = '';
$errorMessage = '';

// Get commission ID
$commissionId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($commissionId <= 0) {
    header('Location: commission_approval.php');
    exit;
}

// Handle commission approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_commission'])) {
    $transactionNumber = trim($_POST['transaction_number'] ?? '');
    $adminNote = trim($_POST['admin_note'] ?? '');
    
    if (empty($transactionNumber)) {
        $errorMessage = 'Transaction number is required.';
    } else {
        $updateStmt = $connection->prepare("
            UPDATE commissions 
            SET status = 'paid', 
                paid_at = NOW(),
                transaction_number = ?,
                admin_note = ?
            WHERE id = ? AND status = 'pending'
        ");
        $updateStmt->bind_param("ssi", $transactionNumber, $adminNote, $commissionId);
        
        if ($updateStmt->execute()) {
            $successMessage = 'Commission approved successfully!';
            // Redirect after 2 seconds
            header("Refresh: 2; url=commission_approval.php");
        } else {
            $errorMessage = 'Error approving commission: ' . $connection->error;
        }
        $updateStmt->close();
    }
}

// Get commission details with user and profile info
$query = "
    SELECT 
        c.*,
        u.username,
        u.email,
        u.created_at as user_created_at,
        up.first_name,
        up.last_name,
        up.middle_name,
        up.phone,
        up.bank_account,
        up.bank_name,
        up.account_holder_name
    FROM commissions c
    LEFT JOIN users u ON c.user_id = u.id
    LEFT JOIN user_profiles up ON u.id = up.user_id
    WHERE c.id = ?
";
$stmt = $connection->prepare($query);
$stmt->bind_param("i", $commissionId);
$stmt->execute();
$result = $stmt->get_result();
$commission = $result->fetch_assoc();
$stmt->close();

if (!$commission || $commission['status'] !== 'pending') {
    header('Location: commission_approval.php');
    exit;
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
                                <h4 class="page-title">Commission Approval - Customer Details</h4>
                                <div class="page-title-right">
                                    <a href="commission_approval.php" class="btn btn-secondary">
                                        <i class="ri-arrow-left-line me-1"></i> Back to List
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Messages -->
                    <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="ri-check-line me-1"></i> <?php echo htmlspecialchars($successMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="ri-error-warning-line me-1"></i> <?php echo htmlspecialchars($errorMessage); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- Commission Details -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="ri-money-dollar-circle-line"></i> Commission Details
                                    </h5>
                                    
                                    <table class="table table-sm">
                                        <tr>
                                            <th style="width: 40%;">Commission ID:</th>
                                            <td><strong>#<?php echo $commission['id']; ?></strong></td>
                                        </tr>
                                        <tr>
                                            <th>Amount:</th>
                                            <td><strong style="font-size: 1.2rem; color: #28a745;">$<?php echo number_format($commission['amount'], 2); ?></strong></td>
                                        </tr>
                                        <tr>
                                            <th>Type:</th>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo ucfirst($commission['commission_type'] ?? 'direct'); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Status:</th>
                                            <td>
                                                <span class="badge bg-warning">
                                                    <?php echo ucfirst($commission['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Created Date:</th>
                                            <td><?php echo date('M d, Y h:i A', strtotime($commission['created_at'])); ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Customer Information -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="ri-user-line"></i> Customer Information
                                    </h5>
                                    
                                    <table class="table table-sm">
                                        <tr>
                                            <th style="width: 40%;">Name:</th>
                                            <td>
                                                <?php 
                                                $fullName = trim(($commission['first_name'] ?? '') . ' ' . ($commission['middle_name'] ?? '') . ' ' . ($commission['last_name'] ?? ''));
                                                echo htmlspecialchars($fullName ?: 'N/A'); 
                                                ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Username:</th>
                                            <td><?php echo htmlspecialchars($commission['username'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Email:</th>
                                            <td><?php echo htmlspecialchars($commission['email'] ?? 'N/A'); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Phone:</th>
                                            <td><?php echo htmlspecialchars($commission['phone'] ?? 'Not provided'); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Member Since:</th>
                                            <td><?php echo date('M d, Y', strtotime($commission['user_created_at'])); ?></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bank Information -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="ri-bank-line"></i> Bank Account Information
                                    </h5>
                                    
                                    <?php if (!empty($commission['bank_account']) && !empty($commission['bank_name'])): ?>
                                        <table class="table table-sm">
                                            <tr>
                                                <th style="width: 20%;">Account Number:</th>
                                                <td><strong><?php echo htmlspecialchars($commission['bank_account']); ?></strong></td>
                                            </tr>
                                            <tr>
                                                <th>Bank Name:</th>
                                                <td><?php echo htmlspecialchars($commission['bank_name']); ?></td>
                                            </tr>
                                            <tr>
                                                <th>Account Holder Name:</th>
                                                <td><?php echo htmlspecialchars($commission['account_holder_name'] ?? 'N/A'); ?></td>
                                            </tr>
                                        </table>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="ri-alert-line me-1"></i> Bank account information not provided by customer.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Approval Form -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="ri-check-line"></i> Approve Commission
                                    </h5>
                                    
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to approve this commission? This action cannot be undone.');">
                                        <input type="hidden" name="commission_id" value="<?php echo $commission['id']; ?>">
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="transaction_number" class="form-label">
                                                    Transaction Number <span class="text-danger">*</span>
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       id="transaction_number" 
                                                       name="transaction_number" 
                                                       required 
                                                       placeholder="Enter bank statement transaction number"
                                                       value="<?php echo htmlspecialchars($_POST['transaction_number'] ?? ''); ?>">
                                                <small class="form-text text-muted">Required: Bank statement transaction number</small>
                                            </div>
                                            
                                            <div class="col-md-6 mb-3">
                                                <label for="admin_note" class="form-label">
                                                    Admin Note <span class="text-muted">(Optional)</span>
                                                </label>
                                                <textarea class="form-control" 
                                                          id="admin_note" 
                                                          name="admin_note" 
                                                          rows="3" 
                                                          placeholder="Add any notes or comments..."><?php echo htmlspecialchars($_POST['admin_note'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-2 mt-3">
                                            <button type="submit" name="approve_commission" class="btn btn-success">
                                                <i class="ri-check-line me-1"></i> Approve Commission
                                            </button>
                                            <a href="commission_approval.php" class="btn btn-secondary">
                                                <i class="ri-close-line me-1"></i> Cancel
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- container -->
            </div> <!-- content -->
        </div> <!-- content-page -->

        <?php include 'footer.php'; ?>
    </div>

</body>
</html>












