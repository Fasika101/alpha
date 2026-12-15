<?php
/**
 * MLM System System Settings
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'System Settings';
$currentPage = 'system_settings';
include 'includes/header.php';
?>

<style>
    .system-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .system-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .form-section {
        margin-bottom: 1.5rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #f0f0f0;
    }
    .form-section:last-child {
        border-bottom: none;
    }
    .form-label {
        font-size: 0.85rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        display: block;
    }
    .form-control {
        width: 100%;
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 0.85rem;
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

<!-- System Header -->
<div class="system-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-server"></i> System Settings
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Configure system-wide settings and preferences</p>
</div>

<!-- Site Configuration -->
<div class="system-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-gear"></i> Site Configuration
    </h5>
    
    <div class="form-group">
        <label class="form-label">Application Environment</label>
        <select class="form-control">
            <option>Production</option>
            <option>Development</option>
            <option>Staging</option>
        </select>
    </div>
    
    <div class="form-group">
        <label class="form-label">Debug Mode</label>
        <div class="d-flex justify-content-between align-items-center">
            <p style="font-size: 0.8rem; color: #6c757d; margin: 0;">Display errors and debug information</p>
            <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Cache Enabled</label>
        <div class="d-flex justify-content-between align-items-center">
            <p style="font-size: 0.8rem; color: #6c757d; margin: 0;">Improve performance with caching</p>
            <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Cache Duration (seconds)</label>
        <input type="number" class="form-control" value="3600">
    </div>
    
    <button class="btn btn-primary" style="font-size: 0.85rem;">
        <i class="bi bi-check-circle"></i> Save Configuration
    </button>
</div>

<!-- Email Templates -->
<div class="system-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-envelope"></i> Email Templates
    </h5>
    
    <div style="display: grid; gap: 0.75rem;">
        <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong style="font-size: 0.9rem;">Welcome Email</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Sent to new users</p>
                </div>
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-pencil"></i> Edit
                </button>
            </div>
        </div>
        
        <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong style="font-size: 0.9rem;">Commission Notification</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Commission earned notification</p>
                </div>
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-pencil"></i> Edit
                </button>
            </div>
        </div>
        
        <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong style="font-size: 0.9rem;">Payout Confirmation</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Payment processed notification</p>
                </div>
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-pencil"></i> Edit
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Maintenance Mode -->
<div class="system-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-tools"></i> Maintenance Mode
    </h5>
    
    <div class="form-group">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <label class="form-label">Enable Maintenance Mode</label>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Temporarily disable site access</p>
            </div>
            <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Maintenance Message</label>
        <textarea class="form-control" rows="3" placeholder="Enter maintenance message..." style="font-size: 0.85rem;">We are currently performing scheduled maintenance. Please check back later.</textarea>
    </div>
    
    <button class="btn btn-warning" style="font-size: 0.85rem;">
        <i class="bi bi-exclamation-triangle"></i> Enable Maintenance
    </button>
</div>

<!-- Logs Viewer -->
<div class="system-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-file-text"></i> System Logs
    </h5>
    
    <div style="background: #1e1e1e; border-radius: 10px; padding: 1rem; font-family: monospace; font-size: 0.75rem; color: #00ff00; max-height: 300px; overflow-y: auto;">
        <div>[2025-01-25 10:15:32] INFO: User login successful: admin</div>
        <div>[2025-01-25 10:16:45] INFO: Commission processed: $500.00</div>
        <div>[2025-01-25 10:17:12] INFO: New user registration: lisa_davis</div>
        <div>[2025-01-25 10:18:05] WARNING: Failed login attempt: unknown@email.com</div>
        <div>[2025-01-25 10:19:33] INFO: Database backup completed successfully</div>
        <div>[2025-01-25 10:20:01] INFO: Cache cleared manually</div>
    </div>
    
    <button class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.75rem;">
        <i class="bi bi-download"></i> Download Logs
    </button>
    <button class="btn btn-sm btn-outline-danger mt-2" style="font-size: 0.75rem;">
        <i class="bi bi-trash"></i> Clear Logs
    </button>
</div>

<!-- Backup and Restore -->
<div class="system-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-archive"></i> Backup and Restore
    </h5>
    
    <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem; margin-bottom: 1rem;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <strong style="font-size: 0.9rem;">Latest Backup</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Jan 25, 2025 10:00 AM</p>
            </div>
            <button class="btn btn-sm btn-success" style="font-size: 0.75rem;">
                <i class="bi bi-download"></i> Download
            </button>
        </div>
        <div style="font-size: 0.8rem; color: #28a745;">
            <i class="bi bi-check-circle"></i> Backup completed successfully
        </div>
    </div>
    
    <div class="d-flex gap-2">
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-download"></i> Create Backup
        </button>
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-upload"></i> Restore Backup
        </button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function toggleSwitch(element) {
    element.classList.toggle('active');
}
</script>





