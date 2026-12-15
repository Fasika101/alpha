<?php
// COPY THIS FILE TO email_config.php AND FILL IN THE REAL VALUES. email_config.php is not in git.

/**
 * Email configuration for outgoing system emails.
 *
 * IMPORTANT:
 * - Do NOT commit real credentials to a public repository.
 * - This file is intended to live only on the server.
 */

return [
    // SMTP host (Domain email server)
    // NOTE: Some hosting providers require 'localhost' when sending from the same server
    // If mail.alphaplanetbridge.com doesn't work, try 'localhost'
    'host' => 'your_host',

    // SMTP port (465 for SSL, 587 for TLS)
    // Port 465 = SSL (most common for cPanel email)
    // If 465 doesn't work, try 587 with 'tls'
    'port' => 465,

    // Encryption: 'tls' or 'ssl'
    // Use 'ssl' with port 465 (standard for cPanel email servers)
    // If 'ssl' doesn't work, try 'tls' with port 587
    'encryption' => 'ssl',

    // Domain email credentials
    'username' => 'your_username',
    'password' => 'your_password',

    // From details
    'from_email' => 'your_from_email',
    'from_name'  => 'Alpha Planet Bridge',
];


