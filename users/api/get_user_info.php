<?php
/**
 * API endpoint to fetch user information
 */

require_once '../config/config.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

$mlmAuth->requireLogin();
$db = getDB();

try {
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
    
    if (!$userId) {
        echo json_encode([
            'success' => false,
            'error' => 'User ID required'
        ]);
        exit;
    }
    
    // Get user information
    $stmt = $db->prepare("
        SELECT 
            u.id, 
            u.username, 
            up.first_name, 
            up.last_name,
            up.photo,
            COALESCE(pt.total_points, 0) AS points
        FROM users u
        LEFT JOIN user_profiles up ON u.id = up.user_id
        LEFT JOIN points pt ON u.id = pt.user_id
        WHERE u.id = ? AND u.status = 'active'
    ");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode([
            'success' => false,
            'error' => 'User not found'
        ]);
        exit;
    }
    
    $userData = [
        'id' => $user['id'],
        'username' => $user['username'],
        'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'N/A',
        'points' => (float)($user['points'] ?? 0),
        'photo' => $user['photo']
    ];
    
    echo json_encode([
        'success' => true,
        'user' => $userData
    ]);
    
} catch (Exception $e) {
    error_log("Get user info error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch user information'
    ]);
}











