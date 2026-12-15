<!DOCTYPE html>
<html lang="en">

<head>
<?php include 'includes/header.php'; ?>
<?php
// Include database configuration
require_once 'users/config/config.php';

$page_title = "Register - Alpha Planet Bridge";
$page_description = "Join Alpha Planet Bridge and start your journey to financial freedom";

// Fetch countries from database
$countries = [];
try {
    $db = getDB();
    $stmt = $db->query("SELECT id, name, code FROM countries WHERE status = 'active' ORDER BY name");
    $countries = $stmt->fetchAll();
} catch (PDOException $e) {
    // If countries table doesn't exist, use empty array
    $countries = [];
}

// Registration handling
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    // Sanitize and validate input
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $referral_id_input = trim($_POST['referral_id'] ?? '');
    $position_id_input = trim($_POST['position_id'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $zone = trim($_POST['zone'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($first_name)) {
        $errors[] = "First name is required";
    }
    
    if (empty($middle_name)) {
        $errors[] = "Middle name is required";
    }
    
    if (empty($last_name)) {
        $errors[] = "Last name is required";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }
    
    if (empty($country)) {
        $errors[] = "Country is required";
    }
    
    // Validate referral_id and position_id - both are required
    $referral_id = null;
    $position_id = null;
    
    if (empty($referral_id_input)) {
        $errors[] = "Referral ID is required";
    } else {
        try {
            $db = getDB();
            $refStmt = $db->prepare("
                SELECT DISTINCT u.id, u.username, up.first_name, up.middle_name, up.last_name 
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                INNER JOIN package_purchases pp ON u.id = pp.user_id
                WHERE (u.id = ? OR u.username = ?) 
                  AND u.status = 'active'
                  AND pp.verified_at IS NOT NULL
                LIMIT 1
            ");
            $refStmt->execute([$referral_id_input, $referral_id_input]);
            $refUser = $refStmt->fetch();
            if ($refUser) {
                $referral_id = $refUser['id'];
            } else {
                $errors[] = "Referral ID '$referral_id_input' does not exist, is not active, or has not activated a package";
            }
        } catch (PDOException $e) {
            $errors[] = "Error validating referral ID: " . $e->getMessage();
        }
    }
    
    if (empty($position_id_input)) {
        $errors[] = "Position ID is required";
    } else {
        try {
            $db = getDB();
            // Check if position_id exists, is active, and has activated a package
            $posStmt = $db->prepare("
                SELECT DISTINCT u.id, u.username, up.first_name, up.middle_name, up.last_name 
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                INNER JOIN package_purchases pp ON u.id = pp.user_id
                WHERE (u.id = ? OR u.username = ?) 
                  AND u.status = 'active'
                  AND pp.verified_at IS NOT NULL
                LIMIT 1
            ");
            $posStmt->execute([$position_id_input, $position_id_input]);
            $posUser = $posStmt->fetch();
            if ($posUser) {
                // Check if position_id has been used less than 4 times
                $usageStmt = $db->prepare("SELECT COUNT(*) as usage_count FROM position_id_usage WHERE position_id = ?");
                $usageStmt->execute([$posUser['id']]);
                $usage = $usageStmt->fetch();
                if ($usage && $usage['usage_count'] >= 4) {
                    $errors[] = "Position ID '$position_id_input' has already been used maximum times (4)";
                } else {
                    $position_id = $posUser['id'];
                }
            } else {
                $errors[] = "Position ID '$position_id_input' does not exist, is not active, or has not activated a package";
            }
        } catch (PDOException $e) {
            $errors[] = "Error validating position ID: " . $e->getMessage();
        }
    }
    
    // Check if email already exists
    if (empty($errors)) {
        try {
            $db = getDB();
            $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                $errors[] = "Email already exists";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            $db = getDB();
            
            // Ensure tables and columns exist
            try {
                // Create position_id_usage table if it doesn't exist
                $db->exec("CREATE TABLE IF NOT EXISTS position_id_usage (
                    id INT PRIMARY KEY AUTO_INCREMENT,
                    position_id INT NOT NULL COMMENT 'User ID whose position_id is being used',
                    used_by_user_id INT NOT NULL COMMENT 'User ID who is using this position_id',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (position_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (used_by_user_id) REFERENCES users(id) ON DELETE CASCADE,
                    UNIQUE KEY unique_position_user (position_id, used_by_user_id),
                    INDEX idx_position_id (position_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                
                // Add columns to users table
                $checkColumns = $db->query("SHOW COLUMNS FROM users LIKE 'referral_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE users ADD COLUMN referral_id INT NULL AFTER sponsor_id");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM users LIKE 'position_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE users ADD COLUMN position_id INT NULL AFTER referral_id");
                }
                
                // Add columns to user_profiles table
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'middle_name'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN middle_name VARCHAR(50) NOT NULL AFTER first_name");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'referral_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN referral_id VARCHAR(50) NULL AFTER phone");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'position_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN position_id VARCHAR(50) NULL AFTER referral_id");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'country_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN country_id INT NULL AFTER position_id");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'branch_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN branch_id INT NULL AFTER country_id");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'region_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN region_id INT NULL AFTER branch_id");
                }
                
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'zone_id'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN zone_id INT NULL AFTER region_id");
                }
            } catch (PDOException $e) {
                // Columns might already exist or error occurred, continue
                error_log("Migration check error: " . $e->getMessage());
            }
            
            $db->beginTransaction();
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Use referral_id as sponsor_id if provided and valid
            $sponsor_id = null;
            if (!empty($referral_id)) {
                $sponsor_id = $referral_id;
            }
            
            // Convert country/branch/region/zone names to IDs
            $country_id = null;
            $branch_id = null;
            $region_id = null;
            $zone_id = null;
            
            if (!empty($country)) {
                $countryStmt = $db->prepare("SELECT id FROM countries WHERE name = ? AND status = 'active' LIMIT 1");
                $countryStmt->execute([$country]);
                $countryData = $countryStmt->fetch();
                if ($countryData) {
                    $country_id = $countryData['id'];
                }
            }
            
            if (!empty($branch) && $country_id) {
                $branchStmt = $db->prepare("SELECT id FROM branches WHERE name = ? AND country_id = ? AND status = 'active' LIMIT 1");
                $branchStmt->execute([$branch, $country_id]);
                $branchData = $branchStmt->fetch();
                if ($branchData) {
                    $branch_id = $branchData['id'];
                }
            }
            
            if (!empty($region) && $country_id) {
                $regionStmt = $db->prepare("SELECT id FROM regions WHERE name = ? AND country_id = ? AND status = 'active' LIMIT 1");
                $regionStmt->execute([$region, $country_id]);
                $regionData = $regionStmt->fetch();
                if ($regionData) {
                    $region_id = $regionData['id'];
                }
            }
            
            if (!empty($zone) && $region_id) {
                $zoneStmt = $db->prepare("SELECT id FROM zones WHERE name = ? AND region_id = ? AND status = 'active' LIMIT 1");
                $zoneStmt->execute([$zone, $region_id]);
                $zoneData = $zoneStmt->fetch();
                if ($zoneData) {
                    $zone_id = $zoneData['id'];
                }
            }
            
            // Insert into users table (without username first, we'll update it after getting user_id)
            $userStmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, role, status, sponsor_id, referral_id, position_id) 
                VALUES (?, ?, ?, 'user', 'active', ?, ?, ?)
            ");
            $tempUsername = 'temp_' . time(); // Temporary username
            $userStmt->execute([$tempUsername, $email, $password_hash, $sponsor_id, $referral_id, $position_id]);
            $user_id = $db->lastInsertId();
            
            // Generate position_id code: first 3 letters of first name + first 3 letters of middle name + user ID
            $firstThree = strtoupper(substr($first_name, 0, 3));
            $middleThree = strtoupper(substr($middle_name, 0, 3));
            $generated_position_id = $firstThree . $middleThree . $user_id;
            
            // Update username with generated position_id
            $updateUsernameStmt = $db->prepare("UPDATE users SET username = ? WHERE id = ?");
            $updateUsernameStmt->execute([$generated_position_id, $user_id]);
            
            // Insert into user_profiles table with IDs
            $profileStmt = $db->prepare("
                INSERT INTO user_profiles (user_id, first_name, middle_name, last_name, phone, referral_id, position_id, country_id, branch_id, region_id, zone_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $profileStmt->execute([
                $user_id, 
                $first_name, 
                $middle_name, 
                $last_name, 
                $phone, 
                $referral_id ?: null, 
                $position_id ?: null, 
                $country_id, 
                $branch_id, 
                $region_id, 
                $zone_id
            ]);
            
            // Track position_id usage if position_id was provided
            if (!empty($position_id)) {
                $trackStmt = $db->prepare("INSERT INTO position_id_usage (position_id, used_by_user_id) VALUES (?, ?)");
                $trackStmt->execute([$position_id, $user_id]);
            }
            
            // Create wallet for user
            $walletStmt = $db->prepare("
                INSERT INTO wallets (user_id, balance, total_earned, total_withdrawn) 
                VALUES (?, 0.00, 0.00, 0.00)
            ");
            $walletStmt->execute([$user_id]);
            
            $db->commit();
            
            // Successful registration - generated username is the position_id code
            $generated_username = $generated_position_id;
            $success_message = "Registration successful! Your username is: {$generated_username}. You can now log in.";

            // Send welcome email using PHPMailer if available
            try {
                // Helper: write to email log file
                $emailLogPath = __DIR__ . '/users/logs/email.log';
                $emailLogDir  = dirname($emailLogPath);
                if (!is_dir($emailLogDir)) {
                    @mkdir($emailLogDir, 0775, true);
                }
                $logEmail = function (string $message) use ($emailLogPath) {
                    $timestamp = date('Y-m-d H:i:s');
                    @file_put_contents($emailLogPath, "[$timestamp] $message" . PHP_EOL, FILE_APPEND);
                };

                $vendorAutoload = __DIR__ . '/users/vendor/autoload.php';
                if (file_exists($vendorAutoload)) {
                    require_once $vendorAutoload;
                } else {
                    $logEmail('vendor/autoload.php not found; cannot load PHPMailer.');
                }

                // Load email config from secure location
                $emailConfig = [];
                $emailConfigPath = __DIR__ . '/users/secret/email_config.php';
                if (file_exists($emailConfigPath)) {
                    $tmp = include $emailConfigPath;
                    if (is_array($tmp)) {
                        $emailConfig = $tmp;
                    }
                }

                if (class_exists('\PHPMailer\PHPMailer\PHPMailer') && !empty($emailConfig)) {
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->CharSet = 'UTF-8';

                    // Use Gmail SMTP with credentials from config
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
                    $mail->addAddress($email, $first_name . ' ' . $last_name);

                    $mail->isHTML(true);
                    $mail->Subject = 'Welcome to Alpha Planet Bridge';

                    $fullNameEsc = htmlspecialchars($first_name . ' ' . $last_name);
                    $usernameEsc = htmlspecialchars($generated_username);

                    $mail->Body = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome to Alpha Planet Bridge</title>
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
            max-width: 600px;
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
            padding: 24px 32px;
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
        .highlight-box {
            margin: 16px 0;
            padding: 14px 16px;
            border-radius: 12px;
            background: #fef9c3;
            border: 1px solid #fde68a;
        }
        .highlight-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #92400e;
            margin-bottom: 4px;
        }
        .highlight-value {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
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
        .email-footer {
            padding: 16px 32px 20px;
            background-color: #fffbeb;
            text-align: center;
            font-size: 11px;
            color: #6b7280;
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
                <h1>Welcome to Alpha Planet Bridge</h1>
            </div>
            <div class="email-body">
                <h2>Hello, ' . $fullNameEsc . ' 👋</h2>
                <p>We\'re excited to have you on board. Your Alpha Planet Bridge account has been created successfully.</p>

                <div class="highlight-box">
                    <div class="highlight-label">Your Login Username</div>
                    <div class="highlight-value">' . $usernameEsc . '</div>
                </div>

                <p>Please keep this username safe. You will use it, together with your password, to log in to your dashboard and continue your setup.</p>

                <div class="cta">
                    <a href="' . htmlspecialchars((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . ($_SERVER['HTTP_HOST'] ?? "") . "/users/login.php") . '" target="_blank">
                        Go to Login
                    </a>
                </div>

                <p style="margin-top: 18px;">If you did not create this account, please ignore this email or contact our support team.</p>

                <p style="margin-top: 16px;">With appreciation,<br><strong>Alpha Planet Bridge Team</strong></p>
            </div>
            <div class="email-footer">
                &copy; ' . date('Y') . ' Alpha Planet Bridge. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>';

                    $mail->AltBody = "Dear {$first_name} {$last_name},\n\nWelcome to Alpha Planet Bridge! Your account has been created successfully.\n\nYour login username: {$generated_username}\n\nYou can now log in to your dashboard.\n\nBest regards,\nAlpha Planet Bridge Team";

                    $mail->send();
                    $logEmail("Welcome email sent to {$email} (username: {$generated_username}).");
                } else {
                    $logEmail('PHPMailer or email config not available; skipping welcome email.');
                }
            } catch (Throwable $mailException) {
                // Do not block registration on mail issues; just log for debugging
                $logEmail('Welcome email error: ' . $mailException->getMessage());
            }

            // Clear form data
            $_POST = array();
            
        } catch (PDOException $e) {
            if (isset($db)) {
                $db->rollBack();
            }
            $error_message = "Registration failed: " . $e->getMessage();
            // Log error for debugging
            error_log("Registration error: " . $e->getMessage());
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>


</head>

<body>

<div class="page-wrapper">
    <!-- Preloader -->
    
    
    <!-- Modern Registration Section -->
    <section class="modern-register-section">
        <style>
            body {
                margin: 0;
                padding: 0;
                overflow-x: hidden;
                background: #f0b21f;
            }
            .page-wrapper {
                margin: 0;
                padding: 0;
            }
            .modern-register-section {
                min-height: 100vh;
                background: #f0b21f;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 40px 20px;
                position: relative;
            }
            .register-container {
                width: 100%;
                max-width: 600px;
                margin: 0 auto;
            }
            .register-logo {
                display: flex;
                align-items: center;
                margin-bottom: 24px;
                padding-bottom: 24px;
                border-bottom: 1px solid #e5e7eb;
            }
            .register-logo-icon {
                width: 40px;
                height: 40px;
                border-radius: 8px;
                background: linear-gradient(135deg, #2a2273 0%, #1a1549 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                margin-right: 12px;
                position: relative;
            }
            .register-logo-icon::before {
                content: '▶';
                color: white;
                font-size: 16px;
                position: absolute;
                left: 50%;
                top: 50%;
                transform: translate(-40%, -50%);
            }
            .register-logo-text {
                color: #2a2273;
                font-size: 24px;
                font-weight: 700;
            }
            .register-header {
                margin-bottom: 24px;
            }
            .register-header h1 {
                color: #2a2273;
                font-size: 28px;
                font-weight: 700;
                margin-bottom: 12px;
                line-height: 1.2;
            }
            .register-header p {
                color: #1f2937;
                font-size: 16px;
                margin-bottom: 0;
                line-height: 1.6;
            }
            .register-header a {
                color: #2a2273;
                text-decoration: none;
                font-weight: 600;
            }
            .register-header a:hover {
                text-decoration: underline;
            }
            .register-form-panel {
                background: #ffffff;
                border-radius: 12px;
                padding: 32px;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            }
            .register-form-group {
                margin-bottom: 20px;
            }
            .register-form-group.full-width {
                grid-column: 1 / -1;
            }
            .register-form-group label {
                display: block;
                color: #1f2937;
                font-size: 14px;
                font-weight: 500;
                margin-bottom: 8px;
            }
            .register-form-group input,
            .register-form-group select {
                width: 100%;
                padding: 12px 16px;
                background: #f9fafb;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                color: #1f2937;
                font-size: 14px;
                transition: all 0.3s ease;
                box-sizing: border-box;
            }
            .register-form-group input:focus,
            .register-form-group select:focus {
                outline: none;
                border-color: #2a2273;
                background: #ffffff;
                box-shadow: 0 0 0 3px rgba(42, 34, 115, 0.1);
            }
            .register-form-group input::placeholder {
                color: #9ca3af;
            }
            /* Two-column layout - maintains on all screen sizes including mobile */
            .register-form-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 16px;
                margin-bottom: 0;
            }
            /* Ensure inputs maintain two columns even on small screens */
            @media (max-width: 480px) {
                .register-form-row {
                    grid-template-columns: 1fr 1fr;
                    gap: 12px;
                }
                .register-form-group input,
                .register-form-group select {
                    font-size: 13px;
                    padding: 10px 12px;
                }
                .register-form-panel {
                    padding: 24px 16px;
                }
            }
            /* For very small screens (below 360px), keep two columns but reduce gap further */
            @media (max-width: 360px) {
                .register-form-row {
                    gap: 8px;
                }
                .register-form-group {
                    margin-bottom: 16px;
                }
            }
            .register-form-group small {
                display: block;
                color: #6b7280;
                font-size: 12px;
                margin-top: 6px;
            }
            .register-separator {
                display: flex;
                align-items: center;
                margin: 24px 0;
                color: #6b7280;
                font-size: 14px;
            }
            .register-separator::before,
            .register-separator::after {
                content: '';
                flex: 1;
                height: 1px;
                background: #e5e7eb;
            }
            .register-separator span {
                padding: 0 16px;
            }
            .social-login-buttons {
                display: flex;
                flex-direction: column;
                gap: 12px;
                margin-bottom: 24px;
            }
            .social-login-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 12px 16px;
                background: #f9fafb;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                color: #374151;
                font-size: 14px;
                cursor: pointer;
                transition: all 0.3s ease;
                text-decoration: none;
                width: 100%;
            }
            .social-login-btn:hover {
                background: #f3f4f6;
                border-color: #9ca3af;
            }
            .social-login-btn svg {
                width: 20px;
                height: 20px;
                margin-right: 12px;
            }
            .register-checkbox-group {
                display: flex;
                align-items: flex-start;
                margin-bottom: 16px;
            }
            .register-checkbox-group input[type="checkbox"] {
                width: 18px;
                height: 18px;
                margin-right: 12px;
                margin-top: 2px;
                cursor: pointer;
                flex-shrink: 0;
            }
            .register-checkbox-group label {
                color: #374151;
                font-size: 14px;
                line-height: 1.6;
                cursor: pointer;
            }
            .register-checkbox-group a {
                color: #2a2273;
                text-decoration: none;
                font-weight: 600;
            }
            .register-checkbox-group a:hover {
                text-decoration: underline;
            }
            .register-submit-btn {
                width: 100%;
                padding: 14px;
                background: #2a2273;
                color: white;
                border: none;
                border-radius: 8px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                margin-top: 8px;
            }
            .register-submit-btn:hover {
                background: #1a1549;
            }
            .register-alert {
                padding: 16px;
                border-radius: 8px;
                margin-bottom: 24px;
                font-size: 14px;
            }
            .register-alert-success {
                background: rgba(34, 197, 94, 0.1);
                color: #059669;
                border: 1px solid rgba(34, 197, 94, 0.3);
            }
            .register-alert-danger {
                background: rgba(239, 68, 68, 0.1);
                color: #dc2626;
                border: 1px solid rgba(239, 68, 68, 0.3);
            }
            .register-alert a {
                color: inherit;
                text-decoration: underline;
            }
            #password-match {
                margin-top: 6px;
                font-size: 12px;
            }
            .autocomplete-results {
                position: absolute;
                background: white;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                max-height: 200px;
                overflow-y: auto;
                z-index: 1000;
                width: 100%;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                display: none;
                margin-top: 2px;
            }
            .autocomplete-results .result-item {
                padding: 10px 16px;
                cursor: pointer;
                border-bottom: 1px solid #f3f4f6;
            }
            .autocomplete-results .result-item:hover {
                background: #f9fafb;
            }
            .autocomplete-results .result-item:last-child {
                border-bottom: none;
            }
            .register-form-group {
                position: relative;
            }
            .validation-status {
                display: block;
                margin-top: 6px;
                font-size: 12px;
            }
            .validation-status.success {
                color: #059669;
            }
            .validation-status.error {
                color: #dc2626;
            }
        </style>
        
        <div class="register-container">
            <div class="register-form-panel">
                <div class="register-logo" style="text-align: center;" >
                    <img src="images/register.png" alt="Alpha Planet Bridge" style="width: 25%; margin: 0 auto; display: block;">
                </div>
                
                <div class="register-header">
                    <h1 style="text-align: center;">Create your Account</h1>
                    <p style="text-align: center;">Start your journey to financial freedom. Already have an account? <a href="users/login.php">Login here.</a></p>
                </div>
                
                <?php if (!empty($success_message)): ?>
                    <div class="register-alert register-alert-success">
                        <strong>Success!</strong> <?php echo $success_message; ?>
                        <?php if (strpos($success_message, 'successful') !== false): ?>
                            <br><a href="users/login.php">Click here to login</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($error_message)): ?>
                    <div class="register-alert register-alert-danger">
                        <strong>Error!</strong> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" action="" id="register-form">
                    <div class="register-form-row">
                        <div class="register-form-group">
                            <label>FIRST NAME <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="first_name" placeholder="First Name" required
                                   value="<?php echo isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : ''; ?>">
                        </div>
                        
                        <div class="register-form-group">
                            <label>MIDDLE NAME <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="middle_name" placeholder="Middle Name" required
                                   value="<?php echo isset($_POST['middle_name']) ? htmlspecialchars($_POST['middle_name']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="register-form-row">
                        <div class="register-form-group">
                            <label>LAST NAME <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="last_name" placeholder="Last Name" required
                                   value="<?php echo isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : ''; ?>">
                        </div>
                        
                        <div class="register-form-group">
                            <label>PHONE <span style="color: #ef4444;">*</span></label>
                            <input type="tel" name="phone" placeholder="Phone Number" required
                                   value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="register-form-row">
                        <div class="register-form-group">
                            <label>REFERRAL ID <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="referral_id" id="referral_id_input" placeholder="Type username or ID to search" autocomplete="off" required
                                   value="<?php echo isset($_POST['referral_id']) ? htmlspecialchars($_POST['referral_id']) : ''; ?>">
                            <div id="referral_id_results" class="autocomplete-results"></div>
                            <small id="referral_id_status" class="validation-status"></small>
                        </div>
                        
                        <div class="register-form-group">
                            <label>POSITION ID <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="position_id" id="position_id_input" placeholder="Type username or ID to search" autocomplete="off" required
                                   value="<?php echo isset($_POST['position_id']) ? htmlspecialchars($_POST['position_id']) : ''; ?>">
                            <div id="position_id_results" class="autocomplete-results"></div>
                            <small id="position_id_status" class="validation-status"></small>
                        </div>
                    </div>
                    
                    <div class="register-form-row">
                        <div class="register-form-group">
                            <label>Select Country <span style="color: #ef4444;">*</span></label>
                            <select name="country" id="country_select" style="color: #1f2937;" required>
                                <option value="">Choose a country</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?= htmlspecialchars($country['name']) ?>" data-country-id="<?= $country['id'] ?>">
                                        <?= htmlspecialchars($country['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="register-form-group">
                            <label>Select Branch</label>
                            <select name="branch" id="branch_select" style="color: #1f2937;">
                                <option value="">Choose a branch</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="register-form-row">
                        <div class="register-form-group">
                            <label>Select Region</label>
                            <select name="region" id="region_select" style="color: #1f2937;">
                                <option value="">Choose a region</option>
                            </select>
                        </div>
                        
                        <div class="register-form-group">
                            <label>Select Zone</label>
                            <select name="zone" id="zone_select" style="color: #1f2937;">
                                <option value="">Choose a zone</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="register-form-row">
                        <div class="register-form-group full-width">
                            <label>EMAIL <span style="color: #ef4444;">*</span></label>
                            <input type="email" name="email" placeholder="name@company.com" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="register-form-row">
                    <div class="register-form-group">
                            <label>PASSWORD <span style="color: #ef4444;">*</span></label>
                            <input type="password" name="password" id="password" placeholder="••••••••" required minlength="6">
                        </div>
                        <div class="register-form-group">
                            <label>CONFIRM PASSWORD <span style="color: #ef4444;">*</span></label>
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="••••••••" required>
                            <small id="password-match" class="form-text"></small>
                        </div>
                        <div class="register-form-group"></div>
                    </div>
                    
                    
                    <div class="register-checkbox-group">
                        <input type="checkbox" name="terms" id="terms" required>
                        <label for="terms">By signing up, you are creating an Alpha Planet Bridge account, and you agree to Alpha Planet Bridge's <a href="#">Terms of Use</a> and <a href="#">Privacy Policy</a>.</label>
                    </div>
                    
                    
                    
                    <button type="submit" name="register" class="register-submit-btn">Create an account</button>
                </form>
            </div>
        </div>
    </section>


</div>
<!--End pagewrapper-->

<!-- Scroll To Top -->
<div class="scroll-to-top scroll-to-target" data-target="html"><span class="fa fa-arrow-circle-up"></span></div>

<script src="js/jquery.js"></script>
<script src="js/popper.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.mCustomScrollbar.concat.min.js"></script>
<script src="js/jquery.fancybox.js"></script>
<script src="js/appear.js"></script>
<script src="js/owl.js"></script>
<script src="js/wow.js"></script>
<script src="js/jquery-ui.js"></script>
<script src="js/script.js"></script>
<script src="js/custom-script.js"></script>

<script>
    // Password match validation and synchronized dropdowns
    document.addEventListener('DOMContentLoaded', function() {
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const matchMessage = document.getElementById('password-match');
        const countrySelect = document.getElementById('country_select');
        const branchSelect = document.getElementById('branch_select');
        const regionSelect = document.getElementById('region_select');
        const zoneSelect = document.getElementById('zone_select');
        
        function checkPasswordMatch() {
            if (confirmPassword.value === '') {
                matchMessage.textContent = '';
                matchMessage.style.color = '';
                return;
            }
            
            if (password.value === confirmPassword.value) {
                matchMessage.textContent = '✓ Passwords match';
                matchMessage.style.color = '#28a745';
            } else {
                matchMessage.textContent = '✗ Passwords do not match';
                matchMessage.style.color = '#dc3545';
            }
        }
        
        password.addEventListener('input', checkPasswordMatch);
        confirmPassword.addEventListener('input', checkPasswordMatch);
        
        // Handle Country selection - populate Branches and Regions
        countrySelect.addEventListener('change', function() {
            const countryId = this.options[this.selectedIndex].getAttribute('data-country-id');
            const countryName = this.value;
            
            // Clear branches, regions, and zones
            branchSelect.innerHTML = '<option value="">Choose a branch</option>';
            regionSelect.innerHTML = '<option value="">Choose a region</option>';
            zoneSelect.innerHTML = '<option value="">Choose a zone</option>';
            
            if (countryId) {
                // Fetch branches for selected country
                fetch('api/get_branches.php?country_id=' + countryId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.branches) {
                            data.branches.forEach(function(branch) {
                                const option = document.createElement('option');
                                option.value = branch.name;
                                option.textContent = branch.name;
                                branchSelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error loading branches:', error);
                    });
                
                // Fetch regions for selected country
                fetch('api/get_regions_public.php?country_id=' + countryId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.regions) {
                            data.regions.forEach(function(region) {
                                const option = document.createElement('option');
                                option.value = region.name;
                                option.setAttribute('data-region-id', region.id);
                                option.textContent = region.name;
                                regionSelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error loading regions:', error);
                    });
            }
        });
        
        // Handle Region selection - populate Zones
        regionSelect.addEventListener('change', function() {
            const regionId = this.options[this.selectedIndex].getAttribute('data-region-id');
            
            // Clear zones
            zoneSelect.innerHTML = '<option value="">Choose a zone</option>';
            
            if (regionId) {
                // Fetch zones for selected region
                fetch('api/get_zones_public.php?region_id=' + regionId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.zones) {
                            data.zones.forEach(function(zone) {
                                const option = document.createElement('option');
                                option.value = zone.name;
                                option.textContent = zone.name;
                                zoneSelect.appendChild(option);
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error loading zones:', error);
                    });
            }
        });
        
        // Form validation
        document.getElementById('register-form').addEventListener('submit', function(e) {
            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.value.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });
        
        function validateUserField(inputEl, statusEl, checkPositionUsage = false) {
            const value = inputEl.value.trim();
            if (!value) {
                statusEl.textContent = '';
                statusEl.className = 'validation-status';
                return;
            }

            fetch('api/search_users.php?q=' + encodeURIComponent(value))
                .then(response => response.json())
                .then(data => {
                    if (data.success && Array.isArray(data.users)) {
                        const lowerValue = value.toLowerCase();
                        const matchedUser = data.users.find(user => 
                            user.username.toLowerCase() === lowerValue || String(user.id) === value
                        ) || data.users[0];

                        if (matchedUser) {
                            const displayName = matchedUser.full_name ? matchedUser.full_name : matchedUser.username;
                            statusEl.textContent = '✓ ' + displayName;
                            statusEl.className = 'validation-status success';

                            if (checkPositionUsage) {
                                fetch('api/check_position_usage.php?position_id=' + matchedUser.id)
                                    .then(response => response.json())
                                    .then(usageData => {
                                        if (usageData.success) {
                                            if (usageData.usage_count >= 4) {
                                                statusEl.textContent = '✗ Position ID has been used maximum times (4)';
                                                statusEl.className = 'validation-status error';
                                            } else {
                                                statusEl.textContent = '✓ ' + displayName + ' (Used: ' + usageData.usage_count + '/4)';
                                                statusEl.className = 'validation-status success';
                                            }
                                        }
                                    });
                            }
                        } else {
                            statusEl.textContent = '✗ User does not exist';
                            statusEl.className = 'validation-status error';
                        }
                    } else {
                        statusEl.textContent = '✗ User does not exist';
                        statusEl.className = 'validation-status error';
                    }
                })
                .catch(() => {
                    statusEl.textContent = 'Error validating user';
                    statusEl.className = 'validation-status error';
                });
        }

        // Autocomplete functionality for Referral ID
        const referralInput = document.getElementById('referral_id_input');
        const referralResults = document.getElementById('referral_id_results');
        const referralStatus = document.getElementById('referral_id_status');
        let referralTimeout;
        
        referralInput.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(referralTimeout);
            
            if (query.length < 1) {
                referralResults.style.display = 'none';
                referralStatus.textContent = '';
                return;
            }
            
            referralTimeout = setTimeout(function() {
                fetch('api/search_users.php?q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.users) {
                            referralResults.innerHTML = '';
                            if (data.users.length > 0) {
                                data.users.forEach(function(user) {
                                    const displayName = user.full_name ? user.full_name : user.username;
                                    const item = document.createElement('div');
                                    item.className = 'result-item';
                                    item.textContent = displayName + ' (Username: ' + user.username + ', ID: ' + user.id + ')';
                                    item.onclick = function() {
                                        referralInput.value = user.username;
                                        referralResults.style.display = 'none';
                                        referralStatus.textContent = '✓ ' + displayName;
                                        referralStatus.className = 'validation-status success';
                                    };
                                    referralResults.appendChild(item);
                                });
                                referralResults.style.display = 'block';
                            } else {
                                referralStatus.textContent = '✗ User does not exist';
                                referralStatus.className = 'validation-status error';
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            }, 300);
        });
        
        // Hide dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!referralInput.contains(e.target) && !referralResults.contains(e.target)) {
                referralResults.style.display = 'none';
            }
        });

        referralInput.addEventListener('blur', function() {
            validateUserField(referralInput, referralStatus, false);
        });
        
        // Autocomplete functionality for Position ID
        const positionInput = document.getElementById('position_id_input');
        const positionResults = document.getElementById('position_id_results');
        const positionStatus = document.getElementById('position_id_status');
        let positionTimeout;
        
        positionInput.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(positionTimeout);
            
            if (query.length < 1) {
                positionResults.style.display = 'none';
                positionStatus.textContent = '';
                return;
            }
            
            positionTimeout = setTimeout(function() {
                fetch('api/search_users.php?q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.users) {
                            positionResults.innerHTML = '';
                            if (data.users.length > 0) {
                                data.users.forEach(function(user) {
                                    const displayName = user.full_name ? user.full_name : user.username;
                                    const item = document.createElement('div');
                                    item.className = 'result-item';
                                    item.textContent = displayName + ' (Username: ' + user.username + ', ID: ' + user.id + ')';
                                    item.onclick = function() {
                                        positionInput.value = user.username;
                                        positionResults.style.display = 'none';
                                        // Check position usage limit
                                        fetch('api/check_position_usage.php?position_id=' + user.id)
                                            .then(response => response.json())
                                            .then(usageData => {
                                                if (usageData.success) {
                                                    if (usageData.usage_count >= 4) {
                                                        positionStatus.textContent = '✗ Position ID has been used maximum times (4)';
                                                        positionStatus.className = 'validation-status error';
                                                    } else {
                                                        positionStatus.textContent = '✓ ' + displayName + ' (Used: ' + usageData.usage_count + '/4)';
                                                        positionStatus.className = 'validation-status success';
                                                    }
                                                }
                                            });
                                    };
                                    positionResults.appendChild(item);
                                });
                                positionResults.style.display = 'block';
                            } else {
                                positionStatus.textContent = '✗ User does not exist';
                                positionStatus.className = 'validation-status error';
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            }, 300);
        });
        
        // Hide dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!positionInput.contains(e.target) && !positionResults.contains(e.target)) {
                positionResults.style.display = 'none';
            }
        });

        positionInput.addEventListener('blur', function() {
            validateUserField(positionInput, positionStatus, true);
        });
    });
</script>

</body>
</html>

