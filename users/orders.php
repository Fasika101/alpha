<?php
/**
 * MLM System Orders Management
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Orders';
$currentPage = 'orders';
include 'includes/header.php';
?>

<style>
    .orders-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .order-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .order-item {
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s;
    }
    .order-item:hover {
        border-color: #FFD700;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
    }
</style>

<!-- Orders Header -->
<div class="orders-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-receipt"></i> My Orders
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Track and manage your orders</p>
</div>

<!-- Orders List -->
<div class="order-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-list-ul"></i> Order History
        </h5>
        <select class="form-control form-control-sm" style="width: auto; font-size: 0.85rem;">
            <option>All Orders</option>
            <option>Pending</option>
            <option>Processing</option>
            <option>Shipped</option>
            <option>Delivered</option>
            <option>Cancelled</option>
        </select>
    </div>
    
    <!-- Order 1 -->
    <div class="order-item">
        <div class="d-flex justify-content-between align-items-start">
            <div style="flex: 1;">
                <div class="d-flex align-items-center mb-2">
                    <strong style="font-size: 0.9rem;">Order #ORD-001234</strong>
                    <span class="badge bg-success ms-2" style="font-size: 0.7rem;">Delivered</span>
                </div>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Placed on Jan 15, 2025</p>
                <div class="d-flex gap-3 mt-2">
                    <small style="color: #6c757d;">
                        <i class="bi bi-box"></i> 2 items
                    </small>
                    <small style="color: #6c757d;">
                        <i class="bi bi-currency-dollar"></i> $698.00
                    </small>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-eye"></i> View
                </button>
                <button class="btn btn-sm btn-outline-success" style="font-size: 0.7rem;">
                    <i class="bi bi-download"></i> Invoice
                </button>
            </div>
        </div>
    </div>
    
    <!-- Order 2 -->
    <div class="order-item">
        <div class="d-flex justify-content-between align-items-start">
            <div style="flex: 1;">
                <div class="d-flex align-items-center mb-2">
                    <strong style="font-size: 0.9rem;">Order #ORD-001233</strong>
                    <span class="badge bg-warning ms-2" style="font-size: 0.7rem;">Processing</span>
                </div>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Placed on Jan 20, 2025</p>
                <div class="d-flex gap-3 mt-2">
                    <small style="color: #6c757d;">
                        <i class="bi bi-box"></i> 1 item
                    </small>
                    <small style="color: #6c757d;">
                        <i class="bi bi-currency-dollar"></i> $299.00
                    </small>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-eye"></i> View
                </button>
                <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-x-circle"></i> Cancel
                </button>
            </div>
        </div>
    </div>
    
    <!-- Order 3 -->
    <div class="order-item">
        <div class="d-flex justify-content-between align-items-start">
            <div style="flex: 1;">
                <div class="d-flex align-items-center mb-2">
                    <strong style="font-size: 0.9rem;">Order #ORD-001232</strong>
                    <span class="badge bg-info ms-2" style="font-size: 0.7rem;">Shipped</span>
                </div>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Placed on Jan 22, 2025</p>
                <div class="d-flex gap-3 mt-2">
                    <small style="color: #6c757d;">
                        <i class="bi bi-box"></i> 3 items
                    </small>
                    <small style="color: #6c757d;">
                        <i class="bi bi-currency-dollar"></i> $1,147.00
                    </small>
                </div>
                <small style="color: #28a745; margin-top: 0.25rem;">
                    <i class="bi bi-truck"></i> Tracking: 1Z999AA10123456784
                </small>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-eye"></i> View
                </button>
                <button class="btn btn-sm btn-outline-success" style="font-size: 0.7rem;">
                    <i class="bi bi-truck"></i> Track
                </button>
            </div>
        </div>
    </div>
    
    <!-- Order 4 -->
    <div class="order-item">
        <div class="d-flex justify-content-between align-items-start">
            <div style="flex: 1;">
                <div class="d-flex align-items-center mb-2">
                    <strong style="font-size: 0.9rem;">Order #ORD-001231</strong>
                    <span class="badge bg-secondary ms-2" style="font-size: 0.7rem;">Cancelled</span>
                </div>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Placed on Jan 10, 2025</p>
                <div class="d-flex gap-3 mt-2">
                    <small style="color: #6c757d;">
                        <i class="bi bi-box"></i> 1 item
                    </small>
                    <small style="color: #6c757d;">
                        <i class="bi bi-currency-dollar"></i> $149.00
                    </small>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-eye"></i> View
                </button>
                <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                    <i class="bi bi-arrow-clockwise"></i> Reorder
                </button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





