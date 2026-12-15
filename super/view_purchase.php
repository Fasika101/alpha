<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';

    // Generate unique activation key (Alpha key)
    function generateActivationKey() {
        $prefix = 'APB'; // Alpha Planet Bridge
        $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
        $timestamp = substr(strtoupper(dechex(time())), -4);
        return $prefix . '-' . $random . '-' . $timestamp;
    }

    // Send activation key email to member
    function sendActivationKeyEmail($connection, $purchaseId, $activationKey) {
        // Fetch purchase + user details
        $query = "
            SELECT 
                pp.*,
                u.username,
                u.email,
                up.first_name,
                up.last_name
            FROM package_purchases pp
            LEFT JOIN users u ON pp.user_id = u.id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE pp.id = ?
        ";
        if (!($stmt = $connection->prepare($query))) {
            return;
        }
        $stmt->bind_param('i', $purchaseId);
        if (!$stmt->execute()) {
            $stmt->close();
            return;
        }
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $stmt->close();

        if (!$row || empty($row['email'])) {
            return;
        }

        $memberEmail = $row['email'];
        $firstName   = $row['first_name'] ?? '';
        $lastName    = $row['last_name'] ?? '';
        $fullName    = trim($firstName . ' ' . $lastName);
        if ($fullName === '') {
            $fullName = $row['username'] ?? 'Member';
        }

        $packageName = $row['package_name'] ?? 'Package';
        $price       = $row['price'] ?? 0;
        $points      = $row['points'] ?? 0;

        // Prepare logging
        $emailLogPath = __DIR__ . '/logs/email.log';
        $emailLogDir  = dirname($emailLogPath);
        if (!is_dir($emailLogDir)) {
            @mkdir($emailLogDir, 0775, true);
        }
        $logEmail = function (string $message) use ($emailLogPath, $memberEmail) {
            $timestamp = date('Y-m-d H:i:s');
            @file_put_contents($emailLogPath, "[$timestamp] [$memberEmail] $message" . PHP_EOL, FILE_APPEND);
        };

        try {
            // Load PHPMailer
            $vendorAutoload = __DIR__ . '/vendor/autoload.php';
            if (file_exists($vendorAutoload)) {
                require_once $vendorAutoload;
            } else {
                $logEmail('vendor/autoload.php not found; cannot load PHPMailer.');
                return;
            }

            // Load email config
            $emailConfig = [];
            $emailConfigPath = __DIR__ . '/secret/email_config.php';
            if (file_exists($emailConfigPath)) {
                $tmp = include $emailConfigPath;
                if (is_array($tmp)) {
                    $emailConfig = $tmp;
                }
            }

            if (!class_exists('\PHPMailer\PHPMailer\PHPMailer') || empty($emailConfig)) {
                $logEmail('PHPMailer or email config not available; skipping activation key email.');
                return;
            }

            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->CharSet = 'UTF-8';

            // SMTP config
            $mail->isSMTP();
            $mail->Host = $emailConfig['host'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $emailConfig['username'] ?? '';
            $mail->Password = $emailConfig['password'] ?? '';

            $encryption = strtolower($emailConfig['encryption'] ?? 'tls');
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port = $emailConfig['port'] ?? 465;
            } else {
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = $emailConfig['port'] ?? 587;
            }

            $fromEmail = $emailConfig['from_email'] ?? $mail->Username;
            $fromName  = $emailConfig['from_name'] ?? 'Alpha Planet Bridge';

            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($memberEmail, $fullName);

            $mail->isHTML(true);
            $mail->Subject = 'Your Alpha Key for ' . $packageName;

            $fullNameEsc   = htmlspecialchars($fullName);
            $packageEsc    = htmlspecialchars($packageName);
            $keyEsc        = htmlspecialchars($activationKey);
            $priceEsc      = number_format((float)$price, 2);
            $pointsEsc     = number_format((float)$points, 0);
            $loginUrl      = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? "") . "/users/login.php";
            $loginUrlEsc   = htmlspecialchars($loginUrl);

            $mail->Body = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Alpha Key</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #fef3c7;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #111827;
        }
        .email-wrapper {
            width: 100%;
            background-color: #fef3c7;
            padding: 24px 0;
        }
        .email-container {
            max-width: 620px;
            margin: 0 auto;
            background-color: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        .email-header {
            background: linear-gradient(135deg, #facc15, #f97316);
            padding: 24px 32px;
            text-align: center;
        }
        .email-header img {
            max-width: 160px;
            height: auto;
            display: block;
            margin: 0 auto 12px;
        }
        .email-header h1 {
            margin: 0;
            font-size: 22px;
            color: #111827;
            font-weight: 800;
        }
        .email-body {
            padding: 24px 32px 20px;
        }
        .email-body h2 {
            margin: 0 0 12px;
            font-size: 18px;
            color: #b45309;
            font-weight: 700;
        }
        .email-body p {
            margin: 0 0 12px;
            font-size: 14px;
            line-height: 1.6;
            color: #374151;
        }
        .card-wrapper {
            margin-top: 18px;
            display: block;
        }
        .alpha-card {
            background: radial-gradient(circle at top left, #fef9c3, #f59e0b);
            border-radius: 18px;
            padding: 18px 20px;
            color: #111827;
            box-shadow: 0 8px 22px rgba(217,119,6,0.4);
            position: relative;
            overflow: hidden;
        }
        .alpha-card::before {
            content: "";
            position: absolute;
            top: -30px;
            right: -40px;
            width: 140px;
            height: 140px;
            background: rgba(255,255,255,0.2);
            border-radius: 999px;
        }
        .alpha-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .alpha-card-title {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #7c2d12;
            font-weight: 700;
        }
        .alpha-card-package {
            font-size: 16px;
            font-weight: 800;
        }
        .alpha-card-body {
            margin-top: 10px;
        }
        .alpha-key-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #7c2d12;
            margin-bottom: 4px;
        }
        .alpha-key-value {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.18em;
            background: rgba(255,255,255,0.9);
            padding: 10px 12px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 10px;
            user-select: text;
        }
        .alpha-key-helper {
            font-size: 11px;
            color: #4b5563;
            text-align: center;
            margin-bottom: 8px;
        }
        .copy-btn {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 999px;
            background: #f97316;
            color: #111827 !important;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid rgba(0,0,0,0.06);
        }
        .alpha-card-footer {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }
        .alpha-card-footer span {
            display: block;
        }
        .email-footer {
            padding: 16px 32px 20px;
            background-color: #fffbeb;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
        }
        .cta {
            margin-top: 18px;
            text-align: center;
        }
        .cta a {
            display: inline-block;
            padding: 10px 22px;
            border-radius: 999px;
            background: #f59e0b;
            color: #111827 !important;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 6px 14px rgba(245,158,11,0.4);
        }
        @media (max-width: 640px) {
            .email-container {
                border-radius: 0;
            }
            .email-body, .email-header, .email-footer {
                padding-left: 18px;
                padding-right: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <img src="https://alphaplanetbridge.com/images/logo.png" alt="Alpha Planet Bridge Logo">
                <h1>Your Alpha Key is Ready</h1>
            </div>
            <div class="email-body">
                <h2>Hello, ' . $fullNameEsc . ' 👋</h2>
                <p>Your package has been approved. Below is your <strong>Alpha Key</strong> to activate your package.</p>

                <div class="card-wrapper">
                    <div class="alpha-card">
                        <div class="alpha-card-header">
                            <div>
                                <div class="alpha-card-title">Alpha Planet Bridge</div>
                                <div class="alpha-card-package">' . $packageEsc . '</div>
                            </div>
                            <div style="font-size: 11px; text-align: right;">
                                <span>Price: $' . $priceEsc . '</span>
                                <span>Points: ' . $pointsEsc . '</span>
                            </div>
                        </div>
                        <div class="alpha-card-body">
                            <div class="alpha-key-label">Alpha Key</div>
                            <div class="alpha-key-value">' . $keyEsc . '</div>
                            <div class="alpha-key-helper">
                                Select and copy the key above, or tap the button below, then paste it in your dashboard activation form.
                            </div>
                            <div style="text-align:center; margin-top: 6px;">
                                <span class="copy-btn">Copy Alpha Key</span>
                            </div>
                        </div>
                        <div class="alpha-card-footer">
                            <div>
                                <span>Member</span>
                                <strong>' . $fullNameEsc . '</strong>
                            </div>
                            <div>
                                <span>Username</span>
                                <strong>' . htmlspecialchars($row['username'] ?? '') . '</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cta">
                    <a href="' . $loginUrlEsc . '" target="_blank">Go to Login</a>
                </div>

                <p style="margin-top: 18px;">If you did not request this package, please contact our support team immediately.</p>
                <p style="margin-top: 16px;">With appreciation,<br><strong>Alpha Planet Bridge Team</strong></p>
            </div>
            <div class="email-footer">
                &copy; ' . date('Y') . ' Alpha Planet Bridge. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>
';

            $mail->AltBody = "Hello {$fullName},\n\nYour package '{$packageName}' has been approved.\n\nYour Alpha Key: {$activationKey}\n\nPrice: \${$priceEsc}\nPoints: {$pointsEsc}\n\nLog in to your dashboard to activate your package.\n\nBest regards,\nAlpha Planet Bridge Team";

            $mail->send();
            $logEmail("Activation key email sent. Purchase ID: {$purchaseId}, Key: {$activationKey}.");
        } catch (Throwable $e) {
            $logEmail('Activation key email error: ' . $e->getMessage());
        }
    }

    // Get purchase ID from URL
    $purchase_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($purchase_id <= 0) {
        $_SESSION['error'] = "Invalid purchase ID";
        header("Location: package_purchases.php");
        exit();
    }

    // Handle approve purchase
    if (isset($_POST['approve_purchase'])) {
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        // Generate unique activation key
        $activation_key = generateActivationKey();
        
        // Check if key already exists (very unlikely but safe)
        $checkKey = mysqli_query($connection, "SELECT id FROM package_purchases WHERE activation_key = '$activation_key'");
        while (mysqli_num_rows($checkKey) > 0) {
            $activation_key = generateActivationKey();
            $checkKey = mysqli_query($connection, "SELECT id FROM package_purchases WHERE activation_key = '$activation_key'");
        }
        
        $stmt = $connection->prepare("UPDATE package_purchases SET status = 'approved', activation_key = ?, admin_notes = ?, approved_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssi", $activation_key, $admin_notes, $purchase_id);
        if ($stmt->execute()) {
            // Send activation key email on first approval
            sendActivationKeyEmail($connection, $purchase_id, $activation_key);
            $_SESSION['success'] = "Package purchase approved! Activation key generated: <strong>$activation_key</strong>";
            header("Location: view_purchase.php?id=" . $purchase_id);
            exit();
        } else {
            $_SESSION['error'] = "Error approving purchase: " . mysqli_error($connection);
        }
        $stmt->close();
    }

    // Handle reject purchase
    if (isset($_POST['reject_purchase'])) {
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        if (empty($admin_notes)) {
            $_SESSION['error'] = "Please provide a rejection reason.";
        } else {
            // Safety guard: only reject if the record is still 'pending'
            // This ensures we never accidentally affect a completed/active package
            $stmt = $connection->prepare("UPDATE package_purchases SET status = 'rejected', admin_notes = ? WHERE id = ? AND status = 'pending'");
            $stmt->bind_param("si", $admin_notes, $purchase_id);
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success'] = "Upgrade request rejected. The member's previous active package remains unchanged.";
                } else {
                    $_SESSION['error'] = "Could not reject: this request is no longer in pending status.";
                }
                header("Location: view_purchase.php?id=" . $purchase_id);
                exit();
            } else {
                $_SESSION['error'] = "Error rejecting purchase: " . mysqli_error($connection);
            }
            $stmt->close();
        }
    }

    // Handle regenerate activation key
    if (isset($_POST['regenerate_key'])) {
        // Check if key has already been used (verified_at is set)
        $checkStmt = $connection->prepare("SELECT verified_at FROM package_purchases WHERE id = ?");
        $checkStmt->bind_param("i", $purchase_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        $checkRow = $checkResult->fetch_assoc();
        $checkStmt->close();
        
        if (!empty($checkRow['verified_at'])) {
            $_SESSION['error'] = "Cannot regenerate key: This activation key has already been used by the member.";
            header("Location: view_purchase.php?id=" . $purchase_id);
            exit();
        }
        
        $activation_key = generateActivationKey(); 
        
        // Check if key already exists
        $checkKey = mysqli_query($connection, "SELECT id FROM package_purchases WHERE activation_key = '$activation_key'");
        while (mysqli_num_rows($checkKey) > 0) {
            $activation_key = generateActivationKey();
            $checkKey = mysqli_query($connection, "SELECT id FROM package_purchases WHERE activation_key = '$activation_key'");
        }
        
        $stmt = $connection->prepare("UPDATE package_purchases SET activation_key = ? WHERE id = ?");
        $stmt->bind_param("si", $activation_key, $purchase_id);
        if ($stmt->execute()) {
            // Send activation key email on regeneration as well
            sendActivationKeyEmail($connection, $purchase_id, $activation_key);
            $_SESSION['success'] = "New activation key generated: <strong>$activation_key</strong>";
            header("Location: view_purchase.php?id=" . $purchase_id);
            exit();
        } else {
            $_SESSION['error'] = "Error regenerating key: " . mysqli_error($connection);
        }
        $stmt->close();
    }

    // Fetch purchase details
    $query = "
        SELECT 
            pp.*,
            u.username,
            u.email,
            u.id as user_id,
            up.first_name,
            up.last_name,
            up.middle_name,
            up.phone,
            up.bank_account,
            up.bank_name,
            up.account_holder_name
        FROM package_purchases pp
        LEFT JOIN users u ON pp.user_id = u.id
        LEFT JOIN user_profiles up ON u.id = up.user_id
        WHERE pp.id = ?
    ";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("i", $purchase_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $_SESSION['error'] = "Purchase not found";
        header("Location: package_purchases.php");
        exit();
    }
    
    $row = $result->fetch_assoc();
    $stmt->close();
    
    $firstName = $row['first_name'] ?? '';
    $lastName = $row['last_name'] ?? '';
    $username = $row['username'] ?? 'N/A';
    $memberName = trim($firstName . ' ' . $lastName);
    $memberName = $memberName ?: $username;
    
    $statusBadge = '';
    switch($row['status']) {
        case 'pending':
            $statusBadge = '<span class="badge bg-warning">Pending</span>';
            break;
        case 'approved':
            $statusBadge = '<span class="badge bg-info">Approved</span>';
            break;
        case 'completed':
            $statusBadge = '<span class="badge bg-success">Completed</span>';
            break;
        case 'rejected':
            $statusBadge = '<span class="badge bg-danger">Rejected</span>';
            break;
    }
    
    // Resolve payment screenshot path
    $imgPath = $row['payment_screenshot'] ?? '';
    $resolvedPath = '';
    if (!empty($imgPath)) {
        $filename = basename($imgPath);
        if (strpos($imgPath, 'super/') === 0) {
            $resolvedPath = substr($imgPath, 6); // Remove 'super/' -> uploads/payment/filename.jpg
        } else {
            $resolvedPath = $imgPath;
        }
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
                                <h4 class="page-title">View Purchase Details</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Display Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Back Button -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <a href="package_purchases.php" class="btn btn-secondary">
                                <i class="ri-arrow-left-line"></i> Back to Purchases
                            </a>
                        </div>
                    </div>

                    <!-- Purchase Details Card -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Purchase Information</h4>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <strong>Purchase ID:</strong> #<?php echo $row['id']; ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Status:</strong> <?php echo $statusBadge; ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Member Name:</strong> <?php echo htmlspecialchars($memberName); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Username:</strong> <?php echo htmlspecialchars($username); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Email:</strong> <?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Phone:</strong> <?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Package:</strong> <?php echo htmlspecialchars($row['package_name'] ?? 'N/A'); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Price:</strong> $<?php echo number_format($row['price'] ?? 0, 2); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Points:</strong> <?php echo number_format($row['points'] ?? 0); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Submitted:</strong> <?php echo date('F d, Y H:i', strtotime($row['created_at'])); ?>
                                        </div>
                                        <?php if ($row['approved_at']): ?>
                                        <div class="col-md-6 mb-3">
                                            <strong>Approved:</strong> <?php echo date('F d, Y H:i', strtotime($row['approved_at'])); ?>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($row['verified_at']): ?>
                                        <div class="col-md-6 mb-3">
                                            <strong>Verified:</strong> <?php echo date('F d, Y H:i', strtotime($row['verified_at'])); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Bank Account Info -->
                                    <?php if (!empty($row['bank_account']) || !empty($row['bank_name'])): ?>
                                    <hr>
                                    <h5 class="mb-3">Bank Account Information</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <strong>Bank Name:</strong> <?php echo htmlspecialchars($row['bank_name'] ?? 'N/A'); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Account Number:</strong> <?php echo htmlspecialchars($row['bank_account'] ?? 'N/A'); ?>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <strong>Account Holder:</strong> <?php echo htmlspecialchars($row['account_holder_name'] ?? 'N/A'); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Payment Screenshot -->
                                    <?php if (!empty($resolvedPath)): ?>
                                    <hr>
                                    <h5 class="mb-3">Payment Screenshot</h5>
                                    <div class="text-center">
                                        <img src="<?php echo htmlspecialchars($resolvedPath); ?>" alt="Payment Screenshot" 
                                             onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'300\'%3E%3Ctext x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dominant-baseline=\'middle\'%3EImage not found%3C/text%3E%3C/svg%3E';" 
                                             class="img-fluid mb-3" style="max-height: 600px; border: 1px solid #ddd; border-radius: 8px; cursor: pointer;" 
                                             onclick="window.open('<?php echo htmlspecialchars($resolvedPath); ?>', '_blank')">
                                        <div>
                                            <a href="<?php echo htmlspecialchars($resolvedPath); ?>" download="<?php echo htmlspecialchars(basename($imgPath)); ?>" class="btn btn-primary">
                                                <i class="ri-download-line"></i> Download Screenshot
                                            </a>
                                            <button type="button" class="btn btn-secondary" onclick="window.open('<?php echo htmlspecialchars($resolvedPath); ?>', '_blank')">
                                                <i class="ri-external-link-line"></i> Open in New Tab
                                            </button>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Admin Notes -->
                                    <?php if (!empty($row['admin_notes'])): ?>
                                    <hr>
                                    <h5 class="mb-3">Admin Notes</h5>
                                    <div class="alert alert-info">
                                        <?php echo nl2br(htmlspecialchars($row['admin_notes'])); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Activation Key Section -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h4 class="card-title">Alpha Key (Activation Key)</h4>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $keyUsed = !empty($row['verified_at']);
                                    ?>
                                    <?php if (!empty($row['activation_key'])): ?>
                                        <?php if ($keyUsed): ?>
                                            <!-- Key Has Been Used -->
                                            <div class="alert alert-secondary">
                                                <h5><i class="ri-checkbox-circle-line"></i> Activation Key Status</h5>
                                                <div class="mb-3">
                                                    <code style="font-size: 1.2rem; font-weight: bold; letter-spacing: 2px; opacity: 0.6; text-decoration: line-through;"><?php echo htmlspecialchars($row['activation_key']); ?></code>
                                                    <span class="badge bg-success ms-2">Used</span>
                                                </div>
                                                <div class="alert alert-info mb-0">
                                                    <i class="ri-information-line"></i> This activation key has been used by the member on <?php echo date('F d, Y H:i', strtotime($row['verified_at'])); ?>. Regeneration is disabled.
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <!-- Key Not Yet Used -->
                                            <div class="alert alert-success">
                                                <h5><i class="ri-key-line"></i> Current Activation Key</h5>
                                                <div class="mb-3">
                                                    <code style="font-size: 1.2rem; font-weight: bold; letter-spacing: 2px;"><?php echo htmlspecialchars($row['activation_key']); ?></code>
                                                    <button type="button" class="btn btn-sm btn-outline-primary ms-2" onclick="copyToClipboard('<?php echo htmlspecialchars($row['activation_key']); ?>')">
                                                        <i class="ri-file-copy-line"></i> Copy
                                                    </button>
                                                    <span class="badge bg-warning ms-2">Pending Activation</span>
                                                </div>
                                                <?php if ($row['status'] == 'approved'): ?>
                                                <form method="POST" class="mt-3">
                                                    <input type="hidden" name="purchase_id" value="<?php echo $purchase_id; ?>">
                                                    <div class="alert alert-warning">
                                                        <i class="ri-alert-line"></i> Regenerating will invalidate the current key. Continue?
                                                    </div>
                                                    <button type="submit" name="regenerate_key" class="btn btn-warning" onclick="return confirm('Are you sure you want to regenerate the activation key? The old key will be invalidated.');">
                                                        <i class="ri-refresh-line"></i> Regenerate Key
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="ri-alert-line"></i> No activation key has been generated yet.
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($row['status'] == 'pending'): ?>
                                        <form method="POST">
                                            <input type="hidden" name="purchase_id" value="<?php echo $purchase_id; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Admin Notes (Optional)</label>
                                                <textarea name="admin_notes" class="form-control" rows="3" placeholder="Add any notes about this approval..."><?php echo htmlspecialchars($row['admin_notes'] ?? ''); ?></textarea>
                                            </div>
                                            <div class="alert alert-info">
                                                <i class="ri-information-line"></i> A unique Alpha key will be automatically generated upon approval.
                                            </div>
                                            <button type="submit" name="approve_purchase" class="btn btn-success">
                                                <i class="ri-check-line"></i> Approve & Generate Alpha Key
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reject Upgrade Request -->
                    <?php if ($row['status'] == 'pending'):
                        // Fetch this user's current active (completed) package — NOT the pending one
                        $activeStmt = $connection->prepare("
                            SELECT pp.package_name, pp.price, pp.points, pp.verified_at
                            FROM package_purchases pp
                            WHERE pp.user_id = ?
                              AND pp.status = 'completed'
                              AND pp.verified_at IS NOT NULL
                              AND pp.id != ?
                            ORDER BY pp.verified_at DESC, pp.id DESC
                            LIMIT 1
                        ");
                        $activeStmt->bind_param("ii", $row['user_id'], $purchase_id);
                        $activeStmt->execute();
                        $activeResult = $activeStmt->get_result();
                        $activePackage = $activeResult->fetch_assoc();
                        $activeStmt->close();
                    ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card border-danger">
                                <div class="card-header bg-danger bg-opacity-10">
                                    <h4 class="card-title text-danger"><i class="ri-close-circle-line"></i> Reject Upgrade Request</h4>
                                </div>
                                <div class="card-body">

                                    <!-- Safety notice showing the member's current active package -->
                                    <div class="alert alert-warning d-flex align-items-start gap-3 mb-4">
                                        <i class="ri-shield-check-line fs-4 mt-1 text-warning"></i>
                                        <div>
                                            <strong>Safe to Reject — Active Package Protected</strong><br>
                                            <?php if ($activePackage): ?>
                                                This member's current active package is <strong><?php echo htmlspecialchars($activePackage['package_name']); ?></strong>
                                                ($<?php echo number_format($activePackage['price'], 2); ?> &bull; <?php echo number_format($activePackage['points']); ?> pts),
                                                active since <strong><?php echo date('M d, Y', strtotime($activePackage['verified_at'])); ?></strong>.
                                                <br><span class="text-success"><i class="ri-checkbox-circle-line"></i> Rejecting this upgrade request will <u>not</u> affect their existing active package.</span>
                                            <?php else: ?>
                                                This member has <strong>no previous active package</strong>. Rejecting this request will leave them with no active package.
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <form method="POST" onsubmit="return confirm('Reject this upgrade request? The member\'s existing active package will remain unchanged.');">
                                        <input type="hidden" name="purchase_id" value="<?php echo $purchase_id; ?>">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                                            <textarea name="admin_notes" class="form-control" rows="3" placeholder="e.g. Payment screenshot unclear, incorrect amount, etc." required></textarea>
                                            <div class="form-text">This reason will be recorded. The member can re-submit after correcting the issue.</div>
                                        </div>
                                        <button type="submit" name="reject_purchase" class="btn btn-danger">
                                            <i class="ri-close-line"></i> Reject Upgrade Request Only
                                        </button>
                                        <a href="package_purchases.php" class="btn btn-secondary ms-2">Cancel</a>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div> <!-- container -->
            </div> <!-- content -->
        </div> <!-- content-page -->
    </div> <!-- wrapper -->

    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                alert('Activation key copied to clipboard!');
            }, function() {
                // Fallback for older browsers
                const textarea = document.createElement('textarea');
                textarea.value = text;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                alert('Activation key copied to clipboard!');
            });
        }
    </script>

<?php include 'footer.php'; ?>
    <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>


</body>
</html>

