<?php
/**
 * Forgot Password Page - Request Password Reset
 */

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users, but log them
ini_set('log_errors', 1);

// Check if config file exists
if (!file_exists(__DIR__ . '/config/config.php')) {
    error_log("ERROR: config/config.php not found");
    die("Configuration file not found. Please contact administrator.");
}

require_once 'config/config.php';

// Check if password_reset_helper exists
if (!file_exists(__DIR__ . '/config/password_reset_helper.php')) {
    error_log("ERROR: config/password_reset_helper.php not found");
    die("Password reset helper file not found. Please contact administrator.");
}

require_once 'config/password_reset_helper.php';

$error = '';
$success = '';

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Please enter your email address.';
    } else {
        try {
            $db = getDB();
            
            // Check if user exists
            $stmt = $db->prepare("SELECT id, email, username FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Create reset code
                $codeResult = createPasswordResetCode($user['id'], $user['email']);
                
                if ($codeResult['success']) {
                    // Get user name for email
                    $profileStmt = $db->prepare("SELECT first_name, last_name FROM user_profiles WHERE user_id = ?");
                    $profileStmt->execute([$user['id']]);
                    $profile = $profileStmt->fetch();
                    $userName = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')) ?: $user['username'];
                    
                    // Try to send email (but don't show error if it fails)
                    $emailResult = sendPasswordResetEmail($user['email'], $codeResult['code'], $userName);
                    
                    // Log email attempt result
                    if (!$emailResult['success']) {
                        // Error logging is handled in sendPasswordResetEmail function
                        // But we can also log here for additional context
                        logPasswordResetEmailError("Email send failed in forgot-password.php", [
                            'email' => $email,
                            'user_id' => $user['id'],
                            'user_name' => $userName,
                            'reset_code' => $codeResult['code'],
                            'error_message' => $emailResult['message'] ?? 'Unknown error',
                            'source' => 'forgot-password.php'
                        ]);
                    }
                } else {
                    // Log if code creation failed
                    logPasswordResetEmailError("Failed to create password reset code", [
                        'email' => $email,
                        'user_id' => $user['id'],
                        'error_message' => $codeResult['message'] ?? 'Unknown error',
                        'source' => 'forgot-password.php'
                    ]);
                }
            }
            
            // Always show success message (security best practice - don't reveal if email exists)
            // Store email in session for code entry page
            $_SESSION['reset_email'] = $email;
            header('Location: reset-password.php');
            exit();
            
        } catch (PDOException $e) {
            // Log database error
            logPasswordResetEmailError("Database error in forgot-password.php", [
                'email' => $email,
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'source' => 'forgot-password.php'
            ]);
            
            error_log("Forgot password error: " . $e->getMessage());
            // Still show success for security (don't reveal errors)
            $_SESSION['reset_email'] = $email;
            header('Location: reset-password.php');
            exit();
        }
    }
}

// Redirect if already logged in
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Check if database connection is available
try {
    $db = getDB();
} catch (Exception $e) {
    error_log("Database connection error in forgot-password.php: " . $e->getMessage());
    $error = "System error. Please try again later or contact support.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo defined('APP_NAME') ? APP_NAME : 'Alpha Planet Bridge'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .reset-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .reset-header {
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            color: white;
            padding: 2.5rem;
            text-align: center;
        }
        .reset-body {
            padding: 2.5rem;
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            padding: 0.75rem 1rem;
        }
        .form-control:focus {
            border-color: #FFD700;
            box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            border: none;
            border-radius: 10px;
            padding: 0.75rem;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 215, 0, 0.4);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="reset-card">
                    <div class="reset-header">
                        <h2 class="mb-2"><i class="bi bi-key"></i> Reset Password</h2>
                        <p class="mb-0">Enter your email to receive a reset code</p>
                    </div>
                    <div class="reset-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" name="email" required autofocus>
                                </div>
                                <small class="form-text text-muted">We'll send a 6-character code to this email</small>
                            </div>
                            
                            <button type="submit" name="request_reset" class="btn btn-primary w-100 mb-3">
                                <i class="bi bi-send"></i> Send Reset Code
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <a href="login.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Back to Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

