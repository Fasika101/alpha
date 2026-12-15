<?php
/**
 * MLM System Notifications
 */

require_once 'config/auth.php';
require_once 'config/config.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();
$db = getDB();

// Get filter
$filterType = $_GET['type'] ?? 'all';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$whereClause = "WHERE user_id = ?";
$params = [$currentUser['id']];
$paramTypes = 'i';

if ($filterType !== 'all') {
    $whereClause .= " AND activity_type = ?";
    $params[] = $filterType;
    $paramTypes .= 's';
}

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM activities $whereClause";
$countStmt = $db->prepare($countQuery);
if ($filterType !== 'all') {
    $countStmt->execute([$currentUser['id'], $filterType]);
} else {
    $countStmt->execute([$currentUser['id']]);
}
$totalActivities = $countStmt->fetch()['total'] ?? 0;
$totalPages = ceil($totalActivities / $limit);

// Get activities with pagination
$query = "SELECT * FROM activities $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($query);
if ($filterType !== 'all') {
    $stmt->bindValue(1, $currentUser['id'], PDO::PARAM_INT);
    $stmt->bindValue(2, $filterType, PDO::PARAM_STR);
    $stmt->bindValue(3, $limit, PDO::PARAM_INT);
    $stmt->bindValue(4, $offset, PDO::PARAM_INT);
} else {
    $stmt->bindValue(1, $currentUser['id'], PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
}
$stmt->execute();
$activities = $stmt->fetchAll();

// Get activity type counts for filter buttons
$typeCounts = [
    'all' => 0,
    'login' => 0,
    'registration' => 0,
    'commission' => 0,
    'rank_up' => 0,
    'achievement' => 0
];

$countStmt = $db->prepare("SELECT activity_type, COUNT(*) as count FROM activities WHERE user_id = ? GROUP BY activity_type");
$countStmt->execute([$currentUser['id']]);
$typeCountsData = $countStmt->fetchAll();

foreach ($typeCountsData as $row) {
    $typeCounts[$row['activity_type']] = (int)$row['count'];
    $typeCounts['all'] += (int)$row['count'];
}

// Helper function to get time ago
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 31536000) {
        $months = floor($diff / 2592000);
        return $months . ' month' . ($months > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $timestamp);
    }
}

// Helper function to get icon and color for activity type
function getActivityIcon($type) {
    $icons = [
        'login' => ['bi-box-arrow-in-right', 'linear-gradient(135deg, #4facfe, #00f2fe)'],
        'registration' => ['bi-person-plus', 'linear-gradient(135deg, #43e97b, #38f9d7)'],
        'commission' => ['bi-cash-coin', 'linear-gradient(135deg, #28a745, #20c997)'],
        'rank_up' => ['bi-trophy', 'linear-gradient(135deg, #ffc107, #ff9800)'],
        'achievement' => ['bi-star', 'linear-gradient(135deg, #FFD700, #B8860B)']
    ];
    return $icons[$type] ?? ['bi-info-circle', 'linear-gradient(135deg, #667eea, #764ba2)'];
}

$pageTitle = 'Notifications';
$currentPage = 'notifications';
include 'includes/header.php';
?>

<style>
    .notifications-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .notification-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .notification-item {
        padding: 1rem;
        border-bottom: 1px solid #f0f0f0;
        border-left: 3px solid transparent;
        transition: all 0.3s;
    }
    .notification-item:hover {
        background: #f8f9fa;
        border-left-color: #FFD700;
    }
    .notification-item:last-child {
        border-bottom: none;
    }
    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #6c757d;
    }
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #ddd;
    }
</style>

<!-- Notifications Header -->
<div class="notifications-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-bell"></i> Notifications
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Stay updated with your latest activities</p>
        </div>
        <div>
            <small style="opacity: 0.9;">Total: <?php echo number_format($typeCounts['all']); ?> notifications</small>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="notification-card">
    <div class="d-flex gap-2 flex-wrap">
        <a href="?type=all" class="btn btn-sm <?php echo $filterType === 'all' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            All (<?php echo $typeCounts['all']; ?>)
        </a>
        <a href="?type=commission" class="btn btn-sm <?php echo $filterType === 'commission' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            Commissions (<?php echo $typeCounts['commission']; ?>)
        </a>
        <a href="?type=rank_up" class="btn btn-sm <?php echo $filterType === 'rank_up' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            Rank Promotions (<?php echo $typeCounts['rank_up']; ?>)
        </a>
        <a href="?type=achievement" class="btn btn-sm <?php echo $filterType === 'achievement' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            Achievements (<?php echo $typeCounts['achievement']; ?>)
        </a>
        <a href="?type=login" class="btn btn-sm <?php echo $filterType === 'login' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            Login (<?php echo $typeCounts['login']; ?>)
        </a>
        <a href="?type=registration" class="btn btn-sm <?php echo $filterType === 'registration' ? 'btn-primary' : 'btn-outline-primary'; ?>" style="font-size: 0.85rem;">
            Registration (<?php echo $typeCounts['registration']; ?>)
        </a>
    </div>
</div>

<!-- Notifications List -->
<div class="notification-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-list-ul"></i> All Notifications
            <?php if ($filterType !== 'all'): ?>
                <small style="color: #6c757d; font-size: 0.85rem;">(<?php echo ucfirst($filterType); ?> only)</small>
            <?php endif; ?>
        </h5>
        <small style="color: #6c757d;">
            Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $totalActivities); ?> of <?php echo number_format($totalActivities); ?>
        </small>
    </div>
    
    <?php if (empty($activities)): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <h5>No notifications found</h5>
            <p>You don't have any <?php echo $filterType !== 'all' ? strtolower($filterType) : ''; ?> notifications yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($activities as $activity): ?>
            <?php
            $iconData = getActivityIcon($activity['activity_type']);
            $iconClass = $iconData[0];
            $iconGradient = $iconData[1];
            $timeAgo = timeAgo($activity['created_at']);
            ?>
            <div class="notification-item">
                <div class="d-flex align-items-start">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: <?php echo $iconGradient; ?>; display: flex; align-items: center; justify-content: center; margin-right: 1rem; flex-shrink: 0;">
                        <i class="bi <?php echo $iconClass; ?>" style="color: white; font-size: 1.5rem;"></i>
                    </div>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem; text-transform: capitalize;">
                            <?php echo ucfirst(str_replace('_', ' ', $activity['activity_type'])); ?>
                        </h6>
                        <p style="font-size: 0.85rem; color: #6c757d; margin: 0.25rem 0;">
                            <?php echo htmlspecialchars($activity['activity_message']); ?>
                        </p>
                        <small style="color: #6c757d;">
                            <i class="bi bi-clock"></i> <?php echo $timeAgo; ?>
                            <span style="margin-left: 0.5rem; color: #999;">
                                (<?php echo date('M d, Y h:i A', strtotime($activity['created_at'])); ?>)
                            </span>
                        </small>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-3" style="border-top: 1px solid #f0f0f0;">
                <div style="font-size: 0.85rem; color: #6c757d;">
                    Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                </div>
                <nav>
                    <ul class="pagination pagination-sm mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?type=<?php echo $filterType; ?>&page=<?php echo $page - 1; ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        for ($i = $startPage; $i <= $endPage; $i++):
                        ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?type=<?php echo $filterType; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?type=<?php echo $filterType; ?>&page=<?php echo $page + 1; ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
