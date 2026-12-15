<?php
/**
 * MLM System Leaderboard
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();

// Get leaderboard category
$category = $_GET['category'] ?? 'volume';
$leaderboard = $mlmData->getLeaderboard($category, 100);

// Find current user's position
$userPosition = 0;
foreach ($leaderboard as $index => $member) {
    if ($member['id'] === $currentUser['id']) {
        $userPosition = $index + 1;
        break;
    }
}

$pageTitle = 'Leaderboard';
$currentPage = 'leaderboard';
include 'includes/header.php';
?>
<style>
    .leaderboard-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .leaderboard-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .medal-icon {
        font-size: 2rem;
        margin-right: 0.75rem;
    }
</style>

<!-- Leaderboard Header -->
<div class="leaderboard-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-trophy"></i> Leaderboard
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Top performers in your network</p>
</div>

<!-- Filter Tabs -->
<div class="leaderboard-card">
    <div class="btn-group w-100" role="group">
        <a href="?category=volume" class="btn <?php echo $category === 'volume' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            <i class="bi bi-bar-chart"></i> Volume
        </a>
        <a href="?category=recruits" class="btn <?php echo $category === 'recruits' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            <i class="bi bi-people"></i> Recruits
        </a>
        <a href="?category=points" class="btn <?php echo $category === 'points' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            <i class="bi bi-star"></i> Points
        </a>
    </div>
</div>

<!-- Leaderboard List -->
<div class="leaderboard-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-list-ol"></i> Top Performers
    </h5>
    
    <?php if (!empty($leaderboard)): ?>
    <div style="overflow-x: auto;">
        <table class="table table-sm" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th style="font-size: 0.8rem; width: 60px;">Rank</th>
                    <th style="font-size: 0.8rem;">Member</th>
                    <th style="font-size: 0.8rem;">Rank</th>
                    <th style="font-size: 0.8rem;" class="text-end">Value</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($leaderboard, 0, 20) as $index => $member): ?>
                <tr <?php echo $member['id'] === $currentUser['id'] ? 'style="background: #f0f0f0;"' : ''; ?>>
                    <td>
                        <?php if ($index < 3): ?>
                            <i class="bi bi-<?php echo ['trophy-fill', 'trophy-fill', 'trophy-fill'][$index]; ?>" style="color: <?php echo ['#ffd700', '#c0c0c0', '#cd7f32'][$index]; ?>; font-size: 1.5rem;"></i>
                        <?php else: ?>
                            <strong><?php echo $index + 1; ?></strong>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong style="font-size: 0.9rem;"><?php echo htmlspecialchars($member['username']); ?></strong>
                    </td>
                    <td>
                        <span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">
                            <?php echo htmlspecialchars($member['rank_title']); ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <strong>
                            <?php 
                            if ($category === 'volume') {
                                echo '$' . number_format($member['group_volume'], 2);
                            } elseif ($category === 'recruits') {
                                echo number_format($member['recruit_count']);
                            } else {
                                echo number_format($member['points']);
                            }
                            ?>
                        </strong>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($userPosition > 20): ?>
    <div style="text-align: center; padding-top: 1rem; border-top: 1px solid #f0f0f0;">
        <p style="font-size: 0.85rem; color: #6c757d;">Your rank: #<?php echo $userPosition; ?></p>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div style="text-align: center; padding: 2rem;">
        <i class="bi bi-trophy" style="font-size: 3rem; color: #6c757d;"></i>
        <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No rankings available</p>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>



