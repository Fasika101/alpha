<?php
/**
 * MLM System Products
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Products';
$currentPage = 'products';
include 'includes/header.php';
?>

<style>
    .products-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .product-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
        transition: transform 0.3s ease;
        overflow: hidden;
    }
    .product-card:hover {
        transform: translateY(-5px);
    }
    .product-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    @media (min-width: 1200px) {
        .product-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    @media (max-width: 767px) {
        .product-grid {
            grid-template-columns: 1fr;
        }
    }
    .product-image {
        width: 100%;
        height: 200px;
        object-fit: cover;
        background: linear-gradient(135deg, #FFD700, #B8860B);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 3rem;
    }
    .stock-badge {
        position: absolute;
        top: 0.5rem;
        right: 0.5rem;
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }
</style>

<!-- Products Header -->
<div class="products-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-cart"></i> Products Catalog
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Browse our product collection</p>
        </div>
        <div class="d-flex gap-2">
            <input type="text" class="form-control form-control-sm" placeholder="Search products..." style="font-size: 0.85rem; width: 200px;">
            <button class="btn btn-light btn-sm" style="font-size: 0.85rem;">
                <i class="bi bi-funnel"></i> Filter
            </button>
        </div>
    </div>
</div>

<!-- Categories Filter -->
<div style="background: white; border-radius: 15px; padding: 1rem; box-shadow: 0 5px 15px rgba(0,0,0,0.1); margin-bottom: 1.5rem;">
    <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-primary btn-sm active" style="font-size: 0.85rem;">All</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Packages</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Tools</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Training</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Resources</button>
        <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">Memberships</button>
    </div>
</div>

<!-- Products Grid -->
<div class="product-grid">
    <!-- Product 1 -->
    <div class="product-card" style="position: relative;">
        <div class="product-image">
            <i class="bi bi-box-seam"></i>
        </div>
        <div style="padding: 1rem;">
            <span class="stock-badge bg-success" style="position: static; display: inline-block; margin-bottom: 0.5rem;">In Stock</span>
            <h6 style="font-size: 0.9rem; margin: 0.25rem 0; font-weight: 600;">Enterprise Package</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Premium features for professionals</p>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span style="font-weight: bold; color: #FFD700; font-size: 1.1rem;">$599</span>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    
    <!-- Product 2 -->
    <div class="product-card" style="position: relative;">
        <div class="product-image">
            <i class="bi bi-gift"></i>
        </div>
        <div style="padding: 1rem;">
            <span class="stock-badge bg-success" style="position: static; display: inline-block; margin-bottom: 0.5rem;">In Stock</span>
            <h6 style="font-size: 0.9rem; margin: 0.25rem 0; font-weight: 600;">Premium Package</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Advanced features package</p>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span style="font-weight: bold; color: #FFD700; font-size: 1.1rem;">$299</span>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    
    <!-- Product 3 -->
    <div class="product-card" style="position: relative;">
        <div class="product-image">
            <i class="bi bi-check2-circle"></i>
        </div>
        <div style="padding: 1rem;">
            <span class="stock-badge bg-warning" style="position: static; display: inline-block; margin-bottom: 0.5rem;">Low Stock</span>
            <h6 style="font-size: 0.9rem; margin: 0.25rem 0; font-weight: 600;">Basic Package</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Entry level package</p>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span style="font-weight: bold; color: #FFD700; font-size: 1.1rem;">$99</span>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    
    <!-- Product 4 -->
    <div class="product-card" style="position: relative;">
        <div class="product-image">
            <i class="bi bi-box-seam"></i>
        </div>
        <div style="padding: 1rem;">
            <span class="stock-badge bg-success" style="position: static; display: inline-block; margin-bottom: 0.5rem;">In Stock</span>
            <h6 style="font-size: 0.9rem; margin: 0.25rem 0; font-weight: 600;">Starter Kit</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Complete starter package</p>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span style="font-weight: bold; color: #FFD700; font-size: 1.1rem;">$49</span>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    
    <!-- Product 5 -->
    <div class="product-card" style="position: relative;">
        <div class="product-image">
            <i class="bi bi-tools"></i>
        </div>
        <div style="padding: 1rem;">
            <span class="stock-badge bg-success" style="position: static; display: inline-block; margin-bottom: 0.5rem;">In Stock</span>
            <h6 style="font-size: 0.9rem; margin: 0.25rem 0; font-weight: 600;">Marketing Tools</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Essential marketing resources</p>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span style="font-weight: bold; color: #FFD700; font-size: 1.1rem;">$199</span>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
    
    <!-- Product 6 -->
    <div class="product-card" style="position: relative;">
        <div class="product-image">
            <i class="bi bi-book"></i>
        </div>
        <div style="padding: 1rem;">
            <span class="stock-badge bg-success" style="position: static; display: inline-block; margin-bottom: 0.5rem;">In Stock</span>
            <h6 style="font-size: 0.9rem; margin: 0.25rem 0; font-weight: 600;">Training Materials</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Complete training course</p>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span style="font-weight: bold; color: #FFD700; font-size: 1.1rem;">$149</span>
                <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Pagination -->
<div style="background: white; border-radius: 15px; padding: 1rem; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
    <div class="d-flex justify-content-between align-items-center">
        <div style="font-size: 0.85rem; color: #6c757d;">
            Showing 1-6 of 12 products
        </div>
        <div class="btn-group">
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">Previous</button>
            <button class="btn btn-sm btn-primary" style="font-size: 0.75rem;">1</button>
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">2</button>
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">Next</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





