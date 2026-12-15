<?php
/**
 * MLM System Settings Page
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Settings';
$currentPage = 'settings';
include 'includes/header.php';
?>

<style>
    .settings-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .settings-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .tab-container {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        overflow-x: auto;
        border-bottom: 2px solid #f0f0f0;
        padding-bottom: 0.5rem;
    }
    .tab-button {
        padding: 0.75rem 1.5rem;
        border: none;
        background: transparent;
        cursor: pointer;
        font-size: 0.85rem;
        color: #6c757d;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
        white-space: nowrap;
    }
    .tab-button.active {
        color: #FFD700;
        border-bottom-color: #FFD700;
        font-weight: 600;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    .form-section {
        margin-bottom: 1.5rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #f0f0f0;
    }
    .form-section:last-child {
        border-bottom: none;
    }
    .form-group {
        margin-bottom: 1rem;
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
    @media (max-width: 767px) {
        .tab-container {
            flex-wrap: wrap;
        }
        .tab-button {
            font-size: 0.75rem;
            padding: 0.5rem 1rem;
        }
    }
</style>

<!-- Settings Header -->
<div class="settings-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-gear"></i> Settings
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Configure your system preferences</p>
</div>

<!-- Tab Navigation -->
<div class="tab-container">
    <button class="tab-button active" onclick="switchTab('general')">
        <i class="bi bi-sliders"></i> General
    </button>
    <button class="tab-button" onclick="switchTab('mlm')">
        <i class="bi bi-diagram-3"></i> MLM
    </button>
    <button class="tab-button" onclick="switchTab('users')">
        <i class="bi bi-people"></i> Users
    </button>
    <button class="tab-button" onclick="switchTab('business')">
        <i class="bi bi-building"></i> Business
    </button>
    <button class="tab-button" onclick="switchTab('integrations')">
        <i class="bi bi-plug"></i> Integrations
    </button>
    <button class="tab-button" onclick="switchTab('addons')">
        <i class="bi bi-puzzle"></i> Add-ons
    </button>
    <button class="tab-button" onclick="switchTab('reports')">
        <i class="bi bi-file-text"></i> Reports
    </button>
    <button class="tab-button" onclick="switchTab('security')">
        <i class="bi bi-shield-lock"></i> Security
    </button>
    <button class="tab-button" onclick="switchTab('notifications')">
        <i class="bi bi-bell"></i> Notifications
    </button>
    <button class="tab-button" onclick="switchTab('crypto')">
        <i class="bi bi-currency-bitcoin"></i> Crypto
    </button>
</div>

<!-- General Settings Tab -->
<div id="general" class="tab-content active">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-sliders"></i> General Settings</h5>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">Site Name</label>
                <input type="text" class="form-control" value="MLM System" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Site URL</label>
                <input type="url" class="form-control" value="https://mlmsystem.com" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Timezone</label>
                <select class="form-control" style="font-size: 0.85rem;">
                    <option>UTC</option>
                    <option>America/New_York</option>
                    <option>Europe/London</option>
                    <option>Asia/Dubai</option>
                </select>
            </div>
        </div>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Maintenance Mode</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Disable site for maintenance</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Enable Registration</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Allow new user registrations</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <label class="form-label">Email Verification</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Require email verification</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- MLM Settings Tab -->
<div id="mlm" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-diagram-3"></i> MLM Configuration</h5>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">Default Commission Rate (%)</label>
                <input type="number" class="form-control" value="10" step="0.5" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Points Conversion Rate</label>
                <input type="number" class="form-control" value="100" placeholder="Points per $1" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Minimum Payout Amount</label>
                <input type="number" class="form-control" value="50" step="0.01" style="font-size: 0.85rem;">
            </div>
        </div>
        
        <div class="form-section">
            <label class="form-label">Commission Types</label>
            <div class="d-flex gap-3 flex-wrap">
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Direct
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Binary
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" style="margin-right: 0.5rem;"> Unilevel
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Leadership
                </label>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- User Management Tab -->
<div id="users" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-people"></i> User Management</h5>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Auto-approve New Users</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Automatically approve registrations</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Require Sponsor ID</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">New users must have a sponsor</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <label class="form-label">Signup Bonus</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Award bonus points on signup</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
        </div>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">Signup Bonus Amount</label>
                <input type="number" class="form-control" value="100" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Default User Role</label>
                <select class="form-control" style="font-size: 0.85rem;">
                    <option>Member</option>
                    <option>Sponsor</option>
                    <option>Admin</option>
                </select>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- Business Info Tab -->
<div id="business" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-building"></i> Business Information</h5>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">Company Name</label>
                <input type="text" class="form-control" value="MLM System Inc" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Contact Email</label>
                <input type="email" class="form-control" value="contact@mlmsystem.com" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="tel" class="form-control" value="+1-555-0100" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Address</label>
                <textarea class="form-control" rows="3" style="font-size: 0.85rem;">123 Business St, City, State 12345</textarea>
            </div>
        </div>
        
        <div class="form-section">
            <label class="form-label">Company Logo</label>
            <div style="border: 2px dashed #ddd; padding: 2rem; text-align: center; border-radius: 10px; margin-bottom: 1rem;">
                <i class="bi bi-image" style="font-size: 3rem; color: #6c757d;"></i>
                <p style="color: #6c757d; font-size: 0.85rem; margin-top: 0.5rem;">Click to upload or drag and drop</p>
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.8rem;">Choose File</button>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- Integrations Tab -->
<div id="integrations" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-plug"></i> Payment Gateways</h5>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong style="font-size: 0.9rem;">PayPal</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Enable PayPal payments</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="form-group">
                <label class="form-label">PayPal API Key</label>
                <input type="text" class="form-control" placeholder="Enter API key" style="font-size: 0.85rem;">
            </div>
        </div>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong style="font-size: 0.9rem;">Stripe</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Enable Stripe payments</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Stripe API Key</label>
                <input type="text" class="form-control" placeholder="sk_live_..." style="font-size: 0.85rem;">
            </div>
        </div>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong style="font-size: 0.9rem;">Bank Transfer</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Manual bank transfers</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- Add-ons Tab -->
<div id="addons" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-puzzle"></i> Installed Add-ons</h5>
        
        <div style="border-bottom: 1px solid #f0f0f0; padding: 1rem 0;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <strong style="font-size: 0.9rem;">Advanced Analytics</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">v1.2.0 - Active</p>
                </div>
                <button class="btn btn-sm btn-outline-danger" style="font-size: 0.75rem;">
                    <i class="bi bi-x-circle"></i> Remove
                </button>
            </div>
        </div>
        
        <div style="border-bottom: 1px solid #f0f0f0; padding: 1rem 0;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <strong style="font-size: 0.9rem;">SMS Notifications</strong>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">v2.1.0 - Active</p>
                </div>
                <button class="btn btn-sm btn-outline-danger" style="font-size: 0.75rem;">
                    <i class="bi bi-x-circle"></i> Remove
                </button>
            </div>
        </div>
        
        <div class="text-center mt-3">
            <button class="btn btn-outline-primary" style="font-size: 0.85rem;">
                <i class="bi bi-plus-circle"></i> Browse Marketplace
            </button>
        </div>
    </div>
</div>

<!-- Reports Tab -->
<div id="reports" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-file-text"></i> Report Templates</h5>
        
        <div class="form-section">
            <label class="form-label">Default Report Format</label>
            <select class="form-control" style="font-size: 0.85rem;">
                <option>PDF</option>
                <option>Excel (XLSX)</option>
                <option>CSV</option>
            </select>
        </div>
        
        <div class="form-section">
            <label class="form-label">Report Categories</label>
            <div style="display: grid; gap: 0.5rem;">
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Financial Reports
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> User Reports
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Commission Reports
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" style="margin-right: 0.5rem;"> Sales Reports
                </label>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- Security Tab -->
<div id="security" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-shield-lock"></i> Security Settings</h5>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Two-Factor Authentication</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Require 2FA for all users</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Password Expiration</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Enforce password changes</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <label class="form-label">IP Whitelisting</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Restrict access by IP</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
        </div>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">Session Timeout (minutes)</label>
                <input type="number" class="form-control" value="30" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Max Login Attempts</label>
                <input type="number" class="form-control" value="5" style="font-size: 0.85rem;">
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- Notifications Tab -->
<div id="notifications" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-bell"></i> Notification Settings</h5>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">SMTP Server</label>
                <input type="text" class="form-control" value="smtp.gmail.com" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">SMTP Port</label>
                <input type="number" class="form-control" value="587" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">From Email</label>
                <input type="email" class="form-control" value="noreply@mlmsystem.com" style="font-size: 0.85rem;">
            </div>
        </div>
        
        <div class="form-section">
            <label class="form-label">Email Notifications</label>
            <div style="display: grid; gap: 0.5rem;">
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Commission earned
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Payout processed
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Rank advancement
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" style="margin-right: 0.5rem;"> Weekly summary
                </label>
            </div>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<!-- Crypto Wallet Tab -->
<div id="crypto" class="tab-content">
    <div class="settings-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;"><i class="bi bi-currency-bitcoin"></i> Crypto Wallet Integration</h5>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Enable Crypto Payments</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Allow users to deposit with cryptocurrency</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Allow Crypto Withdrawals</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Users can withdraw to crypto wallets</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
        </div>
        
        <div class="form-section">
            <h6 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 1rem;">Supported Cryptocurrencies</h6>
            <div style="display: grid; gap: 0.5rem;">
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Bitcoin (BTC)
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> Ethereum (ETH)
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" checked style="margin-right: 0.5rem;"> USDT (Tether)
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" style="margin-right: 0.5rem;"> USDC (USD Coin)
                </label>
                <label style="font-size: 0.85rem;">
                    <input type="checkbox" style="margin-right: 0.5rem;"> BNB (Binance Coin)
                </label>
            </div>
        </div>
        
        <div class="form-section">
            <label class="form-label">Blockchain Network</label>
            <select class="form-control" style="font-size: 0.85rem;">
                <option>Ethereum (ERC-20)</option>
                <option>Binance Smart Chain (BEP-20)</option>
                <option>Polygon (MATIC)</option>
                <option>Tron (TRC-20)</option>
            </select>
        </div>
        
        <div class="form-section">
            <h6 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 1rem;">Crypto Wallet Addresses</h6>
            <div class="form-group">
                <label class="form-label">BTC Deposit Address</label>
                <input type="text" class="form-control" placeholder="bc1..." style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">ETH Deposit Address</label>
                <input type="text" class="form-control" placeholder="0x..." style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">USDT Deposit Address</label>
                <input type="text" class="form-control" placeholder="0x... or T... for Tron" style="font-size: 0.85rem;">
            </div>
        </div>
        
        <div class="form-section">
            <div class="form-group">
                <label class="form-label">Minimum Crypto Deposit (USD)</label>
                <input type="number" class="form-control" value="10" step="0.01" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Minimum Crypto Withdrawal (USD)</label>
                <input type="number" class="form-control" value="50" step="0.01" style="font-size: 0.85rem;">
            </div>
            <div class="form-group">
                <label class="form-label">Conversion Rate Provider</label>
                <select class="form-control" style="font-size: 0.85rem;">
                    <option>CoinGecko API</option>
                    <option>CoinMarketCap API</option>
                    <option>Binance API</option>
                    <option>Manual</option>
                </select>
            </div>
        </div>
        
        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <label class="form-label">Auto-Confirm Deposits</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Automatically confirm blockchain transactions</p>
                </div>
                <div class="toggle-switch" onclick="toggleSwitch(this)"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <label class="form-label">Require Confirmation Blocks</label>
                    <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Wait for multiple confirmations</p>
                </div>
                <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
            </div>
        </div>
        
        <div class="form-section">
            <label class="form-label">API Key (Optional)</label>
            <input type="text" class="form-control" placeholder="Your crypto API key" style="font-size: 0.85rem;">
            <small style="font-size: 0.7rem; color: #6c757d;">For automatic transaction monitoring</small>
        </div>
        
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-check-circle"></i> Save Changes
        </button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Add active class to clicked button
    event.target.classList.add('active');
}

function toggleSwitch(element) {
    element.classList.toggle('active');
}
</script>





