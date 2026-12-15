<?php
include_once('include/config.php');
header('Content-Type: application/json');

$country_id = isset($_GET['country_id']) ? intval($_GET['country_id']) : 0;

if ($country_id > 0) {
    $regions = [];
    $query = "SELECT id, name, code FROM regions WHERE country_id = ? AND status = 'active' ORDER BY name";
    $stmt = $connection->prepare($query);
    $stmt->bind_param("i", $country_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $regions[] = $row;
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'regions' => $regions
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid country ID'
    ]);
}
?>

