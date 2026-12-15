<?php
require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();

$db = getDB();
$mlmData = new MLMData();

// Function to get all downline user IDs recursively
function getAllDownlineIds($db, $userId, &$allDownlines = []) {
    $stmt = $db->prepare("SELECT id FROM users WHERE position_id = ? AND status = 'active'");
    $stmt->execute([$userId]);
    $children = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($children as $childId) {
        if (!in_array($childId, $allDownlines)) {
            $allDownlines[] = $childId;
            getAllDownlineIds($db, $childId, $allDownlines);
        }
    }
    return $allDownlines;
}

// Get package distribution for all users and their downlines
$packageStats = [];
$allUserIds = [];

// Get all active users
$usersStmt = $db->query("SELECT id FROM users WHERE status = 'active'");
$allUsers = $usersStmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($allUsers as $userId) {
    // Add user's own ID
    if (!in_array($userId, $allUserIds)) {
        $allUserIds[] = $userId;
    }
    
    // Get all downlines for this user recursively
    $downlines = [];
    getAllDownlineIds($db, $userId, $downlines);
    
    // Add all downlines
    foreach ($downlines as $downlineId) {
        if (!in_array($downlineId, $allUserIds)) {
            $allUserIds[] = $downlineId;
        }
    }
}

// Get package purchases for all users and their downlines
if (!empty($allUserIds)) {
    $placeholders = str_repeat('?,', count($allUserIds) - 1) . '?';
    $packageStmt = $db->prepare("
        SELECT package_name, COUNT(*) as count
        FROM package_purchases
        WHERE user_id IN ($placeholders)
          AND status = 'completed'
          AND verified_at IS NOT NULL
        GROUP BY package_name
        ORDER BY count DESC
    ");
    $packageStmt->execute($allUserIds);
    $packageResults = $packageStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($packageResults as $pkgRow) {
        $packageStats[$pkgRow['package_name']] = (int)$pkgRow['count'];
    }
}

// Get direct 4 legs GPV data (top 4 by GPV, capped at 600)
$directLegsGPV = [];
$directLegsStmt = $db->query("
    SELECT 
        u.id,
        u.username,
        IFNULL(p.total_points, 0) AS total_points
    FROM users u
    LEFT JOIN points p ON u.id = p.user_id
    WHERE u.position_id IS NOT NULL
      AND u.status = 'active'
    ORDER BY total_points DESC, u.created_at ASC
    LIMIT 4
");
$directLegsResults = $directLegsStmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($directLegsResults as $legRow) {
    $gpv = (float)$legRow['total_points'];
    // Cap at 600 as per note
    if ($gpv > 600) {
        $gpv = 600;
    }
    $directLegsGPV[] = [
        'username' => $legRow['username'],
        'gpv' => $gpv
    ];
}

// Prepare data for charts
$packageLabels = array_keys($packageStats);
$packageData = array_values($packageStats);
$packageColors = [
    '#FFD700', // Yellow/Gold
    '#FFA500', // Orange
    '#228B22', // Green
    '#FFC125', // Golden
    '#FF6347', // Tomato
    '#4169E1', // Royal Blue
    '#9370DB', // Medium Purple
    '#20B2AA', // Light Sea Green
];

// Ensure we have enough colors
while (count($packageColors) < count($packageLabels)) {
    $packageColors = array_merge($packageColors, $packageColors);
}

$packageColors = array_slice($packageColors, 0, count($packageLabels));

// Direct legs data
$legUsernames = array_column($directLegsGPV, 'username');
$legGPVs = array_column($directLegsGPV, 'gpv');

$pageTitle = 'Statistics';
$currentPage = 'stats';
include 'includes/header.php';
?>

<style>
    .stats-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
    }
    .chart-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
        height: 100%;
    }
    .chart-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 1rem;
        color: #111827;
    }
    .chart-note {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 1rem;
        font-style: italic;
    }
</style>

<div class="stats-header">
    <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem;">
        <i class="bi bi-bar-chart-line"></i> Statistics Dashboard
    </h2>
    <p style="margin: 0; font-size: 0.95rem; opacity: 0.9;">
        View package distribution and GPV statistics across all users and their downlines
    </p>
</div>

<div class="row">
    <!-- Downlines Package Donut Chart -->
    <div class="col-xl-6 col-md-12">
        <div class="chart-card">
            <h4 class="chart-title">Downlines Package</h4>
            <div style="height: 400px; position: relative;">
                <canvas id="packageDonutChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Direct Legs GPV Bar Chart -->
    <div class="col-xl-6 col-md-12">
        <div class="chart-card">
            <h4 class="chart-title">DOWNLINES PENDING GPV</h4>
            <p class="chart-note">
                (NOTE: PENDING GPV ONLY SHOWS MAXIMUM OF 600PTS)
            </p>
            <div style="height: 400px; position: relative;">
                <canvas id="gpvBarChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Package Donut Chart
        const packageCtx = document.getElementById('packageDonutChart');
        if (packageCtx) {
            new Chart(packageCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode($packageLabels); ?>,
                    datasets: [{
                        data: <?php echo json_encode($packageData); ?>,
                        backgroundColor: <?php echo json_encode($packageColors); ?>,
                        borderWidth: 2,
                        borderColor: '#fff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 15,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    label += context.parsed + ' purchases';
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        }

        // GPV Bar Chart
        const gpvCtx = document.getElementById('gpvBarChart');
        if (gpvCtx) {
            new Chart(gpvCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($legUsernames); ?>,
                    datasets: [{
                        label: 'GPV Values',
                        data: <?php echo json_encode($legGPVs); ?>,
                        backgroundColor: 'rgba(255, 99, 132, 0.8)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 600,
                            ticks: {
                                stepSize: 100
                            },
                            title: {
                                display: true,
                                text: 'GPV Points'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Downlines'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'GPV: ' + context.parsed.y + ' pts';
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>

