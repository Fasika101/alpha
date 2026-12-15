<?php
/**
 * Add CT/MT/TT/NTB/IBB/GEB ranks to mlm_ranks table
 * Run this once to add the new ranking system
 */

require_once 'config.php';

try {
    $db = getDB();
    
    echo "Adding MLM ranks to database...\n\n";
    
    // First, check if ranks already exist
    $checkStmt = $db->prepare("SELECT COUNT(*) FROM mlm_ranks WHERE rank_name IN ('CT', 'MT', 'TT', 'NTB', 'IBB', 'GEB')");
    $checkStmt->execute();
    $existingCount = $checkStmt->fetchColumn();
    
    if ($existingCount > 0) {
        echo "Some ranks already exist. Checking which ones need to be added...\n";
    }
    
    // Get the next available ID
    $maxIdStmt = $db->query("SELECT MAX(id) FROM mlm_ranks");
    $nextId = (int)$maxIdStmt->fetchColumn() + 1;
    
    // Define the new ranks
    $ranks = [
        ['name' => 'No Rank', 'level' => 0, 'points' => 0, 'commission' => 0.00],
        ['name' => 'CT', 'level' => 1, 'points' => 100, 'commission' => 5.00],
        ['name' => 'MT', 'level' => 2, 'points' => 5000, 'commission' => 7.50],
        ['name' => 'TT', 'level' => 3, 'points' => 10000, 'commission' => 10.00],
        ['name' => 'NTB', 'level' => 4, 'points' => 50000, 'commission' => 12.50],
        ['name' => 'IBB', 'level' => 5, 'points' => 100000, 'commission' => 15.00],
        ['name' => 'GEB', 'level' => 6, 'points' => 500000, 'commission' => 20.00]
    ];
    
    $added = 0;
    $skipped = 0;
    
    foreach ($ranks as $rank) {
        // Check if rank already exists
        $checkStmt = $db->prepare("SELECT id FROM mlm_ranks WHERE rank_name = ?");
        $checkStmt->execute([$rank['name']]);
        $existing = $checkStmt->fetch();
        
        if ($existing) {
            echo "Rank '{$rank['name']}' already exists (ID: {$existing['id']}). Skipping...\n";
            $skipped++;
            continue;
        }
        
        // Insert new rank
        $insertStmt = $db->prepare("
            INSERT INTO mlm_ranks (rank_name, rank_level, points_required, commission_rate) 
            VALUES (?, ?, ?, ?)
        ");
        $insertStmt->execute([
            $rank['name'],
            $rank['level'],
            $rank['points'],
            $rank['commission']
        ]);
        
        $newId = $db->lastInsertId();
        echo "Added rank '{$rank['name']}' (ID: $newId, Level: {$rank['level']}, Points: {$rank['points']})\n";
        $added++;
    }
    
    echo "\nDone! Added $added ranks, skipped $skipped existing ranks.\n";
    echo "\nNext step: Run sync_user_ranks.php to update all users' ranks.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    error_log("Add MLM ranks error: " . $e->getMessage());
    exit(1);
}











