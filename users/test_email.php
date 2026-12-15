<?php
/**
 * Test Email Sender
 * Sends a test email using the same template as password reset emails
 * DELETE THIS FILE AFTER TESTING
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/config.php';
require_once 'config/password_reset_helper.php';

$testEmail = 'mahletaywisdom@gmail.com';
$testName = 'Test User';
$testCode = 'TEST12';
$result = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test'])) {
    $testEmail = trim($_POST['email'] ?? $testEmail);
    $testName = trim($_POST['name'] ?? $testName);
    
    try {
        // Use the same function as password reset
        $emailResult = sendPasswordResetEmail($testEmail, $testCode, $testName);
        
        if ($emailResult['success']) {
            $result = "✅ Test email sent successfully to {$testEmail}!";
        } else {
            $error = "❌ Failed to send email: " . ($emailResult['message'] ?? 'Unknown error');
        }
    } catch (Exception $e) {
        $error = "❌ Exception: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Email Sender</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .test-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            max-width: 600px;
            margin: 0 auto;
        }
        .test-header {
            background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .test-body {
            padding: 2rem;
        }
        .alert {
            border-radius: 10px;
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
        .warning-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="test-card">
            <div class="test-header">
                <h2 class="mb-2"><i class="bi bi-envelope-paper"></i> Test Email Sender</h2>
                <p class="mb-0">Test password reset email configuration</p>
            </div>
            <div class="test-body">
                <?php if ($result): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($result); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Test Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($testEmail); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Test Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($testName); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Test Reset Code</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($testCode); ?>" readonly>
                        </div>
                        <small class="form-text text-muted">This is a test code - not a real reset code</small>
                    </div>
                    
                    <button type="submit" name="send_test" class="btn btn-primary w-100 mb-3">
                        <i class="bi bi-send"></i> Send Test Email
                    </button>
                </form>
                
                <div class="warning-box">
                    <strong><i class="bi bi-exclamation-triangle"></i> Security Warning</strong>
                    <p class="mb-0" style="font-size: 0.9rem; margin-top: 0.5rem;">
                        This is a test file. <strong>DELETE THIS FILE</strong> after testing to prevent unauthorized email sending.
                    </p>
                </div>
                
                <div class="text-center mt-3">
                    <a href="forgot-password.php" class="text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Back to Forgot Password
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

