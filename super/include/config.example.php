<?php
// COPY THIS FILE TO config.php AND FILL IN THE REAL VALUES. config.php is not in git.

	// Alpha Planet Bridge - MLM System Database Connection
	$connection = new mysqli("localhost","your_database_user","your_database_password","your_database_name");
	if($connection->connect_error){
		die("Connection Failed! ".$connection->connect_error);
	}
	
	// Set charset to utf8mb4 for proper character encoding
	$connection->set_charset("utf8mb4");
?>

