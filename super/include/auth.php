<?php
/**
 * Enhanced Super Admin Authentication with Security Features
 */

require_once __DIR__ . '/boot.php';
require_once __DIR__ . '/config.php';

class SuperAuth {
    private $connection;
    
    // Security constants
    const MAX_LOGIN_ATTEMPTS = 5;
    const LOCKOUT_TIME = 900; // 15 minutes
    const SESSION_TIMEOUT = 28800; // 8 hours
    
    public function __construct() {
        $this->connection = $GLOBALS['connection'];
    }
    
    /**
     * Enhanced login with rate limiting and security features
     */
    public function login($username, $password, $rememberMe = false) {
        try {
            // Check rate limiting
            if ($this->isAccountLocked($username)) {
                return ['success' => false, 'message' => 'Account temporarily locked. Please try again later.'];
            }
            
            // Get admin user
            $stmt = $this->connection->prepare("SELECT * FROM admin WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result->fetch_assoc();
            
            if ($admin) {
                // Check password - support both MD5 (legacy) and password_hash (new)
                $passwordValid = false;
                
                // Try password_verify first (new secure method)
                if (isset($admin['password_hash']) && !empty($admin['password_hash'])) {
                    $passwordValid = password_verify($password, $admin['password_hash']);
                }
                
                // Fallback to MD5 for legacy passwords
                if (!$passwordValid && isset($admin['password'])) {
                    if (md5($password) === $admin['password']) {
                        $passwordValid = true;
                        // Upgrade to password_hash on successful login
                        $this->upgradePassword($admin['id'], $password);
                    }
                }
                
                if ($passwordValid) {
                    // Clear failed attempts on successful login
                    $this->clearFailedAttempts($username);
                    
                    // Regenerate session ID to prevent session fixation
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        session_regenerate_id(true);
                    }
                    
                    // Set session
                    $_SESSION['adminid'] = $admin['id'];
                    $_SESSION['login'] = $admin['username'];
                    $_SESSION['admin_email'] = $admin['email'] ?? '';
                    $_SESSION['admin_name'] = $admin['full_name'] ?? '';
                    $_SESSION['logged_in'] = true;
                    $_SESSION['last_activity'] = time();
                    $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
                    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    
                    // Handle remember me
                    if ($rememberMe) {
                        $token = bin2hex(random_bytes(32));
                        $expiry = time() + (30 * 24 * 60 * 60); // 30 days
                        
                        // Store remember token in database
                        $hashedToken = hash('sha256', $token);
                        $stmt = $this->connection->prepare("
                            INSERT INTO admin_remember_tokens (admin_id, token, expires_at) 
                            VALUES (?, ?, FROM_UNIXTIME(?)) 
                            ON DUPLICATE KEY UPDATE token = ?, expires_at = FROM_UNIXTIME(?)
                        ");
                        $stmt->bind_param("isisi", $admin['id'], $hashedToken, $expiry, $hashedToken, $expiry);
                        $stmt->execute();
                        
                        // Set cookie (httpOnly, secure in production)
                        $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
                        setcookie('admin_remember_token', $token, $expiry, '/', '', $isSecure, true);
                    }
                    
                    return ['success' => true, 'message' => 'Login successful'];
                }
            }
            
            // Record failed attempt
            $this->recordFailedAttempt($username);
            return ['success' => false, 'message' => 'Invalid credentials'];
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed'];
        }
    }
    
    /**
     * Upgrade MD5 password to password_hash
     */
    private function upgradePassword($adminId, $plainPassword) {
        try {
            $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $this->connection->prepare("UPDATE admin SET password_hash = ? WHERE id = ?");
            $stmt->bind_param("si", $passwordHash, $adminId);
            $stmt->execute();
        } catch (Exception $e) {
            error_log("Password upgrade error: " . $e->getMessage());
        }
    }
    
    /**
     * Check if account is locked due to too many failed attempts
     */
    private function isAccountLocked($username) {
        $stmt = $this->connection->prepare("
            SELECT COUNT(*) as attempts, MAX(attempted_at) as last_attempt 
            FROM admin_login_attempts 
            WHERE username = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        $lockoutTime = self::LOCKOUT_TIME;
        $stmt->bind_param("si", $username, $lockoutTime);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result && $result['attempts'] >= self::MAX_LOGIN_ATTEMPTS) {
            return true;
        }
        return false;
    }
    
    /**
     * Record failed login attempt
     */
    private function recordFailedAttempt($username) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $this->connection->prepare("INSERT INTO admin_login_attempts (username, ip_address, attempted_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ss", $username, $ip);
        $stmt->execute();
    }
    
