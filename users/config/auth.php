<?php
/**
 * MLM System Authentication
 */

require_once 'config.php';

class MLMAuth {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Login user with username and password
     */
    public function login($username, $password) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Check if account is active
                if ($user['status'] !== 'active') {
                    return ['success' => false, 'message' => 'Account is ' . $user['status']];
                }
                
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['status'] = $user['status'];
                $_SESSION['logged_in'] = true;
                $_SESSION['last_activity'] = time();
                unset($_SESSION['renewal_ok']); // re-check subscription renewal on every login
                
                return ['success' => true, 'message' => 'Login successful'];
            }
            return ['success' => false, 'message' => 'Invalid credentials'];
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed'];
        }
    }
    
    /**
     * Register new member
     */
    public function register($data) {
        try {
            // Check if username or email exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$data['username'], $data['email']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Username or email already exists'];
            }
            
            // Validate sponsor if provided
            if (!empty($data['sponsor_id'])) {
                $stmt = $this->db->prepare("SELECT id FROM users WHERE id = ? AND status = 'active'");
                $stmt->execute([$data['sponsor_id']]);
                if (!$stmt->fetch()) {
                    return ['success' => false, 'message' => 'Invalid sponsor ID'];
                }
            }
            
            // Hash password
            $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password_hash, sponsor_id) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$data['username'], $data['email'], $passwordHash, $data['sponsor_id'] ?? null])) {
                $userId = $this->db->lastInsertId();
                
                // Create profile
                $stmt = $this->db->prepare("INSERT INTO user_profiles (user_id, first_name, last_name) VALUES (?, ?, ?)");
                $stmt->execute([$userId, $data['first_name'], $data['last_name']]);
                
                // Create wallet with signup bonus
                $stmt = $this->db->prepare("INSERT INTO wallets (user_id, balance) VALUES (?, 0)");
                $stmt->execute([$userId]);
                
                // Assign default rank
                $stmt = $this->db->prepare("INSERT INTO user_ranks (user_id, rank_id, rank_title, points) VALUES (?, ?, 'Bronze', ?)");
                $stmt->execute([$userId, DEFAULT_RANK_ID, SIGNUP_BONUS_POINTS]);
                
                // Add signup bonus activity
                $stmt = $this->db->prepare("INSERT INTO activities (user_id, activity_type, activity_message) VALUES (?, 'achievement', 'Welcome bonus: ' . ? . ' points added')");
                $stmt->execute([$userId, SIGNUP_BONUS_POINTS]);
                
                return ['success' => true, 'message' => 'Registration successful', 'user_id' => $userId];
            }
            return ['success' => false, 'message' => 'Registration failed'];
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }
    
    /**
     * Logout current user
     */
    public function logout() {
        session_unset();
        session_destroy();
        return true;
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Require login - redirect if not logged in
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? null,
            'email' => $_SESSION['email'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'status' => $_SESSION['status'] ?? null
        ];
    }
    
    /**
     * Get user profile with rank info
     */
    public function getUserProfile($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*, up.first_name, up.last_name, up.phone, up.photo,
                       ur.rank_title, ur.points, ur.personal_volume, ur.group_volume, ur.recruit_count,
                       m.rank_name, m.rank_level, m.commission_rate, w.balance
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN user_ranks ur ON u.id = ur.user_id
                LEFT JOIN mlm_ranks m ON ur.rank_id = m.id
                LEFT JOIN wallets w ON u.id = w.user_id
                WHERE u.id = ?
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get user profile error: " . $e->getMessage());
            return null;
        }
    }
}

// Initialize auth
$mlmAuth = new MLMAuth();

/**
 * Subscription renewal gate (Platinum / Diamond distributors).
 * Until their renewal payment is approved by the super admin, these members
 * can only see renewal.php (and log out).
 */
require_once __DIR__ . '/renewal.php';
$renewalStamp = $mlmAuth->isLoggedIn() ? renewalAccessStamp(getDB()) : null;
if ($renewalStamp !== null && ($_SESSION['renewal_ok'] ?? null) !== $renewalStamp) {
    $renewalScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!in_array($renewalScript, ['renewal.php', 'logout.php'], true)) {
        $renewalNeeded = null;
        try {
            $renewalNeeded = renewalRequirement(getDB(), $_SESSION['user_id'], $_SESSION['role'] ?? null);
        } catch (Exception $e) {
            error_log('Renewal check error: ' . $e->getMessage());
        }
        if ($renewalNeeded === null) {
            $_SESSION['renewal_ok'] = $renewalStamp;
        } else {
            $renewalDir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
            $renewalUrl = in_array($renewalDir, ['api', 'config'], true) ? '../renewal.php' : 'renewal.php';
            if ($renewalDir === 'api' || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'renewal_required' => true, 'redirect' => $renewalUrl,
                                  'message' => 'Your membership renewal is required before you can continue.']);
                exit();
            }
            header('Location: ' . $renewalUrl);
            exit();
        }
    }
}
?>
