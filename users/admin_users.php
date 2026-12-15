<?php
/**
 * MLM System Users Management
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'Users Management';
$currentPage = 'admin_users';
include 'includes/header.php';
?>

<style>
    .users-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .users-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .search-bar {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    .search-input {
        flex: 1;
        padding: 0.5rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 0.85rem;
    }
    .user-row {
        padding: 1rem;
        border-bottom: 1px solid #f0f0f0;
        transition: background 0.3s;
    }
    .user-row:hover {
        background: #f8f9fa;
    }
    .user-row:last-child {
        border-bottom: none;
    }
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    .action-buttons button {
        padding: 0.25rem 0.75rem;
        font-size: 0.75rem;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }
    @media (max-width: 767px) {
        .search-bar {
            flex-direction: column;
        }
    }
</style>

<!-- Users Management Header -->
<div class="users-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <i class="bi bi-people"></i> Users Management
            </h2>
            <p style="margin: 0; font-size: 0.9rem;">Manage all users in your system</p>
        </div>
        <button class="btn btn-light" style="font-size: 0.85rem;">
            <i class="bi bi-plus-circle"></i> Add User
        </button>
    </div>
</div>

<!-- Search and Filter -->
<div class="users-card">
    <div class="search-bar">
        <input type="text" class="search-input" placeholder="Search by name, username, or email...">
        <select class="form-control" style="flex: 0 0 150px; font-size: 0.85rem;">
            <option>All Roles</option>
            <option>Admin</option>
            <option>Member</option>
            <option>Sponsor</option>
        </select>
        <select class="form-control" style="flex: 0 0 120px; font-size: 0.85rem;">
            <option>All Status</option>
            <option>Active</option>
            <option>Inactive</option>
            <option>Suspended</option>
        </select>
        <button class="btn btn-primary" style="font-size: 0.85rem;">
            <i class="bi bi-search"></i> Search
        </button>
    </div>
</div>

<!-- Users List -->
<div class="users-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-list-ul"></i> All Users (11)
        </h5>
        <div>
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">Export CSV</button>
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">Export PDF</button>
        </div>
    </div>
    
    <div style="overflow-x: auto;">
        <table class="table table-sm" style="font-size: 0.85rem;">
            <thead>
                <tr>
                    <th style="font-size: 0.8rem;">User</th>
                    <th style="font-size: 0.8rem;">Role</th>
                    <th style="font-size: 0.8rem;">Rank</th>
                    <th style="font-size: 0.8rem;">Status</th>
                    <th style="font-size: 0.8rem;">Joined</th>
                    <th style="font-size: 0.8rem; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Admin User</strong><br>
                        <small style="color: #6c757d;">admin@mlmsystem.com</small>
                    </td>
                    <td><span class="badge bg-danger" style="font-size: 0.7rem;">Admin</span></td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">Diamond</span></td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>Jan 15, 2025</td>
                    <td class="action-buttons" style="text-align: center;">
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i>
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Lisa Davis</strong><br>
                        <small style="color: #6c757d;">lisa@example.com</small>
                    </td>
                    <td><span class="badge bg-secondary" style="font-size: 0.7rem;">Member</span></td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">Platinum</span></td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>Jan 20, 2025</td>
                    <td class="action-buttons" style="text-align: center;">
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                            <i class="bi bi-ban"></i>
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>John Doe</strong><br>
                        <small style="color: #6c757d;">john@example.com</small>
                    </td>
                    <td><span class="badge bg-secondary" style="font-size: 0.7rem;">Member</span></td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #43e97b, #38f9d7); font-size: 0.7rem;">Gold</span></td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>Jan 22, 2025</td>
                    <td class="action-buttons" style="text-align: center;">
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                            <i class="bi bi-ban"></i>
                        </button>
                    </td>
                </tr>
                <tr>
                    <td>
                        <strong>Sarah Smith</strong><br>
                        <small style="color: #6c757d;">sarah@example.com</small>
                    </td>
                    <td><span class="badge bg-secondary" style="font-size: 0.7rem;">Member</span></td>
                    <td><span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">Silver</span></td>
                    <td><span class="badge bg-success" style="font-size: 0.7rem;">Active</span></td>
                    <td>Jan 24, 2025</td>
                    <td class="action-buttons" style="text-align: center;">
                        <button class="btn btn-sm btn-outline-primary" style="font-size: 0.7rem;">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning" style="font-size: 0.7rem;">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" style="font-size: 0.7rem;">
                            <i class="bi bi-ban"></i>
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="d-flex justify-content-between align-items-center mt-3">
        <div style="font-size: 0.8rem; color: #6c757d;">
            Showing 1-10 of 11 results
        </div>
        <div class="btn-group">
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">Previous</button>
            <button class="btn btn-sm btn-outline-primary active" style="font-size: 0.75rem;">1</button>
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">2</button>
            <button class="btn btn-sm btn-outline-primary" style="font-size: 0.75rem;">Next</button>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>





