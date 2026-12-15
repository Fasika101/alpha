<?php
/**
 * MLM System Help Center
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Help';
$currentPage = 'help';
include 'includes/header.php';
?>

<style>
    .help-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .help-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .faq-item {
        border-bottom: 1px solid #f0f0f0;
        padding: 1rem 0;
    }
    .faq-question {
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
    }
    .faq-answer {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 0.5rem;
    }
</style>

<!-- Help Header -->
<div class="help-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-question-circle"></i> Help Center
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Find answers to common questions</p>
</div>

<!-- Search Bar -->
<div class="help-card">
    <div class="input-group">
        <input type="text" class="form-control" placeholder="Search for help..." style="font-size: 0.85rem;">
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-search"></i> Search
        </button>
    </div>
</div>

<!-- Popular Topics -->
<div class="help-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-fire"></i> Popular Topics
    </h5>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <i class="bi bi-person-plus" style="font-size: 2rem; color: #FFD700; display: block; margin-bottom: 0.5rem;"></i>
                <strong style="font-size: 0.9rem;">Getting Started</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Learn how to get started with MLM</p>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <i class="bi bi-cash-coin" style="font-size: 2rem; color: #28a745; display: block; margin-bottom: 0.5rem;"></i>
                <strong style="font-size: 0.9rem;">Commissions</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Understand commission structure</p>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <i class="bi bi-award" style="font-size: 2rem; color: #ffc107; display: block; margin-bottom: 0.5rem;"></i>
                <strong style="font-size: 0.9rem;">Ranking System</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Learn about ranks and promotions</p>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <i class="bi bi-wallet2" style="font-size: 2rem; color: #f093fb; display: block; margin-bottom: 0.5rem;"></i>
                <strong style="font-size: 0.9rem;">Payments</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Payment and withdrawal guide</p>
            </div>
        </div>
    </div>
</div>

<!-- FAQ Section -->
<div class="help-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-chat-dots"></i> Frequently Asked Questions
    </h5>
    
    <div class="faq-item">
        <div class="faq-question">
            <i class="bi bi-chevron-right"></i> How do I earn commissions?
        </div>
        <div class="faq-answer">
            You earn commissions by recruiting new members and through your team's sales performance. Each rank has different commission rates.
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question">
            <i class="bi bi-chevron-right"></i> How can I get promoted to a higher rank?
        </div>
        <div class="faq-answer">
            Rank promotions are based on meeting specific criteria including points earned, team volume, and number of recruits.
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question">
            <i class="bi bi-chevron-right"></i> When will I receive my payout?
        </div>
        <div class="faq-answer">
            Payouts are processed within 2-3 business days after your withdrawal request is approved.
        </div>
    </div>
    
    <div class="faq-item">
        <div class="faq-question">
            <i class="bi bi-chevron-right"></i> How do I track my referrals?
        </div>
        <div class="faq-answer">
            Visit the Genealogy page to see your referral network and track your team members.
        </div>
    </div>
</div>

<!-- Contact Support -->
<div class="help-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-headset"></i> Still Need Help?
    </h5>
    
    <div class="row">
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem; text-align: center;">
                <i class="bi bi-chat-dots" style="font-size: 2rem; color: #FFD700; display: block; margin-bottom: 0.5rem;"></i>
                <strong style="font-size: 0.9rem;">Live Chat</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Chat with our support team</p>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">Start Chat</button>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem; text-align: center;">
                <i class="bi bi-envelope" style="font-size: 2rem; color: #FFD700; display: block; margin-bottom: 0.5rem;"></i>
                <strong style="font-size: 0.9rem;">Email Support</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">support@mlmsystem.com</p>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">Send Email</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





