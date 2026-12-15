<?php
/**
 * Migration Script: Copy points to matching_points table
 * Run this once to sync existing points data
 */

require_once __DIR__ . '/config.php';

try {
    $db = getDB();
    
    echo "Starting migration: Copying points to matching_points table...\n";
    
    // Copy all points from points table to matching_points table
    $copyStmt = $db->prepare("
        INSERT INTO matching_points (user_id, matching_points)
        SELECT user_id, total_points 
        FROM points
        ON DUPLICATE KEY UPDATE matching_points = VALUES(matching_points)
    ");
    $copyStmt->execute();
    
    $affected = $copyStmt->rowCount();
    echo "Migration completed successfully!\n";
    echo "Copied/Updated {$affected} records in matching_points table.\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    error_log("Migration error: " . $e->getMessage());
    exit(1);
}

