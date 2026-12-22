<?php
/**
 * API endpoint to fetch detailed user information for modal
 */

require_once '../config/config.php';
require_once '../config/auth.php';
require_once '../config/mlm_data.php';

header('Content-Type: application/json');

$mlmAuth->requireLogin();
$db = getDB();
$mlmData = new MLMData($db);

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
            COALESCE(pt.total_points, 0) AS points,
            ur.rank_title,
            ur.group_volume,
            ur.personal_volume
        FROM users u
        LEFT JOIN user_profiles up ON u.id = up.user_id
        LEFT JOIN points pt ON u.id = pt.user_id
        LEFT JOIN user_ranks ur ON u.id = ur.user_id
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
    
    // Count direct nodes (direct children)
    $directNodesStmt = $db->prepare("
        SELECT COUNT(*) AS count
        FROM users
        WHERE position_id = ? AND status = 'active'
    ");
    $directNodesStmt->execute([$userId]);
    $directNodes = (int)($directNodesStmt->fetch()['count'] ?? 0);
    
    // Count total downlines (all levels)
    $totalDownlines = $mlmData->countTotalDownlines($userId);
    
    // Get GPV (Group Personal Volume) - using group_volume from user_ranks
    $gpv = (float)($user['group_volume'] ?? 0);
    
    // Get direct downlines with their pending GPV
    // Pending GPV might be pending commissions or points that haven't been processed
    $downlinesStmt = $db->prepare("
        SELECT 
            u.id,
            u.username,
            up.first_name,
            up.last_name,
            COALESCE(pt.total_points, 0) AS total_points,
            COALESCE(ur.group_volume, 0) AS group_volume,
            COALESCE(ur.personal_volume, 0) AS personal_volume,
            (SELECT IFNULL(SUM(amount), 0) FROM commissions WHERE user_id = u.id AND status = 'pending') AS pending_commissions
        FROM users u
        LEFT JOIN user_profiles up ON u.id = up.user_id
        LEFT JOIN points pt ON u.id = pt.user_id
        LEFT JOIN user_ranks ur ON u.id = ur.user_id
        WHERE u.position_id = ? AND u.status = 'active'
        ORDER BY u.created_at DESC
    ");
    $downlinesStmt->execute([$userId]);
    $downlines = $downlinesStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format downlines with pending GPV
    $downlinesList = [];
    foreach ($downlines as $downline) {
        // Pending GPV = pending commissions or could be calculated differently
        // For now, using pending commissions as pending GPV
        $pendingGPV = (float)($downline['pending_commissions'] ?? 0);
        
        $downlinesList[] = [
            'id' => $downline['id'],
            'username' => $downline['username'],
            'name' => trim(($downline['first_name'] ?? '') . ' ' . ($downline['last_name'] ?? '')) ?: 'N/A',
            'pending_gpv' => $pendingGPV,
            'total_points' => (float)($downline['total_points'] ?? 0)
        ];
    }
    
    // Calculate user rank
    $userRankData = $mlmData->calculateUserRank($userId);
    $rankTitle = $userRankData['rank'] ?? ($user['rank_title'] ?? 'No Rank');
    
    $userData = [
        'id' => $user['id'],
        'username' => $user['username'],
        'name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'N/A',
        'rank' => $rankTitle,
        'saved_rank' => $user['rank_title'] ?: 'No Rank', // what the member sees on their own pages
        'points' => (float)$user['points'],
        'direct_nodes' => $directNodes,
        'downlines' => $totalDownlines,
        'gpv' => $gpv,
        'downlines_list' => $downlinesList
    ];
    
    echo json_encode([
        'success' => true,
        'user' => $userData
    ]);
    
} catch (Exception $e) {
    error_log("Get user details error: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch user details: ' . $e->getMessage()
    ]);
}

