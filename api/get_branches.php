<?php
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/../users/config/config.php';

$country_id = isset($_GET['country_id']) ? intval($_GET['country_id']) : 0;

if ($country_id > 0) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, name, code FROM branches WHERE country_id = ? AND status = 'active' ORDER BY name");
        $stmt->execute([$country_id]);
        $branches = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'branches' => $branches
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error loading branches: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid country ID'
    ]);
}
?>

