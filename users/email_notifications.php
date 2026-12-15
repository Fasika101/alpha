<?php
/**
 * MLM System Email Notifications
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Email Notifications';
$currentPage = 'email_notifications';
include 'includes/header.php';
?>

<style>
    .email-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .email-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .notification-item {
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s;
    }
    .notification-item:hover {
        border-color: #FFD700;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
    }
    .toggle-switch {
        position: relative;
        width: 50px;
        height: 25px;
        background: #ccc;
        border-radius: 25px;
        cursor: pointer;
        transition: background 0.3s;
    }
    .toggle-switch.active {
        background: #FFD700;
    }
    .toggle-switch::after {
        content: '';
        position: absolute;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: white;
        top: 2.5px;
        left: 3px;
        transition: left 0.3s;
    }
    .toggle-switch.active::after {
        left: 27px;
    }
</style>

<!-- Email Header -->
<div class="email-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-envelope"></i> Email Notifications
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Manage your email notification preferences</p>
</div>

<!-- Email Preferences -->
<div class="email-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-bell"></i> Notification Preferences
    </h5>
    
    <!-- Commission Notifications -->
    <div class="notification-item">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Commission Notifications</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Get notified when you earn commissions</p>
            </div>
            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <!-- Promotion Notifications -->
    <div class="notification-item">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Promotion Notifications</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Notify me when I get promoted</p>
            </div>
            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <!-- Order Notifications -->
    <div class="notification-item">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Order Notifications</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Updates about your orders</p>
            </div>
            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <!-- Message Notifications -->
    <div class="notification-item">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Message Notifications</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Email when you receive messages</p>
            </div>
            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <!-- System Notifications -->
    <div class="notification-item">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">System Notifications</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Important system updates and alerts</p>
            </div>
            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
</div>

<!-- Email Templates -->
<div class="email-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-envelope-paper"></i> Email Templates
    </h5>
    
    <div style="overflow-x: auto;">
        <table class="table table-sm" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th style="font-size: 0.8rem;">Template</th>
                    <th style="font-size: 0.8rem;">Subject</th>
                    <th style="font-size: 0.8rem;">Status</th>
                    <th style="font-size: 0.8rem;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Welcome Email</td>
                    <td>Welcome to MLM System</td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>Commission Notification</td>
                    <td>Your commission has been processed</td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>Rank Promotion</td>
                    <td>Congratulations on your promotion!</td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Notification Frequency -->
<div class="email-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-clock"></i> Notification Frequency
    </h5>
    
    <div class="mb-3">
        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Email Frequency</label>
        <select class="form-control" style="font-size: 0.85rem;">
            <option>Real-time</option>
            <option>Daily Digest</option>
            <option>Weekly Digest</option>
            <option>Monthly Summary</option>
        </select>
    </div>
    
    <div class="mb-3">
        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Quiet Hours</label>
        <div class="row">
            <div class="col-md-6">
                <select class="form-control" style="font-size: 0.85rem;">
                    <option>9:00 PM</option>
                    <option>10:00 PM</option>
                    <option>11:00 PM</option>
                    <option>12:00 AM</option>
                </select>
            </div>
            <div class="col-md-6">
                <select class="form-control" style="font-size: 0.85rem;">
                    <option>7:00 AM</option>
                    <option>8:00 AM</option>
                    <option>9:00 AM</option>
                    <option>10:00 AM</option>
                </select>
            </div>
        </div>
    </div>
    
    <button class="btn btn-primary" style="font-size: 0.85rem;">
        <i class="bi bi-check-circle"></i> Save Preferences
    </button>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function toggleSwitch(element) {
    element.classList.toggle('active');
}
</script>





