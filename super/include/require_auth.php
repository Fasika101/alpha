<?php
/**
 * Require Authentication Helper
 * Include this file at the top of protected pages
 */

session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

// Require login using enhanced auth
$superAuth->requireLogin();
?>

