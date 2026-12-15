<?php
/**
 * Weekly Commission Processing Script
 * 
 * MANUAL PROCESSING ONLY - Triggered by admin from Commission Approval page
 * 
 * Processes the previous complete week (Sunday through Saturday)
 * - Calculates commissions from the most recent completed week
 * - Adds entries to commissions table with status = 'pending'
 * - Admin must then approve commissions to change status to 'paid'
 * 
 * Week cycle: Sunday (00:00:00) through Saturday (23:59:59)
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mlm_data.php';

$db = getDB();
$mlmData = new MLMData();

// Start transaction
$db->beginTransaction();

try {
    // Get current date and calculate week boundaries
    $now = new DateTime();
    $currentDay = (int)$now->format('w'); // 0 = Sunday, 6 = Saturday
    
    // Calculate the previous complete week (Sunday through Saturday)
    // Always process the most recent COMPLETE week, regardless of when admin runs it
    
    // Find the most recent Saturday (end of last complete week)
    $lastSaturday = clone $now;
    
    if ($currentDay == 0) {
        // If today is Sunday, last Saturday was yesterday
        $lastSaturday->modify('-1 day');
    } elseif ($currentDay == 6) {
        // If today is Saturday, we process last week (not current week)
        // Go back 7 days to get last Saturday
        $lastSaturday->modify('-7 days');
    } else {
        // Monday through Friday: find the most recent Saturday
        // Calculate days to go back to Saturday
        $daysToSaturday = (6 - $currentDay + 7) % 7;
        if ($daysToSaturday == 0) {
            $daysToSaturday = 7; // If calculation gives 0, go back 7 days
        }
        $lastSaturday->modify('-' . $daysToSaturday . ' days');
    }
    
    $lastSaturday->setTime(23, 59, 59); // End of Saturday
    
    // Find the Sunday of that week (start of the week)
    $weekStart = clone $lastSaturday;
    $weekStart->modify('-6 days'); // Go back 6 days to Sunday
    $weekStart->setTime(0, 0, 0); // Start of Sunday
    
    $weekEnd = $lastSaturday;
    
    $weekStartStr = $weekStart->format('Y-m-d');
    $weekEndStr = $weekEnd->format('Y-m-d');
    
    echo "Processing commissions for week: {$weekStartStr} to {$weekEndStr}\n";
    
    // Get all active users
    $usersStmt = $db->prepare("SELECT id FROM users WHERE status = 'active'");
    $usersStmt->execute();
    $users = $usersStmt->fetchAll();
    
    $processedCount = 0;
    $errorCount = 0;
    
    foreach ($users as $user) {
        $userId = $user['id'];
        
        try {
            // 1. Get referral commissions from points_transactions (only unprocessed ones)
            // Process ALL unprocessed referral commissions, not just from current week
            // This ensures any missed commissions from previous weeks are also processed
            $refStmt = $db->prepare("
                SELECT IFNULL(SUM(points), 0) AS total_referral
                FROM points_transactions
                WHERE user_id = ?
                  AND source_type = 'referral_commission'
                  AND processed_at IS NULL
            ");
            $refStmt->execute([$userId]);
            $refResult = $refStmt->fetch();
            $referralCommission = (float)($refResult['total_referral'] ?? 0);
            
            // Also get referral commissions for the current week separately (for tracking)
            $refWeekStmt = $db->prepare("
                SELECT IFNULL(SUM(points), 0) AS total_referral_week
                FROM points_transactions
                WHERE user_id = ?
                  AND source_type = 'referral_commission'
                  AND DATE(created_at) >= ?
                  AND DATE(created_at) <= ?
                  AND processed_at IS NULL
            ");
            $refWeekStmt->execute([$userId, $weekStartStr, $weekEndStr]);
            $refWeekResult = $refWeekStmt->fetch();
            $referralCommissionWeek = (float)($refWeekResult['total_referral_week'] ?? 0);
            
            // 2. Get matching commissions (regular matchings only, excluding c_wallet)
            $pendingMatches = $mlmData->calculatePendingMatches($userId);
            $matchingCommission = (float)($pendingMatches['commission_amount'] ?? 0);
            $cWalletCommission = (float)($pendingMatches['c_wallet_commission_amount'] ?? 0);
            $totalMatches = (int)($pendingMatches['total_matches'] ?? 0);
            $regularMatches = (int)($pendingMatches['regular_matches'] ?? 0);
            $cWalletMatches = (int)($pendingMatches['c_wallet_matches'] ?? 0);
            
            // 3. Process referral commissions separately
            // Process ALL unprocessed referral commissions (including any from previous weeks)
            if ($referralCommission > 0) {
                // Save referral commission to commissions table
                $refCommissionStmt = $db->prepare("
                    INSERT INTO commissions (user_id, order_id, amount, commission_type, status, created_at)
                    VALUES (?, NULL, ?, 'referral', 'pending', NOW())
                ");
                $refCommissionStmt->execute([$userId, $referralCommission]);
                
                // Mark ALL unprocessed referral commission transactions as processed
                // This ensures any missed commissions from previous weeks are also marked
                $markProcessedStmt = $db->prepare("
                    UPDATE points_transactions
                    SET processed_at = NOW()
                    WHERE user_id = ?
                      AND source_type = 'referral_commission'
                      AND processed_at IS NULL
                ");
                $markProcessedStmt->execute([$userId]);
            }
            
            // 4. Process matching commissions separately
            if ($matchingCommission > 0) {
                // Save matching commission to commissions table
                $matchCommissionStmt = $db->prepare("
                    INSERT INTO commissions (user_id, order_id, amount, commission_type, status, created_at)
                    VALUES (?, NULL, ?, 'matching', 'pending', NOW())
                ");
                $matchCommissionStmt->execute([$userId, $matchingCommission]);
            }
            
            // Only process matching points deduction and history if there are matches
            if ($matchingCommission > 0 || $totalMatches > 0) {
                
                // 5. Process matching points deduction
                if ($totalMatches > 0) {
                    // Deduct matched points from matching_points for all legs that were matched
                    foreach ($pendingMatches['matches'] ?? [] as $match) {
                        $child1Id = $match['child1']['id'] ?? null;
                        $child2Id = $match['child2']['id'] ?? null;
                        $pointsDeducted = 600; // Each match deducts 600 points
                        
                        if ($child1Id) {
                            $deductStmt = $db->prepare("
                                UPDATE matching_points 
                                SET matching_points = GREATEST(matching_points - ?, 0),
                                    updated_at = NOW()
                                WHERE user_id = ?
                            ");
                            $deductStmt->execute([$pointsDeducted, $child1Id]);
                        }
                        
                        if ($child2Id) {
                            $deductStmt = $db->prepare("
                                UPDATE matching_points 
                                SET matching_points = GREATEST(matching_points - ?, 0),
                                    updated_at = NOW()
                                WHERE user_id = ?
                            ");
                            $deductStmt->execute([$pointsDeducted, $child2Id]);
                        }
                    }
                    
                    // Record in matching_history
                    $year = (int)$weekEnd->format('Y');
                    $weekNumber = (int)$weekEnd->format('W');
                    
                    foreach ($pendingMatches['matches'] ?? [] as $match) {
                        $child1Id = $match['child1']['id'] ?? null;
                        $child2Id = $match['child2']['id'] ?? null;
                        $matchNumber = $match['match_number'] ?? 0;
                        
                        if ($child1Id && $child2Id) {
                            try {
                                $historyStmt = $db->prepare("
                                    INSERT INTO matching_history 
                                    (parent_id, child1_id, child2_id, match_count, week_number, year, match_date, created_at)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                                    ON DUPLICATE KEY UPDATE match_count = match_count + 1
                                ");
                                $historyStmt->execute([
                                    $userId, 
                                    $child1Id, 
                                    $child2Id, 
                                    1, 
                                    $weekNumber, 
                                    $year, 
                                    $weekEndStr
                                ]);
                            } catch (PDOException $e) {
                                // Ignore duplicate key errors
                                error_log("Matching history insert error (may be duplicate): " . $e->getMessage());
                            }
                        }
                    }
                }
                
                // 6. Save c_wallet matchings to c_wallet table
                if ($cWalletCommission > 0 && $cWalletMatches > 0) {
                    $cWalletStmt = $db->prepare("
                        INSERT INTO c_wallet (user_id, amount, match_count, description, created_at)
                        VALUES (?, ?, ?, ?, NOW())
                    ");
                    $cWalletDescription = sprintf(
                        'Team Building C Wallet - %d match(es) from week %s to %s',
                        $cWalletMatches,
                        $weekStartStr,
                        $weekEndStr
                    );
                    $cWalletStmt->execute([$userId, $cWalletCommission, $cWalletMatches, $cWalletDescription]);
                }
            }
            
            // Log processing results
            $totalCommission = $referralCommission + $matchingCommission;
            if ($totalCommission > 0 || $cWalletCommission > 0) {
                $processedCount++;
                echo "Processed user {$userId}: Referral: $" . number_format($referralCommission, 2) . 
                     ", Matching: $" . number_format($matchingCommission, 2) . 
                     ", Total: $" . number_format($totalCommission, 2) . 
                     ", C Wallet: $" . number_format($cWalletCommission, 2) . "\n";
            }
            
        } catch (Exception $e) {
            $errorCount++;
            error_log("Error processing user {$userId}: " . $e->getMessage());
            echo "Error processing user {$userId}: " . $e->getMessage() . "\n";
        }
    }
    
    // Commit transaction
    $db->commit();
    
    echo "\nProcessing complete!\n";
    echo "Processed: {$processedCount} users\n";
    echo "Errors: {$errorCount} users\n";
    
} catch (Exception $e) {
    $db->rollBack();
    error_log("Weekly commission processing error: " . $e->getMessage());
    echo "Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}

