<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'include/config.php';

// Get error message from session or default
$errorMessage = $_SESSION['auth_error'] ?? 'Authentication required. Please log in to access this page.';
unset($_SESSION['auth_error']); // Clear after displaying

// Get the page they tried to access
$attemptedPage = $_SESSION['attempted_page'] ?? 'Unknown';
unset($_SESSION['attempted_page']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Authentication Error - Alpha Planet Bridge</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="assets/images/ficon.png">
    <link href="assets/css/app.min.css" rel="stylesheet" type="text/css" />
    <link href="assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            background: white;
            border-radius: 15px;
            padding: 3rem;
            max-width: 600px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
        }
        .error-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 1rem;
        }
        .error-title {
            font-size: 2rem;
            color: #333;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        .error-message {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .error-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 2rem;
            text-align: left;
            font-size: 0.9rem;
            color: #555;
        }
        .error-details strong {
            color: #333;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn {
            padding: 0.75rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-block;
        }
        .btn-primary {
            background: #667eea;
            color: white;
            border: none;
        }
        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
        }
        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">
            <i class="ri-error-warning-line"></i>
        </div>
        <h1 class="error-title">Authentication Error</h1>
        <p class="error-message"><?php echo htmlspecialchars($errorMessage); ?></p>
        
        <div class="error-details">
            <strong>Attempted Page:</strong> <?php echo htmlspecialchars($attemptedPage); ?><br>
            <strong>Time:</strong> <?php echo date('Y-m-d H:i:s'); ?><br>
            <strong>IP Address:</strong> <?php echo htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'Unknown'); ?>
        </div>
        
        <div class="btn-group">
            <a href="auth-login.php" class="btn btn-primary">
                <i class="ri-login-box-line"></i> Go to Login
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="ri-home-line"></i> Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
