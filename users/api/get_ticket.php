<?php
/**
 * Get Ticket Details API
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();

$ticketId = $_GET['id'] ?? 0;

try {
    // Get ticket
    $stmt = $db->prepare("
        SELECT st.*, 
               u.username,
               up.first_name,
               up.last_name
        FROM support_tickets st
        LEFT JOIN users u ON st.user_id = u.id
        LEFT JOIN user_profiles up ON st.user_id = up.user_id
        WHERE st.id = ? AND st.user_id = ?
    ");
    $stmt->execute([$ticketId, $currentUser['id']]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit;
    }
    
    // Get replies
    $replyStmt = $db->prepare("
        SELECT str.*,
               u.username,
               up.first_name,
               up.last_name
        FROM support_ticket_replies str
        LEFT JOIN users u ON str.user_id = u.id OR str.admin_id = u.id
        LEFT JOIN user_profiles up ON (str.user_id = up.user_id OR str.admin_id = up.user_id)
        WHERE str.ticket_id = ?
        ORDER BY str.created_at ASC
    ");
    $replyStmt->execute([$ticketId]);
    $replies = $replyStmt->fetchAll();
    
    $ticket['replies'] = $replies;
    
    echo json_encode(['success' => true, 'ticket' => $ticket]);
    
} catch (PDOException $e) {
    error_log("Get ticket error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error loading ticket']);
}












