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
    // SMTP host (Gmail)
    'host' => 'your_host',

    // SMTP port (587 for STARTTLS)
    'port' => 587,

    // Encryption: 'tls' or 'ssl'
    'encryption' => 'tls',

    // Gmail address and app password (fill these with your real values)
    'username' => 'your_username',
    'password' => 'your_password',

    // From details
    'from_email' => 'your_from_email',
    'from_name'  => 'Welcome to Alpha Planet Bridge',
];


