<?php
/**
 * MLM System Profile Page
 */

require_once 'config/auth.php';
require_once 'config/mlm_data.php';

$mlmAuth->requireLogin();

$currentUser = $mlmAuth->getCurrentUser();
$dashboardData = $mlmData->getDashboardData($currentUser['id']);

if (!$dashboardData) {
    header('Location: dashboard.php');
    exit();
}

$profile = $dashboardData['profile'];

// Get bank account information and full profile
$db = getDB();
$stmt = $db->prepare("SELECT bank_account, bank_name, account_holder_name, middle_name, photo FROM user_profiles WHERE user_id = ?");
$stmt->execute([$currentUser['id']]);
$bankInfo = $stmt->fetch();

// Get email from users table
$stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$currentUser['id']]);
$userEmail = $stmt->fetchColumn();

// Get points from points table
$stmt = $db->prepare("SELECT IFNULL(total_points, 0) AS total_points FROM points WHERE user_id = ?");
$stmt->execute([$currentUser['id']]);
$pointsData = $stmt->fetch();
$userPoints = (float)($pointsData['total_points'] ?? 0);

// Get total earned from commissions table (status = 'paid')
$stmt = $db->prepare("SELECT IFNULL(SUM(amount), 0) AS total_earned FROM commissions WHERE user_id = ? AND status = 'paid'");
$stmt->execute([$currentUser['id']]);
$earnedData = $stmt->fetch();
$totalEarned = (float)($earnedData['total_earned'] ?? 0);

// Count total downline legs (all users where position_id = current user's id, recursively)
// First, let's count direct children
$stmt = $db->prepare("SELECT COUNT(*) AS direct_children FROM users WHERE position_id = ? AND status = 'active'");
$stmt->execute([$currentUser['id']]);
$directChildrenData = $stmt->fetch();
$directChildren = (int)($directChildrenData['direct_children'] ?? 0);

// Count all downline recursively (all levels)
function countAllDownline($db, $userId) {
    $count = 0;
    $stmt = $db->prepare("SELECT id FROM users WHERE position_id = ? AND status = 'active'");
    $stmt->execute([$userId]);
    $children = $stmt->fetchAll();
    
    foreach ($children as $child) {
        $count++; // Count this child
        $count += countAllDownline($db, $child['id']); // Recursively count their children
    }
    
    return $count;
}

$totalDownlineLegs = countAllDownline($db, $currentUser['id']);

