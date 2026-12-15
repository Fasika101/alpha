<?php
/**
 * Password Reset Diagnostic Tool
 * Run this file to check if all dependencies are in place
 * Delete this file after fixing issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Password Reset Diagnostic Check</h2>";
echo "<pre>";

$errors = [];
$warnings = [];
$success = [];

// Check 1: Config file
echo "1. Checking config/config.php...\n";
if (file_exists(__DIR__ . '/config/config.php')) {
    require_once __DIR__ . '/config/config.php';
    $success[] = "✓ config/config.php exists";
} else {
    $errors[] = "✗ config/config.php NOT FOUND";
}

// Check 2: Password reset helper
echo "2. Checking config/password_reset_helper.php...\n";
if (file_exists(__DIR__ . '/config/password_reset_helper.php')) {
    require_once __DIR__ . '/config/password_reset_helper.php';
    $success[] = "✓ password_reset_helper.php exists";
} else {
    $errors[] = "✗ password_reset_helper.php NOT FOUND";
}

// Check 3: Database connection
echo "3. Checking database connection...\n";
try {
    if (function_exists('getDB')) {
        $db = getDB();
        $success[] = "✓ Database connection successful";
    } else {
        $errors[] = "✗ getDB() function not found";
    }
} catch (Exception $e) {
    $errors[] = "✗ Database connection failed: " . $e->getMessage();
}

// Check 4: PHPMailer
echo "4. Checking PHPMailer...\n";
$vendorAutoload1 = __DIR__ . '/vendor/autoload.php';
$vendorAutoload2 = dirname(__DIR__, 2) . '/users/vendor/autoload.php';

if (file_exists($vendorAutoload1)) {
    require_once $vendorAutoload1;
    $success[] = "✓ PHPMailer found at: vendor/autoload.php";
} elseif (file_exists($vendorAutoload2)) {
    require_once $vendorAutoload2;
    $success[] = "✓ PHPMailer found at: " . $vendorAutoload2;
} else {
    $errors[] = "✗ PHPMailer NOT FOUND at either location";
    $warnings[] = "  Tried: " . $vendorAutoload1;
    $warnings[] = "  Tried: " . $vendorAutoload2;
}

if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
    $success[] = "✓ PHPMailer class is available";
} else {
    $errors[] = "✗ PHPMailer class not available";
}

// Check 5: Email config
echo "5. Checking email config...\n";
$emailConfigPath1 = __DIR__ . '/secret/email_config.php';
$emailConfigPath2 = dirname(__DIR__, 2) . '/users/secret/email_config.php';

$emailConfig = [];
if (file_exists($emailConfigPath1)) {
    $tmp = include $emailConfigPath1;
    if (is_array($tmp)) {
        $emailConfig = $tmp;
        $success[] = "✓ Email config found at: secret/email_config.php";
    }
} elseif (file_exists($emailConfigPath2)) {
    $tmp = include $emailConfigPath2;
    if (is_array($tmp)) {
        $emailConfig = $tmp;
        $success[] = "✓ Email config found at: " . $emailConfigPath2;
    }
} else {
    $errors[] = "✗ Email config NOT FOUND";
    $warnings[] = "  Tried: " . $emailConfigPath1;
    $warnings[] = "  Tried: " . $emailConfigPath2;
}

if (!empty($emailConfig)) {
    $success[] = "✓ Email config loaded successfully";
    $success[] = "  Host: " . ($emailConfig['host'] ?? 'not set');
    $success[] = "  Port: " . ($emailConfig['port'] ?? 'not set');
    $success[] = "  Username: " . ($emailConfig['username'] ?? 'not set');
} else {
    $errors[] = "✗ Email config is empty or invalid";
}

// Check 6: Logs directory
echo "6. Checking logs directory...\n";
$logDir = __DIR__ . '/logs';
if (is_dir($logDir)) {
    $success[] = "✓ Logs directory exists";
    if (is_writable($logDir)) {
        $success[] = "✓ Logs directory is writable";
    } else {
        $errors[] = "✗ Logs directory is NOT writable (permissions issue)";
        $warnings[] = "  Fix with: chmod 755 " . $logDir;
    }
} else {
    $warnings[] = "⚠ Logs directory doesn't exist (will be created automatically)";
    if (@mkdir($logDir, 0755, true)) {
        $success[] = "✓ Logs directory created successfully";
    } else {
        $errors[] = "✗ Cannot create logs directory";
        $warnings[] = "  Create manually: mkdir " . $logDir . " && chmod 755 " . $logDir;
    }
}

// Check 7: Database table
echo "7. Checking password_reset_codes table...\n";
try {
    if (isset($db)) {
        $stmt = $db->query("SHOW TABLES LIKE 'password_reset_codes'");
        if ($stmt->rowCount() > 0) {
            $success[] = "✓ password_reset_codes table exists";
        } else {
            $errors[] = "✗ password_reset_codes table NOT FOUND";
            $warnings[] = "  Run: users/config/create_password_reset_table.php";
        }
    }
} catch (Exception $e) {
    $errors[] = "✗ Cannot check table: " . $e->getMessage();
}

// Check 8: Required functions
echo "8. Checking required functions...\n";
$requiredFunctions = [
    'logPasswordResetEmailError',
    'generateResetCode',
    'sendPasswordResetEmail',
    'createPasswordResetCode',
    'verifyResetCode',
    'markResetCodeAsUsed'
];

foreach ($requiredFunctions as $func) {
    if (function_exists($func)) {
        $success[] = "✓ Function {$func}() exists";
    } else {
        $errors[] = "✗ Function {$func}() NOT FOUND";
    }
}

// Summary
echo "\n";
echo "=== SUMMARY ===\n";
echo "\n";

if (!empty($success)) {
    echo "SUCCESS:\n";
    foreach ($success as $msg) {
        echo "  {$msg}\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "WARNINGS:\n";
    foreach ($warnings as $msg) {
        echo "  {$msg}\n";
    }
    echo "\n";
}

if (!empty($errors)) {
    echo "ERRORS (These need to be fixed):\n";
    foreach ($errors as $msg) {
        echo "  {$msg}\n";
    }
    echo "\n";
    echo "⚠️  Fix the errors above before password reset will work.\n";
} else {
    echo "✅ All checks passed! Password reset should work.\n";
}

echo "</pre>";
echo "<p><a href='forgot-password.php'>Go to Forgot Password Page</a></p>";
echo "<p><strong>⚠️ DELETE THIS FILE AFTER FIXING ISSUES</strong></p>";

