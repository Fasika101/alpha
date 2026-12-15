<?php
/**
 * Update MLM ranks table with new 8-level ranking system
 * Entry Level, Distributor, Regional Director, National Director,
 * International Director, Global Ambassador, Royal Crown Diamond, Presidential Ambassador
 * Run this once to update the ranking system
 */

require_once 'config.php';

try {
    $db = getDB();
    
    echo "Updating MLM ranks to new 8-level system...\n\n";
    
    // First, remove old ranks (CT, MT, TT, NTB, IBB, GEB) if they exist
    $oldRanks = ['CT', 'MT', 'TT', 'NTB', 'IBB', 'GEB'];
    foreach ($oldRanks as $oldRank) {
        $checkStmt = $db->prepare("SELECT id FROM mlm_ranks WHERE rank_name = ?");
        $checkStmt->execute([$oldRank]);
        $existing = $checkStmt->fetch();
        if ($existing) {
            // Check if any users have this rank
            $userCheckStmt = $db->prepare("SELECT COUNT(*) FROM user_ranks WHERE rank_id = ?");
            $userCheckStmt->execute([$existing['id']]);
            $userCount = $userCheckStmt->fetchColumn();
            
            if ($userCount > 0) {
                echo "Warning: Rank '{$oldRank}' has {$userCount} users assigned. Skipping deletion.\n";
            } else {
                $deleteStmt = $db->prepare("DELETE FROM mlm_ranks WHERE rank_name = ?");
                $deleteStmt->execute([$oldRank]);
                echo "Deleted old rank '{$oldRank}'\n";
            }
        }
    }
    
    // Define the new ranks
    $ranks = [
        ['name' => 'No Rank', 'level' => 0, 'points' => 0, 'commission' => 0.00],
        ['name' => 'Entry Level', 'level' => 1, 'points' => 0, 'commission' => 5.00],
        ['name' => 'Distributor', 'level' => 2, 'points' => 5000, 'commission' => 7.50],
        ['name' => 'Regional Director', 'level' => 3, 'points' => 0, 'commission' => 10.00],
        ['name' => 'National Director', 'level' => 4, 'points' => 0, 'commission' => 12.50],
        ['name' => 'International Director', 'level' => 5, 'points' => 0, 'commission' => 15.00],
        ['name' => 'Global Ambassador', 'level' => 6, 'points' => 0, 'commission' => 17.50],
        ['name' => 'Royal Crown Diamond', 'level' => 7, 'points' => 0, 'commission' => 20.00],
        ['name' => 'Presidential Ambassador', 'level' => 8, 'points' => 0, 'commission' => 25.00]
    ];
    
    $added = 0;
    $updated = 0;
    $skipped = 0;
    
    foreach ($ranks as $rank) {
        // Check if rank already exists
        $checkStmt = $db->prepare("SELECT id FROM mlm_ranks WHERE rank_name = ?");
        $checkStmt->execute([$rank['name']]);
        $existing = $checkStmt->fetch();
        
        if ($existing) {
            // Update existing rank
            $updateStmt = $db->prepare("
                UPDATE mlm_ranks 
                SET rank_level = ?, points_required = ?, commission_rate = ?
                WHERE rank_name = ?
            ");
            $updateStmt->execute([
                $rank['level'],
                $rank['points'],
                $rank['commission'],
                $rank['name']
            ]);
            echo "Updated rank '{$rank['name']}' (ID: {$existing['id']}, Level: {$rank['level']})\n";
            $updated++;
        } else {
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
            echo "Added rank '{$rank['name']}' (ID: $newId, Level: {$rank['level']})\n";
            $added++;
        }
    }
    
    echo "\nDone! Added $added ranks, updated $updated ranks, skipped $skipped existing ranks.\n";
    echo "\nNext step: Run sync_user_ranks.php to recalculate all users' ranks.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    error_log("Update MLM ranks error: " . $e->getMessage());
    exit(1);
}

