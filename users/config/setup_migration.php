<?php
/**
 * Setup Migration Script
 * Run this once to set up database tables and columns
 */

require_once __DIR__ . '/config.php';

try {
    $db = getDB();
    
    // Add bank account columns to user_profiles
    try {
        $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'bank_account'");
        if ($checkColumns->rowCount() == 0) {
            $db->exec("ALTER TABLE user_profiles ADD COLUMN bank_account VARCHAR(50) NULL AFTER phone");
        }
        
        $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'bank_name'");
        if ($checkColumns->rowCount() == 0) {
            $db->exec("ALTER TABLE user_profiles ADD COLUMN bank_name VARCHAR(100) NULL AFTER bank_account");
        }
        
        $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'account_holder_name'");
        if ($checkColumns->rowCount() == 0) {
            $db->exec("ALTER TABLE user_profiles ADD COLUMN account_holder_name VARCHAR(100) NULL AFTER bank_name");
        }
    } catch (PDOException $e) {
        error_log("Error adding bank account columns: " . $e->getMessage());
    }
    
    // Create packages table
    $db->exec("CREATE TABLE IF NOT EXISTS packages (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        points INT NOT NULL,
        commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Ensure commission_rate column exists (for legacy databases)
    try {
        $checkCommissionCol = $db->query("SHOW COLUMNS FROM packages LIKE 'commission_rate'");
        if ($checkCommissionCol->rowCount() == 0) {
            $db->exec("ALTER TABLE packages ADD COLUMN commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER points");
        }
    } catch (PDOException $e) {
        error_log("Error ensuring commission_rate column on packages table: " . $e->getMessage());
    }
    
    // Insert packages (check if they exist first)
    // Create points tables
    $db->exec("CREATE TABLE IF NOT EXISTS points (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL UNIQUE,
        total_points DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->exec("CREATE TABLE IF NOT EXISTS points_transactions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        points DECIMAL(12,2) NOT NULL,
        source_type ENUM('package_purchase', 'referral_commission', 'bonus', 'adjustment') NOT NULL,
        description TEXT,
        awarded_date DATE NOT NULL DEFAULT '0000-00-00',
        processed_at TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_points_user (user_id),
        INDEX idx_points_source (source_type),
        INDEX idx_processed_at (processed_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Add processed_at column to existing points_transactions table if it doesn't exist
    try {
        $checkProcessedCol = $db->query("SHOW COLUMNS FROM points_transactions LIKE 'processed_at'");
        if ($checkProcessedCol->rowCount() == 0) {
            $db->exec("ALTER TABLE points_transactions ADD COLUMN processed_at TIMESTAMP NULL DEFAULT NULL AFTER awarded_date");
            $db->exec("ALTER TABLE points_transactions ADD INDEX idx_processed_at (processed_at)");
        }
    } catch (PDOException $e) {
        error_log("Error adding processed_at column to points_transactions: " . $e->getMessage());
    }

    // Seed default packages only when table is empty
    $packageCount = $db->query("SELECT COUNT(*) FROM packages")->fetchColumn();
    if ($packageCount == 0) {
        $packages = [
            ['name' => 'Blue IBO', 'price' => 70.00, 'points' => 50, 'commission_rate' => 5.00],
            ['name' => 'Yellow IBO', 'price' => 120.00, 'points' => 100, 'commission_rate' => 7.50],
            ['name' => 'Orange IBO', 'price' => 70.00, 'points' => 200, 'commission_rate' => 9.00],
            ['name' => 'Green IBO', 'price' => 420.00, 'points' => 400, 'commission_rate' => 12.50],
            ['name' => 'Golden IBO', 'price' => 830.00, 'points' => 800, 'commission_rate' => 15.00]
        ];

        $insertStmt = $db->prepare("INSERT INTO packages (name, price, points, commission_rate, status) VALUES (?, ?, ?, ?, 'active')");
        foreach ($packages as $package) {
            $insertStmt->execute([$package['name'], $package['price'], $package['points'], $package['commission_rate']]);
        }
    }

    // Create points table
    $db->exec("CREATE TABLE IF NOT EXISTS points (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL UNIQUE,
        total_points DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Create points transactions table
    $db->exec("CREATE TABLE IF NOT EXISTS points_transactions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        points DECIMAL(12,2) NOT NULL,
        source_type ENUM('package_purchase', 'referral_commission', 'bonus', 'adjustment') NOT NULL,
        description TEXT,
        awarded_date DATE NOT NULL DEFAULT '0000-00-00',
        processed_at TIMESTAMP NULL DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_points_user (user_id),
        INDEX idx_points_source (source_type),
        INDEX idx_processed_at (processed_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Create package_purchases table
    $db->exec("CREATE TABLE IF NOT EXISTS package_purchases (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        package_id INT NOT NULL,
        package_name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        points INT NOT NULL,
        payment_screenshot VARCHAR(255) NULL,
        status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
        activation_key VARCHAR(50) NULL,
        admin_notes TEXT NULL,
        verified_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        approved_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_status (status),
        INDEX idx_activation_key (activation_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Notify waitlist table for coming-soon subscribers
    $db->exec("CREATE TABLE IF NOT EXISTS notify_waitlist (
        id INT PRIMARY KEY AUTO_INCREMENT,
        email VARCHAR(160) NOT NULL UNIQUE,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Ensure team_building_rate column exists in packages table
    try {
        $checkTeamBuildingCol = $db->query("SHOW COLUMNS FROM packages LIKE 'team_building_rate'");
        if ($checkTeamBuildingCol->rowCount() == 0) {
            $db->exec("ALTER TABLE packages ADD COLUMN team_building_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER commission_rate");
        }
    } catch (PDOException $e) {
        error_log("Error ensuring team_building_rate column on packages table: " . $e->getMessage());
    }
    
    // Create matching_points table (for team building matching)
    $db->exec("CREATE TABLE IF NOT EXISTS matching_points (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL UNIQUE,
        matching_points DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Create matching_commission table (stores processed commissions)
    $db->exec("CREATE TABLE IF NOT EXISTS matching_commission (
        id INT PRIMARY KEY AUTO_INCREMENT,
        parent_id INT NOT NULL,
        match_count INT NOT NULL DEFAULT 0,
        commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        week_start DATE NOT NULL,
        week_end DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_parent_id (parent_id),
        INDEX idx_week (week_start, week_end)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Create matching_history table (tracks which children matched)
    $db->exec("CREATE TABLE IF NOT EXISTS matching_history (
        id INT PRIMARY KEY AUTO_INCREMENT,
        parent_id INT NOT NULL,
        child1_id INT NOT NULL,
        child2_id INT NOT NULL,
        match_count INT NOT NULL DEFAULT 0,
        week_number INT NOT NULL,
        year INT NOT NULL,
        match_date DATE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (child1_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (child2_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_match (parent_id, child1_id, child2_id, week_number, year),
        INDEX idx_parent_week (parent_id, week_number, year)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Create c_wallet table (stores every 6th matching commission - not withdrawable)
    $db->exec("CREATE TABLE IF NOT EXISTS c_wallet (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        match_count INT NOT NULL DEFAULT 0,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Create error_logs table (stores system errors separately for users and admins)
    $db->exec("CREATE TABLE IF NOT EXISTS error_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        error_type ENUM('user', 'admin', 'system') NOT NULL DEFAULT 'system',
        error_level VARCHAR(20) NOT NULL DEFAULT 'error',
        error_message TEXT NOT NULL,
        error_file VARCHAR(500),
        error_line INT,
        error_context TEXT,
        user_id INT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_error_type (error_type),
        INDEX idx_error_level (error_level),
        INDEX idx_created_at (created_at),
        INDEX idx_user_id (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Create support_tickets table (for user support tickets)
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
    
    // Create support_ticket_replies table (for ticket conversations)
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
    
    // Add columns to commissions table for payment tracking
    try {
        $checkPaidAtCol = $db->query("SHOW COLUMNS FROM commissions LIKE 'paid_at'");
        if ($checkPaidAtCol->rowCount() == 0) {
            $db->exec("ALTER TABLE commissions ADD COLUMN paid_at TIMESTAMP NULL DEFAULT NULL AFTER status");
        }
        
        $checkTransactionCol = $db->query("SHOW COLUMNS FROM commissions LIKE 'transaction_number'");
        if ($checkTransactionCol->rowCount() == 0) {
            $db->exec("ALTER TABLE commissions ADD COLUMN transaction_number VARCHAR(100) NULL DEFAULT NULL AFTER paid_at");
        }
        
        $checkAdminNoteCol = $db->query("SHOW COLUMNS FROM commissions LIKE 'admin_note'");
        if ($checkAdminNoteCol->rowCount() == 0) {
            $db->exec("ALTER TABLE commissions ADD COLUMN admin_note TEXT NULL DEFAULT NULL AFTER transaction_number");
        }
    } catch (PDOException $e) {
        error_log("Error adding columns to commissions table: " . $e->getMessage());
    }
    
    // Don't output anything when included
    if (php_sapi_name() === 'cli') {
        echo "Database migration completed successfully!";
    }
    
} catch (PDOException $e) {
    error_log("Migration error: " . $e->getMessage());
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage();
    }
}

