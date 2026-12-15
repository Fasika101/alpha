<?php
/**
 * MLM System Terms and Conditions
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Terms & Conditions';
$currentPage = 'terms';
include 'includes/header.php';
?>

<style>
    .terms-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .terms-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
</style>

<!-- Terms Header -->
<div class="terms-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-file-text"></i> Terms and Conditions
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Last updated: January 25, 2025</p>
</div>

<!-- Terms Content -->
<div class="terms-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">Agreement to Terms</h5>
    
    <p style="font-size: 0.85rem; color: #6c757d;">
        By accessing and using MLM System, you agree to comply with and be bound by the following terms and conditions. 
        Please read these terms carefully before using our services.
    </p>
</div>

<div class="terms-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">1. User Responsibilities</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        You are responsible for maintaining the confidentiality of your account credentials and for all activities 
        that occur under your account. You must notify us immediately of any unauthorized use.
    </p>
</div>

<div class="terms-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">2. Commission and Payments</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        Commissions are calculated according to our MLM structure and are subject to verification. Payments are processed 
        within 2-3 business days after approval. All transactions are final unless otherwise stated.
    </p>
</div>

<div class="terms-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">3. Prohibited Activities</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        You may not engage in fraudulent activities, spam, or any behavior that violates our community guidelines. 
        Violation may result in account suspension or termination.
    </p>
</div>

<div class="terms-card">
    <h6 style="font-size: 0.95rem; margin-bottom: 0.75rem; color: #FFD700;">4. Termination</h6>
    <p style="font-size: 0.85rem; color: #6c757d;">
        We reserve the right to terminate or suspend your account at any time for violation of these terms. 
        Upon termination, you will lose access to all services and data associated with your account.
    </p>
</div>

<?php include 'includes/footer.php'; ?>





