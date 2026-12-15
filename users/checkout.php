<?php
/**
 * MLM System Checkout
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Checkout';
$currentPage = 'checkout';
include 'includes/header.php';
?>

<style>
    .checkout-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .checkout-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .payment-method {
        border: 2px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        cursor: pointer;
        transition: all 0.3s;
    }
    .payment-method:hover {
        border-color: #FFD700;
        background: #f0f7ff;
    }
    .payment-method.selected {
        border-color: #FFD700;
        background: #f0f7ff;
    }
</style>

<!-- Checkout Header -->
<div class="checkout-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-credit-card"></i> Checkout
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Complete your purchase securely</p>
</div>

<div class="row">
    <!-- Checkout Form -->
    <div class="col-md-8">
        <!-- Shipping Address -->
        <div class="checkout-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-truck"></i> Shipping Address
            </h5>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">First Name</label>
                    <input type="text" class="form-control" placeholder="John" style="font-size: 0.85rem;">
                </div>
                <div class="col-md-6">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Last Name</label>
                    <input type="text" class="form-control" placeholder="Doe" style="font-size: 0.85rem;">
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Address</label>
                <input type="text" class="form-control" placeholder="123 Main Street" style="font-size: 0.85rem;">
            </div>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">City</label>
                    <input type="text" class="form-control" placeholder="New York" style="font-size: 0.85rem;">
                </div>
                <div class="col-md-6">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">State</label>
                    <input type="text" class="form-control" placeholder="NY" style="font-size: 0.85rem;">
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">ZIP Code</label>
                    <input type="text" class="form-control" placeholder="10001" style="font-size: 0.85rem;">
                </div>
                <div class="col-md-6">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Country</label>
                    <select class="form-control" style="font-size: 0.85rem;">
                        <option>United States</option>
                        <option>Canada</option>
                        <option>United Kingdom</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Billing Information -->
        <div class="checkout-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-receipt"></i> Billing Information
            </h5>
            
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="sameAsShipping" checked>
                <label class="form-check-label" style="font-size: 0.85rem;" for="sameAsShipping">
                    Same as shipping address
                </label>
            </div>
            
            <div class="mb-3">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Phone</label>
                <input type="tel" class="form-control" placeholder="+1 (555) 123-4567" style="font-size: 0.85rem;">
            </div>
            
            <div class="mb-3">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Email</label>
                <input type="email" class="form-control" placeholder="john@example.com" style="font-size: 0.85rem;">
            </div>
        </div>
        
        <!-- Payment Method -->
        <div class="checkout-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-wallet2"></i> Payment Method
            </h5>
            
            <div class="payment-method selected">
                <div class="d-flex align-items-center">
                    <i class="bi bi-credit-card" style="font-size: 1.5rem; margin-right: 1rem; color: #FFD700;"></i>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem;">Credit/Debit Card</h6>
                        <small style="color: #6c757d;">Pay with Visa, Mastercard, or Amex</small>
                    </div>
                    <i class="bi bi-check-circle-fill" style="color: #28a745; font-size: 1.2rem;"></i>
                </div>
            </div>
            
            <div class="payment-method">
                <div class="d-flex align-items-center">
                    <i class="bi bi-paypal" style="font-size: 1.5rem; margin-right: 1rem; color: #0070ba;"></i>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem;">PayPal</h6>
                        <small style="color: #6c757d;">Pay with your PayPal account</small>
                    </div>
                </div>
            </div>
            
            <div class="payment-method">
                <div class="d-flex align-items-center">
                    <i class="bi bi-wallet-fill" style="font-size: 1.5rem; margin-right: 1rem; color: #FFD700;"></i>
                    <div style="flex: 1;">
                        <h6 style="margin: 0; font-size: 0.9rem;">MLM Wallet</h6>
                        <small style="color: #6c757d;">Pay with your MLM wallet balance</small>
                    </div>
                </div>
            </div>
            
            <!-- Card Details (shown when Credit Card selected) -->
            <div class="mt-3">
                <div class="mb-3">
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Card Number</label>
                    <input type="text" class="form-control" placeholder="1234 5678 9012 3456" style="font-size: 0.85rem;">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Expiry Date</label>
                        <input type="text" class="form-control" placeholder="MM/YY" style="font-size: 0.85rem;">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">CVV</label>
                        <input type="text" class="form-control" placeholder="123" style="font-size: 0.85rem;">
                    </div>
                </div>
                <div>
                    <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">Cardholder Name</label>
                    <input type="text" class="form-control" placeholder="John Doe" style="font-size: 0.85rem;">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Order Summary -->
    <div class="col-md-4">
        <div class="checkout-card">
            <h5 style="font-size: 1rem; margin-bottom: 1rem;">
                <i class="bi bi-receipt"></i> Order Summary
            </h5>
            
            <div style="max-height: 300px; overflow-y: auto; margin-bottom: 1rem;">
                <div class="d-flex align-items-center mb-2">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #FFD700, #B8860B); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; margin-right: 0.75rem;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div style="flex: 1;">
                        <small style="font-weight: 600;">Enterprise Package</small>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Qty: 1 × $599</p>
                    </div>
                    <span style="font-weight: bold;">$599</span>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #f093fb, #f5576c); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; margin-right: 0.75rem;">
                        <i class="bi bi-gift"></i>
                    </div>
                    <div style="flex: 1;">
                        <small style="font-weight: 600;">Premium Package</small>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0;">Qty: 1 × $299</p>
                    </div>
                    <span style="font-weight: bold;">$299</span>
                </div>
            </div>
            
            <div style="border-top: 1px solid #f0f0f0; padding-top: 1rem; margin-top: 1rem;">
                <div class="d-flex justify-content-between mb-2">
                    <span style="font-size: 0.85rem; color: #6c757d;">Subtotal</span>
                    <span style="font-size: 0.85rem; font-weight: 600;">$996.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span style="font-size: 0.85rem; color: #6c757d;">Shipping</span>
                    <span style="font-size: 0.85rem; font-weight: 600;">Free</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span style="font-size: 0.85rem; color: #6c757d;">Tax</span>
                    <span style="font-size: 0.85rem; font-weight: 600;">$79.68</span>
                </div>
                <div style="border-top: 1px solid #f0f0f0; padding-top: 1rem; margin-top: 1rem;">
                    <div class="d-flex justify-content-between">
                        <span style="font-size: 1rem; font-weight: bold;">Total</span>
                        <span style="font-size: 1.5rem; font-weight: bold; color: #FFD700;">$1,075.68</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Security Badges -->
        <div class="checkout-card">
            <div class="d-flex justify-content-around align-items-center">
                <i class="bi bi-shield-check" style="font-size: 2rem; color: #28a745;"></i>
                <i class="bi bi-lock-fill" style="font-size: 2rem; color: #28a745;"></i>
                <i class="bi bi-encrypted" style="font-size: 2rem; color: #28a745;"></i>
            </div>
            <p style="text-align: center; font-size: 0.75rem; color: #6c757d; margin-top: 0.5rem;">
                Your payment is secure and encrypted
            </p>
        </div>
        
        <!-- Terms & Conditions -->
        <div class="checkout-card">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="terms" required>
                <label class="form-check-label" style="font-size: 0.75rem;" for="terms">
                    I agree to the <a href="#">Terms and Conditions</a> and <a href="#">Privacy Policy</a>
                </label>
            </div>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" id="newsletter">
                <label class="form-check-label" style="font-size: 0.75rem;" for="newsletter">
                    Subscribe to newsletter for updates and offers
                </label>
            </div>
        </div>
        
        <button class="btn btn-primary w-100" style="font-size: 1rem; font-weight: 600;">
            <i class="bi bi-lock-fill"></i> Place Order Securely
        </button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Payment method selection
document.querySelectorAll('.payment-method').forEach(method => {
    method.addEventListener('click', function() {
        document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
        this.classList.add('selected');
    });
});
</script>





