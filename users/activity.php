<?php
/**
 * MLM System Activity Feed
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Activity';
$currentPage = 'activity';
include 'includes/header.php';
?>

<style>
    .activity-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .activity-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .activity-item {
        padding: 1rem;
        border-left: 3px solid;
        margin-bottom: 1rem;
        background: #f8f9fa;
        border-radius: 0 10px 10px 0;
    }
    .activity-item.commission {
        border-left-color: #28a745;
    }
    .activity-item.promotion {
        border-left-color: #ffc107;
    }
    .activity-item.order {
        border-left-color: #FFD700;
    }
    .activity-item.message {
        border-left-color: #f093fb;
    }
</style>

<!-- Activity Header -->
<div class="activity-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-clock-history"></i> Activity Feed
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Track all your activities and milestones</p>
</div>

<!-- Filter Buttons -->
<div class="activity-card">
    <div class="d-flex gap-2 flex-wrap mb-3">
        <button class="btn btn-primary btn-sm active" style="font-size: 0.85rem;">All</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Commissions</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Sales</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Recruits</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Promotions</button>
    </div>
    <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">
        <i class="bi bi-download"></i> Export Activity Log
    </button>
</div>

<!-- Activity Timeline -->
<div class="activity-card">
    <!-- Today's Date -->
    <h6 style="font-size: 0.9rem; color: #FFD700; margin-bottom: 1rem;">
        <i class="bi bi-calendar-event"></i> Today - Jan 25, 2025
    </h6>
    
    <div class="activity-item commission">
        <div class="d-flex align-items-start">
            <i class="bi bi-cash-coin" style="font-size: 1.5rem; color: #28a745; margin-right: 1rem;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.85rem;">Commission Earned</strong>
                <p style="font-size: 0.8rem; color: #6c757d; margin: 0.25rem 0;">You earned $150.00 commission from team sales</p>
                <small style="color: #6c757d;">10:30 AM</small>
            </div>
        </div>
    </div>
    
    <div class="activity-item order">
        <div class="d-flex align-items-start">
            <i class="bi bi-cart-check" style="font-size: 1.5rem; color: #FFD700; margin-right: 1rem;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.85rem;">Order Placed</strong>
                <p style="font-size: 0.8rem; color: #6c757d; margin: 0.25rem 0;">Order #ORD-001234 has been placed successfully</p>
                <small style="color: #6c757d;">9:15 AM</small>
            </div>
        </div>
    </div>
    
    <!-- Yesterday -->
    <h6 style="font-size: 0.9rem; color: #FFD700; margin-top: 2rem; margin-bottom: 1rem;">
        <i class="bi bi-calendar-event"></i> Yesterday - Jan 24, 2025
    </h6>
    
    <div class="activity-item promotion">
        <div class="d-flex align-items-start">
            <i class="bi bi-trophy" style="font-size: 1.5rem; color: #ffc107; margin-right: 1rem;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.85rem;">Rank Promoted!</strong>
                <p style="font-size: 0.8rem; color: #6c757d; margin: 0.25rem 0;">Congratulations! You achieved Platinum rank</p>
                <small style="color: #6c757d;">3:45 PM</small>
            </div>
        </div>
    </div>
    
    <div class="activity-item commission">
        <div class="d-flex align-items-start">
            <i class="bi bi-cash-coin" style="font-size: 1.5rem; color: #28a745; margin-right: 1rem;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.85rem;">Commission Earned</strong>
                <p style="font-size: 0.8rem; color: #6c757d; margin: 0.25rem 0;">You earned $85.00 commission from direct sales</p>
                <small style="color: #6c757d;">11:20 AM</small>
            </div>
        </div>
    </div>
    
    <!-- This Week -->
    <h6 style="font-size: 0.9rem; color: #FFD700; margin-top: 2rem; margin-bottom: 1rem;">
        <i class="bi bi-calendar-week"></i> This Week
    </h6>
    
    <div class="activity-item message">
        <div class="d-flex align-items-start">
            <i class="bi bi-chat-dots" style="font-size: 1.5rem; color: #f093fb; margin-right: 1rem;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.85rem;">Message Received</strong>
                <p style="font-size: 0.8rem; color: #6c757d; margin: 0.25rem 0;">New message from Sarah Miller</p>
                <small style="color: #6c757d;">Jan 22, 11:30 AM</small>
            </div>
        </div>
    </div>
    
    <div class="activity-item order">
        <div class="d-flex align-items-start">
            <i class="bi bi-cart-check" style="font-size: 1.5rem; color: #FFD700; margin-right: 1rem;"></i>
            <div style="flex: 1;">
                <strong style="font-size: 0.85rem;">Order Delivered</strong>
                <p style="font-size: 0.8rem; color: #6c757d; margin: 0.25rem 0;">Your order #ORD-001228 has been delivered</p>
                <small style="color: #6c757d;">Jan 21, 4:20 PM</small>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





