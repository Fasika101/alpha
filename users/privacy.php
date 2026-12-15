<?php
/**
 * MLM System Privacy Policy
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Privacy Policy';
$currentPage = 'privacy';
include 'includes/header.php';
?>

<style>
    .privacy-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .policy-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
</style>

<!-- Privacy Header -->
<div class="privacy-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-shield-lock"></i> Privacy Policy
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Last updated: January 25, 2025</p>
</div>

<!-- Privacy Content -->
<div class="policy-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">Your Privacy Matters</h5>
    
    <p style="font-size: 0.85rem; color: #6c757d;">
        At MLM System, we are committed to protecting your privacy and ensuring the security of your personal information. 
        This Privacy Policy explains how we collect, use, and safeguard your data.
    </p>
</div>

<div class="policy-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">1. Information We Collect</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        We collect information that you provide directly to us, including your name, email address, phone number, 
        payment information, and any other data you submit when using our services.
    </p>
</div>

<div class="policy-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">2. How We Use Your Information</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        We use your information to provide and improve our services, process transactions, send notifications, 
        and maintain your account. We do not sell your personal information to third parties.
    </p>
</div>

<div class="policy-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">3. Data Security</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        We implement industry-standard security measures to protect your data, including encryption, secure servers, 
        and regular security audits.
    </p>
</div>

<div class="policy-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">4. Your Rights</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        You have the right to access, update, or delete your personal information at any time. 
        Contact us at support@mlmsystem.com to exercise these rights.
    </p>
</div>

<?php include 'includes/footer.php'; ?>





