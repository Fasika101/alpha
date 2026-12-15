<?php
include_once('include/config.php');
header('Content-Type: application/json');

$region_id = isset($_GET['region_id']) ? intval($_GET['region_id']) : 0;

if ($region_id > 0) {
    $zones = [];
    $query = "SELECT id, name, code FROM zones WHERE region_id = ? AND status = 'active' ORDER BY name";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("i", $region_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $zones[] = $row;
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'zones' => $zones
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid region ID'
    ]);
}
?>

