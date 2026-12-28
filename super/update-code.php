<?php require_once __DIR__ . '/include/require_auth.php'; ?>
<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('include/config.php');



if (isset($_POST['userID']) && isset($_POST['customCode'])) {
    $userID = $_POST['userID'];
    $customCode = $_POST['customCode'];

    // Check if the custom code already exists in the database
    $checkQuery = "SELECT COUNT(*) FROM users WHERE custom_code = ?";
    $stmtCheck = $connection->prepare($checkQuery);
    $stmtCheck->bind_param("s", $customCode);
    $stmtCheck->execute();
    $stmtCheck->bind_result($count);
    $stmtCheck->fetch();
    $stmtCheck->close();

    if ($count > 0) {
        // Custom code already exists
        echo "This custom code has already been used. Please enter a unique custom code.";
    } else {
        // Update the custom code in the database
        $updateQuery = "UPDATE users SET custom_code = ? WHERE id = ?";
        $stmtUpdate = $connection->prepare($updateQuery);
        $stmtUpdate->bind_param("si", $customCode, $userID);

        if ($stmtUpdate->execute()) {
            echo "Custom code updated successfully!";
        } else {
            echo "Error updating custom code.";
        }
    }
}


?>
