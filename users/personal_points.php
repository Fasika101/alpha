<?php
require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();

$mlmData = new MLMData();
$personalPointsData = $mlmData->getPersonalPointsData($currentUser['id'], 100);

$pageTitle = 'Personal Points';
$currentPage = 'personal_points';
include 'includes/header.php';
?> 
<style>
    .points-header {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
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
    .badge-source {
        font-size: 0.7rem;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
    }
    @media (max-width: 767px) {
        .points-header {
            padding: 1.25rem 1rem;
        }
    }
</style>

<div class="points-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.75rem;">
        <i class="bi bi-person-badge"></i> Personal Points
    </h2>
    <p style="margin: 0; font-size: 0.9rem; opacity: 0.9;">
        Points earned from your own package purchases.
    </p>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="points-card">
            <div class="points-stat-label">Total Personal Points (Package Purchases)</div>
            <div class="points-stat-value">
                <i class="bi bi-star-fill text-warning"></i>
                <?php echo number_format($personalPointsData['total_points'] ?? 0, 2); ?>
            </div>
        </div>
    </div>
</div>

<div class="points-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-list-ul"></i> Personal Points History
    </h5>

    <?php if (!empty($personalPointsData['transactions'])): ?>
        <div style="overflow-x: auto;">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Points</th>
                        <th>Description</th>
                        <th>Awarded For</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($personalPointsData['transactions'] as $tx): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tx['awarded_date'] ?: date('Y-m-d', strtotime($tx['created_at']))); ?></td>
                            <td><strong><?php echo number_format($tx['points'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars($tx['description'] ?? ''); ?></td>
                            <td>
                                <span class="badge badge-source bg-info text-dark">
                                    <?php echo ucfirst(str_replace('_', ' ', $tx['source_type'])); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p style="margin: 0; font-size: 0.9rem; color: #6b7280;">No personal points recorded yet.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>

