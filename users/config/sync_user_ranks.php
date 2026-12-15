<?php
/**
 * Sync user ranks based on calculated rank
 * This updates user_ranks table with calculated ranks (bottom-up approach)
 * Run this via admin interface or command line
 */

require_once 'config.php';
require_once 'mlm_data.php';

// Check if running from command line or web
$isCLI = php_sapi_name() === 'cli';

try {
    $db = getDB();
    $mlmData = new MLMData($db);
    
    if (!$isCLI) {
        // Set longer execution time for web requests
        set_time_limit(300); // 5 minutes
    }
    
    if (!$isCLI) {
        header('Content-Type: application/json');
    }
    
    $output = [];
    $output[] = "Syncing user ranks...\n";
    
    // Get rank IDs from mlm_ranks table (all ranks)
    $rankIdsStmt = $db->query("SELECT id, rank_name FROM mlm_ranks");
    $rankIds = [];
    while ($row = $rankIdsStmt->fetch(PDO::FETCH_ASSOC)) {
        $rankIds[$row['rank_name']] = $row['id'];
    }
    
    if (empty($rankIds)) {
        $errorMsg = "ERROR: No ranks found in mlm_ranks table. Please run update_mlm_ranks.php first.";
        if ($isCLI) {
            echo $errorMsg . "\n";
        } else {
            echo json_encode(['success' => false, 'message' => $errorMsg]);
        }
        exit(1);
    }
    
    $output[] = "Found ranks: " . implode(', ', array_keys($rankIds)) . "\n";
    
    // Get all active users ordered by depth (bottom-up: users with no children first)
    // This ensures we calculate children's ranks before parents
    $usersStmt = $db->query("
        SELECT u.id, u.username, 
               (SELECT COUNT(*) FROM users WHERE position_id = u.id AND status = 'active') as child_count
        FROM users u
        WHERE u.status = 'active'
        ORDER BY child_count ASC, u.id ASC
    ");
    $users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $output[] = "Processing " . count($users) . " users (bottom-up approach)...\n";
    
    $updated = 0;
    $created = 0;
    $errors = 0;
    $rankChanges = [];
    
    $db->beginTransaction();
    
    foreach ($users as $user) {
        try {
            // Fetch current rank from database first (before calculation)
            $checkStmt = $db->prepare("SELECT id, rank_id, rank_title FROM user_ranks WHERE user_id = ?");
            $checkStmt->execute([$user['id']]);
            $existing = $checkStmt->fetch();
            $oldRank = $existing['rank_title'] ?? 'None';
            $hadRankBefore = $existing !== false;
            
            // Calculate user's rank and update database (sync script)
            // calculateUserRank() with $updateDatabase=true already handles INSERT/UPDATE internally
            $calculatedRank = $mlmData->calculateUserRank($user['id'], [], false, true);
            
            if (!is_array($calculatedRank) || !isset($calculatedRank['rank'])) {
                $output[] = "ERROR: Invalid rank calculation for user {$user['id']} ({$user['username']})\n";
                $errors++;
                continue;
            }
            
            $rankName = $calculatedRank['rank'];
            $rankLevel = $calculatedRank['level'] ?? 0;
            $points = $calculatedRank['points'] ?? 0;
            
            // Fetch updated rank from database (after calculation) to verify and track changes
            $updatedRankStmt = $db->prepare("SELECT id, rank_id, rank_title, points FROM user_ranks WHERE user_id = ?");
            $updatedRankStmt->execute([$user['id']]);
            $updatedRankData = $updatedRankStmt->fetch();
            
            // Track statistics
            if ($updatedRankData) {
                if ($hadRankBefore) {
                    $updated++;
                    // Check if rank changed
                    if ($existing['rank_id'] != $updatedRankData['rank_id'] || $existing['rank_title'] != $updatedRankData['rank_title']) {
                        $rankChanged = true;
                        $rankChanges[] = [
                            'user_id' => $user['id'],
                            'username' => $user['username'],
                            'old_rank' => $oldRank,
                            'new_rank' => $updatedRankData['rank_title'],
                            'level' => $rankLevel,
                            'points' => $updatedRankData['points']
                        ];
                        if ($isCLI) {
                            $output[] = "Updated user {$user['id']} ({$user['username']}): {$oldRank} → {$updatedRankData['rank_title']} (Level $rankLevel, " . number_format($updatedRankData['points'], 2) . " points)\n";
                        }
                    }
                } else {
                    $created++;
                    if ($isCLI) {
                        $output[] = "Created rank for user {$user['id']} ({$user['username']}): {$updatedRankData['rank_title']} (Level $rankLevel, " . number_format($updatedRankData['points'], 2) . " points)\n";
                    }
                }
            }
            
        } catch (Exception $e) {
            $output[] = "ERROR processing user {$user['id']}: " . $e->getMessage() . "\n";
            $errors++;
        }
    }
    
    $db->commit();
    
    $summary = [
        'success' => true,
        'message' => 'Rank sync completed successfully!',
        'updated' => $updated,
        'created' => $created,
        'errors' => $errors,
        'total' => count($users),
        'rank_changes' => $rankChanges,
        'output' => implode('', $output)
    ];
    
    $summary['output'] .= "\n" . str_repeat("=", 50) . "\n";
    $summary['output'] .= "Sync complete!\n";
    $summary['output'] .= "Updated: $updated users\n";
    $summary['output'] .= "Created: $created users\n";
    $summary['output'] .= "Errors: $errors users\n";
    $summary['output'] .= "Total processed: " . count($users) . " users\n";
    
    if (count($rankChanges) > 0) {
        $summary['output'] .= "\nRank Changes:\n";
        foreach ($rankChanges as $change) {
            $summary['output'] .= "  - {$change['username']}: {$change['old_rank']} → {$change['new_rank']}\n";
        }
    }
    
    if ($isCLI) {
        echo $summary['output'];
    } else {
        echo json_encode($summary);
    }
    
} catch (Exception $e) {
    if (isset($db)) {
        $db->rollBack();
    }
    $errorMsg = "FATAL ERROR: " . $e->getMessage();
    error_log("Sync user ranks error: " . $e->getMessage());
    
    if ($isCLI) {
        echo $errorMsg . "\n";
    } else {
        echo json_encode(['success' => false, 'message' => $errorMsg]);
    }
    exit(1);
}
