<?php
// COPY THIS FILE TO secrets.php AND FILL IN THE REAL VALUES. secrets.php is not in git.

// Chapa API keys (Test)
// NOTE: Keep this file outside version control in production.

if (!defined('CHAPA_SECRET_KEY')) {
    define('CHAPA_SECRET_KEY', 'your_chapa_secret_key');
}
if (!defined('CHAPA_PUBLIC_KEY')) {
    define('CHAPA_PUBLIC_KEY', 'your_chapa_public_key');
}

// SMTP (Gmail) credentials for sending ticket emails
if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', 'smtp.gmail.com');
}
if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', 465);
}
if (!defined('SMTP_SECURE')) {
    define('SMTP_SECURE', 'ssl');  // Changed from 'tls' to 'ssl' for Port 465
}
if (!defined('SMTP_USERNAME')) {
    define('SMTP_USERNAME', 'your_smtp_username');
}
if (!defined('SMTP_PASSWORD')) {
    define('SMTP_PASSWORD', 'your_smtp_password');
}
if (!defined('SMTP_FROM_EMAIL')) {
    define('SMTP_FROM_EMAIL', 'your_smtp_from_email');
}
if (!defined('SMTP_FROM_NAME')) {
    define('SMTP_FROM_NAME', 'Menorah Trustees');
}

// Optional: Chapa webhook secret for validating incoming webhook requests
// Set the same value in Chapa dashboard when configuring the webhook
if (!defined('CHAPA_WEBHOOK_SECRET')) {
    define('CHAPA_WEBHOOK_SECRET', 'your_chapa_webhook_secret'); // e.g. 'super-secret-value'
}

// SantimPay Gateway credentials
if (!defined('SANTIMPAY_MERCHANT_ID')) {
    define('SANTIMPAY_MERCHANT_ID', 'your_santimpay_merchant_id');
}
if (!defined('SANTIMPAY_PRIVATE_KEY')) {
    define('SANTIMPAY_PRIVATE_KEY', 'your_santimpay_private_key');
}

// Helper to compute absolute base URL dynamically
if (!function_exists('mn_base_url')) {
    function mn_base_url(): string {
        $https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptDir = isset($_SERVER['SCRIPT_NAME']) ? rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/\\') : '';
        // Convert /Menorah/payment/* -> /Menorah (app root) for consistent URL building
        $appRoot = preg_replace('#/payment(/.*)?$#', '', $scriptDir);
        if ($appRoot === '') { $appRoot = '/'; }
        return $scheme . '://' . $host . $appRoot;
    }
}