    /**
     * Clear failed attempts on successful login
     */
    private function clearFailedAttempts($username) {
        $stmt = $this->connection->prepare("DELETE FROM admin_login_attempts WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
    }
    
    /**
     * True only for a session created by the admin login. The member portal shares the same
     * session and also sets logged_in, so logged_in alone does not mean admin.
     */
    private function hasAdminSession() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true && !empty($_SESSION['adminid']);
    }
    
    /**
     * Validate session security
     * Note: This method checks session data directly to avoid infinite loops
     */
    public function validateSession() {
        // Check if session is set (don't call isLoggedIn() to avoid infinite loop)
        if (!$this->hasAdminSession()) {
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > self::SESSION_TIMEOUT)) {
            $this->logout();
            return false;
        }
        
        // Check IP address (optional - can be disabled for users with dynamic IPs)
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== ($_SERVER['REMOTE_ADDR'] ?? '')) {
            // Log suspicious activity
            error_log("IP address mismatch for admin: " . ($_SESSION['adminid'] ?? 'unknown'));
            // Optionally logout: $this->logout(); return false;
        }
        
        // Update last activity
        $_SESSION['last_activity'] = time();
        return true;
    }
    
    /**
     * Check if user is logged in (enhanced)
     */
    public function isLoggedIn() {
        // Check session
        if ($this->hasAdminSession()) {
            return $this->validateSession();
        }
        
        // Check remember me token
        if (isset($_COOKIE['admin_remember_token'])) {
            return $this->validateRememberToken($_COOKIE['admin_remember_token']);
        }
        
        return false;
    }
    
    /**
     * Validate remember me token
     */
    private function validateRememberToken($token) {
        $hashedToken = hash('sha256', $token);
        $stmt = $this->connection->prepare("
            SELECT a.* FROM admin a
            INNER JOIN admin_remember_tokens rt ON a.id = rt.admin_id
            WHERE rt.token = ? AND rt.expires_at > NOW()
        ");
        $stmt->bind_param("s", $hashedToken);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        
        if ($admin) {
            // Regenerate session
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['adminid'] = $admin['id'];
            $_SESSION['login'] = $admin['username'];
            $_SESSION['admin_email'] = $admin['email'] ?? '';
            $_SESSION['admin_name'] = $admin['full_name'] ?? '';
            $_SESSION['logged_in'] = true;
            $_SESSION['last_activity'] = time();
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
            return true;
        }
        
        // Invalid token, clear cookie
        setcookie('admin_remember_token', '', time() - 3600, '/');
        return false;
    }
    
    /**
     * Require login - redirect if not logged in (enhanced)
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: auth-login.php');
            exit();
        }
    }
    
    /**
     * Get current admin data
     */
    public function getCurrentAdmin() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['adminid'] ?? null,
            'username' => $_SESSION['login'] ?? null,
            'email' => $_SESSION['admin_email'] ?? null,
            'full_name' => $_SESSION['admin_name'] ?? null
        ];
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validate CSRF token
     */
    public function validateCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Enhanced logout
     */
    public function logout() {
        // Clear remember token
        if (isset($_COOKIE['admin_remember_token'])) {
            $hashedToken = hash('sha256', $_COOKIE['admin_remember_token']);
            $stmt = $this->connection->prepare("DELETE FROM admin_remember_tokens WHERE token = ?");
            $stmt->bind_param("s", $hashedToken);
            $stmt->execute();
            setcookie('admin_remember_token', '', time() - 3600, '/');
        }
        
        session_unset();
        session_destroy();
        return true;
    }
}

// Initialize auth
$superAuth = new SuperAuth();
?>

