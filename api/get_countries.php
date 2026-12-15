<?php
header('Content-Type: application/json');

// Include database configuration
require_once __DIR__ . '/../users/config/config.php';

try {
    $db = getDB();
    $stmt = $db->query("SELECT id, name, code FROM countries WHERE status = 'active' ORDER BY name");
    $countries = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'countries' => $countries
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error loading countries: ' . $e->getMessage()
    ]);
}
?>

