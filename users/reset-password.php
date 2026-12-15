<?php
/**
 * Reset Password Page - Verify Code and Set New Password
 */

require_once 'config/config.php';
require_once 'config/password_reset_helper.php';

$error = '';
$success = '';
$step = 'code'; // 'code' or 'password'

// Pre-fill email if coming from forgot-password page
$prefillEmail = $_SESSION['reset_email'] ?? $_POST['email'] ?? '';
if (isset($_SESSION['reset_email']) && !isset($_POST['verify_code'])) {
    $success = 'Please check your email for the reset code. Enter it below to continue.';
}

// Handle code verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    $email = trim($_POST['email'] ?? '');
    $code = trim($_POST['code'] ?? '');
    
    if (empty($email) || empty($code)) {
        $error = 'Please enter both email and reset code.';
    } else {
        $verifyResult = verifyResetCode($email, $code);
        
        if ($verifyResult['success']) {
            $_SESSION['reset_user_id'] = $verifyResult['user_id'];
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_code_id'] = $verifyResult['reset_id'];
            $step = 'password';
        } else {
            $error = $verifyResult['message'];
        }
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $error = 'Please enter both password fields.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_email'])) {
        $error = 'Session expired. Please start over.';
        unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_code_id']);
        $step = 'code';
    } else {
        try {
            $db = getDB();
            
            // Update password
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$passwordHash, $_SESSION['reset_user_id']]);
            
            // Mark reset code as used
            if (isset($_SESSION['reset_code_id'])) {
                markResetCodeAsUsed($_SESSION['reset_code_id']);
            }
            
            // Clear session
            unset($_SESSION['reset_user_id'], $_SESSION['reset_email'], $_SESSION['reset_code_id']);
            
            $success = 'Password reset successfully! You can now login with your new password.';
            $step = 'success';
            
        } catch (PDOException $e) {
            error_log("Reset password error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}

// Check if we're in password step
if (isset($_SESSION['reset_user_id']) && isset($_SESSION['reset_email'])) {
    $step = 'password';
}

// Redirect if already logged in
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo APP_NAME; ?></title>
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
        .code-input {
            font-size: 1.5rem;
            font-weight: bold;
            letter-spacing: 0.5rem;
            text-align: center;
            text-transform: uppercase;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="reset-card">
                    <div class="reset-header">
                        <h2 class="mb-2">
                            <?php if ($step === 'success'): ?>
                                <i class="bi bi-check-circle"></i> Password Reset Successful
                            <?php elseif ($step === 'password'): ?>
                                <i class="bi bi-lock"></i> Set New Password
                            <?php else: ?>
                                <i class="bi bi-shield-check"></i> Verify Reset Code
                            <?php endif; ?>
                        </h2>
                        <p class="mb-0">
                            <?php if ($step === 'success'): ?>
                                Your password has been reset
                            <?php elseif ($step === 'password'): ?>
                                Enter your new password
                            <?php else: ?>
                                Enter the code sent to your email
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="reset-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success && $step === 'success'): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                <div class="mt-3">
                                    <a href="login.php" class="btn btn-primary w-100">
                                        <i class="bi bi-box-arrow-in-right"></i> Go to Login
                                    </a>
                                </div>
                            </div>
                        <?php elseif ($step === 'password'): ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password" class="form-control" name="new_password" required autofocus minlength="6">
                                    </div>
                                    <small class="form-text text-muted">Minimum 6 characters</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Confirm New Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                        <input type="password" class="form-control" name="confirm_password" required minlength="6">
                                    </div>
                                </div>
                                
                                <button type="submit" name="reset_password" class="btn btn-primary w-100 mb-3">
                                    <i class="bi bi-key"></i> Reset Password
                                </button>
                            </form>
                            
                            <div class="text-center">
                                <a href="forgot-password.php" class="text-decoration-none">
                                    <i class="bi bi-arrow-left"></i> Start Over
                                </a>
                            </div>
                        <?php else: ?>
                            <?php if ($success && $step === 'code'): ?>
                                <div class="alert alert-success mb-3">
                                    <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" name="email" required value="<?php echo htmlspecialchars($prefillEmail); ?>" <?php echo !empty($prefillEmail) ? 'readonly' : ''; ?>>
                                    </div>
                                    <?php if (!empty($prefillEmail)): ?>
                                        <small class="form-text text-muted">Email is pre-filled from your request</small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Reset Code</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                                        <input type="text" class="form-control code-input" name="code" required maxlength="6" autofocus placeholder="ABC123">
                                    </div>
                                    <small class="form-text text-muted">Enter the 6-character code sent to your email</small>
                                </div>
                                
                                <button type="submit" name="verify_code" class="btn btn-primary w-100 mb-3">
                                    <i class="bi bi-shield-check"></i> Verify Code
                                </button>
                            </form>
                            
                            <div class="text-center">
                                <a href="forgot-password.php" class="text-decoration-none">
                                    <i class="bi bi-arrow-left"></i> Back to Request Code
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($step === 'code'): ?>
    <script>
        // Auto-uppercase and limit to 6 characters
        document.querySelector('input[name="code"]').addEventListener('input', function(e) {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').substring(0, 6);
        });
    </script>
    <?php endif; ?>
</body>
</html>

