<?php
/**
 * MLM System Ranking & Promotion
 * New Ranking System: Entry Level, Distributor, Regional Director, National Director,
 * International Director, Global Ambassador, Royal Crown Diamond, Presidential Ambassador
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();

$db = getDB();
$mlmData = new MLMData($db);

// Get dashboard data (same as profile page and dashboard) - this includes rank_title
$dashboardData = $mlmData->getDashboardData($currentUser['id']);
if (!$dashboardData) {
    die('Unable to load dashboard data');
}

$profile = $dashboardData['profile'];
$nextRank = $dashboardData['next_rank'];
$rankProgress = $dashboardData['rank_progress'];

// Fetch user profile picture and total points
$profileStmt = $db->prepare("
    SELECT 
        up.photo,
        up.first_name,
        up.last_name,
        IFNULL(p.total_points, 0) AS total_points
    FROM users u
    LEFT JOIN user_profiles up ON u.id = up.user_id
    LEFT JOIN points p ON u.id = p.user_id
    WHERE u.id = ?
");
$profileStmt->execute([$currentUser['id']]);
$userProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);
$userPhoto = $userProfile['photo'] ?? null;
$userFirstName = $userProfile['first_name'] ?? '';
$userLastName = $userProfile['last_name'] ?? '';
$userTotalPoints = (float)($userProfile['total_points'] ?? 0);

// Get user rank from database (fast) - use getUserRank() instead of calculateUserRank() for better performance
try {
    $userRank = $mlmData->getUserRank($currentUser['id']);
    if (!is_array($userRank) || empty($userRank) || !isset($userRank['rank'])) {
        $userRank = ['rank' => 'No Rank', 'level' => 0, 'points' => 0, 'next_rank' => 'Entry Level', 'points_needed' => 0];
    }
} catch (Exception $e) {
    error_log("Error getting user rank: " . $e->getMessage());
    $userRank = ['rank' => 'No Rank', 'level' => 0, 'points' => 0, 'next_rank' => 'Entry Level', 'points_needed' => 0];
}

// Direct rank lookup (same LEFT JOIN the navbar uses) — most reliable source
$directRankStmt = $db->prepare("
    SELECT COALESCE(mr.rank_name, ur.rank_title) AS effective_rank
    FROM user_ranks ur
    LEFT JOIN mlm_ranks mr ON ur.rank_id = mr.id
    WHERE ur.user_id = ?
    LIMIT 1
");
$directRankStmt->execute([$currentUser['id']]);
$directRankRow = $directRankStmt->fetch(PDO::FETCH_ASSOC);
$directStoredRank = ($directRankRow && !empty($directRankRow['effective_rank'])) ? $directRankRow['effective_rank'] : null;

// Use rank_title from profile, rank_name as secondary, direct lookup as tertiary
// profile['rank_title'] = user_ranks.rank_title, profile['rank_name'] = mlm_ranks.rank_name
$displayRankTitle = $directStoredRank
    ?? $profile['rank_title']
    ?? $profile['rank_name']
    ?? $userRank['rank']
    ?? 'No Rank';

// Map rank_title to rank name for consistency
$rankTitleToRank = [
    'No Rank' => 'No Rank',
    'Entry Level' => 'Entry Level',
    'Distributor' => 'Distributor',
    'Regional Director' => 'Regional Director',
    'National Director' => 'National Director',
    'International Director' => 'International Director',
    'Global Ambassador' => 'Global Ambassador',
    'Royal Crown Diamond' => 'Royal Crown Diamond',
    'Presidential Ambassador' => 'Presidential Ambassador',
    // Legacy mappings for old ranks (if any exist)
    'CT' => 'Entry Level',
    'CT (Community Team)' => 'Entry Level',
    'MT' => 'Distributor',
    'MT (Master Team)' => 'Distributor',
    'TT' => 'Regional Director',
    'TT (Top Team)' => 'Regional Director',
    'NTB' => 'National Director',
    'NTB (National Team Builder)' => 'National Director',
    'IBB' => 'International Director',
    'IBB (International Business Builder)' => 'International Director',
    'GEB' => 'Global Ambassador',
    'GEB (Global Executive Builder)' => 'Global Ambassador'
];

// Use the rank from profile, but fallback to calculated rank if needed
$resolvedRank = $rankTitleToRank[$displayRankTitle] ?? $displayRankTitle ?? 'No Rank';
// If the mapped result is still 'No Rank' but we have a raw displayRankTitle, try using it directly
if ($resolvedRank === 'No Rank' && !empty($displayRankTitle) && $displayRankTitle !== 'No Rank') {
    $resolvedRank = $displayRankTitle; // use whatever the DB says (unknown legacy name)
}
$userRank['rank'] = $resolvedRank;
$userRank['points'] = $userTotalPoints;

// Global next-rank sequence (used in multiple places)
$nextRankSequence = [
    'No Rank'                 => 'Entry Level',
    'Entry Level'             => 'Distributor',
    'Distributor'             => 'Regional Director',
    'Regional Director'       => 'National Director',
    'National Director'       => 'International Director',
    'International Director'  => 'Global Ambassador',
    'Global Ambassador'       => 'Royal Crown Diamond',
    'Royal Crown Diamond'     => 'Presidential Ambassador',
    'Presidential Ambassador' => null,
];

// Define rank levels mapping
$rankLevels = [
    'No Rank' => 0,
    'Entry Level' => 1,
    'Distributor' => 2,
    'Regional Director' => 3,
    'National Director' => 4,
    'International Director' => 5,
    'Global Ambassador' => 6,
    'Royal Crown Diamond' => 7,
    'Presidential Ambassador' => 8
];

// Set level based on rank
if (isset($rankLevels[$userRank['rank']])) {
    $userRank['level'] = $rankLevels[$userRank['rank']];
} else {
    $userRank['level'] = 0;
}

// Always derive next_rank fresh from the current rank
$userRank['next_rank'] = $nextRankSequence[$userRank['rank']] ?? null;
if ($userRank['rank'] === 'No Rank') {
    $userRank['points_needed'] = 0;
}

// Get rank details for children and downline info
try {
    $rankDetails = $mlmData->getRankDetails($currentUser['id']);
    $children = $rankDetails['children'] ?? [];
    
    $downlineRanks = $mlmData->getRecursiveDownlineRanks($currentUser['id'], 3);
    
    // Debug: Log the rank data to help identify issues
    error_log("User ID {$currentUser['id']} - Total Points: {$userTotalPoints}, Rank: " . ($userRank['rank'] ?? 'unknown') . ", Rank Points: " . ($userRank['points'] ?? 0) . ", Next Rank: " . ($userRank['next_rank'] ?? 'null') . ", Children Count: " . count($children));
    
    // Safety check: If rank is Presidential Ambassador but user doesn't meet requirements, recalculate
    if (isset($userRank['rank']) && $userRank['rank'] === 'Presidential Ambassador' && count($children) < 4) {
        error_log("Warning: User {$currentUser['id']} has Presidential Ambassador rank but only " . count($children) . " children. Recalculating...");
        // Recalculate rank (display only, don't update database)
        $userRank = $mlmData->calculateUserRank($currentUser['id'], [], false, false);
        $userRank['points'] = $userTotalPoints; // Update points again
        // IMMEDIATELY fix level after recalculation
        if (isset($userRank['rank']) && isset($rankLevels[$userRank['rank']])) {
            $userRank['level'] = $rankLevels[$userRank['rank']];
        }
    }
    
    // If the stored/session rank is still "No Rank" but calculateUserRank gave a real rank, use it
    $calculatedRank = $rankDetails['user_rank'] ?? null;
    if (
        ($userRank['rank'] ?? 'No Rank') === 'No Rank'
        && is_array($calculatedRank)
        && isset($calculatedRank['rank'])
        && $calculatedRank['rank'] !== 'No Rank'
    ) {
        $userRank['rank']      = $calculatedRank['rank'];
        $userRank['next_rank'] = $calculatedRank['next_rank'] ?? null;
        // carry any extra fields (qualified_legs_count, points_needed, etc.)
        foreach ($calculatedRank as $k => $v) {
            if (!isset($userRank[$k])) $userRank[$k] = $v;
        }
    }

    // Also try rank_title directly from user_ranks without the mlm_ranks JOIN (handles orphaned rank_id)
    if (($userRank['rank'] ?? 'No Rank') === 'No Rank') {
        // $directStoredRank was already fetched above; use it if available
        if (!empty($directStoredRank) && $directStoredRank !== 'No Rank') {
            $fallbackMapped = $rankTitleToRank[$directStoredRank] ?? $directStoredRank;
            $userRank['rank'] = $fallbackMapped;
        }
    }

    // Always ensure level is set based on rank (final check before display)
    if (isset($userRank['rank']) && isset($rankLevels[$userRank['rank']])) {
        $userRank['level'] = $rankLevels[$userRank['rank']];
    } else {
        $userRank['level'] = 0;
    }

    // Always re-derive level and next_rank after all rank corrections
    if (isset($rankLevels[$userRank['rank']])) {
        $userRank['level'] = $rankLevels[$userRank['rank']];
    }
    $userRank['next_rank'] = $nextRankSequence[$userRank['rank']] ?? null;
} catch (Exception $e) {
    error_log("Error getting rank details: " . $e->getMessage() . " | Trace: " . $e->getTraceAsString());
    // Use total points to determine fallback rank
    if ($userTotalPoints >= 5000) {
        $userRank = ['rank' => 'Distributor', 'level' => 2, 'points' => $userTotalPoints, 'next_rank' => 'Regional Director', 'points_needed' => 0];
    } elseif ($userTotalPoints >= 0) {
        $userRank = ['rank' => 'Entry Level', 'level' => 1, 'points' => $userTotalPoints, 'next_rank' => 'Distributor', 'points_needed' => max(0, 5000 - $userTotalPoints)];
    } else {
        $userRank = ['rank' => 'No Rank', 'level' => 0, 'points' => $userTotalPoints, 'next_rank' => 'Entry Level', 'points_needed' => 0];
    }
    // Ensure level is set - always recalculate from rank
    $rankLevels = [
        'No Rank' => 0,
        'CT' => 1,
        'MT' => 2,
        'TT' => 3,
        'NTB' => 4,
        'IBB' => 5,
        'GEB' => 6
    ];
    if (isset($userRank['rank']) && isset($rankLevels[$userRank['rank']])) {
        $userRank['level'] = $rankLevels[$userRank['rank']];
    }
    $children = [];
    $downlineRanks = [];
}

// ── Requirements for the next rank ─────────────────────────────────────────
// Same rules as Super Admin rank processing (config/rank_engine.php): personal points,
// exactly 4 direct legs, and what each leg must contain (inactive members count).
require_once __DIR__ . '/config/rank_engine.php';
$nextReq = rankEngineProgress($db, $currentUser['id'], isset($rankLevels[$userRank['rank']]) ? $userRank['rank'] : null);
$nextRankForDetail = $nextReq['next'];
$legRuleItem = null;
foreach ($nextReq['items'] as $it) { if ($it['key'] === 'leg_rule') $legRuleItem = $it; }

// Same rank source as dashboard.php and profile.php — snapshot BEFORE header/navbar
// (navbar.php overwrites $userRank with a string for the top bar)
$displayRank = $profile['rank_title'] ?? $userRank['rank'] ?? 'No Rank';
if (isset($rankTitleToRank[$displayRank])) {
    $displayRank = $rankTitleToRank[$displayRank];
}
$displayRankLevel = (int)($profile['rank_level'] ?? ($rankLevels[$displayRank] ?? ($userRank['level'] ?? 0)));
$displayNextRank = $nextRankForDetail;

$pageTitle = 'Ranking';
$currentPage = 'ranking';
include 'includes/header.php';

// Rank colors and info
$rankInfo = [
    'No Rank' => ['color' => '#9ca3af', 'level' => 0, 'name' => 'No Rank'],
    'Entry Level' => ['color' => '#10b981', 'level' => 1, 'name' => 'Entry Level'],
    'Distributor' => ['color' => '#3b82f6', 'level' => 2, 'name' => 'Distributor'],
    'Regional Director' => ['color' => '#8b5cf6', 'level' => 3, 'name' => 'Regional Director'],
    'National Director' => ['color' => '#f59e0b', 'level' => 4, 'name' => 'National Director'],
    'International Director' => ['color' => '#ef4444', 'level' => 5, 'name' => 'International Director'],
    'Global Ambassador' => ['color' => '#ec4899', 'level' => 6, 'name' => 'Global Ambassador'],
    'Royal Crown Diamond' => ['color' => '#f97316', 'level' => 7, 'name' => 'Royal Crown Diamond'],
    'Presidential Ambassador' => ['color' => '#dc2626', 'level' => 8, 'name' => 'Presidential Ambassador']
];

function getRankColor($rank) {
    global $rankInfo;
    return $rankInfo[$rank]['color'] ?? '#9ca3af';
}

function getRankName($rank) {
    global $rankInfo;
    return $rankInfo[$rank]['name'] ?? $rank;
}
?>

<style>
    .ranking-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .rank-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
</style>

<!-- Ranking Header with Profile Picture -->
<div class="ranking-header">
    <div class="row align-items-center">
        <div class="col-md-12">
            <div class="d-flex align-items-center gap-4">
                <!-- Profile Picture -->
                <div class="text-center">
                    <?php if (!empty($userPhoto)): ?>
                        <?php 
                        // Handle both old path (super/uploads/profile) and new path (uploads/profile)
                        $photoPath = $userPhoto;
                        if (strpos($photoPath, 'super/uploads/profile') === 0) {
                            $photoPath = '../' . $photoPath;
                        } elseif (strpos($photoPath, 'uploads/profile') === 0) {
                            $photoPath = $photoPath;
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($photoPath); ?>" alt="Profile Photo" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid rgba(255,255,255,0.5); box-shadow: 0 5px 15px rgba(0,0,0,0.2);">
                    <?php else: ?>
                        <div style="width: 120px; height: 120px; border-radius: 50%; background: rgba(255,255,255,0.2); display: inline-flex; align-items: center; justify-content: center; border: 4px solid rgba(255,255,255,0.5); box-shadow: 0 5px 15px rgba(0,0,0,0.2);">
                            <i class="bi bi-person-fill" style="font-size: 4rem; color: white;"></i>
                        </div>
                    <?php endif; ?>
                    <!-- Rank Level under profile picture -->
                    <div style="margin-top: 0.75rem;">
                        <div style="background: rgba(255,255,255,0.3); padding: 0.75rem 1.5rem; border-radius: 25px; display: inline-block; border: 2px solid rgba(255,255,255,0.5); box-shadow: 0 3px 10px rgba(0,0,0,0.2);">
                            <div style="font-size: 0.75rem; opacity: 0.9; margin-bottom: 0.25rem; text-transform: uppercase; letter-spacing: 1px;">Current Rank Level</div>
                            <div style="font-size: 1.5rem; font-weight: 700; line-height: 1;">
                                Level <?php echo $displayRankLevel; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- User Info and Points -->
                <div class="flex-grow-1">
                    <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem; font-weight: 600;">
                        <?php echo htmlspecialchars(trim($userFirstName . ' ' . $userLastName) ?: $currentUser['username']); ?>
                    </h2>
                    <p style="margin: 0 0 0.5rem 0; font-size: 0.95rem; opacity: 0.9;">
                        <i class="bi bi-trophy-fill"></i> <?php echo htmlspecialchars($displayRank); ?>
                    </p>
                    <div style="background: rgba(255,255,255,0.15); padding: 0.75rem 1.25rem; border-radius: 10px; display: inline-block;">
                        <div style="font-size: 0.85rem; opacity: 0.9; margin-bottom: 0.25rem;">Total Points</div>
                        <div style="font-size: 1.75rem; font-weight: 700;">
                            <?php echo number_format($userTotalPoints, 2); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ Rank Detail Card (screenshot-style) ══ -->
<div class="rank-card" style="padding: 0; overflow: hidden;">

    <!-- Top summary bar -->
    <div style="background: #f8f9fa; border-bottom: 1px solid #e5e7eb; padding: 1rem 1.5rem;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <div style="font-size: 0.75rem; color: #6c757d; text-transform: uppercase; letter-spacing: .5px;">Current Achieved Rank Level</div>
                <div style="font-size: 1.15rem; font-weight: 700; color: <?php echo getRankColor($displayRank); ?>;">
                    <?php echo htmlspecialchars($displayRank); ?>
                </div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 0.75rem; color: #6c757d; text-transform: uppercase; letter-spacing: .5px;">Next</div>
                <div style="font-size: 1.05rem; font-weight: 600; color: #374151;">
                    <?php echo htmlspecialchars($displayNextRank ?? '— Max Rank Achieved —'); ?>
                </div>
            </div>
            <div style="background: #fff; border: 1.5px solid #e5e7eb; border-radius: 8px; padding: .4rem .9rem; min-width: 80px; text-align: center;">
                <div style="font-size: 0.7rem; color: #9ca3af;">Points</div>
                <div style="font-size: 1.1rem; font-weight: 700; color: #111827;"><?php echo number_format($userTotalPoints, 1); ?></div>
            </div>
        </div>
    </div>

    <!-- Requirements for the next rank (same rules as rank processing: config/rank_engine.php) -->
    <?php if ($nextReq['next'] === null): ?>
    <div style="background: #ecfdf5; padding: 1.25rem 1.5rem; color: #065f46; font-weight: 600;">
        <i class="bi bi-trophy-fill"></i> You have reached the highest rank. Congratulations!
    </div>
    <?php else: ?>
    <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #e5e7eb;">
        <div style="font-weight: 700; color: #111827; margin-bottom: .25rem;">
            <i class="bi bi-list-check" style="color: #B8860B;"></i>
            Requirements for <span style="color: <?php echo getRankColor($nextReq['next']); ?>;"><?php echo htmlspecialchars($nextReq['next']); ?></span>
        </div>
        <div style="font-size: .8rem; color: #6b7280; margin-bottom: 1rem;">
            <?php if ($nextReq['next_level'] >= 2): ?>
                You need <strong>all</strong> of these: your own personal points <strong>and</strong> 4 qualifying legs.
            <?php else: ?>
                Buy any package to get your first rank.
            <?php endif; ?>
        </div>

        <?php foreach ($nextReq['items'] as $item): ?>
        <div style="display: flex; gap: .75rem; align-items: flex-start; padding: .65rem 0; border-top: 1px dashed #e5e7eb;">
            <i class="bi <?php echo $item['met'] ? 'bi-check-circle-fill' : 'bi-x-circle-fill'; ?>"
               style="font-size: 1.2rem; color: <?php echo $item['met'] ? '#10b981' : '#ef4444'; ?>; margin-top: 1px;"></i>
            <div style="flex: 1;">
                <div style="font-weight: 600; color: #111827; font-size: .9rem;">
                    <?php echo htmlspecialchars($item['label']); ?>
                    <?php if ($item['key'] === 'points'): ?>
                        <span style="font-weight: 400; color: #6b7280;">(<?php echo number_format($item['need']); ?> required)</span>
                    <?php endif; ?>
                </div>
                <div style="font-size: .8rem; color: <?php echo $item['met'] ? '#065f46' : '#991b1b'; ?>;">
                    <?php echo htmlspecialchars($item['detail']); ?>
                </div>
                <?php if ($item['key'] === 'points'): $pct = min(100, $item['need'] > 0 ? $item['have'] / $item['need'] * 100 : 100); ?>
                <div style="margin-top: .4rem;">
                    <div style="height: 8px; background: #f3f4f6; border-radius: 6px; overflow: hidden;">
                        <div style="height: 100%; width: <?php echo round($pct, 1); ?>%; background: linear-gradient(90deg, #FFD700, #B8860B);"></div>
                    </div>
                    <div style="font-size: .75rem; color: #6b7280; margin-top: .2rem;">
                        <?php echo number_format($item['have'], 2); ?> / <?php echo number_format($item['need']); ?> points
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($nextReq['next_level'] >= 2): ?>
    <!-- Rank Detail (per leg) -->
    <div style="background: #fffbeb; border-bottom: 1px solid #fde68a; padding: 1rem 1.5rem;">
        <div style="font-weight: 700; color: #92400e; margin-bottom: .25rem; font-size: .9rem;">
            <i class="bi bi-diagram-3"></i> #RANK DETAIL: YOUR LEGS
        </div>
        <div style="font-size: .78rem; color: #92400e; margin-bottom: .6rem;">
            <?php if ($legRuleItem && $legRuleItem['rule'] === 'points'): ?>
                Each leg needs someone (your direct downline or anyone below them) with at least 200 points.
            <?php elseif ($legRuleItem): ?>
                Each leg needs a <strong><?php echo htmlspecialchars($legRuleItem['need_rank']); ?></strong> or higher rank
                (your direct downline or anyone below them).
            <?php endif; ?>
        </div>
        <div style="border-top: 1px dashed #d97706; margin-bottom: .75rem;"></div>
        <?php if (empty($nextReq['legs'])): ?>
            <div style="color: #92400e; font-size: .88rem;">No direct downlines yet. Build your team to advance.</div>
        <?php endif; ?>
        <?php foreach ($nextReq['legs'] as $i => $leg): ?>
        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; margin-bottom: .5rem; font-size: .88rem;">
            <span style="color: #b45309; font-weight: 700;">LEG <?php echo $i + 1; ?> →</span>
            <span style="color: #374151;">
                <strong style="color: #111827;"><?php echo htmlspecialchars($leg['username']); ?></strong>
                <?php if (!empty($leg['name'])): ?>
                    <span style="color: #6b7280; font-size: .8rem;">(<?php echo htmlspecialchars($leg['name']); ?>)</span>
                <?php endif; ?>
                <?php if ($leg['status'] !== 'active'): ?>
                    <span style="background: #e5e7eb; color: #374151; border-radius: 10px; padding: 0 6px; font-size: .7rem;">inactive</span>
                <?php endif; ?>
            </span>
            <?php if ($legRuleItem && $legRuleItem['rule'] === 'points'): ?>
                <span style="color: #6b7280;">— highest points in leg:</span>
                <strong><?php echo number_format($leg['best_points'], 2); ?></strong>
            <?php else: ?>
                <span style="color: #6b7280;">— highest rank in leg:</span>
                <span style="font-weight: 700; color: <?php echo getRankColor($leg['best_rank']); ?>;"><?php echo htmlspecialchars(strtoupper($leg['best_rank'])); ?></span>
            <?php endif; ?>
            <?php if ($leg['met']): ?>
                <span style="margin-left: auto; background: #d1fae5; color: #065f46; border-radius: 12px; padding: 1px 8px; font-size: .75rem; font-weight: 600;">✓ PASS</span>
            <?php else: ?>
                <span style="margin-left: auto; background: #fee2e2; color: #991b1b; border-radius: 12px; padding: 1px 8px; font-size: .75rem; font-weight: 600;">✗ FAIL</span>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Summary -->
    <?php if ($nextReq['met']): ?>
    <div style="background: #eff6ff; padding: .9rem 1.5rem;">
        <div style="font-weight: 700; color: #1d4ed8; font-size: .88rem;">
            <i class="bi bi-check-circle-fill text-primary"></i> PASSED SUMMARY
        </div>
        <div style="color: #1e40af; font-size: .82rem; margin-top: .3rem;">
            You meet all requirements for <strong><?php echo htmlspecialchars($nextReq['next']); ?></strong>!
            Your new rank will show after the next rank update.
        </div>
    </div>
    <?php else: ?>
    <div style="background: #fef2f2; padding: .9rem 1.5rem;">
        <div style="font-weight: 700; color: #b91c1c; font-size: .88rem;">
            <i class="bi bi-x-circle-fill text-danger"></i> STILL NEEDED FOR <?php echo htmlspecialchars(strtoupper($nextReq['next'])); ?>:
        </div>
        <ul style="color: #991b1b; font-size: .82rem; margin: .3rem 0 0; padding-left: 1.2rem;">
            <?php foreach ($nextReq['items'] as $item): if ($item['met']) continue; ?>
                <li><strong><?php echo htmlspecialchars($item['label']); ?>:</strong> <?php echo htmlspecialchars($item['detail']); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<!-- ══ End Rank Detail Card ══ -->


<?php include 'includes/footer.php'; ?>
