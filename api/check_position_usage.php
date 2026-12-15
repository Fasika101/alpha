<?php
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/../users/config/config.php';

$position_id = isset($_GET['position_id']) ? intval($_GET['position_id']) : 0;

if ($position_id > 0) {
    try {
        $db = getDB();
        // Check if position_id_usage table exists, if not return 0
        try {
            $stmt = $db->prepare("SELECT COUNT(*) as usage_count FROM position_id_usage WHERE position_id = ?");
            $stmt->execute([$position_id]);
            $usage = $stmt->fetch();
            
            echo json_encode([
                'success' => true,
                'usage_count' => $usage ? (int)$usage['usage_count'] : 0
            ]);
        } catch (PDOException $e) {
            // Table doesn't exist yet, return 0
            echo json_encode([
                'success' => true,
                'usage_count' => 0
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error checking position usage: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid position ID'
    ]);
}
?>

