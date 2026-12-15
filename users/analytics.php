<?php
/**
 * MLM System Analytics Dashboard
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Analytics';
$currentPage = 'analytics';
include 'includes/header.php';
?>

<style>
    .analytics-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .kpi-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
        transition: transform 0.3s ease;
    }
    .kpi-card:hover {
        transform: translateY(-5px);
    }
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1rem;
    }
    @media (min-width: 1200px) {
        .kpi-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    @media (max-width: 767px) {
        .kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .chart-container {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
        min-height: 300px;
    }
    .chart-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 300px;
        background: #f8f9fa;
        border-radius: 10px;
        color: #6c757d;
    }
</style>

<!-- Analytics Header -->
<div class="analytics-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-graph-up"></i> Analytics Dashboard
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Track your business performance and insights</p>
</div>

<!-- Key Performance Indicators -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div style="width: 50px; height: 50px; border-radius: 12px; background: linear-gradient(135deg, #FFD700, #B8860B); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
            <i class="bi bi-people" style="color: white; font-size: 1.5rem;"></i>
        </div>
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.25rem;">Total Users</h5>
        <h3 style="font-size: 1.75rem; color: #FFD700; margin: 0;">1,234</h3>
    </div>
    <div class="kpi-card">
        <div style="width: 50px; height: 50px; border-radius: 12px; background: linear-gradient(135deg, #f093fb, #f5576c); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
            <i class="bi bi-cash-stack" style="color: white; font-size: 1.5rem;"></i>
        </div>
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.25rem;">Total Revenue</h5>
        <h3 style="font-size: 1.75rem; color: #f093fb; margin: 0;">$125,450</h3>
    </div>
    <div class="kpi-card">
        <div style="width: 50px; height: 50px; border-radius: 12px; background: linear-gradient(135deg, #4facfe, #00f2fe); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
            <i class="bi bi-graph-up-arrow" style="color: white; font-size: 1.5rem;"></i>
        </div>
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.25rem;">Growth Rate</h5>
        <h3 style="font-size: 1.75rem; color: #4facfe; margin: 0;">12.5%</h3>
    </div>
    <div class="kpi-card">
        <div style="width: 50px; height: 50px; border-radius: 12px; background: linear-gradient(135deg, #43e97b, #38f9d7); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
            <i class="bi bi-trophy" style="color: white; font-size: 1.5rem;"></i>
        </div>
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.25rem;">Top Rank</h5>
        <h3 style="font-size: 1.75rem; color: #43e97b; margin: 0;">Diamond</h3>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="row">
    <div class="col-md-6">
        <div class="chart-container">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-bar-chart"></i> User Growth
            </h5>
            <div class="chart-placeholder">
                <div style="text-align: center;">
                    <i class="bi bi-graph-up-arrow" style="font-size: 3rem;"></i>
                    <p style="margin-top: 0.5rem; font-size: 0.85rem;">User growth chart</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="chart-container">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-pie-chart"></i> Revenue Breakdown
            </h5>
            <div class="chart-placeholder">
                <div style="text-align: center;">
                    <i class="bi bi-pie-chart-fill" style="font-size: 3rem;"></i>
                    <p style="margin-top: 0.5rem; font-size: 0.85rem;">Revenue distribution</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row 2 -->
<div class="row">
    <div class="col-md-6">
        <div class="chart-container">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-diagram-3"></i> Commission Analysis
            </h5>
            <div class="chart-placeholder">
                <div style="text-align: center;">
                    <i class="bi bi-currency-dollar" style="font-size: 3rem;"></i>
                    <p style="margin-top: 0.5rem; font-size: 0.85rem;">Commission breakdown</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="chart-container">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-geo-alt"></i> Geographic Distribution
            </h5>
            <div class="chart-placeholder">
                <div style="text-align: center;">
                    <i class="bi bi-map" style="font-size: 3rem;"></i>
                    <p style="margin-top: 0.5rem; font-size: 0.85rem;">Location analytics</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top Performers -->
<div class="kpi-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-trophy"></i> Top Performers
    </h5>
    <div style="overflow-x: auto;">
        <table class="table table-sm" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th style="font-size: 0.8rem;">Rank</th>
                    <th style="font-size: 0.8rem;">User</th>
                    <th style="font-size: 0.8rem;">Volume</th>
                    <th style="font-size: 0.8rem;">Earnings</th>
                    <th style="font-size: 0.8rem;">Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><i class="bi bi-trophy-fill" style="color: #ffd700;"></i> 1</td>
                    <td><strong>Admin User</strong><br><small style="color: #6c757d;">admin</small></td>
                    <td>$50,000</td>
                    <td class="text-success">$25,000</td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">Diamond</span></td>
                </tr>
                <tr>
                    <td><i class="bi bi-trophy-fill" style="color: #c0c0c0;"></i> 2</td>
                    <td><strong>Lisa Davis</strong><br><small style="color: #6c757d;">lisa_davis</small></td>
                    <td>$20,000</td>
                    <td class="text-success">$12,000</td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">Platinum</span></td>
                </tr>
                <tr>
                    <td><i class="bi bi-trophy-fill" style="color: #cd7f32;"></i> 3</td>
                    <td><strong>John Doe</strong><br><small style="color: #6c757d;">john_doe</small></td>
                    <td>$12,000</td>
                    <td class="text-success">$8,500</td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #43e97b, #38f9d7); font-size: 0.7rem;">Gold</span></td>
                </tr>
                <tr>
                    <td>4</td>
                    <td><strong>Chris Anderson</strong><br><small style="color: #6c757d;">chris_anderson</small></td>
                    <td>$9,000</td>
                    <td class="text-success">$5,000</td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #43e97b, #38f9d7); font-size: 0.7rem;">Gold</span></td>
                </tr>
                <tr>
                    <td>5</td>
                    <td><strong>Sarah Smith</strong><br><small style="color: #6c757d;">sarah_smith</small></td>
                    <td>$7,500</td>
                    <td class="text-success">$3,800</td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">Silver</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent Activity Summary -->
<div class="kpi-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-activity"></i> Recent Activity Summary
    </h5>
    <div class="row">
        <div class="col-md-4 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <div style="font-size: 2rem; color: #FFD700; font-weight: bold;">85</div>
                <small style="color: #6c757d; font-size: 0.75rem;">New Signups (30 days)</small>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <div style="font-size: 2rem; color: #28a745; font-weight: bold;">$45,200</div>
                <small style="color: #6c757d; font-size: 0.75rem;">Revenue (30 days)</small>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 10px;">
                <div style="font-size: 2rem; color: #ffc107; font-weight: bold;">156</div>
                <small style="color: #6c757d; font-size: 0.75rem;">Active Commissions</small>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





