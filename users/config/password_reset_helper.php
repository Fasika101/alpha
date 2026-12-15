<?php
/**
 * Password Reset Helper Functions
 */

require_once __DIR__ . '/config.php';

/**
 * Log password reset email errors to file
 * 
 * @param string $message Error message
 * @param array $context Additional context (email, user_id, reset_code, etc.)
 * @return bool Success status
 */
function logPasswordResetEmailError($message, $context = []) {
    try {
        // Determine log file path
        $logDir = __DIR__ . '/../logs';
        $logFile = $logDir . '/password_reset_email_errors.log';
        
        // Create logs directory if it doesn't exist
        if (!is_dir($logDir)) {
            if (!@mkdir($logDir, 0755, true)) {
                // If directory creation fails, try to log to PHP error log instead
                error_log("Password reset error (log dir creation failed): " . $message);
                return false;
            }
        }
        
        // Check if directory is writable
        if (!is_writable($logDir)) {
            error_log("Password reset error (log dir not writable): " . $message);
            return false;
        }
        
        // Prepare log entry
        $timestamp = date('Y-m-d H:i:s');
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        
        $logEntry = "[{$timestamp}] [IP: {$ipAddress}] {$message}";
        
        // Add context information
        if (!empty($context)) {
            $contextParts = [];
            foreach ($context as $key => $value) {
                // Don't log sensitive information like passwords
                if (in_array(strtolower($key), ['password', 'reset_code'])) {
                    $contextParts[] = "{$key}: " . (is_string($value) ? substr($value, 0, 3) . '***' : '***');
                } else {
                    $contextParts[] = "{$key}: " . (is_array($value) ? json_encode($value) : $value);
                }
            }
            if (!empty($contextParts)) {
                $logEntry .= " | Context: " . implode(', ', $contextParts);
            }
        }
        
        $logEntry .= PHP_EOL;
        
        // Write to log file
        @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        return true;
    } catch (Exception $e) {
        // Fallback to PHP error_log if file logging fails
        error_log("Password reset email log failed: " . $e->getMessage() . " | Original error: " . $message);
        return false;
    }
}

/**
 * Generate alphanumeric reset code (6 characters)
 */
function generateResetCode() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return strtoupper($code); // Always return uppercase
}

/**
 * Send password reset code email
 */
