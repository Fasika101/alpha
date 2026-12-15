<?php
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/../users/config/config.php';

$region_id = isset($_GET['region_id']) ? intval($_GET['region_id']) : 0;

if ($region_id > 0) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, name, code FROM zones WHERE region_id = ? AND status = 'active' ORDER BY name");
        $stmt->execute([$region_id]);
        $zones = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'zones' => $zones
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error loading zones: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid region ID'
    ]);
}
?>

