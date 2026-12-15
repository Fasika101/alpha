<?php
/**
 * MLM System Add-ons Manager
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Add-ons';
$currentPage = 'addons';
include 'includes/header.php';
?>

<style>
    .addons-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .addons-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .addon-item {
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s;
    }
    .addon-item:hover {
        border-color: #FFD700;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
    }
    .addon-item.active {
        background: #f0f7ff;
        border-color: #FFD700;
    }
</style>

<!-- Add-ons Header -->
<div class="addons-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-puzzle"></i> Add-ons Manager
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Manage plugins and extensions</p>
</div>

<!-- Tab Buttons -->
<div class="addons-card">
    <div class="btn-group w-100" role="group" style="margin-bottom: 1rem;">
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Installed (2)
        </button>
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-download"></i> Marketplace
        </button>
        <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
            <i class="bi bi-upload"></i> Upload
        </button>
    </div>
</div>

<!-- Installed Add-ons -->
<div class="addons-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-box"></i> Installed Add-ons
    </h5>
    
    <div class="addon-item active">
        <div class="d-flex justify-content-between align-items-center">
            <div style="flex: 1;">
                <div class="d-flex align-items-center mb-2">
                    <div style="width: 50px; height: 50px; border-radius: 10px; background: linear-gradient(135deg, #FFD700, #B8860B); display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                        <i class="bi bi-graph-up-arrow" style="color: white; font-size: 1.5rem;"></i>
                    </div>
                    <div>
                        <strong style="font-size: 0.9rem;">Advanced Analytics</strong>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Advanced reporting and analytics tools</p>
                        <div style="font-size: 0.7rem; color: #6c757d;">
                            <i class="bi bi-star-fill" style="color: #ffc107;"></i> Version 1.2.0
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-success" style="font-size: 0.7rem;">Active</span>
                <div class="d-flex gap-2 mt-2">
                    <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                        <i class="bi bi-pencil"></i> Settings
                    </button>
                    <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                        <i class="bi bi-x-circle"></i> Disable
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="addon-item active">
        <div class="d-flex justify-content-between align-items-center">
            <div style="flex: 1;">
                <div class="d-flex align-items-center mb-2">
                    <div style="width: 50px; height: 50px; border-radius: 10px; background: linear-gradient(135deg, #f093fb, #f5576c); display: flex; align-items: center; justify-content: center; margin-right: 1rem;">
                        <i class="bi bi-chat-dots" style="color: white; font-size: 1.5rem;"></i>
                    </div>
                    <div>
                        <strong style="font-size: 0.9rem;">SMS Notifications</strong>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Send SMS alerts and notifications</p>
                        <div style="font-size: 0.7rem; color: #6c757d;">
                            <i class="bi bi-star-fill" style="color: #ffc107;"></i> Version 2.1.0
                        </div>
                    </div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-success" style="font-size: 0.7rem;">Active</span>
                <div class="d-flex gap-2 mt-2">
                    <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                        <i class="bi bi-pencil"></i> Settings
                    </button>
                    <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                        <i class="bi bi-x-circle"></i> Disable
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Available Add-ons -->
<div class="addons-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-shop"></i> Recommended Add-ons
    </h5>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div style="width: 50px; height: 50px; border-radius: 10px; background: linear-gradient(135deg, #43e97b, #38f9d7); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                    <i class="bi bi-currency-bitcoin" style="color: white; font-size: 1.5rem;"></i>
                </div>
                <h6 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">Crypto Wallet Integration</h6>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0 0 0.5rem 0;">Accept Bitcoin, Ethereum and other cryptocurrencies</p>
                <button class="btn btn-sm btn-primary w-100" style="font-size: 0.75rem;">
                    <i class="bi bi-download"></i> Install
                </button>
            </div>
        </div>
        
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div style="width: 50px; height: 50px; border-radius: 10px; background: linear-gradient(135deg, #4facfe, #00f2fe); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                    <i class="bi bi-calendar-check" style="color: white; font-size: 1.5rem;"></i>
                </div>
                <h6 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">Event Manager</h6>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0 0 0.5rem 0;">Schedule and manage events, webinars</p>
                <button class="btn btn-sm btn-primary w-100" style="font-size: 0.75rem;">
                    <i class="bi bi-download"></i> Install
                </button>
            </div>
        </div>
        
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div style="width: 50px; height: 50px; border-radius: 10px; background: linear-gradient(135deg, #f093fb, #f5576c); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                    <i class="bi bi-translate" style="color: white; font-size: 1.5rem;"></i>
                </div>
                <h6 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">Multi-Language</h6>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0 0 0.5rem 0;">Support for multiple languages</p>
                <button class="btn btn-sm btn-primary w-100" style="font-size: 0.75rem;">
                    <i class="bi bi-download"></i> Install
                </button>
            </div>
        </div>
        
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div style="width: 50px; height: 50px; border-radius: 10px; background: linear-gradient(135deg, #ffc107, #ff6b6b); display: flex; align-items: center; justify-content: center; margin-bottom: 0.75rem;">
                    <i class="bi bi-shield-check" style="color: white; font-size: 1.5rem;"></i>
                </div>
                <h6 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;">Two-Factor Authentication</h6>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0 0 0.5rem 0;">Enhanced security with 2FA support</p>
                <button class="btn btn-sm btn-primary w-100" style="font-size: 0.75rem;">
                    <i class="bi bi-download"></i> Install
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Update Information -->
<div class="addons-card">
    <div style="background: #fffbf0; border-left: 4px solid #ffc107; padding: 1rem; border-radius: 10px;">
        <div class="d-flex align-items-center">
            <i class="bi bi-info-circle" style="font-size: 1.5rem; color: #ffc107; margin-right: 1rem;"></i>
            <div>
                <strong style="font-size: 0.9rem;">Add-on Updates Available</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">You have 2 add-ons with available updates</p>
            </div>
            <button class="btn btn-sm btn-warning ms-auto" style="font-size: 0.75rem;">
                <i class="bi bi-arrow-clockwise"></i> Update All
            </button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