function sendPasswordResetEmail($email, $resetCode, $userName = '') {
    try {
        // Use the same path structure as register.php
        // register.php uses: __DIR__ . '/users/vendor/autoload.php'
        // Since we're in users/config/, we need: __DIR__ . '/../vendor/autoload.php'
        // Or from main folder: dirname(__DIR__, 2) . '/users/vendor/autoload.php'
        
        $vendorAutoload1 = __DIR__ . '/../vendor/autoload.php'; // users/vendor/autoload.php
        $vendorAutoload2 = dirname(__DIR__, 2) . '/users/vendor/autoload.php'; // From main folder
        
        if (file_exists($vendorAutoload1)) {
            require_once $vendorAutoload1;
        } elseif (file_exists($vendorAutoload2)) {
            require_once $vendorAutoload2;
        } else {
            $errorMsg = 'PHPMailer not found at: ' . $vendorAutoload1 . ' or ' . $vendorAutoload2;
            logPasswordResetEmailError($errorMsg, [
                'email' => $email,
                'user_name' => $userName,
                'error_type' => 'PHPMailer not found'
            ]);
            return ['success' => false, 'message' => $errorMsg];
        }

        // Load email config - same path as register.php
        // register.php uses: __DIR__ . '/users/secret/email_config.php'
        $emailConfig = [];
        $emailConfigPath1 = __DIR__ . '/../secret/email_config.php'; // users/secret/email_config.php
        $emailConfigPath2 = dirname(__DIR__, 2) . '/users/secret/email_config.php'; // From main folder
        
        if (file_exists($emailConfigPath1)) {
            $tmp = include $emailConfigPath1;
            if (is_array($tmp)) {
                $emailConfig = $tmp;
            }
        } elseif (file_exists($emailConfigPath2)) {
            $tmp = include $emailConfigPath2;
            if (is_array($tmp)) {
                $emailConfig = $tmp;
            }
        }
        
        if (empty($emailConfig)) {
            $errorMsg = 'Email config not found at: ' . $emailConfigPath1 . ' or ' . $emailConfigPath2;
            logPasswordResetEmailError($errorMsg, [
                'email' => $email,
                'user_name' => $userName,
                'error_type' => 'Email config not found',
                'config_path_1' => $emailConfigPath1,
                'config_path_2' => $emailConfigPath2
            ]);
            return ['success' => false, 'message' => $errorMsg];
        }

        if (!class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            $errorMsg = 'PHPMailer class not available';
            logPasswordResetEmailError($errorMsg, [
                'email' => $email,
                'user_name' => $userName,
                'error_type' => 'PHPMailer class not available'
            ]);
            return ['success' => false, 'message' => $errorMsg];
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->CharSet = 'UTF-8';

        // Use domain SMTP server with credentials from config
        $mail->isSMTP();
        $mail->Host = $emailConfig['host'] ?? 'mail.alphaplanetbridge.com';
        $mail->SMTPAuth = true;
        $mail->Username = $emailConfig['username'] ?? '';
        $mail->Password = $emailConfig['password'] ?? '';
        
        // Set timeout for connection attempts
        $mail->Timeout = 30;

        $encryption = strtolower($emailConfig['encryption'] ?? 'ssl');
        $port = $emailConfig['port'] ?? 465;
        
        // Configure SMTP settings
        if ($encryption === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = $port;
        } else {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $port;
        }
        
        // Log connection attempt details
        logPasswordResetEmailError("Attempting SMTP connection", [
            'email' => $email,
            'host' => $mail->Host,
            'port' => $mail->Port,
            'encryption' => $encryption,
            'username' => $mail->Username
        ]);
        
        // Try alternative port/encryption if primary fails (will be caught in exception handler)

        // Add SMTP options for domain email servers
        // Some servers require relaxed SSL verification
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        // Detect if running on localhost/development
        $isLocalhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1', '::1']) 
                    || strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false
                    || strpos($_SERVER['SERVER_NAME'] ?? '', 'localhost') !== false;

        // Enable SMTP debugging only on localhost (for development)
        // Production: Set to 0 to disable debugging
        // Development: Set to 2 for detailed debugging
        $mail->SMTPDebug = $isLocalhost ? 2 : 0;
        
        if ($isLocalhost) {
            // Only log debug messages on localhost
            $mail->Debugoutput = function($str, $level) use ($email, $userName) {
                $debugStr = trim($str);
                if (!empty($debugStr)) {
                    logPasswordResetEmailError("SMTP Debug [Level {$level}]: " . $debugStr, [
                        'email' => $email,
                        'user_name' => $userName,
                        'debug_level' => $level,
                        'environment' => 'development'
                    ]);
                }
            };
        }
        
        // Set timeout for connection attempts
        $mail->Timeout = 30;

        // Use the configured from_email (should match authenticated username for domain email servers)
        $fromEmail = $emailConfig['from_email'] ?? $mail->Username;
        $fromName = $emailConfig['from_name'] ?? 'Alpha Planet Bridge';
        
        // Log if there's a mismatch (for debugging)
        if ($fromEmail !== $mail->Username && !empty($mail->Username)) {
            logPasswordResetEmailError("From email mismatch - may cause delivery issues", [
                'email' => $email,
                'user_name' => $userName,
                'from_email_config' => $fromEmail,
                'authenticated_email' => $mail->Username
            ]);
        }

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $userName);

        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Code - Alpha Planet Bridge';

        $resetCodeEsc = htmlspecialchars($resetCode);
        $userNameEsc = htmlspecialchars($userName ?: 'User');
        
        // Get base URL for login link
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'] ?? "";
        $baseUrl = $protocol . "://" . $host;
        $resetPasswordUrl = $baseUrl . "/users/reset-password.php";

        // Use the same email template style as register.php
        $mail->Body = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset Code - Alpha Planet Bridge</title>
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
            padding: 32px;
        }
        .email-body h2 {
            margin: 0 0 16px 0;
            font-size: 20px;
            color: #111827;
            font-weight: 700;
        }
        .email-body p {
            margin: 0 0 16px 0;
            font-size: 16px;
            line-height: 1.6;
            color: #374151;
        }
        .highlight-box {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border: 2px solid #facc15;
            border-radius: 12px;
            padding: 20px;
            margin: 24px 0;
            text-align: center;
        }
        .highlight-label {
            font-size: 14px;
            color: #92400e;
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .highlight-value {
            font-size: 32px;
            font-weight: 800;
            color: #92400e;
            letter-spacing: 0.5rem;
            font-family: monospace;
        }
        .cta {
            text-align: center;
            margin: 24px 0;
        }
        .cta a {
            display: inline-block;
            background: linear-gradient(135deg, #facc15, #f97316);
            color: #111827;
            text-decoration: none;
            padding: 12px 32px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 16px;
            transition: transform 0.2s;
        }
        .cta a:hover {
            transform: translateY(-2px);
        }
        .warning-box {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 16px;
            margin: 24px 0;
            border-radius: 8px;
        }
        .warning-box strong {
            color: #991b1b;
            display: block;
            margin-bottom: 8px;
        }
        .warning-box p {
            color: #991b1b;
            margin: 0;
            font-size: 14px;
        }
        .email-footer {
            background-color: #f9fafb;
            padding: 20px 32px;
            text-align: center;
            font-size: 14px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <img src="https://alphaplanetbridge.com/images/logo.png" alt="Alpha Planet Bridge Logo">
                <h1>Password Reset Request</h1>
            </div>
            <div class="email-body">
                <h2>Hello, ' . $userNameEsc . ' 👋</h2>
                <p>You have requested to reset your password for your Alpha Planet Bridge account. Use the code below to verify your identity:</p>

                <div class="highlight-box">
                    <div class="highlight-label">Your Reset Code</div>
                    <div class="highlight-value">' . $resetCodeEsc . '</div>
                </div>

                <p>This code will expire in <strong>15 minutes</strong>. Please use it to reset your password.</p>

                <div class="cta">
                    <a href="' . htmlspecialchars($resetPasswordUrl) . '" target="_blank">
                        Reset Password
                    </a>
                </div>

                <div class="warning-box">
                    <strong>⚠️ Security Notice</strong>
                    <p>If you did not request this password reset, please ignore this email. Your password will remain unchanged.</p>
                </div>

                <p style="margin-top: 18px;">If you have any questions or need assistance, please contact our support team.</p>

                <p style="margin-top: 16px;">With appreciation,<br><strong>Alpha Planet Bridge Team</strong></p>
            </div>
            <div class="email-footer">
                &copy; ' . date('Y') . ' Alpha Planet Bridge. All rights reserved.
            </div>
        </div>
    </div>
</body>
</html>';

        $mail->AltBody = "Hello {$userNameEsc},\n\nYou have requested to reset your password.\n\nYour reset code: {$resetCode}\n\nThis code will expire in 15 minutes.\n\nIf you did not request this, please ignore this email.\n\nBest regards,\nAlpha Planet Bridge Team";

        $mail->send();
        
        // Log successful email send (optional, for debugging)
        logPasswordResetEmailError("Password reset email sent successfully", [
            'email' => $email,
            'user_name' => $userName,
            'status' => 'success'
        ]);
        
        return ['success' => true, 'message' => 'Reset code sent successfully'];

    } catch (Exception $e) {
        $errorMsg = 'Failed to send email: ' . $e->getMessage();
        
        // Log detailed error information
        logPasswordResetEmailError($errorMsg, [
            'email' => $email,
            'user_name' => $userName,
            'reset_code' => $resetCode ?? 'not_generated',
            'error_type' => 'Exception',
            'error_message' => $e->getMessage(),
            'error_file' => $e->getFile(),
            'error_line' => $e->getLine(),
            'smtp_host' => $mail->Host ?? 'not_set',
            'smtp_port' => $mail->Port ?? 'not_set',
            'smtp_username' => $mail->Username ?? 'not_set'
        ]);
        
        // Also log to PHP error log for immediate visibility
        error_log("Password reset email error: " . $e->getMessage());
        
        return ['success' => false, 'message' => $errorMsg];
    }
}

/**
 * Create password reset code in database
 */
function createPasswordResetCode($userId, $email) {
    try {
        $db = getDB();
        
        // Invalidate any existing unused codes for this user
        $db->prepare("UPDATE password_reset_codes SET used = 1 WHERE user_id = ? AND used = 0")
           ->execute([$userId]);
        
        // Generate new code
        $resetCode = generateResetCode();
        
        // Use MySQL's NOW() function to ensure timezone consistency with created_at
        // This prevents timezone mismatches between PHP date() and MySQL CURRENT_TIMESTAMP
        $stmt = $db->prepare("
            INSERT INTO password_reset_codes (user_id, email, reset_code, expires_at) 
            VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))
        ");
        $stmt->execute([$userId, $email, $resetCode]);
        
        return ['success' => true, 'code' => $resetCode];
        
    } catch (PDOException $e) {
        error_log("Create reset code error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create reset code'];
    }
}

/**
 * Verify reset code
 */
function verifyResetCode($email, $code) {
    try {
        $db = getDB();
        
        // Normalize code to uppercase for comparison
        $codeUpper = strtoupper(trim($code));
        $emailTrimmed = trim($email);
        
        // Debug logging
        error_log("Verifying reset code - Email: {$emailTrimmed}, Code: {$codeUpper}");
        
        $stmt = $db->prepare("
            SELECT id, user_id, reset_code, expires_at, used, created_at
            FROM password_reset_codes 
            WHERE email = ? AND used = 0
            ORDER BY created_at DESC 
            LIMIT 5
        ");
        $stmt->execute([$emailTrimmed]);
        $allCodes = $stmt->fetchAll();
        
        // Debug: log all codes for this email
        error_log("Found " . count($allCodes) . " codes for email {$emailTrimmed}");
        foreach ($allCodes as $row) {
            error_log("Code: {$row['reset_code']}, Expires: {$row['expires_at']}, Used: {$row['used']}, Created: {$row['created_at']}");
        }
        
        // Find matching code (case-insensitive comparison)
        // Get expiration time to check and log
        $stmt = $db->prepare("
            SELECT id, user_id, expires_at, created_at, TIMESTAMPDIFF(MINUTE, NOW(), expires_at) as minutes_remaining
            FROM password_reset_codes 
            WHERE email = ? AND UPPER(reset_code) = ? AND used = 0 AND expires_at > NOW()
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$emailTrimmed, $codeUpper]);
        $result = $stmt->fetch();
        
        if ($result) {
            $minutesRemaining = $result['minutes_remaining'] ?? 0;
            
            // Log successful verification
            logPasswordResetEmailError("Reset code verified successfully", [
                'email' => $emailTrimmed,
                'reset_code' => $codeUpper,
                'user_id' => $result['user_id'],
                'reset_id' => $result['id'],
                'created_at' => $result['created_at'],
                'expires_at' => $result['expires_at'],
                'minutes_remaining' => $minutesRemaining
            ]);
            
            error_log("Code verified successfully for user_id: {$result['user_id']}, {$minutesRemaining} minutes remaining");
            return ['success' => true, 'user_id' => $result['user_id'], 'reset_id' => $result['id']];
        }
        
        // Check if code exists but expired - get expiration time for better error message
        $stmtExpired = $db->prepare("
            SELECT expires_at, created_at, TIMESTAMPDIFF(MINUTE, expires_at, NOW()) as minutes_expired
            FROM password_reset_codes 
            WHERE email = ? AND UPPER(reset_code) = ? AND used = 0 AND expires_at <= NOW()
            ORDER BY created_at DESC
            LIMIT 1
        ");
        $stmtExpired->execute([$emailTrimmed, $codeUpper]);
        $expiredResult = $stmtExpired->fetch();
        
        if ($expiredResult) {
            $expiresAt = $expiredResult['expires_at'];
            $createdAt = $expiredResult['created_at'];
            $minutesExpired = abs($expiredResult['minutes_expired'] ?? 0);
            
            // Log expiration details
            logPasswordResetEmailError("Reset code expired", [
                'email' => $emailTrimmed,
                'reset_code' => $codeUpper,
                'created_at' => $createdAt,
                'expires_at' => $expiresAt,
                'minutes_expired' => $minutesExpired,
                'current_db_time' => date('Y-m-d H:i:s')
            ]);
            
            error_log("Code found but expired for email: {$emailTrimmed}, expired {$minutesExpired} minutes ago");
            
            $expiredMessage = "Reset code has expired. ";
            if ($minutesExpired > 0) {
                $expiredMessage .= "The code expired {$minutesExpired} minute(s) ago. ";
            }
            $expiredMessage .= "Please request a new reset code.";
            
            return ['success' => false, 'message' => $expiredMessage];
        }
        
        error_log("Invalid code for email: {$emailTrimmed}, code: {$codeUpper}");
        return ['success' => false, 'message' => 'Invalid or expired reset code. Please check your code and try again.'];
        
    } catch (PDOException $e) {
        error_log("Verify reset code error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error verifying code: ' . $e->getMessage()];
    }
}

/**
 * Mark reset code as used
 */
function markResetCodeAsUsed($resetId) {
    try {
        $db = getDB();
        $db->prepare("UPDATE password_reset_codes SET used = 1 WHERE id = ?")
           ->execute([$resetId]);
        return true;
    } catch (PDOException $e) {
        error_log("Mark code as used error: " . $e->getMessage());
        return false;
    }
}

/**
 * Extend reset code expiration (for testing/admin purposes)
 * 
 * @param string $email User email
 * @param string $code Reset code
 * @param int $additionalMinutes Additional minutes to add (default: 15)
 * @return array Result array with success status
 */
function extendResetCodeExpiration($email, $code, $additionalMinutes = 15) {
    try {
        $db = getDB();
        $codeUpper = strtoupper(trim($code));
        $emailTrimmed = trim($email);
        
        // Find the code
        $stmt = $db->prepare("
            SELECT id, expires_at 
            FROM password_reset_codes 
            WHERE email = ? AND UPPER(reset_code) = ? AND used = 0
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->execute([$emailTrimmed, $codeUpper]);
        $result = $stmt->fetch();
        
        if (!$result) {
            return ['success' => false, 'message' => 'Reset code not found'];
        }
        
        // Use MySQL's DATE_ADD to extend expiration (ensures timezone consistency)
        $updateStmt = $db->prepare("
            UPDATE password_reset_codes 
            SET expires_at = DATE_ADD(expires_at, INTERVAL ? MINUTE) 
            WHERE id = ?
        ");
        $updateStmt->execute([$additionalMinutes, $result['id']]);
        
        // Get the new expiration time for logging
        $checkStmt = $db->prepare("SELECT expires_at FROM password_reset_codes WHERE id = ?");
        $checkStmt->execute([$result['id']]);
        $updated = $checkStmt->fetch();
        $newExpiresAt = $updated['expires_at'] ?? 'unknown';
        
        logPasswordResetEmailError("Reset code expiration extended", [
            'email' => $emailTrimmed,
            'reset_code' => $codeUpper,
            'old_expires_at' => $result['expires_at'],
            'new_expires_at' => $newExpiresAt,
            'additional_minutes' => $additionalMinutes
        ]);
        
        return [
            'success' => true, 
            'message' => "Expiration extended by {$additionalMinutes} minutes",
            'new_expires_at' => $newExpiresAt
        ];
        
    } catch (PDOException $e) {
        error_log("Extend reset code expiration error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to extend expiration: ' . $e->getMessage()];
    }
}

