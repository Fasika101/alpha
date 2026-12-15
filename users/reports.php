<?php
/**
 * MLM System Reports Center
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Reports';
$currentPage = 'reports';
include 'includes/header.php';
?>

<style>
    .reports-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .reports-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .report-category {
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        transition: all 0.3s;
    }
    .report-category:hover {
        border-color: #FFD700;
        background: #f8f9fa;
    }
    .export-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
</style>

<!-- Reports Header -->
<div class="reports-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-file-text"></i> Reports Center
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Generate and export business reports</p>
        </div>
        <button class="btn btn-light" style="font-size: 0.85rem;">
            <i class="bi bi-plus-circle"></i> Custom Report
        </button>
    </div>
</div>

<!-- Financial Reports -->
<div class="reports-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-cash-coin"></i> Financial Reports
    </h5>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Revenue Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Total revenue and earnings breakdown</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
                <button class="btn btn-sm btn-info" style="font-size: 0.7rem;">
                    <i class="bi bi-file-earmark-spreadsheet"></i> CSV
                </button>
            </div>
        </div>
    </div>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Commission Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">All commission transactions and breakdown</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Payout Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">User withdrawals and payouts history</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- User Reports -->
<div class="reports-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-people"></i> User Reports
    </h5>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">User List Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Complete list of all users with details</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Rank Progress Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">User rank achievements and progress</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
            </div>
        </div>
    </div>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Genealogy Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Network hierarchy and relationships</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Sales Reports -->
<div class="reports-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-cart"></i> Sales Reports
    </h5>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Product Sales Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Sales by product and category</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
    
    <div class="report-category">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Order History Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">All orders and transactions</p>
            </div>
            <div class="export-buttons">
                <button class="btn btn-sm btn-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-file-pdf"></i> PDF
                </button>
                <button class="btn btn-sm btn-success" style="font-size: 0.7rem;">
                    <i class="bi bi-file-excel"></i> Excel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Scheduled Reports -->
<div class="reports-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-clock-history"></i> Scheduled Reports
    </h5>
    
    <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem; margin-bottom: 0.75rem;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Weekly Revenue Report</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Sent every Monday at 9:00 AM</p>
            </div>
            <div>
                <span class="badge bg-success" style="font-size: 0.7rem;">Active</span>
                <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>
        </div>
    </div>
    
    <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <strong style="font-size: 0.9rem;">Monthly Commission Summary</strong>
                <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Sent on the 1st of every month at 8:00 AM</p>
            </div>
            <div>
                <span class="badge bg-success" style="font-size: 0.7rem;">Active</span>
                <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>
        </div>
    </div>
    
    <button class="btn btn-outline-primary mt-3" style="font-size: 0.85rem;">
        <i class="bi bi-plus-circle"></i> Schedule New Report
    </button>
</div>

<?php include 'includes/footer.php'; ?>





