<?php
/**
 * MLM System Shopping Cart
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Shopping Cart';
$currentPage = 'cart';
include 'includes/header.php';
?>

<style>
    .cart-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .cart-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
    }
    .cart-item {
        border-bottom: 1px solid #f0f0f0;
        padding: 1rem 0;
    }
    .cart-item:last-child {
        border-bottom: none;
    }
    .quantity-control {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .quantity-btn {
        width: 30px;
        height: 30px;
        border: 1px solid #ddd;
        background: white;
        border-radius: 5px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
</style>

<!-- Cart Header -->
<div class="cart-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-cart"></i> Shopping Cart
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Review your items and proceed to checkout</p>
</div>

<div class="row">
    <!-- Cart Items -->
    <div class="col-md-8">
        <div class="cart-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-list-ul"></i> Cart Items (3)
            </h5>
            
            <!-- Cart Item 1 -->
            <div class="cart-item">
                <div class="d-flex align-items-center">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #FFD700, #B8860B); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem; margin-right: 1rem;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem; font-weight: 600;">Enterprise Package</h6>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Premium features for professionals</p>
                        <div style="font-weight: bold; color: #FFD700;">$599.00</div>
                    </div>
                    <div style="margin: 0 1rem;">
                        <div class="quantity-control">
                            <button class="quantity-btn">-</button>
                            <input type="text" value="1" style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 5px; padding: 0.25rem;" readonly>
                            <button class="quantity-btn">+</button>
                        </div>
                    </div>
                    <div style="margin: 0 1rem;">
                        <span style="font-weight: bold; font-size: 1rem;">$599.00</span>
                    </div>
                    <button class="btn btn-sm btn-outline-danger" style="font-size: 0.75rem;">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            
            <!-- Cart Item 2 -->
            <div class="cart-item">
                <div class="d-flex align-items-center">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #f093fb, #f5576c); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem; margin-right: 1rem;">
                        <i class="bi bi-gift"></i>
                    </div>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem; font-weight: 600;">Premium Package</h6>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Advanced features package</p>
                        <div style="font-weight: bold; color: #FFD700;">$299.00</div>
                    </div>
                    <div style="margin: 0 1rem;">
                        <div class="quantity-control">
                            <button class="quantity-btn">-</button>
                            <input type="text" value="1" style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 5px; padding: 0.25rem;" readonly>
                            <button class="quantity-btn">+</button>
                        </div>
                    </div>
                    <div style="margin: 0 1rem;">
                        <span style="font-weight: bold; font-size: 1rem;">$299.00</span>
                    </div>
                    <button class="btn btn-sm btn-outline-danger" style="font-size: 0.75rem;">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            
            <!-- Cart Item 3 -->
            <div class="cart-item">
                <div class="d-flex align-items-center">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #43e97b, #38f9d7); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem; margin-right: 1rem;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem; font-weight: 600;">Starter Kit</h6>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Complete starter package</p>
                        <div style="font-weight: bold; color: #FFD700;">$49.00</div>
                    </div>
                    <div style="margin: 0 1rem;">
                        <div class="quantity-control">
                            <button class="quantity-btn">-</button>
                            <input type="text" value="2" style="width: 50px; text-align: center; border: 1px solid #ddd; border-radius: 5px; padding: 0.25rem;" readonly>
                            <button class="quantity-btn">+</button>
                        </div>
                    </div>
                    <div style="margin: 0 1rem;">
                        <span style="font-weight: bold; font-size: 1rem;">$98.00</span>
                    </div>
                    <button class="btn btn-sm btn-outline-danger" style="font-size: 0.75rem;">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            
            <div class="mt-3">
                <button class="btn btn-outline-primary btn-sm" style="font-size: 0.85rem;">
                    <i class="bi bi-arrow-left"></i> Continue Shopping
                </button>
            </div>
        </div>
    </div>
    
    <!-- Order Summary -->
    <div class="col-md-4">
        <div class="cart-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-receipt"></i> Order Summary
            </h5>
            
            <div class="d-flex justify-content-between" style="margin-bottom: 0.75rem;">
                <span style="font-size: 0.85rem; color: #6c757d;">Subtotal</span>
                <span style="font-size: 0.85rem; font-weight: 600;">$996.00</span>
            </div>
            <div class="d-flex justify-content-between" style="margin-bottom: 0.75rem;">
                <span style="font-size: 0.85rem; color: #6c757d;">Shipping</span>
                <span style="font-size: 0.85rem; font-weight: 600;">Free</span>
            </div>
            <div class="d-flex justify-content-between" style="margin-bottom: 0.75rem;">
                <span style="font-size: 0.85rem; color: #6c757d;">Tax</span>
                <span style="font-size: 0.85rem; font-weight: 600;">$79.68</span>
            </div>
            <div style="border-top: 1px solid #f0f0f0; padding-top: 1rem; margin-top: 1rem;">
                <div class="d-flex justify-content-between">
                    <span style="font-size: 1rem; font-weight: bold;">Total</span>
                    <span style="font-size: 1.5rem; font-weight: bold; color: #FFD700;">$1,075.68</span>
                </div>
            </div>
            
            <button class="btn btn-primary w-100 mt-3" style="font-size: 0.9rem;">
                <i class="bi bi-cart-check"></i> Proceed to Checkout
            </button>
            
            <div class="mt-3">
                <a href="#" style="font-size: 0.85rem; color: #FFD700; text-decoration: none;">
                    <i class="bi bi-shield-check"></i> Secure Checkout
                </a>
            </div>
        </div>
        
        <!-- Discount Code -->
        <div class="cart-card">
            <h6 style="font-size: 0.9rem; margin-bottom: 0.75rem;">Discount Code</h6>
            <div class="input-group">
                <input type="text" class="form-control" placeholder="Enter code" style="font-size: 0.85rem;">
                <button class="btn btn-primary" style="font-size: 0.85rem;">Apply</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





