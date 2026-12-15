<?php
/**
 * Create Support Tickets Tables - Web Accessible
 * Access this file via browser to create the support ticket tables
 */

require_once __DIR__ . '/config.php';

// Simple security check - you can remove this or add proper authentication
if (php_sapi_name() !== 'cli' && (!isset($_GET['run']) || $_GET['run'] !== 'yes')) {
    die('Access denied. Add ?run=yes to the URL to run this migration.');
}

try {
    $db = getDB();
    
    echo "<h2>Creating Support Tickets Tables...</h2>";
    echo "<pre>";
    
    // Create support_tickets table (for user support tickets)
    echo "Creating support_tickets table...\n";
    $db->exec("CREATE TABLE IF NOT EXISTS support_tickets (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ticket_number VARCHAR(20) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        priority ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
        status ENUM('open', 'pending', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
        admin_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        resolved_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_priority (priority),
        INDEX idx_ticket_number (ticket_number),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ support_tickets table created successfully!\n\n";
    
    // Create support_ticket_replies table (for ticket conversations)
    echo "Creating support_ticket_replies table...\n";
    $db->exec("CREATE TABLE IF NOT EXISTS support_ticket_replies (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ticket_id INT NOT NULL,
        user_id INT NULL,
        admin_id INT NULL,
        message TEXT NOT NULL,
        is_admin_reply BOOLEAN NOT NULL DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
        FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
        INDEX idx_ticket_id (ticket_id),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✓ support_ticket_replies table created successfully!\n\n";
    
    echo "</pre>";
    echo "<h3 style='color: green;'>✓ All support tickets tables created successfully!</h3>";
    echo "<p>You can now use the support ticket system.</p>";
    echo "<p><a href='../../users/support.php'>Go to Support Page</a></p>";
    
} catch (PDOException $e) {
    echo "<h3 style='color: red;'>Error creating support tickets tables:</h3>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    error_log("Support tickets table creation error: " . $e->getMessage());
}

