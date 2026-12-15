<?php
require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();

$mlmData = new MLMData();
$groupPointsData = $mlmData->getGroupPointsData($currentUser['id'], 4);

$pageTitle = 'Group Points';
$currentPage = 'group_points';
include 'includes/header.php';
?>
<style>
    .points-header {
        background: linear-gradient(135deg, #10b981 0%, #22c55e 100%);
        color: #fff;
        padding: 1.75rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .points-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 5px 15px rgba(15,23,42,0.08);
        margin-bottom: 1rem;
    }
    .points-stat-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-bottom: 0.25rem;
    }
    .points-stat-value {
        font-size: 1.75rem;
        font-weight: 700;
        color: #111827;
    }
    @media (max-width: 767px) {
        .points-header {
            padding: 1.25rem 1rem;
        }
    }
</style>

<div class="points-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.75rem;">
        <i class="bi bi-people"></i> Group Points
    </h2>
    <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">
        Points earned by your direct legs (members who used you as their position ID).
    </p>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="points-card">
            <div class="points-stat-label">Total Group Points (Top 4 Legs)</div>
            <div class="points-stat-value">
                <i class="bi bi-bar-chart-line text-success"></i>
                <?php echo number_format($groupPointsData['total_group_points'] ?? 0, 2); ?>
            </div>
        </div>
    </div>
</div>

<div class="points-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-diagram-3"></i> Direct Legs Points
    </h5>

    <?php if (!empty($groupPointsData['legs'])): ?>
        <div style="overflow-x: auto;">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>Username</th>
                        <th>Total Points</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groupPointsData['legs'] as $leg): ?>
                        <tr>
                            <td>
                                <?php
                                    $name = trim(($leg['first_name'] ?? '') . ' ' . ($leg['last_name'] ?? ''));
                                    echo htmlspecialchars($name !== '' ? $name : 'N/A');
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($leg['username'] ?? ''); ?></td>
                            <td><strong><?php echo number_format($leg['total_points'] ?? 0, 2); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p style="margin: 0; font-size: 0.9rem; color: #6b7280;">No direct legs found for your position ID yet.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

