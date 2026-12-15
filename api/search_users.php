<?php
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/../users/config/config.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) >= 1) {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            SELECT DISTINCT u.id, u.username, 
                   COALESCE(CONCAT(up.first_name, ' ', up.middle_name, ' ', up.last_name), up.first_name, u.username) AS full_name
            FROM users u
            LEFT JOIN user_profiles up ON u.id = up.user_id
            INNER JOIN package_purchases pp ON u.id = pp.user_id
            WHERE (u.username LIKE ? OR u.id LIKE ?)
              AND u.status = 'active'
              AND pp.verified_at IS NOT NULL
            ORDER BY u.username
            LIMIT 10
        ");
        $searchTerm = '%' . $query . '%';
        $stmt->execute([$searchTerm, $searchTerm]);
        $users = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'users' => $users
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error loading users: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Query too short'
    ]);
}
?>

