<?php
/**
 * Get Ticket Details API for Admin
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display, but log
ini_set('log_errors', 1);

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/require_auth.php';

header('Content-Type: application/json');

$ticketId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($ticketId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ticket ID']);
    exit;
}

try {
    // Check connection
    if (!$connection) {
        throw new Exception("Database connection failed");
    }
    
    // Get ticket
    $stmt = $connection->prepare("
        SELECT st.*, 
               u.username,
               u.email,
               up.first_name,
               up.last_name
        FROM support_tickets st
        LEFT JOIN users u ON st.user_id = u.id
        LEFT JOIN user_profiles up ON st.user_id = up.user_id
        WHERE st.id = ?
    ");
    
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $connection->error);
    }
    
    $stmt->bind_param("i", $ticketId);
    
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    $ticket = $result->fetch_assoc();
    $stmt->close();
    
    if (!$ticket) {
        echo json_encode(['success' => false, 'message' => 'Ticket not found']);
        exit;
    }
    
    // Get replies - handle both user and admin replies
    $replyStmt = $connection->prepare("
        SELECT str.*
        FROM support_ticket_replies str
        WHERE str.ticket_id = ?
        ORDER BY str.created_at ASC
    ");
    
    if (!$replyStmt) {
        throw new Exception("Reply prepare failed: " . $connection->error);
    }
    
    $replyStmt->bind_param("i", $ticketId);
    
    if (!$replyStmt->execute()) {
        throw new Exception("Reply execute failed: " . $replyStmt->error);
    }
    
    $replyResult = $replyStmt->get_result();
    $replies = [];
    
    while ($row = $replyResult->fetch_assoc()) {
        // Get user/admin info based on reply type
        if ($row['is_admin_reply'] == 1 && !empty($row['admin_id'])) {
            // Admin reply - get from admin table
            $adminStmt = $connection->prepare("SELECT username, full_name FROM admin WHERE id = ?");
            $adminStmt->bind_param("i", $row['admin_id']);
            $adminStmt->execute();
            $adminResult = $adminStmt->get_result();
            $admin = $adminResult->fetch_assoc();
            $adminStmt->close();
            
            if ($admin) {
                $row['username'] = $admin['username'] ?? 'Admin';
                $row['first_name'] = $admin['full_name'] ?? 'Admin';
                $row['last_name'] = '';
            } else {
                $row['username'] = 'Admin';
                $row['first_name'] = 'Admin';
                $row['last_name'] = '';
            }
        } else {
            // User reply - get from users and user_profiles
            if (!empty($row['user_id'])) {
                $userStmt = $connection->prepare("
                    SELECT u.username, up.first_name, up.last_name
                    FROM users u
                    LEFT JOIN user_profiles up ON u.id = up.user_id
                    WHERE u.id = ?
                ");
                $userStmt->bind_param("i", $row['user_id']);
                $userStmt->execute();
                $userResult = $userStmt->get_result();
                $user = $userResult->fetch_assoc();
                $userStmt->close();
                
                if ($user) {
                    $row['username'] = $user['username'] ?? 'User';
                    $row['first_name'] = $user['first_name'] ?? '';
                    $row['last_name'] = $user['last_name'] ?? '';
                } else {
                    $row['username'] = 'User';
                    $row['first_name'] = '';
                    $row['last_name'] = '';
                }
            } else {
                $row['username'] = 'User';
                $row['first_name'] = '';
                $row['last_name'] = '';
            }
        }
        
        $replies[] = $row;
    }
    $replyStmt->close();
    
    $ticket['replies'] = $replies;
    
    echo json_encode(['success' => true, 'ticket' => $ticket]);
    
} catch (Exception $e) {
    error_log("Get ticket admin error: " . $e->getMessage());
    error_log("Get ticket admin trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false, 
        'message' => 'Error loading ticket: ' . $e->getMessage(),
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}

