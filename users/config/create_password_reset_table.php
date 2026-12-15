<?php
/**
 * Create Password Reset Codes Table
 * Run this once to create the password_reset_codes table
 */

require_once __DIR__ . '/config.php';

try {
    $db = getDB();
    
    // Create password_reset_codes table
    $db->exec("CREATE TABLE IF NOT EXISTS password_reset_codes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        email VARCHAR(100) NOT NULL,
        reset_code VARCHAR(10) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        used TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        INDEX idx_email (email),
        INDEX idx_reset_code (reset_code),
        INDEX idx_expires_at (expires_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    echo "✅ Password reset codes table created successfully!<br>";
    echo "You can now use the password reset functionality.";
    
} catch (PDOException $e) {
    echo "❌ Error creating table: " . htmlspecialchars($e->getMessage());
}

