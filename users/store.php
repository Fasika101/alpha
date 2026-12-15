<?php
/**
 * MLM System Store
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Store';
$currentPage = 'store';
include 'includes/header.php';
?>

<style>
    .store-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .store-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
</style>

<!-- Store Header -->
<div class="store-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-shop"></i> E-Commerce Store
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Browse and purchase products</p>
</div>

<div class="store-card">
    <div style="text-align: center; padding: 3rem;">
        <i class="bi bi-shop" style="font-size: 4rem; color: #FFD700;"></i>
        <h5 style="margin-top: 1rem;">E-Commerce Store</h5>
        <p style="color: #6c757d; font-size: 0.85rem;">This page is ready for store functionality</p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





