<?php require_once __DIR__ . '/include/require_auth.php'; ?>
<?php
/**
 * Database Setup Script
 * Run this file once to create the necessary tables
 */

include 'include/config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup - Menorah Trustees</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #127def; }
        .success { color: #28a745; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 5px; margin: 10px 0; }
        .info { color: #0c5460; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>📊 Database Setup - Menorah Trustees</h1>
";

// SQL for creating tickets_purchased table
$sql_tickets = "CREATE TABLE IF NOT EXISTS `tickets_purchased` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_type` varchar(50) NOT NULL COMMENT 'bronze, gold, or diamond',
  `ticket_name` varchar(100) NOT NULL COMMENT 'Full ticket name',
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price_per_ticket` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `buyer_name` varchar(255) NOT NULL,
  `buyer_email` varchar(255) NOT NULL,
  `buyer_phone` varchar(50) NOT NULL,
  `buyer_address` varchar(255) NOT NULL,
  `referral_code` varchar(100) DEFAULT NULL,
  `payment_status` enum('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_id` varchar(255) DEFAULT NULL COMMENT 'Chapa transaction ID',
  `payment_method` varchar(50) DEFAULT 'chapa',
  `payment_date` datetime DEFAULT NULL,
  `coupon_code` varchar(100) DEFAULT NULL COMMENT 'Generated coupon code for buyer',
  `coupon_sent` tinyint(1) DEFAULT 0 COMMENT '0=not sent, 1=sent',
  `notes` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `buyer_email` (`buyer_email`),
  KEY `payment_status` (`payment_status`),
  KEY `ticket_type` (`ticket_type`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// SQL for creating admin table
$sql_admin = "CREATE TABLE IF NOT EXISTS `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'MD5 hashed password',
  `email` varchar(255) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// SQL for inserting default admin
$sql_insert_admin = "INSERT INTO `admin` (`username`, `password`, `email`, `full_name`) 
VALUES ('admin', '0192023a7bbd73250516f069df18b500', 'admin@menoratrustees.org', 'System Administrator')
ON DUPLICATE KEY UPDATE username=username";

// Execute tickets_purchased table creation
echo "<h3>Creating tickets_purchased table...</h3>";
if (mysqli_query($connection, $sql_tickets)) {
    echo "<div class='success'>✅ Table 'tickets_purchased' created successfully!</div>";
} else {
    echo "<div class='error'>❌ Error creating tickets_purchased table: " . mysqli_error($connection) . "</div>";
}

// Execute admin table creation
echo "<h3>Creating admin table...</h3>";
if (mysqli_query($connection, $sql_admin)) {
    echo "<div class='success'>✅ Table 'admin' created successfully!</div>";
} else {
    echo "<div class='error'>❌ Error creating admin table: " . mysqli_error($connection) . "</div>";
}

// Insert default admin
echo "<h3>Creating default admin user...</h3>";
if (mysqli_query($connection, $sql_insert_admin)) {
    echo "<div class='success'>✅ Default admin user created successfully!</div>";
    echo "<div class='info'><strong>Default Login Credentials:</strong><br>";
    echo "Username: <code>admin</code><br>";
    echo "Password: <code>admin123</code><br>";
    echo "<strong>⚠️ Please change this password after first login!</strong></div>";
} else {
    echo "<div class='error'>❌ Error creating admin user: " . mysqli_error($connection) . "</div>";
}

// SQL for creating tickets table (ticket definitions)
$sql_tickets_definition = "CREATE TABLE IF NOT EXISTS `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_name` varchar(100) NOT NULL,
  `ticket_type` varchar(50) NOT NULL COMMENT 'bronze, gold, diamond',
  `price` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `badge_gradient` varchar(255) DEFAULT NULL COMMENT 'CSS gradient for badge',
  `front_image` varchar(255) DEFAULT NULL,
  `back_image` varchar(255) DEFAULT NULL,
  `features` text DEFAULT NULL COMMENT 'JSON array of features',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ticket_type` (`ticket_type`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// SQL for inserting default tickets
$sql_insert_tickets = "INSERT INTO `tickets` (`ticket_name`, `ticket_type`, `price`, `description`, `badge_gradient`, `front_image`, `back_image`, `display_order`) VALUES
('Bronze Access', 'bronze', 800.00, 'Entry-level access to our exclusive community event with essential benefits.', 'linear-gradient(135deg, #cd7f32, #b87333)', 'tickets/front.jpg', 'tickets/back.jpg', 1),
('Gold Access', 'gold', 1500.00, 'Enhanced experience with premium seating and exclusive perks.', 'linear-gradient(135deg, #d4af37, #ffd700)', 'tickets/back.jpg', 'tickets/front.jpg', 2),
('Diamond Access', 'diamond', 3000.00, 'This digital coupon represents your contribution to Menorah Trustees mission to build an Ethiopia free from substance use disorder.', 'linear-gradient(135deg, #b9f2ff, #00d4ff)', 'tickets/front.jpg', 'tickets/back.jpg', 3)";

// Execute tickets table creation
echo "<h3>Creating tickets (definitions) table...</h3>";
if (mysqli_query($connection, $sql_tickets_definition)) {
    echo "<div class='success'>✅ Table 'tickets' created successfully!</div>";
    
    // Insert default tickets
    if (mysqli_query($connection, $sql_insert_tickets)) {
        echo "<div class='success'>✅ Default tickets added successfully!</div>";
    } else {
        echo "<div class='error'>❌ Error inserting default tickets: " . mysqli_error($connection) . "</div>";
    }
} else {
    echo "<div class='error'>❌ Error creating tickets table: " . mysqli_error($connection) . "</div>";
}

// Show table structure
echo "<h3>📋 Tickets Purchased Table Structure:</h3>";
echo "<ul>
    <li><strong>id</strong> - Unique purchase ID</li>
    <li><strong>ticket_type</strong> - bronze, gold, or diamond</li>
    <li><strong>ticket_name</strong> - Full ticket name</li>
    <li><strong>quantity</strong> - Number of tickets purchased</li>
    <li><strong>price_per_ticket</strong> - Price per single ticket</li>
    <li><strong>total_amount</strong> - Total purchase amount</li>
    <li><strong>buyer_name</strong> - Customer's full name</li>
    <li><strong>buyer_email</strong> - Customer's email</li>
    <li><strong>buyer_phone</strong> - Customer's phone number</li>
    <li><strong>buyer_address</strong> - Customer's address</li>
    <li><strong>referral_code</strong> - Referral code used (optional)</li>
    <li><strong>payment_status</strong> - pending, completed, failed, or refunded</li>
    <li><strong>transaction_id</strong> - Chapa transaction ID</li>
    <li><strong>payment_method</strong> - Payment method used</li>
    <li><strong>payment_date</strong> - Date payment was completed</li>
    <li><strong>coupon_code</strong> - Generated digital coupon code</li>
    <li><strong>coupon_sent</strong> - Whether coupon email was sent</li>
    <li><strong>notes</strong> - Additional notes</li>
    <li><strong>ip_address</strong> - Buyer's IP address</li>
    <li><strong>created_at</strong> - Purchase creation timestamp</li>
    <li><strong>updated_at</strong> - Last update timestamp</li>
</ul>";

echo "<div class='info'><strong>✨ Database setup completed!</strong><br>";
echo "You can now proceed to use the admin panel.<br>";
echo "<a href='auth-login.php' style='color: #127def; text-decoration: none; font-weight: bold;'>→ Go to Login Page</a></div>";

echo "<div style='margin-top: 30px; padding: 15px; background: #fff3cd; border-radius: 5px;'>";
echo "<strong>⚠️ Security Notice:</strong> Delete this setup file (<code>setup_database.php</code>) after running it for security purposes.";
echo "</div>";

echo "    </div>
</body>
</html>";

mysqli_close($connection);
?>
