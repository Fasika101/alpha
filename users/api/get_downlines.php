<?php
/**
 * API endpoint to fetch downlines for a specific user
 */

require_once '../config/config.php';
require_once '../config/auth.php';

header('Content-Type: application/json');

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();

try {
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : $currentUser['id'];
    
    // Verify user has permission to view this user's downlines
    // For now, allow viewing own downlines or downlines of users in their tree
    // You can add more permission checks here if needed
    
    // Get direct downlines (children via position_id)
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
        WHERE u.position_id = ? AND u.status = 'active'
        ORDER BY u.created_at DESC
    ");
    $stmt->execute([$userId]);
    $downlines = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the response
    $result = [];
    foreach ($downlines as $downline) {
        $result[] = [
            'id' => $downline['id'],
            'username' => $downline['username'],
            'name' => trim(($downline['first_name'] ?? '') . ' ' . ($downline['last_name'] ?? '')) ?: 'N/A',
            'points' => (float)($downline['points'] ?? 0),
            'photo' => $downline['photo']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'downlines' => $result
    ]);
    
} catch (Exception $e) {
    error_log("Get downlines error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch downlines'
    ]);
}











