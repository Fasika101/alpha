<?php
/**
 * Messages from the public contact form (contact.php), read by the admin pages
 * super/contact.php, contact-replied.php and view-contact.php.
 */

/** Creates the table when it is missing. Works with PDO and mysqli: run it with ->exec() / ->query(). */
const CONTACT_TABLE_SQL = "CREATE TABLE IF NOT EXISTS contact_table (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(30) NOT NULL DEFAULT '',
    service VARCHAR(50) NOT NULL DEFAULT '',
    message TEXT NOT NULL,
    status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status_created (status, created_at),
    INDEX idx_ip_created (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

/** Topics a visitor can choose: stored value => label. */
const CONTACT_TOPICS = [
    'membership' => 'Membership',
    'packages'   => 'Packages',
    'payments'   => 'Payments',
    'my-account' => 'My Account',
    'other'      => 'Other',
];

const CONTACT_MAX_PER_HOUR = 5; // per IP address, against spam

/** Validate and save one submission. Returns an error message, or null when it was saved. */
function contactSaveMessage(PDO $db, array $post, $ip) {
    $value = fn($key) => trim(is_string($post[$key] ?? null) ? $post[$key] : '');
    $name = $value('username');
    $email = $value('email');
    $phone = $value('phone');
    $topic = $value('service');
    $message = $value('message');

    if ($name === '' || mb_strlen($name) > 150) return 'Please enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) return 'Please enter a valid email address.';
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{5,30}$/', $phone)) return 'Please enter a valid phone number, or leave it empty.';
    if (!isset(CONTACT_TOPICS[$topic])) return 'Please choose a topic.';
    if ($message === '') return 'Please type your message.';
    if (mb_strlen($message) > 5000) return 'Your message is too long (maximum 5,000 characters).';

    $db->exec(CONTACT_TABLE_SQL);
    $stmt = $db->prepare("SELECT COUNT(*) FROM contact_table WHERE ip_address = ? AND created_at > NOW() - INTERVAL 1 HOUR");
    $stmt->execute([$ip]);
    if ((int)$stmt->fetchColumn() >= CONTACT_MAX_PER_HOUR) return 'You have sent several messages already. Please try again later.';

    $stmt = $db->prepare("INSERT INTO contact_table (name, email, phone, service, message, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $topic, $message, $ip]);
    return null;
}
