<?php
/**
 * Package Upgrade Payment Page
 * Shows payment details, bank accounts, and payment screenshot upload
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin(); 
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();
$mlmData = new MLMData();

$message = '';
$error = '';

// Get package details from POST
$packageId = isset($_POST['package_id']) ? intval($_POST['package_id']) : 0;
$packageName = isset($_POST['package_name']) ? trim($_POST['package_name']) : '';
$packagePrice = isset($_POST['package_price']) ? floatval($_POST['package_price']) : 0;
$upgradeAmount = isset($_POST['upgrade_amount']) ? floatval($_POST['upgrade_amount']) : 0;

// Validate package
if ($packageId <= 0 || empty($packageName) || $packagePrice <= 0) {
    header("Location: package_upgrade.php?error=" . urlencode("Invalid package selection"));
    exit;
}

// Get package details from database
$packageStmt = $db->prepare("SELECT id, name, price, points FROM packages WHERE id = ? AND status = 'active'");
$packageStmt->execute([$packageId]);
$package = $packageStmt->fetch(PDO::FETCH_ASSOC);

if (!$package) {
    header("Location: package_upgrade.php?error=" . urlencode("Package not found"));
    exit;
}

// Get user's current package
$currentPackageStmt = $db->prepare("
    SELECT pp.*, p.price as package_price
    FROM package_purchases pp
    JOIN packages p ON pp.package_id = p.id
    WHERE pp.user_id = ? 
      AND pp.status = 'completed' 
      AND pp.verified_at IS NOT NULL
    ORDER BY pp.verified_at DESC, pp.id DESC
    LIMIT 1
");
$currentPackageStmt->execute([$currentUser['id']]);
$currentPackage = $currentPackageStmt->fetch(PDO::FETCH_ASSOC);

// Calculate upgrade amount
if ($currentPackage) {
    $upgradeAmount = (float)$package['price'] - (float)$currentPackage['package_price'];
} else {
    $upgradeAmount = (float)$package['price'];
}

// Handle payment upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_payment'])) {
    // Validate file upload
    if (!isset($_FILES['payment_screenshot']) || $_FILES['payment_screenshot']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a payment screenshot';
    } else {
        $file = $_FILES['payment_screenshot'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        
        if (!in_array($file['type'], $allowedTypes)) {
            $error = 'Invalid file type. Only images (JPEG, PNG, GIF) are allowed.';
        } else {
            // Handle file upload
            $uploadDir = __DIR__ . '/../super/uploads/payment/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = 'upgrade_' . $currentUser['id'] . '_' . time() . '.' . $extension;
            $filePath = $uploadDir . $fileName;
            
            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                $screenshotPath = 'super/uploads/payment/' . $fileName;
                
                // Create package purchase record with status 'pending'
                $insertStmt = $db->prepare("
                    INSERT INTO package_purchases (user_id, package_id, package_name, price, points, payment_screenshot, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')
                ");
                $insertStmt->execute([
                    $currentUser['id'],
                    $package['id'],
                    $package['name'],
                    $package['price'],
                    $package['points'],
                    $screenshotPath
                ]);
                
                // Redirect back to package upgrade page
                header("Location: package_upgrade.php?success=" . urlencode("Payment uploaded successfully! Your upgrade request is pending admin approval."));
                exit;
            } else {
                $error = 'Failed to upload payment screenshot. Please try again.';
            }
        }
    }
}

// Get bank accounts
$bankAccounts = $mlmData->getBankAccounts();

$pageTitle = 'Package Upgrade Payment';
$currentPage = 'package_upgrade';
include 'includes/header.php';
?>

<style>
    .payment-summary-card {
        background: linear-gradient(135deg, #FFD700, #B8860B);
        color: white;
        border-radius: 15px;
        padding: 2rem;
        margin-bottom: 2rem;
    }
    .bank-account-card {
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        background: white;
    }
    .bank-account-card:hover {
        border-color: #FFD700;
        box-shadow: 0 3px 10px rgba(255,215,0,0.3);
    }
    .file-upload-area {
        border: 2px dashed #FFD700;
        border-radius: 10px;
        padding: 2rem;
        text-align: center;
        background: #fffef5;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    .file-upload-area:hover {
        background: #fff9e6;
        border-color: #B8860B;
    }
    .file-upload-area.dragover {
        background: #fff9e6;
        border-color: #B8860B;
    }
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Package Upgrade Payment</h4>
                <p class="text-muted">Complete your package upgrade payment</p>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Payment Summary -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="payment-summary-card">
                <h5 class="mb-3"><i class="bi bi-receipt"></i> Payment Summary</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-2"><strong>Upgrading To:</strong> <?php echo htmlspecialchars($package['name']); ?></p>
                        <p class="mb-2"><strong>Package Price:</strong> $<?php echo number_format($package['price'], 2); ?></p>
                    </div>
                    <div class="col-md-6">
                        <?php if ($currentPackage): ?>
                        <p class="mb-2"><strong>Current Package:</strong> $<?php echo number_format($currentPackage['package_price'], 2); ?></p>
                        <?php endif; ?>
                        <h3 class="mb-0"><strong>Amount to Pay: $<?php echo number_format($upgradeAmount, 2); ?></strong></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bank Accounts -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-bank"></i> Bank Accounts for Payment
                    </h5>
                    
                    <?php if (empty($bankAccounts)): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> No bank accounts available. Please contact support.
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($bankAccounts as $account): ?>
                            <div class="col-md-6 mb-3">
                                <div class="bank-account-card">
                                    <h6 class="mb-3" style="color: #B8860B; font-weight: 600;">
                                        <i class="bi bi-bank"></i> <?php echo htmlspecialchars($account['acc_bank']); ?>
                                    </h6>
                                    <p class="mb-1"><strong>Account Name:</strong> <?php echo htmlspecialchars($account['acc_name']); ?></p>
                                    <p class="mb-1"><strong>Account Number:</strong> <code><?php echo htmlspecialchars($account['acc_no']); ?></code></p>
                                    <p class="mb-1"><strong>Account Type:</strong> <?php echo htmlspecialchars($account['acc_type']); ?></p>
                                    <?php if (!empty($account['instructions'])): ?>
                                    <div class="mt-2 p-2 bg-light rounded">
                                        <small><strong>Instructions:</strong> <?php echo htmlspecialchars($account['instructions']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Upload Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title mb-4">
                        <i class="bi bi-upload"></i> Upload Payment Screenshot
                    </h5>
                    
                    <form method="POST" enctype="multipart/form-data" id="paymentForm">
                        <input type="hidden" name="package_id" value="<?php echo $package['id']; ?>">
                        <input type="hidden" name="package_name" value="<?php echo htmlspecialchars($package['name']); ?>">
                        <input type="hidden" name="package_price" value="<?php echo $package['price']; ?>">
                        <input type="hidden" name="upgrade_amount" value="<?php echo $upgradeAmount; ?>">
                        
                        <div class="file-upload-area" onclick="document.getElementById('payment_screenshot').click()">
                            <i class="bi bi-cloud-upload" style="font-size: 3rem; color: #FFD700;"></i>
                            <p class="mt-3 mb-1"><strong>Click to upload or drag and drop</strong></p>
                            <p class="text-muted mb-0">PNG, JPG, GIF up to 5MB</p>
                            <input type="file" name="payment_screenshot" id="payment_screenshot" accept="image/*" style="display: none;" required>
                        </div>
                        
                        <div id="filePreview" class="mt-3" style="display: none;">
                            <div class="alert alert-info">
                                <i class="bi bi-file-image"></i> <span id="fileName"></span>
                                <button type="button" class="btn btn-sm btn-danger float-end" onclick="clearFile()">Remove</button>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button type="submit" name="submit_payment" class="btn btn-lg w-100" style="background: linear-gradient(135deg, #FFD700, #B8860B); border: none; color: white; font-weight: 600;">
                                <i class="bi bi-check-circle"></i> Submit Payment
                            </button>
                            <a href="package_upgrade.php" class="btn btn-lg w-100 mt-2" style="background: #6c757d; border: none; color: white; font-weight: 600;">
                                <i class="bi bi-arrow-left"></i> Back to Packages
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('payment_screenshot').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        document.getElementById('fileName').textContent = file.name;
        document.getElementById('filePreview').style.display = 'block';
    }
});

function clearFile() {
    document.getElementById('payment_screenshot').value = '';
    document.getElementById('filePreview').style.display = 'none';
}

// Drag and drop functionality
const uploadArea = document.querySelector('.file-upload-area');
uploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    uploadArea.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', function(e) {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
});

uploadArea.addEventListener('drop', function(e) {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        document.getElementById('payment_screenshot').files = files;
        document.getElementById('fileName').textContent = files[0].name;
        document.getElementById('filePreview').style.display = 'block';
    }
});
</script>

<?php include 'includes/footer.php'; ?>


