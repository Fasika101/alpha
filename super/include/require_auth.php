<?php
/**
 * Require Authentication Helper
 * Include this file at the top of protected pages
 */

require_once __DIR__ . '/boot.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// Require login using enhanced auth
$superAuth->requireLogin();
?>

