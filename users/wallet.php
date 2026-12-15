<?php
/**
 * MLM System E-Wallet - Enhanced with Referral Management
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();

// Get wallet data
$stmt = getDB()->prepare("SELECT * FROM wallets WHERE user_id = ?");
$stmt->execute([$currentUser['id']]);
$wallet = $stmt->fetch();

// Get C wallet balance
$cWalletBalance = $mlmData->getCWalletBalance($currentUser['id']);

// Get transactions
$stmt = getDB()->prepare("SELECT * FROM wallet_transactions WHERE wallet_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$wallet['id']]);
$transactions = $stmt->fetchAll();

// Get all wallets for referral management (for admin/super user)
$stmt = getDB()->prepare("
    SELECT w.*, u.username, up.first_name, up.last_name, ur.rank_title
    FROM wallets w
    JOIN users u ON w.user_id = u.id
    LEFT JOIN user_profiles up ON u.id = up.user_id
    LEFT JOIN user_ranks ur ON u.id = ur.user_id
    ORDER BY w.balance DESC
    LIMIT 20
");
$stmt->execute();
$allWallets = $stmt->fetchAll();

// Get payout requests (pending transactions)
$stmt = getDB()->prepare("
    SELECT wt.*, u.username, up.first_name, up.last_name
    FROM wallet_transactions wt
    JOIN wallets w ON wt.wallet_id = w.id
    JOIN users u ON w.user_id = u.id
    LEFT JOIN user_profiles up ON u.id = up.user_id
    WHERE wt.transaction_type = 'payout' AND wt.status = 'pending'
    ORDER BY wt.created_at DESC
");
$stmt->execute();
$payoutRequests = $stmt->fetchAll();

$pageTitle = 'Wallet';
$currentPage = 'wallet';
include 'includes/header.php';
?>
<style>
    .wallet-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 2rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .wallet-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .tab-buttons {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1rem;
        border-bottom: 2px solid #f0f0f0;
    }
    .tab-button {
        padding: 0.75rem 1.5rem;
        border: none;
        background: transparent;
        cursor: pointer;
        font-size: 0.9rem;
        color: #6c757d;
        border-bottom: 3px solid transparent;
        transition: all 0.3s;
    }
    .tab-button.active {
        color: #FFD700;
        border-bottom-color: #FFD700;
        font-weight: 600;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
    .payout-request-card {
        border-left: 4px solid #ffc107;
        padding: 1rem;
        margin-bottom: 0.75rem;
        background: #fffbf0;
        border-radius: 8px;
    }
    @media (max-width: 767px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
        .wallet-header {
            padding: 1.5rem 1rem;
        }
        .tab-buttons {
            overflow-x: auto;
        }
        .tab-button {
            white-space: nowrap;
            font-size: 0.8rem;
            padding: 0.5rem 1rem;
        }
    }
</style>

<!-- Wallet Header -->
<div class="wallet-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 1rem;">
        <i class="bi bi-wallet2"></i> My Wallet
    </h2>
    <div style="text-align: center;">
        <p style="margin: 0; font-size: 0.85rem; opacity: 0.9;">Available Balance</p>
        <h1 style="font-size: 2.5rem; margin: 0.5rem 0; font-weight: bold;">
            $<?php echo number_format($wallet['balance'] ?? 0, 2); ?>
        </h1>
    </div>
</div>

<!-- Wallet Stats -->
<div class="stats-grid">
    <div class="wallet-card">
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">Total Earned</h5>
        <h3 style="font-size: 1.75rem; color: #28a745; margin: 0;">
            <i class="bi bi-arrow-up-circle"></i> $<?php echo number_format($wallet['total_earned'] ?? 0, 2); ?>
        </h3>
        <small style="color: #6c757d; font-size: 0.75rem;">
            C Wallet: $<?php echo number_format($cWalletBalance, 2); ?> <span style="color: #ffc107;">(Not withdrawable)</span>
        </small>
    </div>
    <div class="wallet-card">
        <h5 style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.5rem;">Total Withdrawn</h5>
        <h3 style="font-size: 1.75rem; color: #dc3545; margin: 0;">
            <i class="bi bi-arrow-down-circle"></i> $<?php echo number_format($wallet['total_withdrawn'] ?? 0, 2); ?>
        </h3>
    </div>
</div>

<!-- Tab Navigation -->
<div class="tab-buttons">
    <button class="tab-button active" onclick="switchTab('myTransactions')">
        <i class="bi bi-clock-history"></i> My Transactions
    </button>
    <button class="tab-button" onclick="switchTab('allUsers')">
        <i class="bi bi-people"></i> All Users
    </button>
    <button class="tab-button" onclick="switchTab('payoutRequests')">
        <i class="bi bi-hourglass-split"></i> Payout Requests (<?php echo count($payoutRequests); ?>)
    </button>
</div>

<!-- My Transactions Tab -->
<div id="myTransactions" class="tab-content active">
    <!-- Quick Action -->
    <div class="wallet-card mb-3">
        <button class="btn btn-primary w-100" style="font-size: 0.9rem;">
            <i class="bi bi-download"></i> Request Payout
        </button>
    </div>

    <!-- Transaction History -->
    <div class="wallet-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;">
            <i class="bi bi-list-ul"></i> Recent Transactions
        </h5>
        
        <?php if (!empty($transactions)): ?>
        <div style="overflow-x: auto;">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="font-size: 0.8rem;">Date</th>
                        <th style="font-size: 0.8rem;">Type</th>
                        <th style="font-size: 0.8rem;">Description</th>
                        <th style="font-size: 0.8rem;">Amount</th>
                        <th style="font-size: 0.8rem;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($transaction['created_at'])); ?></td>
                        <td>
                            <span class="badge" style="font-size: 0.7rem; background: <?php 
                                $types = ['commission' => '#d4edda', 'bonus' => '#d1ecf1', 'reward' => '#fff3cd', 'payout' => '#f8d7da'];
                                echo $types[$transaction['transaction_type']] ?? '#e2e3e5';
                            ?>;">
                                <?php echo ucfirst($transaction['transaction_type']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($transaction['description']); ?></td>
                        <td class="<?php echo in_array($transaction['transaction_type'], ['payout', 'transfer']) ? 'text-danger' : 'text-success'; ?>">
                            <?php echo in_array($transaction['transaction_type'], ['payout', 'transfer']) ? '-' : '+'; ?>
                            $<?php echo number_format($transaction['amount'], 2); ?>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $transaction['status'] === 'completed' ? 'success' : ($transaction['status'] === 'pending' ? 'warning' : 'secondary'); ?>" style="font-size: 0.7rem;">
                                <?php echo ucfirst($transaction['status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 2rem;">
            <i class="bi bi-inbox" style="font-size: 3rem; color: #6c757d;"></i>
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No transactions yet</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- All Users Tab -->
<div id="allUsers" class="tab-content">
    <div class="wallet-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;">
            <i class="bi bi-person-check"></i> Network Wallets
        </h5>
        
        <?php if (!empty($allWallets)): ?>
        <div style="overflow-x: auto;">
            <table class="table table-sm" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th style="font-size: 0.8rem;">User</th>
                        <th style="font-size: 0.8rem;">Rank</th>
                        <th style="font-size: 0.8rem;">Balance</th>
                        <th style="font-size: 0.8rem;">Total Earned</th>
                        <th style="font-size: 0.8rem;">Withdrawn</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allWallets as $userWallet): ?>
                    <tr>
                        <td>
                            <strong style="font-size: 0.85rem;">
                                <?php echo htmlspecialchars(($userWallet['first_name'] ?? 'User') . ' ' . ($userWallet['last_name'] ?? '')); ?>
                            </strong><br>
                            <small style="color: #6c757d; font-size: 0.7rem;">@<?php echo htmlspecialchars($userWallet['username']); ?></small>
                        </td>
                        <td>
                            <span class="badge" style="background: linear-gradient(135deg, #f093fb, #f5576c); font-size: 0.7rem;">
                                <?php echo htmlspecialchars($userWallet['rank_title'] ?? 'Member'); ?>
                            </span>
                        </td>
                        <td style="font-weight: 600; color: #FFD700;">
                            $<?php echo number_format($userWallet['balance'], 2); ?>
                        </td>
                        <td style="color: #28a745;">
                            $<?php echo number_format($userWallet['total_earned'], 2); ?>
                        </td>
                        <td style="color: #dc3545;">
                            $<?php echo number_format($userWallet['total_withdrawn'], 2); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 2rem;">
            <i class="bi bi-people" style="font-size: 3rem; color: #6c757d;"></i>
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No users found</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Payout Requests Tab -->
<div id="payoutRequests" class="tab-content">
    <div class="wallet-card">
        <h5 style="font-size: 1rem; margin-bottom: 1rem;">
            <i class="bi bi-hourglass-split"></i> Pending Payout Requests
        </h5>
        
        <?php if (!empty($payoutRequests)): ?>
        <?php foreach ($payoutRequests as $request): ?>
        <div class="payout-request-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <strong style="font-size: 0.9rem;">
                        <?php echo htmlspecialchars(($request['first_name'] ?? 'User') . ' ' . ($request['last_name'] ?? '')); ?>
                    </strong><br>
                    <small style="color: #6c757d; font-size: 0.75rem;">@<?php echo htmlspecialchars($request['username']); ?></small>
                </div>
                <div class="text-end">
                    <h5 style="color: #ffc107; margin: 0;">$<?php echo number_format($request['amount'], 2); ?></h5>
                    <small style="color: #6c757d; font-size: 0.7rem;"><?php echo date('M d, Y', strtotime($request['created_at'])); ?></small>
                </div>
            </div>
            <div class="d-flex gap-2 mt-2">
                <button class="btn btn-sm btn-success" style="font-size: 0.8rem; flex: 1;">
                    <i class="bi bi-check-circle"></i> Approve
                </button>
                <button class="btn btn-sm btn-danger" style="font-size: 0.8rem; flex: 1;">
                    <i class="bi bi-x-circle"></i> Reject
                </button>
            </div>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <div style="text-align: center; padding: 2rem;">
            <i class="bi bi-check-circle" style="font-size: 3rem; color: #28a745;"></i>
            <p style="color: #6c757d; font-size: 0.9rem; margin-top: 0.5rem;">No pending payout requests</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Add active class to clicked button
    event.target.classList.add('active');
}
</script>




