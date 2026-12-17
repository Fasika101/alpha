<?php
/**
 * MLM System Data Management
 */

require_once 'auth.php';

class MLMData {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Get user dashboard data
     */
    public function getDashboardData($userId) {
        try {
            // Check if user has completed package purchase (verified)
            $packageCheck = $this->db->prepare("
                SELECT COUNT(*) as has_completed 
                FROM package_purchases 
                WHERE user_id = ? AND status = 'completed' AND verified_at IS NOT NULL
            ");
            $packageCheck->execute([$userId]);
            $hasCompletedPackage = $packageCheck->fetchColumn() > 0;
            
            // Get user profile with rank
            if ($hasCompletedPackage) {
                // User has completed package - show actual rank
                $stmt = $this->db->prepare("
                    SELECT u.*, up.first_name, up.last_name, up.phone, up.photo,
                           ur.rank_title, ur.points, ur.personal_volume, ur.group_volume, ur.recruit_count,
                           m.rank_name, m.rank_level, m.commission_rate,
                           w.balance, w.total_earned
                    FROM users u
                    LEFT JOIN user_profiles up ON u.id = up.user_id
                    LEFT JOIN user_ranks ur ON u.id = ur.user_id
                    LEFT JOIN mlm_ranks m ON ur.rank_id = m.id
                    LEFT JOIN wallets w ON u.id = w.user_id
                    WHERE u.id = ?
                ");
            } else {
                // User hasn't completed package - show first rank (Bronze)
                $stmt = $this->db->prepare("
                    SELECT u.*, up.first_name, up.last_name, up.phone, up.photo,
                           'Bronze' as rank_title, 0 as points, 0.00 as personal_volume, 0.00 as group_volume, 0 as recruit_count,
                           'Bronze' as rank_name, 1 as rank_level, 5.00 as commission_rate,
                           w.balance, w.total_earned
                    FROM users u
                    LEFT JOIN user_profiles up ON u.id = up.user_id
                    LEFT JOIN wallets w ON u.id = w.user_id
                    WHERE u.id = ?
                ");
            }
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();
            
            if (!$profile) return null;
            
            // Get pending commissions
            $stmt = $this->db->prepare("SELECT SUM(amount) as pending FROM commissions WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$userId]);
            $pending = $stmt->fetch()['pending'] ?? 0;
            
            // Get recent activities
            $stmt = $this->db->prepare("SELECT * FROM activities WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([$userId]);
            $activities = $stmt->fetchAll();
            
            // Get next rank info (only if package is completed)
            $nextRank = null;
            if ($hasCompletedPackage && isset($profile['rank_level'])) {
                $stmt = $this->db->prepare("SELECT * FROM mlm_ranks WHERE rank_level > ? ORDER BY rank_level ASC LIMIT 1");
                $stmt->execute([$profile['rank_level']]);
                $nextRank = $stmt->fetch();
            }
            
            // Calculate rank progress
            $rankProgress = 0;
            if ($nextRank && $hasCompletedPackage) {
                $currentPoints = $profile['points'] ?? 0;
                $requiredPoints = $nextRank['points_required'] ?? 0;
                // Only calculate progress if required points > 0 to avoid division by zero
                if ($requiredPoints > 0) {
                    $rankProgress = ($currentPoints / $requiredPoints) * 100;
                    if ($rankProgress > 100) $rankProgress = 100;
                } else {
                    // For ranks without point requirements (e.g., rank-based requirements), set progress to 0
                    // Progress will be calculated based on rank requirements elsewhere
                    $rankProgress = 0;
                }
            }
            
            return [
                'profile' => $profile,
                'pending_commissions' => $pending,
                'activities' => $activities,
                'next_rank' => $nextRank,
                'rank_progress' => $rankProgress
            ];
        } catch (PDOException $e) {
            error_log("Get dashboard data error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get team members (downline)
     */
    public function getTeamMembers($userId, $level = 1, $limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, u.email, up.first_name, up.last_name, up.photo,
                       ur.rank_title, ur.points, ur.recruit_count,
                       m.rank_name, m.rank_level
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN user_ranks ur ON u.id = ur.user_id
                LEFT JOIN mlm_ranks m ON ur.rank_id = m.id
                WHERE u.sponsor_id = ? AND u.status = 'active'
                ORDER BY u.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get team members error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get leaderboard data
     */
    public function getLeaderboard($category = 'volume', $limit = 50) {
        try {
            switch($category) {
                case 'volume':
                    $orderBy = 'group_volume';
                    break;
                case 'recruits':
                    $orderBy = 'recruit_count';
                    break;
                case 'points':
                    $orderBy = 'points';
                    break;
                default:
                    $orderBy = 'group_volume';
                    break;
            }
            
            $stmt = $this->db->prepare("
                SELECT u.id, u.username, up.first_name, up.last_name, up.photo,
                       ur.rank_title, ur.points, ur.personal_volume, ur.group_volume, ur.recruit_count,
                       m.rank_name, m.rank_level
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN user_ranks ur ON u.id = ur.user_id
                LEFT JOIN mlm_ranks m ON ur.rank_id = m.id
                WHERE u.status = 'active'
                ORDER BY ur.$orderBy DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get leaderboard error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get commissions history
     */
    public function getCommissions($userId, $limit = 50) {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, o.order_number
                FROM commissions c
                LEFT JOIN orders o ON c.order_id = o.id
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get commissions error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get total referral commission earned by user
     */
    public function getTotalReferralCommission($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT IFNULL(SUM(amount), 0) AS total_commission
                FROM commissions
                WHERE user_id = ? AND commission_type = 'direct' AND status = 'paid'
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return $result['total_commission'] ?? 0;
        } catch (PDOException $e) {
            error_log("Get total referral commission error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get pending referral commissions grouped by week (Sunday to Saturday)
     */
    public function getPendingReferralCommissionsByWeek($userId) {
        try {
            // First, get week summaries from points_transactions (only unprocessed)
            // YEARWEEK(date, 0) - Week starts on Sunday (mode 0)
            $stmt = $this->db->prepare("
                SELECT 
                    YEARWEEK(created_at, 0) AS week_number,
                    YEAR(created_at) AS year,
                    MIN(DATE(created_at)) AS week_start,
                    MAX(DATE(created_at)) AS week_end,
                    COUNT(*) AS commission_count,
                    SUM(points) AS total_amount
                FROM points_transactions
                WHERE user_id = ? 
                    AND source_type = 'referral_commission'
                    AND processed_at IS NULL
                GROUP BY YEARWEEK(created_at, 0), YEAR(created_at)
                ORDER BY year DESC, week_number DESC
            ");
            $stmt->execute([$userId]);
            $weeks = $stmt->fetchAll();
            
            // Then, fetch individual commissions for each week (only unprocessed)
            $result = [];
            foreach ($weeks as $week) {
                $commissionsStmt = $this->db->prepare("
                    SELECT id, points AS amount, description, created_at, awarded_date
                    FROM points_transactions
                    WHERE user_id = ? 
                        AND source_type = 'referral_commission'
                        AND YEARWEEK(created_at, 0) = ?
                        AND YEAR(created_at) = ?
                        AND processed_at IS NULL
                    ORDER BY created_at DESC
                ");
                $commissionsStmt->execute([$userId, $week['week_number'], $week['year']]);
                $commissions = $commissionsStmt->fetchAll();
                
                // Ensure week_start is Sunday and week_end is Saturday
                $weekStartDate = new DateTime($week['week_start']);
                $weekEndDate = new DateTime($week['week_end']);
                
                // Adjust to Sunday (0) if not already
                $dayOfWeek = (int)$weekStartDate->format('w'); // 0 = Sunday, 6 = Saturday
                if ($dayOfWeek != 0) {
                    $weekStartDate->modify('-' . $dayOfWeek . ' days');
                }
                
                // Adjust to Saturday (6) if not already
                $dayOfWeekEnd = (int)$weekEndDate->format('w');
                if ($dayOfWeekEnd != 6) {
                    $daysToAdd = 6 - $dayOfWeekEnd;
                    $weekEndDate->modify('+' . $daysToAdd . ' days');
                }
                
                $result[] = [
                    'week_number' => $week['week_number'],
                    'year' => $week['year'],
                    'week_start' => $weekStartDate->format('Y-m-d'),
                    'week_end' => $weekEndDate->format('Y-m-d'),
                    'commission_count' => $week['commission_count'],
                    'total_amount' => $week['total_amount'],
                    'commissions' => $commissions
                ];
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Get pending referral commissions by week error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get total pending referral commission for current week (Sunday to Saturday)
     */
    public function getCurrentWeekPendingReferralCommission($userId) {
        try {
            // YEARWEEK(date, 0) - Week starts on Sunday
            // Only get unprocessed referral commissions
            $stmt = $this->db->prepare("
                SELECT IFNULL(SUM(points), 0) AS total_commission
                FROM points_transactions
                WHERE user_id = ? 
                    AND source_type = 'referral_commission'
                    AND YEARWEEK(created_at, 0) = YEARWEEK(CURDATE(), 0)
                    AND YEAR(created_at) = YEAR(CURDATE())
                    AND processed_at IS NULL
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return $result['total_commission'] ?? 0;
        } catch (PDOException $e) {
            error_log("Get current week pending referral commission error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get referral commission history from points_transactions
     */
    public function getReferralCommissionHistory($userId, $limit = 100) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    id,
                    points AS amount,
                    description,
                    created_at,
                    awarded_date,
                    'referral' AS commission_type,
                    'paid' AS status
                FROM points_transactions
                WHERE user_id = ? 
                    AND source_type = 'referral_commission'
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get referral commission history error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get matching commission history from matching_commission table
     */
    public function getMatchingCommissionHistory($userId, $limit = 100) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    id,
                    commission_amount AS amount,
                    match_count,
                    week_start,
                    week_end,
                    created_at,
                    'matching' AS commission_type,
                    'paid' AS status,
                    CONCAT('Team Building Bonus - ', match_count, ' match(es) for week ', DATE_FORMAT(week_start, '%M %d'), ' - ', DATE_FORMAT(week_end, '%M %d, %Y')) AS description
                FROM matching_commission
                WHERE parent_id = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$userId, $limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get matching commission history error: " . $e->getMessage());
            return [];
        }
    }

    /** 
     * Get personal points summary and transactions (from own package purchases)
     */
    public function getPersonalPointsData($userId, $limit = 100) {
        try {
            // Total personal points from package purchases only
            $totalStmt = $this->db->prepare("
                SELECT IFNULL(SUM(points), 0) AS total_points
                FROM points_transactions
                WHERE user_id = ? AND source_type = 'package_purchase'
            ");
            $totalStmt->execute([$userId]);
            $totalRow = $totalStmt->fetch();

            // Transaction history
            $txStmt = $this->db->prepare("
                SELECT points, source_type, description, awarded_date, created_at
                FROM points_transactions
                WHERE user_id = ? AND source_type = 'package_purchase'
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $txStmt->bindValue(1, $userId, PDO::PARAM_INT);
            $txStmt->bindValue(2, $limit, PDO::PARAM_INT);
            $txStmt->execute();
            $transactions = $txStmt->fetchAll();

            return [
                'total_points' => $totalRow['total_points'] ?? 0,
                'transactions' => $transactions,
            ];
        } catch (PDOException $e) {
            error_log("Get personal points data error: " . $e->getMessage());
            return [
                'total_points' => 0,
                'transactions' => []
            ];
        }
    }

    /**
     * Get group points summary for direct legs (position_id children)
     * Fetches points from points table (GPV points)
     */
    public function getGroupPointsData($userId, $limitLegs = 4) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    u.id,
                    u.username,
                    up.first_name,
                    up.last_name,
                    IFNULL(p.total_points, 0) AS total_points
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN points p ON u.id = p.user_id
                WHERE u.position_id = ?
                ORDER BY u.created_at ASC
                LIMIT ?
            ");
            $stmt->bindValue(1, $userId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limitLegs, PDO::PARAM_INT);
            $stmt->execute();
            $legs = $stmt->fetchAll();

            $totalGroupPoints = 0;
            foreach ($legs as $leg) {
                $totalGroupPoints += (float)($leg['total_points'] ?? 0);
            }

            return [
                'legs' => $legs,
                'total_group_points' => $totalGroupPoints,
            ];
        } catch (PDOException $e) {
            error_log("Get group points data error: " . $e->getMessage());
            return ['legs' => [], 'total_group_points' => 0];
        }
    }
    
    /**
     * Get user rank from database (fast) or calculate if not found
     * Use this for display purposes - it's much faster than calculateUserRank()
     * 
     * @param int $userId User ID
     * @return array Rank data
     */
    public function getUserRank($userId) {
        try {
            // Try to get from database first (fast)
            $stmt = $this->db->prepare("
                SELECT 
                    ur.rank_title,
                    ur.points,
                    mr.rank_level,
                    mr.rank_name
                FROM user_ranks ur
                JOIN mlm_ranks mr ON ur.rank_id = mr.id
                WHERE ur.user_id = ?
            ");
            $stmt->execute([$userId]);
            $rankData = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rankData) {
                // Get points from points table for accuracy
                $pointsStmt = $this->db->prepare("SELECT IFNULL(total_points, 0) AS total_points FROM points WHERE user_id = ?");
                $pointsStmt->execute([$userId]);
                $pointsData = $pointsStmt->fetch(PDO::FETCH_ASSOC);
                $currentPoints = (float)($pointsData['total_points'] ?? $rankData['points'] ?? 0);
                
                return [
                    'rank' => $rankData['rank_name'] ?? $rankData['rank_title'],
                    'level' => (int)($rankData['rank_level'] ?? 0),
                    'points' => $currentPoints
                ];
            }
            
            // If not in database, return default rank WITHOUT auto-calculating
            // This prevents automatic rank assignment when ranks are cleared
            // Admin must manually process ranks via rank_processing.php
            $pointsStmt = $this->db->prepare("SELECT IFNULL(total_points, 0) AS total_points FROM points WHERE user_id = ?");
            $pointsStmt->execute([$userId]);
            $pointsData = $pointsStmt->fetch(PDO::FETCH_ASSOC);
            $currentPoints = (float)($pointsData['total_points'] ?? 0);
            
            return [
                'rank' => 'No Rank',
                'level' => 0,
                'points' => $currentPoints
            ];
            
        } catch (Exception $e) {
            error_log("Get user rank error: " . $e->getMessage());
            // Return default rank instead of calculating
            return [
                'rank' => 'No Rank',
                'level' => 0,
                'points' => 0
            ];
        }
    }
    
    /**
     * Calculate user's rank based on new ranking system:
     * Entry Level, Distributor, Regional Director, National Director,
     * International Director, Global Ambassador, Royal Crown Diamond, Presidential Ambassador
     * Calculated with the rank engine (users/config/rank_engine.php), which holds
     * the rules. The whole tree is computed once per request and cached.
     */
    public function calculateUserRank($userId, $visited = [], $skipDownlineChecks = false, $updateDatabase = false) {
        // Rules live in rank_engine.php (one place for member pages and admin processing).
        // $visited / $skipDownlineChecks are kept for compatibility and no longer needed.
        static $cache = null;
        try {
            if (empty($userId) || !is_numeric($userId)) {
                return ['rank' => 'No Rank', 'level' => 0, 'points' => 0];
            }
            require_once __DIR__ . '/rank_engine.php';
            if ($cache === null) {
                $cache = rankEngineComputeAll($this->db);
            }
            $r = $cache[(int)$userId] ?? null;
            if ($r === null) {
                return ['rank' => 'No Rank', 'level' => 0, 'points' => 0];
            }

            $result = [
                'rank'   => $r['rank'],
                'level'  => $r['level'],
                'points' => $r['points'],
                'next_rank' => RANK_ENGINE_LEVELS[$r['level'] + 1] ?? null,
                'points_needed' => 0,
                'total_children_count' => $r['legs'],
                'current_qualified_legs' => $r['legs_qualified'],
            ];
            if ($r['level'] === 0) {
                $result['next_rank'] = 'Entry Level';
            } elseif ($r['level'] === 1) {
                $result['points_needed'] = max(0, 5000 - $r['points']);
                $result['qualified_legs_needed'] = max(0, 4 - $r['legs_qualified']);
            } elseif ($r['level'] === 8) {
                $result['is_max_rank'] = true;
            }

            if ($updateDatabase && $r['save']) {
                $this->updateUserRankInDatabase($userId, $result);
            }
            return $result;
        } catch (Exception $e) {
            error_log("Calculate user rank exception for user_id $userId: " . $e->getMessage());
            return ['rank' => 'Entry Level', 'level' => 1, 'points' => 0];
        }
    }
    
    /**
     * Check if user has required rank from each of their 4 direct children's downlines
     * Each direct child must have at least 1 user with the required rank in their entire downline
     * 
     * @param int $userId The user ID to check
     * @param string $requiredRank The rank name to check (e.g., 'Distributor', 'Regional Director')
     * @return bool True if all 4 direct children have at least 1 user with required rank in their downlines
     */
    private function hasRequiredRankFromEachDirectChild($userId, $requiredRank) {
        try {
            // Get all direct children (via position_id) - must have exactly 4
            $childrenStmt = $this->db->prepare("
                SELECT id 
                FROM users 
                WHERE position_id = ? AND status = 'active'
            ");
            $childrenStmt->execute([$userId]);
            $directChildren = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Must have exactly 4 direct children
            if (count($directChildren) != 4) {
                return false;
            }
            
            // Check each direct child's downline for the required rank
            $childrenWithRank = 0;
            foreach ($directChildren as $child) {
                $childId = $child['id'];
                
                // Check if this child's entire downline has at least 1 user with required rank
                // Use countUsersWithRankInDownline but check if count >= 1
                $rankCount = $this->countUsersWithRankInDownline($childId, $requiredRank, []);
                
                if ($rankCount >= 1) {
                    $childrenWithRank++;
                }
            }
            
            // All 4 direct children must have at least 1 user with required rank in their downlines
            return $childrenWithRank == 4;
            
        } catch (PDOException $e) {
            error_log("Error checking required rank from each direct child: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count users with specific rank in DIRECT children only (not recursive)
     * This only checks immediate children via position_id
     * 
     * IMPORTANT: This function uses database-cached ranks to avoid circular recursion.
     * 
     * @param int $userId The user ID to check direct children for
     * @param string $requiredRank The rank name to count (e.g., 'Distributor', 'Regional Director')
     * @return int Count of direct children with the required rank
     */
    private function countUsersWithRankInDirectDownline($userId, $requiredRank) {
        $count = 0;
        
        try {
            // Get all direct children (via position_id) only
            $childrenStmt = $this->db->prepare("
                SELECT id 
                FROM users 
                WHERE position_id = ? AND status = 'active'
            ");
            $childrenStmt->execute([$userId]);
            $children = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // For each direct child, check their rank
            foreach ($children as $child) {
                $childId = $child['id'];
                
                // Use database-cached rank to avoid circular recursion
                $rankStmt = $this->db->prepare("
                    SELECT mr.rank_name 
                    FROM user_ranks ur 
                    JOIN mlm_ranks mr ON ur.rank_id = mr.id 
                    WHERE ur.user_id = ?
                ");
                $rankStmt->execute([$childId]);
                $rankRow = $rankStmt->fetch(PDO::FETCH_ASSOC);
                
                $childRank = 'No Rank';
                if ($rankRow && !empty($rankRow['rank_name'])) {
                    // Use cached rank from database
                    $childRank = $rankRow['rank_name'];
                }
                
                // If this direct child has the required rank, count them
                if ($childRank === $requiredRank) {
                    $count++;
                }
            }
            
            return $count;
        } catch (PDOException $e) {
            error_log("Count users with rank in direct downline error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Recursively scan entire downline tree and count users with specific rank
     * This scans ALL levels, not just direct children
     * 
     * IMPORTANT: This function uses database-cached ranks to avoid circular recursion.
     * Ranks should be calculated bottom-up using sync_user_ranks.php before calling this.
     * 
     * @param int $userId The user ID to start scanning from
     * @param string $requiredRank The rank name to count (e.g., 'Distributor', 'Regional Director')
     * @param array $visited Array to prevent infinite loops (separate from calculateUserRank visited)
     * @return int Count of users with the required rank
     */
    private function countUsersWithRankInDownline($userId, $requiredRank, $visited = []) {
        // Prevent infinite recursion
        if (in_array($userId, $visited)) {
            return 0;
        }
        $visited[] = $userId;
        
        $count = 0;
        
        try {
            // Get all direct children (via position_id)
            $childrenStmt = $this->db->prepare("
                SELECT id 
                FROM users 
                WHERE position_id = ? AND status = 'active'
            ");
            $childrenStmt->execute([$userId]);
            $children = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // For each child, check their rank and recursively scan their downline
            foreach ($children as $child) {
                $childId = $child['id'];
                
                // CRITICAL: Use database first to avoid circular recursion
                // When counting ranks, we use cached database values to prevent infinite loops
                // Only calculate if not in database (for new users)
                $rankStmt = $this->db->prepare("
                    SELECT mr.rank_name 
                    FROM user_ranks ur 
                    JOIN mlm_ranks mr ON ur.rank_id = mr.id 
                    WHERE ur.user_id = ?
                ");
                $rankStmt->execute([$childId]);
                $rankRow = $rankStmt->fetch(PDO::FETCH_ASSOC);
                
                $childRank = 'No Rank';
                if ($rankRow && !empty($rankRow['rank_name'])) {
                    // Use cached rank from database (prevents circular recursion)
                    $childRank = $rankRow['rank_name'];
                } else {
                    // Only calculate if not in database (new user without rank yet)
                    // Use a flag to prevent calculateUserRank from calling countUsersWithRankInDownline
                    // We'll calculate without checking downline ranks to avoid recursion
                    try {
                        // Get basic info needed for rank calculation
                        $pointsStmt = $this->db->prepare("SELECT IFNULL(total_points, 0) AS total_points FROM points WHERE user_id = ?");
                        $pointsStmt->execute([$childId]);
                        $pointsData = $pointsStmt->fetch(PDO::FETCH_ASSOC);
                        $personalPoints = (float)($pointsData['total_points'] ?? 0);
                        
                        $hasPackage = $this->hasPackagePurchase($childId);
                        
                        // Simple rank determination without downline checks (to avoid recursion)
                        if (!$hasPackage) {
                            $childRank = 'No Rank';
                        } elseif ($personalPoints < 5000) {
                            $childRank = 'Entry Level';
                        } else {
                            // For ranks requiring downline checks, default to Entry Level or Distributor
                            // The full calculation will happen later when not in counting mode
                            $childRank = 'Entry Level'; // Safe default
                        }
                    } catch (Exception $e) {
                        $childRank = 'No Rank';
                    }
                }
                
                // Debug logging
                
                // If this child has the required rank, count them
                if ($childRank === $requiredRank) {
                    $count++;
                }
                
                // Recursively count in this child's downline
                $count += $this->countUsersWithRankInDownline($childId, $requiredRank, $visited);
            }
            
            return $count;
        } catch (PDOException $e) {
            error_log("Count users with rank in downline error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Check if user has any package purchase
     * 
     * @param int $userId User ID
     * @return bool True if user has any package purchase
     */
    private function hasPackagePurchase($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) 
                FROM package_purchases 
                WHERE user_id = ? 
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Check package purchase error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update user_ranks table with calculated rank
     */
    private function updateUserRankInDatabase($userId, $rankData) {
        try {
            // Get rank_id from mlm_ranks table
            $rankStmt = $this->db->prepare("SELECT id FROM mlm_ranks WHERE rank_name = ?");
            $rankStmt->execute([$rankData['rank']]);
            $rankRow = $rankStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$rankRow) {
                // Rank not found, use 'No Rank' as fallback
                $rankStmt = $this->db->prepare("SELECT id FROM mlm_ranks WHERE rank_name = 'No Rank' LIMIT 1");
                $rankStmt->execute();
                $rankRow = $rankStmt->fetch(PDO::FETCH_ASSOC);
                if (!$rankRow) {
                    error_log("No rank found in mlm_ranks table for rank: " . $rankData['rank']);
                    return false;
                }
            }
            
            $rankId = $rankRow['id'];
            $rankName = $rankData['rank'];
            $points = $rankData['points'] ?? 0;
            
            // Check if user_ranks record exists
            $checkStmt = $this->db->prepare("SELECT id FROM user_ranks WHERE user_id = ? LIMIT 1");
            $checkStmt->execute([$userId]);
            $existing = $checkStmt->fetch();
            
            if ($existing) {
                // Update ALL existing records for this user (in case duplicates exist)
                // This ensures we don't leave orphaned duplicate records
                $updateStmt = $this->db->prepare("
                    UPDATE user_ranks 
                    SET rank_id = ?, rank_title = ?, points = ?
                    WHERE user_id = ?
                ");
                $updateStmt->execute([$rankId, $rankName, $points, $userId]);
                
                // Delete any duplicate records (keep only the first one)
                // This prevents accumulation of duplicates over time
                $deleteDuplicatesStmt = $this->db->prepare("
                    DELETE ur1 FROM user_ranks ur1
                    INNER JOIN user_ranks ur2 
                    WHERE ur1.user_id = ur2.user_id 
                    AND ur1.id > ur2.id
                    AND ur1.user_id = ?
                ");
                $deleteDuplicatesStmt->execute([$userId]);
            } else {
                // Create new record
                $insertStmt = $this->db->prepare("
                    INSERT INTO user_ranks (user_id, rank_id, rank_title, points) 
                    VALUES (?, ?, ?, ?)
                ");
                $insertStmt->execute([$userId, $rankId, $rankName, $points]);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error updating user_ranks for user_id $userId: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get rank details with children information for display
     */
    public function getRankDetails($userId) {
        // Calculate rank for display only, don't update database
        $rankData = $this->calculateUserRank($userId, [], false, false);
        
        // Get direct children with their ranks
        $childrenStmt = $this->db->prepare("
            SELECT 
                u.id,
                u.username,
                up.first_name,
                up.last_name,
                IFNULL(p.total_points, 0) AS total_points
            FROM users u
            LEFT JOIN user_profiles up ON u.id = up.user_id
            LEFT JOIN points p ON u.id = p.user_id
            WHERE u.position_id = ?
            ORDER BY p.total_points DESC
        ");
        $childrenStmt->execute([$userId]);
        $children = $childrenStmt->fetchAll();
        
        $childrenWithRanks = [];
        foreach ($children as $child) {
            // Calculate child rank for display only, don't update database
            $childRank = $this->calculateUserRank($child['id'], [], false, false);
            $childrenWithRanks[] = [
                'id' => $child['id'],
                'username' => $child['username'],
                'first_name' => $child['first_name'],
                'last_name' => $child['last_name'],
                'points' => (float)($child['total_points'] ?? 0),
                'rank' => $childRank['rank'],
                'level' => $childRank['level'],
                'next_rank' => $childRank['next_rank'] ?? null,
                'points_needed' => $childRank['points_needed'] ?? 0,
                'progress_data' => $childRank
            ];
        }
        
        return [
            'user_rank' => $rankData,
            'children' => $childrenWithRanks
        ];
    }
    
    /**
     * Get recursive downline ranks (children's children, etc.)
     */
    public function getRecursiveDownlineRanks($userId, $maxDepth = 3, $currentDepth = 0) {
        if ($currentDepth >= $maxDepth) {
            return [];
        }
        
        try {
            // Get direct children
            $childrenStmt = $this->db->prepare("
                SELECT 
                    u.id,
                    u.username,
                    up.first_name,
                    up.last_name,
                    IFNULL(p.total_points, 0) AS total_points
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN points p ON u.id = p.user_id
                WHERE u.position_id = ? AND u.status = 'active'
                ORDER BY p.total_points DESC
            ");
            $childrenStmt->execute([$userId]);
            $children = $childrenStmt->fetchAll();
            
            $result = [];
            foreach ($children as $child) {
                $childRank = $this->calculateUserRank($child['id']);
                $childData = [
                    'id' => $child['id'],
                    'username' => $child['username'],
                    'name' => trim(($child['first_name'] ?? '') . ' ' . ($child['last_name'] ?? '')) ?: 'N/A',
                    'points' => (float)($child['total_points'] ?? 0),
                    'rank' => $childRank['rank'],
                    'level' => $childRank['level'],
                    'depth' => $currentDepth + 1,
                    'children' => $this->getRecursiveDownlineRanks($child['id'], $maxDepth, $currentDepth + 1)
                ];
                $result[] = $childData;
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Get recursive downline ranks error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Count total downlines recursively (all users under this user)
     * Uses an optimized iterative approach with hash set for O(1) lookups
     */
    public function countTotalDownlines($userId) {
        try {
            // Use hash set (associative array) for O(1) lookups instead of in_array O(n)
            $count = 0;
            $queue = [$userId];
            $processed = []; // Will be used as hash set: $processed[$id] = true
            $maxIterations = 50000; // Increased limit
            $iterations = 0;
            $startTime = microtime(true);
            $maxExecutionTime = 5; // Max 5 seconds
            
            while (!empty($queue) && $iterations < $maxIterations) {
                // Check execution time to prevent timeout
                if ((microtime(true) - $startTime) > $maxExecutionTime) {
                    error_log("Count downlines timeout for user {$userId} after {$iterations} iterations");
                    break;
                }
                
                $iterations++;
                $currentId = array_shift($queue);
                
                // Skip if already processed (O(1) lookup)
                if (isset($processed[$currentId])) {
                    continue;
                }
                $processed[$currentId] = true;
                
                // Get direct children - use a more efficient query
                $stmt = $this->db->prepare("SELECT id FROM users WHERE position_id = ? AND status = 'active'");
                $stmt->execute([$currentId]);
                $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($children as $child) {
                    $childId = (int)$child['id'];
                    // O(1) lookup instead of in_array
                    if (!isset($processed[$childId])) {
                        $count++; // Count this child
                        $queue[] = $childId; // Add to queue for processing
                    }
                }
            }
            
            return $count;
        } catch (PDOException $e) {
            error_log("Count total downlines PDO error for user {$userId}: " . $e->getMessage());
            return 0;
        } catch (Exception $e) {
            error_log("Count total downlines exception for user {$userId}: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Calculate pending team building matches for a parent
     * Returns matches that will be processed at end of week
     */
    public function calculatePendingMatches($parentId) {
        try {
            // Get parent's latest completed package to get team_building_rate
            $packageStmt = $this->db->prepare("
                SELECT p.team_building_rate 
                FROM packages p
                INNER JOIN package_purchases pp ON p.id = pp.package_id
                WHERE pp.user_id = ? AND pp.status = 'completed' AND pp.verified_at IS NOT NULL
                ORDER BY pp.verified_at DESC
                LIMIT 1
            ");
            $packageStmt->execute([$parentId]);
            $package = $packageStmt->fetch();
            $teamBuildingRate = $package['team_building_rate'] ?? 0.00;
            
            // Get direct 4 legs with their matching_points
            $legsStmt = $this->db->prepare("
                SELECT 
                    u.id,
                    u.username,
                    up.first_name,
                    up.last_name,
                    IFNULL(mp.matching_points, 0) AS matching_points
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN matching_points mp ON u.id = mp.user_id
                WHERE u.position_id = ? AND u.status = 'active'
                ORDER BY mp.matching_points DESC
                LIMIT 4
            ");
            $legsStmt->execute([$parentId]);
            $legs = $legsStmt->fetchAll();
            
            // Create working copy of legs with current points (can be updated after each match)
            $workingLegs = [];
            foreach ($legs as $leg) {
                $workingLegs[] = [
                    'id' => $leg['id'],
                    'username' => $leg['username'],
                    'first_name' => $leg['first_name'] ?? '',
                    'last_name' => $leg['last_name'] ?? '',
                    'current_points' => (float)($leg['matching_points'] ?? 0),
                    'original_points' => (float)($leg['matching_points'] ?? 0)
                ];
            }
            
            $totalMatches = 0;
            $matches = [];
            
            // Continuously match pairs: always match two highest together
            // Children can participate in multiple matches as long as they have >= 600 points
            while (true) {
                // Filter legs with >= 600 points and sort by current_points descending
                $eligibleLegs = array_filter($workingLegs, function($leg) {
                    return $leg['current_points'] >= 600;
                });
                
                // Sort by current_points descending
                usort($eligibleLegs, function($a, $b) {
                    return $b['current_points'] <=> $a['current_points'];
                });
                
                // Need at least 2 eligible legs to make a match
                if (count($eligibleLegs) < 2) {
                    break; // No more matches possible
                }
                
                // Get two highest
                $child1 = $eligibleLegs[0];
                $child2 = $eligibleLegs[1];
                
                // Make one match (deduct 600 from both)
                $child1['current_points'] -= 600;
                $child2['current_points'] -= 600;
                $totalMatches++;
                
                // Update working legs with new points
                foreach ($workingLegs as &$leg) {
                    if ($leg['id'] == $child1['id']) {
                        $leg['current_points'] = $child1['current_points'];
                    } elseif ($leg['id'] == $child2['id']) {
                        $leg['current_points'] = $child2['current_points'];
                    }
                }
                unset($leg);
                
                // Record this match
                $matches[] = [
                    'child1' => [
                        'id' => $child1['id'],
                        'username' => $child1['username'],
                        'first_name' => $child1['first_name'],
                        'last_name' => $child1['last_name'],
                        'points_before' => $child1['current_points'] + 600,
                        'points_after' => $child1['current_points']
                    ],
                    'child2' => [
                        'id' => $child2['id'],
                        'username' => $child2['username'],
                        'first_name' => $child2['first_name'],
                        'last_name' => $child2['last_name'],
                        'points_before' => $child2['current_points'] + 600,
                        'points_after' => $child2['current_points']
                    ],
                    'match_number' => $totalMatches
                ];
            }
            
            // Prepare final legs data with remaining points
            $finalLegs = [];
            foreach ($workingLegs as $leg) {
                $finalLegs[] = [
                    'id' => $leg['id'],
                    'username' => $leg['username'],
                    'first_name' => $leg['first_name'],
                    'last_name' => $leg['last_name'],
                    'matching_points' => $leg['original_points'],
                    'remaining_points' => $leg['current_points'],
                    'matched_points' => $leg['original_points'] - $leg['current_points']
                ];
            }
            
            // Calculate commission and separate c_wallet matchings (every 6th matching)
            $regularMatches = 0;
            $cWalletMatches = 0;
            $regularCommissionAmount = 0;
            $cWalletCommissionAmount = 0;
            
            if ($totalMatches > 0 && $teamBuildingRate > 0) {
                // Every 6th matching goes to c_wallet
                for ($i = 1; $i <= $totalMatches; $i++) {
                    $matchCommission = 600 * ($teamBuildingRate / 100); // Commission per match
                    if ($i % 6 == 0) {
                        // 6th, 12th, 18th, etc. matching goes to c_wallet
                        $cWalletMatches++;
                        $cWalletCommissionAmount += $matchCommission;
                    } else {
                        // Regular matchings go to weekly earnings
                        $regularMatches++;
                        $regularCommissionAmount += $matchCommission;
                    }
                }
            }
            
            return [
                'legs' => $finalLegs,
                'matches' => $matches,
                'total_matches' => $totalMatches,
                'regular_matches' => $regularMatches,
                'c_wallet_matches' => $cWalletMatches,
                'team_building_rate' => $teamBuildingRate,
                'commission_amount' => $regularCommissionAmount,
                'c_wallet_commission_amount' => $cWalletCommissionAmount,
                'has_package' => !empty($package)
            ];
        } catch (PDOException $e) {
            error_log("Calculate pending matches error: " . $e->getMessage());
            return [
                'legs' => [],
                'eligible_legs' => [],
                'matches' => [],
                'total_matches' => 0,
                'team_building_rate' => 0,
                'commission_amount' => 0,
                'has_package' => false
            ];
        }
    }
    
    /**
     * Check if user setup is completed
     */
    public function isSetupCompleted($userId) {
        try {
            // Check if bank account info is added
            $stmt = $this->db->prepare("
                SELECT bank_account, bank_name, account_holder_name 
                FROM user_profiles 
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();
            
            if (!$profile || empty($profile['bank_account']) || empty($profile['bank_name']) || empty($profile['account_holder_name'])) {
                return ['completed' => false, 'step' => 'bank_account'];
            }
            
            // Check if there is any completed & verified package (ignore rejected/pending upgrades)
            $stmt = $this->db->prepare("
                SELECT id, status, activation_key, verified_at 
                FROM package_purchases 
                WHERE user_id = ? 
                  AND status = 'completed' 
                  AND verified_at IS NOT NULL
                ORDER BY verified_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $completedPurchase = $stmt->fetch();

            if ($completedPurchase) {
                // User has an active completed package — always show full dashboard
                return ['completed' => true];
            }

            // No completed package — check if there is an approved key waiting to be activated
            $stmt = $this->db->prepare("
                SELECT id, status, activation_key, verified_at 
                FROM package_purchases 
                WHERE user_id = ? 
                  AND status = 'approved' 
                  AND activation_key IS NOT NULL
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $approvedPurchase = $stmt->fetch();

            if ($approvedPurchase) {
                return ['completed' => false, 'step' => 'verify_key', 'purchase_id' => $approvedPurchase['id']];
            }

            // No completed or approved package — needs to purchase one
            return ['completed' => false, 'step' => 'package_purchase'];
        } catch (PDOException $e) {
            error_log("Check setup completion error: " . $e->getMessage());
            return ['completed' => false, 'step' => 'unknown'];
        }
    }
    
    /**
     * Get packages list
     */
    public function getPackages() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM packages WHERE status = 'active' ORDER BY points ASC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get packages error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get active bank accounts for payment instructions
     */
    public function getBankAccounts() {
        try {
            $stmt = $this->db->prepare("
                SELECT id, acc_name, acc_no, acc_bank, acc_type, instructions
                FROM tbl_account
                WHERE status = 'active'
                ORDER BY acc_bank ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Get bank accounts error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get user's pending package purchase
     */
    public function getPendingPurchase($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT pp.*, p.name as package_name 
                FROM package_purchases pp
                LEFT JOIN packages p ON pp.package_id = p.id
                WHERE pp.user_id = ? AND pp.status IN ('pending', 'approved')
                ORDER BY pp.created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get pending purchase error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get the latest completed package name for a user
     */
    public function getLatestCompletedPackageName($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT pp.package_name
                FROM package_purchases pp
                WHERE pp.user_id = ?
                  AND pp.status = 'completed'
                  AND pp.verified_at IS NOT NULL
                ORDER BY pp.verified_at DESC, pp.id DESC
                LIMIT 1
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row['package_name'] ?? null;
        } catch (PDOException $e) {
            error_log("Get latest package error: " . $e->getMessage());
            return null;
        }
    }
    /**
     * Get total points for dashboard
     */
    public function getUserPoints($userId) {
        try {
            $stmt = $this->db->prepare("SELECT total_points FROM points WHERE user_id = ?");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row['total_points'] ?? 0;
        } catch (PDOException $e) {
            error_log("Get user points error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get weekly points earned (Sunday-Saturday window containing today)
     */
    public function getWeeklyPoints($userId) {
        try {
            // Use YEARWEEK(..., 0) which defines weeks starting on Sunday
            // Exclude package_purchase from weekly earnings
            $stmt = $this->db->prepare("
                SELECT IFNULL(SUM(points), 0) AS weekly_points
                FROM points_transactions
                WHERE user_id = ?
                  AND YEARWEEK(awarded_date, 0) = YEARWEEK(CURDATE(), 0)
                  AND source_type != 'package_purchase'
            ");
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            return $row['weekly_points'] ?? 0;
        } catch (PDOException $e) {
            error_log("Get weekly points error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get weekly matching commission (team building bonus for current week)
     * Returns processed commission if available, otherwise returns pending commission
     * Excludes c_wallet matchings (every 6th matching)
     */
    public function getWeeklyMatchingCommission($userId) {
        try {
            // First, try to get processed commission from matching_commission table
            // Use YEARWEEK with mode 0 (Sunday start) to match referral commissions
            try {
                $stmt = $this->db->prepare("
                    SELECT IFNULL(SUM(commission_amount), 0) AS weekly_commission
                    FROM matching_commission
                    WHERE parent_id = ?
                      AND YEARWEEK(week_start, 0) = YEARWEEK(CURDATE(), 0)
                      AND YEAR(week_start) = YEAR(CURDATE())
                ");
                $stmt->execute([$userId]);
                $row = $stmt->fetch();
                $processedCommission = (float)($row['weekly_commission'] ?? 0);
                
                // If we have processed commission, return it
                if ($processedCommission > 0) {
                    return $processedCommission;
                }
            } catch (PDOException $e) {
                // Table might not exist yet, that's okay - we'll use pending commission
                error_log("Matching commission table query error (may not exist): " . $e->getMessage());
            }
            
            // If no processed commission, get pending commission (calculated from current matches)
            // This excludes c_wallet matchings automatically
            $pendingMatches = $this->calculatePendingMatches($userId);
            $pendingCommission = (float)($pendingMatches['commission_amount'] ?? 0);
            
            return $pendingCommission;
        } catch (Exception $e) {
            error_log("Get weekly matching commission error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get c_wallet balance for user
     */
    public function getCWalletBalance($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT IFNULL(SUM(amount), 0) AS total_balance
                FROM c_wallet
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return $result['total_balance'] ?? 0;
        } catch (PDOException $e) {
            error_log("Get c_wallet balance error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get c_wallet matchings count for user
     */
    public function getCWalletMatchingsCount($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT IFNULL(SUM(match_count), 0) AS total_matchings
                FROM c_wallet
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return (int)($result['total_matchings'] ?? 0);
        } catch (PDOException $e) {
            error_log("Get c_wallet matchings count error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Get current week c_wallet matchings count (Sunday to Saturday)
     */
    public function getCurrentWeekCWalletMatchingsCount($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT IFNULL(SUM(match_count), 0) AS total_matchings
                FROM c_wallet
                WHERE user_id = ?
                  AND YEARWEEK(created_at, 0) = YEARWEEK(CURDATE(), 0)
                  AND YEAR(created_at) = YEAR(CURDATE())
            ");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();
            return (int)($result['total_matchings'] ?? 0);
        } catch (PDOException $e) {
            error_log("Get current week c_wallet matchings count error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Verify activation key and add points
     */
    public function verifyActivationKey($userId, $activationKey) {
        try {
            $this->db->beginTransaction();
            
            // First, check if the key exists at all (regardless of user)
            $checkKeyStmt = $this->db->prepare("
                SELECT id, user_id, status 
                FROM package_purchases 
                WHERE activation_key = ? AND status = 'approved'
            ");
            $checkKeyStmt->execute([$activationKey]);
            $keyExists = $checkKeyStmt->fetch();
            
            // If key doesn't exist at all
            if (!$keyExists) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Invalid activation key'];
            }
            
            // If key exists but belongs to a different user
            if ($keyExists['user_id'] != $userId) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'This is not your alpha key. Please contact the admin to get yours.'];
            }
            
            // Key exists and belongs to this user - proceed with verification
            $stmt = $this->db->prepare("
                SELECT id, package_id, package_name, price, points, status 
                FROM package_purchases 
                WHERE user_id = ? AND activation_key = ? AND status = 'approved'
            ");
            $stmt->execute([$userId, $activationKey]);
            $purchase = $stmt->fetch();
            
            if (!$purchase) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Invalid activation key'];
            }
            
            // Check if already verified
            $checkStmt = $this->db->prepare("SELECT verified_at FROM package_purchases WHERE id = ?");
            $checkStmt->execute([$purchase['id']]);
            $check = $checkStmt->fetch();
            if (!empty($check['verified_at'])) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Activation key already used'];
            }
            
            // Get user info while locked in transaction
            $userInfoStmt = $this->db->prepare("SELECT position_id, sponsor_id, username FROM users WHERE id = ? FOR UPDATE");
            $userInfoStmt->execute([$userId]);
            $userInfo = $userInfoStmt->fetch();
            $positionId = $userInfo['position_id'] ?? null;
            $sponsorId = $userInfo['sponsor_id'] ?? null;
            $currentUsername = $userInfo['username'] ?? 'your referral';

            // Mark as completed
            $updateStmt = $this->db->prepare("
                UPDATE package_purchases 
                SET status = 'completed', verified_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$purchase['id']]);
            
            // DO NOT create user_ranks record automatically
            // Ranks should only be assigned by admin via rank_processing.php
            // Only update points if rank record already exists
            $checkRankStmt = $this->db->prepare("SELECT id FROM user_ranks WHERE user_id = ?");
            $checkRankStmt->execute([$userId]);
            $existingRank = $checkRankStmt->fetch();
            
            if ($existingRank) {
                // Only update points if rank record exists (don't create new ranks)
                $pointsStmt = $this->db->prepare("
                    UPDATE user_ranks 
                    SET points = points + ? 
                    WHERE user_id = ?
                ");
                $pointsStmt->execute([$purchase['points'], $userId]);
            }
            // If no rank record exists, don't create one - admin must process ranks manually

            // Update points summary for purchaser
            $pointsUpsert = $this->db->prepare("
                INSERT INTO points (user_id, total_points)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE total_points = total_points + VALUES(total_points), updated_at = NOW()
            ");
            $pointsUpsert->execute([$userId, $purchase['points']]);
            
            // Also add to matching_points table (for team building matching)
            $matchingPointsUpsert = $this->db->prepare("
                INSERT INTO matching_points (user_id, matching_points)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE matching_points = matching_points + VALUES(matching_points), updated_at = NOW()
            ");
            $matchingPointsUpsert->execute([$userId, $purchase['points']]);

            // Log points transaction for purchaser
            $pointsTxnStmt = $this->db->prepare("
                INSERT INTO points_transactions (user_id, points, source_type, description, awarded_date, created_at)
                VALUES (?, ?, 'package_purchase', ?, CURDATE(), NOW())
            ");
            $txnDescription = sprintf('Package purchase: %s (%s points)', $purchase['package_name'] ?? 'package', $purchase['points']);
            $pointsTxnStmt->execute([$userId, $purchase['points'], $txnDescription]);
            
            // Add same points to all upline parents based on position_id chain (all levels up the chain)
            $currentPositionId = $positionId;
            $maxLevels = 100; // Safety limit to prevent infinite loops
            $level = 0;
            
            while ($currentPositionId !== null && $level < $maxLevels) {
                // Verify parent exists and is active
                $parentCheckStmt = $this->db->prepare("SELECT id, position_id FROM users WHERE id = ? AND status = 'active'");
                $parentCheckStmt->execute([$currentPositionId]);
                $parentData = $parentCheckStmt->fetch();
                
                // Get next parent before processing (in case current parent is invalid)
                $nextPositionId = $parentData['position_id'] ?? null;
                
                // Skip if parent doesn't exist or is not active, but continue to next parent
                if (!$parentData) {
                    $currentPositionId = $nextPositionId;
                    $level++;
                    continue;
                }
                
                // Get parent's user_ranks record
                $parentRankStmt = $this->db->prepare("SELECT id FROM user_ranks WHERE user_id = ?");
                $parentRankStmt->execute([$currentPositionId]);
                $parentRank = $parentRankStmt->fetch();
                
                if ($parentRank) {
                    // Only update points if rank record exists (don't create new ranks)
                    $parentPointsStmt = $this->db->prepare("
                        UPDATE user_ranks 
                        SET points = points + ? 
                        WHERE user_id = ?
                    ");
                    $parentPointsStmt->execute([$purchase['points'], $currentPositionId]);
                }
                // If no rank record exists, don't create one - admin must process ranks manually
                
                // Update points summary for parent
                $parentPointsUpsert = $this->db->prepare("
                    INSERT INTO points (user_id, total_points)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE total_points = total_points + VALUES(total_points), updated_at = NOW()
                ");
                $parentPointsUpsert->execute([$currentPositionId, $purchase['points']]);
                
                // Also add to matching_points table for parent
                $parentMatchingPointsUpsert = $this->db->prepare("
                    INSERT INTO matching_points (user_id, matching_points)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE matching_points = matching_points + VALUES(matching_points), updated_at = NOW()
                ");
                $parentMatchingPointsUpsert->execute([$currentPositionId, $purchase['points']]);
                
                // Move to next parent in the position_id chain
                $currentPositionId = $nextPositionId;
                $level++;
            }
            
            // Log activity
            $activityStmt = $this->db->prepare("
                INSERT INTO activities (user_id, activity_type, activity_message) 
                VALUES (?, 'achievement', ?)
            ");
            $message = "Package activated! {$purchase['points']} points added to your account.";
            $activityStmt->execute([$userId, $message]);

            // Credit buyer's wallet with package price and record a wallet transaction
            if (!empty($purchase['price']) && $purchase['price'] > 0) {
                // Ensure buyer wallet exists and lock row
                $buyerWalletStmt = $this->db->prepare("SELECT id FROM wallets WHERE user_id = ? FOR UPDATE");
                $buyerWalletStmt->execute([$userId]);
                $buyerWallet = $buyerWalletStmt->fetch();

                if ($buyerWallet) {
                    $buyerWalletUpdate = $this->db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ?");
                    $buyerWalletUpdate->execute([$purchase['price'], $buyerWallet['id']]);
                    $buyerWalletId = $buyerWallet['id'];
                } else {
                    $buyerWalletInsert = $this->db->prepare("INSERT INTO wallets (user_id, balance, total_earned) VALUES (?, ?, 0.00)");
                    $buyerWalletInsert->execute([$userId, $purchase['price']]);
                    $buyerWalletId = $this->db->lastInsertId();
                }

                // Record wallet transaction for buyer credit
                $buyerWalletTxn = $this->db->prepare("
                    INSERT INTO wallet_transactions (wallet_id, transaction_type, amount, description, status)
                    VALUES (?, 'bonus', ?, ?, 'completed')
                ");
                $buyerTxnDescription = sprintf(
                    'Package purchase credit (%s)',
                    $purchase['package_name'] ?? 'package'
                );
                $buyerWalletTxn->execute([$buyerWalletId, $purchase['price'], $buyerTxnDescription]);
            }

            // Award commission to sponsor based on sponsor's active package
            if (!empty($sponsorId)) {
                $packageStmt = $this->db->prepare("
                    SELECT p.id, p.name, p.commission_rate 
                    FROM package_purchases pp
                    INNER JOIN packages p ON pp.package_id = p.id
                    WHERE pp.user_id = ? 
                      AND pp.status = 'completed' 
                      AND pp.verified_at IS NOT NULL
                    ORDER BY pp.verified_at DESC, pp.id DESC
                    LIMIT 1
                ");
                $packageStmt->execute([$sponsorId]);
                $sponsorPackage = $packageStmt->fetch();

                if ($sponsorPackage && $sponsorPackage['commission_rate'] > 0) {
                    // Calculate commission based on package POINTS, not price
                    $commissionAmount = round($purchase['points'] * ($sponsorPackage['commission_rate'] / 100), 2);

                    if ($commissionAmount > 0) {
                        // Ensure sponsor wallet exists and lock row
                        $walletStmt = $this->db->prepare("SELECT id FROM wallets WHERE user_id = ? FOR UPDATE");
                        $walletStmt->execute([$sponsorId]);
                        $wallet = $walletStmt->fetch();

                        if ($wallet) {
                            // Only update balance, keep total_earned at 0 (will be updated on withdrawal)
                            $walletUpdate = $this->db->prepare("UPDATE wallets SET balance = balance + ? WHERE id = ?");
                            $walletUpdate->execute([$commissionAmount, $wallet['id']]);
                            $walletId = $wallet['id'];
                        } else {
                            // Create wallet with balance only, total_earned stays at 0
                            $walletInsert = $this->db->prepare("INSERT INTO wallets (user_id, balance, total_earned) VALUES (?, ?, 0.00)");
                            $walletInsert->execute([$sponsorId, $commissionAmount]);
                            $walletId = $this->db->lastInsertId();
                        }

                        // Record wallet transaction
                        $description = sprintf(
                            'Direct commission from %s package purchase (%s)',
                            $currentUsername,
                            $purchase['package_name'] ?? 'package'
                        );
                        $transactionStmt = $this->db->prepare("
                            INSERT INTO wallet_transactions (wallet_id, transaction_type, amount, description, status)
                            VALUES (?, 'commission', ?, ?, 'completed')
                        ");
                        $transactionStmt->execute([$walletId, $commissionAmount, $description]);

                        // Note: Referral commissions are now only saved to points_transactions
                        // They will be processed on Saturday and added to commissions table with status='pending'
                        // Removed immediate insert to commissions table

                        // Log activity for sponsor
                        $sponsorActivityStmt = $this->db->prepare("
                            INSERT INTO activities (user_id, activity_type, activity_message)
                            VALUES (?, 'commission', ?)
                        ");
                        $sponsorMessage = sprintf(
                            'You earned $%0.2f commission from %s\'s package purchase.',
                            $commissionAmount,
                            $currentUsername
                        );
                        $sponsorActivityStmt->execute([$sponsorId, $sponsorMessage]);

                        // Record referral commission points transaction (for weekly earnings tracking)
                        // Note: These points are NOT added to GPV (points table) - GPV only includes package purchase points
                        $refPoints = $commissionAmount; // same numeric value as commission
                        $refPointsTxn = $this->db->prepare("
                            INSERT INTO points_transactions (user_id, points, source_type, description, awarded_date, created_at)
                            VALUES (?, ?, 'referral_commission', ?, CURDATE(), NOW())
                        ");
                        $refTxnDescription = sprintf('Referral commission from %s (%s points)', $currentUsername, number_format($refPoints, 2));
                        $refPointsTxn->execute([$sponsorId, $refPoints, $refTxnDescription]);
                    }
                }
            }
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Activation key verified successfully! Points added to your account.'];
            
        } catch (PDOException $e) {
            if (isset($this->db)) {
                $this->db->rollBack();
            }
            error_log("Verify activation key error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error verifying activation key'];
        }
    }
}

// Initialize MLM data
$mlmData = new MLMData();
?>
