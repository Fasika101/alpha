<?php
/**
 * Sync Purchase Points to User Ranks
 * This script syncs all completed package purchases to user_ranks table
 * Run this once to migrate existing completed purchases
 */

require_once __DIR__ . '/config.php';

try {
    $db = getDB();
    $db->beginTransaction();
    
    echo "Starting point synchronization...\n";
    
    // Get all completed purchases that have been verified
    $stmt = $db->prepare("
        SELECT DISTINCT user_id, SUM(points) as total_points
        FROM package_purchases
        WHERE status = 'completed' AND verified_at IS NOT NULL
        GROUP BY user_id
    ");
    $stmt->execute();
    $completedPurchases = $stmt->fetchAll();
    
    $updated = 0;
    $created = 0;
    
    foreach ($completedPurchases as $purchase) {
        $userId = $purchase['user_id'];
        $totalPoints = $purchase['total_points'];
        
        // Check if user_ranks record exists
        $checkStmt = $db->prepare("SELECT id, points FROM user_ranks WHERE user_id = ?");
        $checkStmt->execute([$userId]);
        $existingRank = $checkStmt->fetch();
        
        if ($existingRank) {
            // Get current points from completed purchases
            $currentPointsStmt = $db->prepare("
                SELECT COALESCE(SUM(points), 0) as total_purchase_points
                FROM package_purchases
                WHERE user_id = ? AND status = 'completed' AND verified_at IS NOT NULL
            ");
            $currentPointsStmt->execute([$userId]);
            $currentTotal = $currentPointsStmt->fetchColumn();
            
            // Only update if points don't match (to avoid double counting)
            if ($existingRank['points'] != $currentTotal) {
                $updateStmt = $db->prepare("
                    UPDATE user_ranks 
                    SET points = ? 
                    WHERE user_id = ?
                ");
                $updateStmt->execute([$currentTotal, $userId]);
                $updated++;
                echo "Updated user $userId: Set points to $currentTotal\n";
            }
        } else {
            // Create new user_ranks record
            $defaultRankId = 1; // Bronze rank
            $insertStmt = $db->prepare("
                INSERT INTO user_ranks (user_id, rank_id, rank_title, points) 
                VALUES (?, ?, 'Bronze', ?)
            ");
            $insertStmt->execute([$userId, $defaultRankId, $totalPoints]);
            $created++;
            echo "Created user_ranks for user $userId with $totalPoints points\n";
        }
    }
    
    $db->commit();
    
    echo "\nSynchronization complete!\n";
    echo "Created: $created records\n";
    echo "Updated: $updated records\n";
    echo "Total processed: " . count($completedPurchases) . " users\n";
    
} catch (PDOException $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    echo "Error: " . $e->getMessage() . "\n";
    error_log("Sync purchase points error: " . $e->getMessage());
    exit(1);
}