// Position (placement) and referral persons
$stmt = $db->prepare("
    SELECT pos.id AS position_id, pos.username AS position_username,
           TRIM(CONCAT_WS(' ', posp.first_name, posp.last_name)) AS position_name,
           ref.id AS referral_id, ref.username AS referral_username,
           TRIM(CONCAT_WS(' ', refp.first_name, refp.last_name)) AS referral_name
    FROM users u
    LEFT JOIN users pos ON pos.id = u.position_id
    LEFT JOIN user_profiles posp ON posp.user_id = pos.id
    LEFT JOIN users ref ON ref.id = COALESCE(u.referral_id, u.sponsor_id)
    LEFT JOIN user_profiles refp ON refp.user_id = ref.id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->execute([$currentUser['id']]);
$uplines = $stmt->fetch() ?: [];

// Yearly subscription: date the admin approved the payment, and one year later
$subscription = renewalSubscriptionDates($db, $currentUser['id']);

$pageTitle = 'Profile';
$currentPage = 'profile';
include 'includes/header.php';
?>
<style>
    .profile-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 2rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .profile-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .rank-badge {
        display: inline-block;
        background: rgba(255,255,255,0.2);
        padding: 0.5rem 1rem;
        border-radius: 25px;
        font-size: 0.85rem;
    }
    h5 {
        font-size: 1rem;
        margin-bottom: 1rem;
    }
    .edit-btn {
        background: linear-gradient(135deg, #FFD700, #B8860B);
        border: none;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.3s;
    }
    .edit-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(255, 215, 0, 0.3);
    }
    .bank-info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .bank-info-row:last-child {
        border-bottom: none;
    }
    .bank-info-label {
        font-weight: 600;
        color: #6c757d;
        font-size: 0.85rem;
        width: 40%;
    }
    .bank-info-value {
        font-size: 0.9rem;
        color: #333;
        flex: 1;
    }
    .bank-info-actions {
        display: flex;
        gap: 0.5rem;
    }
    .btn-sm {
        padding: 0.35rem 0.75rem;
        font-size: 0.8rem;
    }
    .edit-form {
        display: none;
        margin-top: 1rem;
        padding: 1rem;
        background: #f8f9fa;
        border-radius: 8px;
    }
    .edit-form.active {
        display: block;
    }
    .form-group {
        margin-bottom: 1rem;
    }
    .form-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: #333;
        font-size: 0.85rem;
    }
    .form-group input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 0.9rem;
    }
    .form-group input:focus {
        outline: none;
        border-color: #FFD700;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    .form-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    .spin {
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    @media (max-width: 767px) {
        .profile-header {
            padding: 1.5rem 1rem;
        }
        .profile-card {
            padding: 1rem;
        }
    }
</style>

<!-- Profile Header -->
<div class="profile-header">
    <div class="row align-items-center">
        <div class="col-md-2 text-center">
            <?php if (!empty($bankInfo['photo'])): ?>
                <?php 
                // Handle both old path (super/uploads/profile) and new path (uploads/profile)
                $photoPath = $bankInfo['photo'];
                if (strpos($photoPath, 'super/uploads/profile') === 0) {
                    $photoPath = '../' . $photoPath;
                } elseif (strpos($photoPath, 'uploads/profile') === 0) {
                    $photoPath = $photoPath;
                }
                ?>
                <img src="<?php echo htmlspecialchars($photoPath); ?>" alt="Profile Photo" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid rgba(255,255,255,0.3);">
            <?php else: ?>
                <div style="width: 100px; height: 100px; border-radius: 50%; background: rgba(255,255,255,0.2); display: inline-flex; align-items: center; justify-content: center;">
                    <i class="bi bi-person-fill" style="font-size: 3rem;"></i>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-10">
            <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
                <?php echo htmlspecialchars($profile['first_name'] . ' ' . $profile['last_name']); ?>
            </h2>
            <p class="mb-2">
                <span class="rank-badge">
                    <i class="bi bi-award"></i> <?php echo htmlspecialchars($profile['rank_title']); ?>
                </span>
            </p>
            <p style="margin: 0; font-size: 0.9rem;">@<?php echo htmlspecialchars($profile['username']); ?></p>
        </div>
    </div>
</div>

<div class="row">
    <!-- Personal Information -->
    <div class="col-md-6">
        <div class="profile-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h5 style="margin: 0;"><i class="bi bi-person-circle"></i> Personal Information</h5>
                <button class="edit-btn btn-sm" onclick="toggleEditPersonalInfo()" id="editPersonalBtn">
                    <i class="bi bi-pencil"></i> Edit
                </button>
            </div>
            
            <!-- Display Personal Info -->
            <div id="personalInfoDisplay">
                <table class="table table-sm">
                    <tr>
                        <th style="font-size: 0.85rem; width: 40%;">Name</th>
                        <td style="font-size: 0.9rem;">
                            <?php 
                            $fullName = $profile['first_name'];
                            if (!empty($bankInfo['middle_name'])) {
                                $fullName .= ' ' . $bankInfo['middle_name'];
                            }
                            $fullName .= ' ' . $profile['last_name'];
                            echo htmlspecialchars($fullName); 
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Username</th>
                        <td style="font-size: 0.9rem;">
                            <?php echo htmlspecialchars($profile['username']); ?>
                            <small style="color: #6c757d; font-style: italic;"> (Cannot be changed)</small>
                        </td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Email</th>
                        <td style="font-size: 0.9rem;"><?php echo htmlspecialchars($userEmail ?? $profile['email']); ?></td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Phone</th>
                        <td style="font-size: 0.9rem;"><?php echo htmlspecialchars($profile['phone'] ?? 'Not set'); ?></td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Position ID</th>
                        <td style="font-size: 0.9rem;">
                            <?php if (!empty($uplines['position_id'])): ?>
                                <strong><?php echo htmlspecialchars($uplines['position_username']); ?></strong>
                                <small style="color: #6c757d;">(ID: <?php echo (int)$uplines['position_id']; ?>)</small>
                                <?php if (!empty($uplines['position_name'])): ?>
                                    <div style="font-size: 0.8rem; color: #6c757d;"><?php echo htmlspecialchars($uplines['position_name']); ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color: #6c757d;">None</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Referral ID</th>
                        <td style="font-size: 0.9rem;">
                            <?php if (!empty($uplines['referral_id'])): ?>
                                <strong><?php echo htmlspecialchars($uplines['referral_username']); ?></strong>
                                <small style="color: #6c757d;">(ID: <?php echo (int)$uplines['referral_id']; ?>)</small>
                                <?php if (!empty($uplines['referral_name'])): ?>
                                    <div style="font-size: 0.8rem; color: #6c757d;"><?php echo htmlspecialchars($uplines['referral_name']); ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color: #6c757d;">None</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Member Since</th>
                        <td style="font-size: 0.9rem;"><?php echo date('F d, Y', strtotime($profile['created_at'])); ?></td>
                    </tr>
                    <?php if ($subscription): ?>
                    <tr>
                        <th style="font-size: 0.85rem;">Subscription Verified</th>
                        <td style="font-size: 0.9rem;"><?php echo date('F d, Y', strtotime($subscription['verified_at'])); ?></td>
                    </tr>
                    <tr>
                        <th style="font-size: 0.85rem;">Next Expiry Date</th>
                        <td style="font-size: 0.9rem;">
                            <?php echo date('F d, Y', strtotime($subscription['expires_at'])); ?>
                            <?php if ($subscription['expired']): ?>
                                <span class="badge bg-danger">Expired</span>
                            <?php else: ?>
                                <span class="badge bg-success">Active</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                    <tr>
                        <th style="font-size: 0.85rem;">Next Expiry Date</th>
                        <td style="font-size: 0.9rem; color: #6c757d;">No yearly subscription paid yet</td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Edit Personal Info Form -->
            <div class="edit-form" id="personalInfoEdit">
                <form id="personalInfoForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($profile['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Middle Name</label>
                        <input type="text" name="middle_name" id="middle_name" value="<?php echo htmlspecialchars($bankInfo['middle_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($profile['last_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($profile['username']); ?>" disabled style="background: #e9ecef; cursor: not-allowed;">
                        <small style="color: #6c757d; font-size: 0.75rem;">Username cannot be changed</small>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($userEmail ?? $profile['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" id="phone" maxlength="20" value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Profile Photo</label>
                        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem;">
                            <?php if (!empty($bankInfo['photo'])): ?>
                                <?php 
                                // Handle both old path (super/uploads/profile) and new path (uploads/profile)
                                $photoPath = $bankInfo['photo'];
                                if (strpos($photoPath, 'super/uploads/profile') === 0) {
                                    $photoPath = '../' . $photoPath;
                                } elseif (strpos($photoPath, 'uploads/profile') === 0) {
                                    $photoPath = $photoPath;
                                }
                                ?>
                                <img src="<?php echo htmlspecialchars($photoPath); ?>" alt="Profile Photo" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid #FFD700;" id="currentPhotoPreview">
                            <?php else: ?>
                                <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #FFD700, #B8860B); display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;" id="currentPhotoPreview">
                                    <i class="bi bi-person"></i>
                                </div>
                            <?php endif; ?>
                            <div style="flex: 1;">
                                <input type="file" name="photo" id="photo" accept="image/*" onchange="previewPhoto(this)">
                                <small style="color: #6c757d; font-size: 0.75rem; display: block; margin-top: 0.25rem;">JPG, PNG, GIF up to 2MB</small>
                            </div>
                        </div>
                        <img id="photoPreview" style="display: none; width: 150px; height: 150px; border-radius: 50%; object-fit: cover; margin-top: 0.5rem; border: 3px solid #FFD700;">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="edit-btn btn-sm">
                            <i class="bi bi-check"></i> Save Changes
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleEditPersonalInfo()">
                            <i class="bi bi-x"></i> Cancel
                        </button>
                    </div>
                </form>
                <div id="personalInfoLoading" style="display: none; text-align: center; padding: 1rem; color: #FFD700;">
                    <i class="bi bi-arrow-repeat spin"></i> Saving...
                </div>
            </div>
        </div>
    </div>

    <!-- Performance Stats -->
    <div class="col-md-6">
        <div class="profile-card">
            <h5><i class="bi bi-bar-chart"></i> Performance Stats</h5>
            <div class="row text-center">
                <div class="col-6 mb-3">
                    <h3 style="font-size: 1.75rem;" class="text-primary"><?php echo number_format($userPoints, 2); ?></h3>
                    <small style="font-size: 0.75rem;">Points (GPV)</small>
                </div>
                <div class="col-6 mb-3">
                    <h3 style="font-size: 1.75rem;" class="text-success">$<?php echo number_format($totalEarned, 2); ?></h3>
                    <small style="font-size: 0.75rem;">Total Earned</small>
                </div>
                <div class="col-6 mb-3">
                    <h3 style="font-size: 1.75rem;" class="text-info"><?php echo number_format($totalDownlineLegs); ?></h3>
                    <small style="font-size: 0.75rem;">Total Downline Legs</small>
                </div>
                <div class="col-6 mb-3">
                    <h3 style="font-size: 1.75rem;" class="text-warning"><?php echo number_format($directChildren); ?></h3>
                    <small style="font-size: 0.75rem;">Direct Legs</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rank Information -->
<div class="profile-card">
    <h5><i class="bi bi-trophy"></i> Rank & Level</h5>
    <div class="row">
        <div class="col-md-6">
            <p style="font-size: 0.9rem; margin-bottom: 0.5rem;"><strong>Current Rank:</strong> <?php echo htmlspecialchars($profile['rank_title']); ?></p>
            <p style="font-size: 0.9rem; margin-bottom: 0.5rem;"><strong>Commission Rate:</strong> <?php echo $profile['commission_rate']; ?>%</p>
            <?php if (!empty($dashboardData['next_rank'])): ?>
                <p style="font-size: 0.9rem; margin-bottom: 0.5rem;"><strong>Next Rank:</strong> <?php echo $dashboardData['next_rank']['rank_name']; ?></p>
                <p style="font-size: 0.9rem;"><strong>Points Required:</strong> <?php echo $dashboardData['next_rank']['points_required']; ?></p>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <?php if (!empty($dashboardData['next_rank'])): ?>
                <div class="progress" style="height: 25px;">
                    <div class="progress-bar" role="progressbar" style="width: <?php echo $dashboardData['rank_progress']; ?>%; background: linear-gradient(135deg, #FFD700, #B8860B); font-size: 0.75rem; padding-top: 0.25rem;">
                        <?php echo round($dashboardData['rank_progress']); ?>% to next rank
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-success" style="margin: 0; font-size: 0.85rem;">
                    <i class="bi bi-trophy-fill"></i> You've reached the highest rank!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Bank Account Information -->
<div class="profile-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h5 style="margin: 0;"><i class="bi bi-bank"></i> Bank Account Information</h5>
        <button class="edit-btn btn-sm" onclick="toggleEditBankInfo()" id="editBankBtn">
            <i class="bi bi-pencil"></i> Edit
        </button>
    </div>
    
    <!-- Display Bank Info -->
    <div id="bankInfoDisplay">
        <?php if (!empty($bankInfo['bank_account']) && !empty($bankInfo['bank_name']) && !empty($bankInfo['account_holder_name'])): ?>
        <div class="bank-info-row">
            <div class="bank-info-label">Account Number</div>
            <div class="bank-info-value"><?php echo htmlspecialchars($bankInfo['bank_account']); ?></div>
        </div>
        <div class="bank-info-row">
            <div class="bank-info-label">Bank Name</div>
            <div class="bank-info-value"><?php echo htmlspecialchars($bankInfo['bank_name']); ?></div>
        </div>
        <div class="bank-info-row">
            <div class="bank-info-label">Account Holder Name</div>
            <div class="bank-info-value"><?php echo htmlspecialchars($bankInfo['account_holder_name']); ?></div>
        </div>
        <?php else: ?>
        <div class="alert alert-warning" style="margin: 0; font-size: 0.85rem;">
            <i class="bi bi-exclamation-triangle"></i> Bank account information not set. Please add your bank details.
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Edit Bank Info Form -->
    <div class="edit-form" id="bankInfoEdit">
        <form id="bankInfoForm">
            <div class="form-group">
                <label>Bank Account Number</label>
                <input type="text" name="bank_account" id="bank_account" value="<?php echo htmlspecialchars($bankInfo['bank_account'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" id="bank_name" value="<?php echo htmlspecialchars($bankInfo['bank_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Account Holder Name</label>
                <input type="text" name="account_holder_name" id="account_holder_name" value="<?php echo htmlspecialchars($bankInfo['account_holder_name'] ?? ''); ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="edit-btn btn-sm">
                    <i class="bi bi-check"></i> Save Changes
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleEditBankInfo()">
                    <i class="bi bi-x"></i> Cancel
                </button>
            </div>
        </form>
        <div id="bankInfoLoading" style="display: none; text-align: center; padding: 1rem; color: #FFD700;">
            <i class="bi bi-arrow-repeat spin"></i> Saving...
        </div>
    </div>
</div>

<!-- Change Password -->
<div class="profile-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h5 style="margin: 0;"><i class="bi bi-shield-lock"></i> Change Password</h5>
        <button class="edit-btn btn-sm" onclick="toggleEditPassword()" id="editPasswordBtn">
            <i class="bi bi-pencil"></i> Change Password
        </button>
    </div>
    
    <!-- Display Password Info -->
    <div id="passwordInfoDisplay">
        <div class="alert alert-info" style="margin: 0; font-size: 0.85rem;">
            <i class="bi bi-info-circle"></i> Your password is securely stored. Click "Change Password" to update it.
        </div>
    </div>
    
    <!-- Change Password Form -->
    <div class="edit-form" id="passwordInfoEdit">
        <form id="passwordChangeForm">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" id="current_password" required>
                <small style="color: #6c757d; font-size: 0.75rem;">Enter your current password to verify your identity</small>
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" id="new_password" required minlength="6">
                <small style="color: #6c757d; font-size: 0.75rem;">Password must be at least 6 characters long</small>
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" required minlength="6">
                <small style="color: #6c757d; font-size: 0.75rem;">Re-enter your new password</small>
            </div>
            <div class="form-actions">
                <button type="submit" class="edit-btn btn-sm">
                    <i class="bi bi-check"></i> Update Password
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleEditPassword()">
                    <i class="bi bi-x"></i> Cancel
                </button>
            </div>
        </form>
        <div id="passwordChangeLoading" style="display: none; text-align: center; padding: 1rem; color: #FFD700;">
            <i class="bi bi-arrow-repeat spin"></i> Updating password...
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="profile-card">
    <h5><i class="bi bi-lightning"></i> Quick Actions</h5>
    <div class="row">
        <div class="col-md-4 mb-2">
            <a href="genealogy.php" class="btn btn-outline-primary w-100" style="font-size: 0.85rem;">
                <i class="bi bi-diagram-3"></i> View Genealogy
            </a>
        </div>
        <div class="col-md-4 mb-2">
            <a href="#" class="btn btn-outline-success w-100" style="font-size: 0.85rem;">
                <i class="bi bi-cart"></i> Browse Products
            </a>
        </div>
        <div class="col-md-4 mb-2">
            <a href="wallet.php" class="btn btn-outline-info w-100" style="font-size: 0.85rem;">
                <i class="bi bi-wallet2"></i> Wallet
            </a>
        </div>
    </div>
</div>

<script>
function toggleEditBankInfo() {
    const display = document.getElementById('bankInfoDisplay');
    const edit = document.getElementById('bankInfoEdit');
    const btn = document.getElementById('editBankBtn');
    
    if (edit.classList.contains('active')) {
        edit.classList.remove('active');
        display.style.display = 'block';
        btn.innerHTML = '<i class="bi bi-pencil"></i> Edit';
    } else {
        edit.classList.add('active');
        display.style.display = 'none';
        btn.innerHTML = '<i class="bi bi-x"></i> Cancel';
    }
}

function toggleEditPersonalInfo() {
    const display = document.getElementById('personalInfoDisplay');
    const edit = document.getElementById('personalInfoEdit');
    const btn = document.getElementById('editPersonalBtn');
    
    if (edit.classList.contains('active')) {
        edit.classList.remove('active');
        display.style.display = 'block';
        btn.innerHTML = '<i class="bi bi-pencil"></i> Edit';
        // Reset photo preview
        document.getElementById('photoPreview').style.display = 'none';
        document.getElementById('photo').value = '';
    } else {
        edit.classList.add('active');
        display.style.display = 'none';
        btn.innerHTML = '<i class="bi bi-x"></i> Cancel';
    }
}

function toggleEditPassword() {
    const display = document.getElementById('passwordInfoDisplay');
    const edit = document.getElementById('passwordInfoEdit');
    const btn = document.getElementById('editPasswordBtn');
    
    if (edit.classList.contains('active')) {
        edit.classList.remove('active');
        display.style.display = 'block';
        btn.innerHTML = '<i class="bi bi-pencil"></i> Change Password';
        // Reset form
        document.getElementById('passwordChangeForm').reset();
    } else {
        edit.classList.add('active');
        display.style.display = 'none';
        btn.innerHTML = '<i class="bi bi-x"></i> Cancel';
    }
}

function previewPhoto(input) {
    const preview = document.getElementById('photoPreview');
    const currentPreview = document.getElementById('currentPhotoPreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
            currentPreview.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Bank Info Form Submission
document.getElementById('bankInfoForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'save_bank_info');
    
    const loading = document.getElementById('bankInfoLoading');
    const form = this;
    
    loading.style.display = 'block';
    form.style.display = 'none';
    
    try {
        const response = await fetch('setup_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            location.reload();
        } else {
            alert(result.message);
            form.style.display = 'block';
        }
    } catch (error) {
        alert('Error: ' + error.message);
        form.style.display = 'block';
    } finally {
        loading.style.display = 'none';
    }
});

// Personal Info Form Submission
document.getElementById('personalInfoForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'update_profile');
    
    const loading = document.getElementById('personalInfoLoading');
    const form = this;
    
    loading.style.display = 'block';
    form.style.display = 'none';
    
    try {
        const response = await fetch('setup_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            location.reload();
        } else {
            alert(result.message);
            form.style.display = 'block';
        }
    } catch (error) {
        alert('Error: ' + error.message);
        form.style.display = 'block';
    } finally {
        loading.style.display = 'none';
    }
});

// Password Change Form Submission
document.getElementById('passwordChangeForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const currentPassword = document.getElementById('current_password').value;
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Validate passwords match
    if (newPassword !== confirmPassword) {
        alert('New password and confirm password do not match!');
        return;
    }
    
    // Validate password length
    if (newPassword.length < 6) {
        alert('Password must be at least 6 characters long!');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'change_password');
    formData.append('current_password', currentPassword);
    formData.append('new_password', newPassword);
    formData.append('confirm_password', confirmPassword);
    
    const loading = document.getElementById('passwordChangeLoading');
    const form = this;
    
    loading.style.display = 'block';
    form.style.display = 'none';
    
    try {
        const response = await fetch('setup_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            alert(result.message || 'Password changed successfully!');
            // Reset form and close
            form.reset();
            toggleEditPassword();
        } else {
            alert(result.message || 'Failed to change password. Please try again.');
            form.style.display = 'block';
        }
    } catch (error) {
        alert('Error: ' + error.message);
        form.style.display = 'block';
    } finally {
        loading.style.display = 'none';
    }
});
</script>

<?php include 'includes/footer.php'; ?>



