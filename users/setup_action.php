<?php
/**
 * Handle Setup Actions
 */

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/mlm_data.php';

$mlmAuth->requireLogin();
$currentUser = $mlmAuth->getCurrentUser();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

header('Content-Type: application/json');

try {
    $db = getDB();
    
    switch ($action) {
        case 'save_bank_info':
            // Save bank account information
            $bank_account = trim($_POST['bank_account'] ?? '');
            $bank_name = trim($_POST['bank_name'] ?? '');
            $account_holder_name = trim($_POST['account_holder_name'] ?? '');
            
            if (empty($bank_account) || empty($bank_name) || empty($account_holder_name)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                exit;
            }
            
            // Ensure columns exist
            try {
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'bank_account'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN bank_account VARCHAR(50) NULL AFTER phone");
                }
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'bank_name'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN bank_name VARCHAR(100) NULL AFTER bank_account");
                }
                $checkColumns = $db->query("SHOW COLUMNS FROM user_profiles LIKE 'account_holder_name'");
                if ($checkColumns->rowCount() == 0) {
                    $db->exec("ALTER TABLE user_profiles ADD COLUMN account_holder_name VARCHAR(100) NULL AFTER bank_name");
                }
            } catch (PDOException $e) {
                error_log("Column check error: " . $e->getMessage());
            }
            
            $stmt = $db->prepare("
                UPDATE user_profiles 
                SET bank_account = ?, bank_name = ?, account_holder_name = ?
                WHERE user_id = ?
            ");
            $stmt->execute([$bank_account, $bank_name, $account_holder_name, $currentUser['id']]);
            
            echo json_encode(['success' => true, 'message' => 'Bank account information saved successfully!']);
            break;
            
        case 'purchase_package':
            // Handle package purchase with payment screenshot
            $package_id = intval($_POST['package_id'] ?? 0);
            
            if ($package_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid package']);
                exit;
            }
            
            // Get package details
            $stmt = $db->prepare("SELECT id, name, price, points FROM packages WHERE id = ? AND status = 'active'");
            $stmt->execute([$package_id]);
            $package = $stmt->fetch();
            
            if (!$package) {
                echo json_encode(['success' => false, 'message' => 'Package not found']);
                exit;
            }
            
            // Handle file upload
            $uploadDir = __DIR__ . '/../super/uploads/payment/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $screenshotPath = null;
            if (isset($_FILES['payment_screenshot']) && $_FILES['payment_screenshot']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['payment_screenshot'];
                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
                
                if (!in_array($file['type'], $allowedTypes)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only images are allowed.']);
                    exit;
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = 'payment_' . $currentUser['id'] . '_' . time() . '.' . $extension;
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $screenshotPath = 'super/uploads/payment/' . $fileName;
                } else {
                    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
                    exit;
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Payment screenshot is required']);
                exit;
            }
            
            // Create purchase record
            $stmt = $db->prepare("
                INSERT INTO package_purchases (user_id, package_id, package_name, price, points, payment_screenshot, status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $currentUser['id'],
                $package['id'],
                $package['name'],
                $package['price'],
                $package['points'],
                $screenshotPath
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Package purchase submitted! Admin will review and send you the activation key via email.']);
            break;
            
        case 'verify_key':
            // Verify activation key
            $activation_key = trim($_POST['activation_key'] ?? '');
            
            if (empty($activation_key)) {
                echo json_encode(['success' => false, 'message' => 'Activation key is required']);
                exit;
            }
            
            $result = $mlmData->verifyActivationKey($currentUser['id'], $activation_key);
            echo json_encode($result);
            break;
            
        case 'update_profile':
            // Update profile information
            $first_name = trim($_POST['first_name'] ?? '');
            $middle_name = trim($_POST['middle_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            
            if (empty($first_name) || empty($last_name) || empty($email)) {
                echo json_encode(['success' => false, 'message' => 'First name, last name, and email are required']);
                exit;
            }
            
            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                exit;
            }

            // Phone: digits, spaces, + - ( ) only; the column holds 20 characters
            if ($phone !== '' && (strlen($phone) > 20 || !preg_match('/^[0-9+\-\s()]+$/', $phone))) {
                echo json_encode(['success' => false, 'message' => 'Please enter a valid phone number (max 20 characters: digits, spaces, + and -).']);
                exit;
            }

            // Check if email is already taken by another user
            $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $checkStmt->execute([$email, $currentUser['id']]);
            if ($checkStmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Email is already taken by another user']);
                exit;
            }
            
            // Handle profile photo upload
            $photoPath = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['photo'];
                $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
                
                if (!in_array($file['type'], $allowedTypes)) {
                    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only images are allowed.']);
                    exit;
                }
                
                // Check file size (2MB max)
                if ($file['size'] > 2097152) {
                    echo json_encode(['success' => false, 'message' => 'File size exceeds 2MB limit']);
                    exit;
                }
                
                $uploadDir = __DIR__ . '/uploads/profile/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $fileName = 'profile_' . $currentUser['id'] . '_' . time() . '.' . $extension;
                $filePath = $uploadDir . $fileName;
                
                if (move_uploaded_file($file['tmp_name'], $filePath)) {
                    $photoPath = 'uploads/profile/' . $fileName;
                    
                    // Delete old photo if exists
                    $oldPhotoStmt = $db->prepare("SELECT photo FROM user_profiles WHERE user_id = ?");
                    $oldPhotoStmt->execute([$currentUser['id']]);
                    $oldPhoto = $oldPhotoStmt->fetchColumn();
                    if ($oldPhoto) {
                        // Check if old photo is in users/uploads/profile or super/uploads/profile
                        $oldPath1 = __DIR__ . '/' . $oldPhoto;
                        $oldPath2 = __DIR__ . '/../' . $oldPhoto;
                        if (file_exists($oldPath1)) {
                            @unlink($oldPath1);
                        } elseif (file_exists($oldPath2)) {
                            @unlink($oldPath2);
                        }
                    }
                }
            }
            
            // Update user_profiles
            if ($photoPath) {
                $stmt = $db->prepare("
                    UPDATE user_profiles 
                    SET first_name = ?, middle_name = ?, last_name = ?, phone = ?, photo = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$first_name, $middle_name, $last_name, $phone, $photoPath, $currentUser['id']]);
            } else {
                $stmt = $db->prepare("
                    UPDATE user_profiles 
                    SET first_name = ?, middle_name = ?, last_name = ?, phone = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$first_name, $middle_name, $last_name, $phone, $currentUser['id']]);
            }
            
            // Update users table email
            $emailStmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
            $emailStmt->execute([$email, $currentUser['id']]);
            
            // Update session email
            $_SESSION['email'] = $email;
            
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);
            break;
            
        case 'change_password':
            // Change user password
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                echo json_encode(['success' => false, 'message' => 'All fields are required']);
                exit;
            }
            
            // Validate password length
            if (strlen($newPassword) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
                exit;
            }
            
            // Validate passwords match
            if ($newPassword !== $confirmPassword) {
                echo json_encode(['success' => false, 'message' => 'New password and confirm password do not match']);
                exit;
            }
            
            // Get current user's password hash
            $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$currentUser['id']]);
            $user = $stmt->fetch();
            
            if (!$user) {
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit;
            }
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password_hash'])) {
                echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
                exit;
            }
            
            // Check if new password is same as current password
            if (password_verify($newPassword, $user['password_hash'])) {
                echo json_encode(['success' => false, 'message' => 'New password must be different from current password']);
                exit;
            }
            
            // Hash new password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password
            $updateStmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $updateStmt->execute([$newPasswordHash, $currentUser['id']]);
            
            echo json_encode(['success' => true, 'message' => 'Password changed successfully!']);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (PDOException $e) {
    error_log("Setup action error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}





