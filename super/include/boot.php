<?php
/**
 * Super admin bootstrap: must be the FIRST thing every admin page loads.
 *
 * - Buffers output, so redirects (header('Location: ...')) and cookies still work
 *   after HTML has been printed. Local WAMP does this via php.ini
 *   (output_buffering = 4096); many live servers (cPanel) don't, which caused a
 *   blank page after admin login.
 * - Starts the session before any output, so the admin login is remembered.
 *
 * Loaded by header.php and at the top of pages that start with HTML.
 */
if (!defined('SUPER_BOOTED')) {
    define('SUPER_BOOTED', true);
    ob_start();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
