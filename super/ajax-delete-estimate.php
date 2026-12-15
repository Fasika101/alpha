<?php
include('include/config.php');
if(strlen($_SESSION['adminid'])==0)
{ 
    header('location:auth-login.php');
    exit;
}

// Set content type for JSON response
header('Content-Type: application/json');

// Handle AJAX delete request
if (isset($_POST['action']) && $_POST['action'] == 'delete_estimate') {
    $id = intval($_POST['id']);
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid estimate request ID']);
        exit;
    }
    
    // Check if record exists
    $check_query = mysqli_query($connection, "SELECT id FROM request_estimate WHERE id='$id'");
    if(mysqli_num_rows($check_query) == 0) {
        echo json_encode(['success' => false, 'message' => 'Estimate request not found']);
        exit;
    }
    
    // Delete the record
    $query = mysqli_query($connection, "DELETE FROM request_estimate WHERE id='$id'");
    
    if($query && mysqli_affected_rows($connection) > 0) {
        echo json_encode(['success' => true, 'message' => 'Estimate request deleted successfully']);
    } else {
        $error = mysqli_error($connection);
        echo json_encode(['success' => false, 'message' => 'Error deleting estimate request: ' . $error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
