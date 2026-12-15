# Enhanced Authentication System for Super Admin

## Overview
This enhanced authentication system provides improved security features for the Super Admin panel, including rate limiting, session management, password security, and more.

## Features

### Security Enhancements
- ✅ **Rate Limiting**: Maximum 5 failed login attempts
- ✅ **Account Lockout**: 15-minute lockout after max attempts
- ✅ **Session Timeout**: 8-hour automatic session expiration
- ✅ **Session Regeneration**: Prevents session fixation attacks
- ✅ **Remember Me**: Secure token-based "remember me" functionality
- ✅ **Password Upgrade**: Automatic migration from MD5 to bcrypt
- ✅ **IP Tracking**: Optional IP address validation
- ✅ **CSRF Protection**: Token generation and validation methods

### Password Security
- Supports both legacy MD5 passwords and modern bcrypt hashing
- Automatically upgrades MD5 passwords to bcrypt on login
- Uses `password_hash()` and `password_verify()` for new passwords

## Installation

### Step 1: Create Database Tables
Run the setup script to create the necessary tables:

```
http://your-domain.com/super/include/setup_auth_tables.php
```

Or manually run the SQL file:
```
super/include/create_auth_tables.sql
```

### Step 2: Files Updated
The following files have been updated to use the new authentication system:

- `super/include/auth.php` - Main authentication class
- `super/include/require_auth.php` - Helper for protected pages
- `super/auth-login.php` - Login page with enhanced security
- `super/auth-logout.php` - Enhanced logout
- `super/index.php` - Dashboard with auth check
- `super/include/action.php` - Action handler with auth
- All protected pages now use `require_auth.php`

## Usage

### In Protected Pages
Simply include the auth helper at the top of your PHP files:

```php
<?php
include 'header.php';
require_once 'include/require_auth.php';
// Your page content here
?>
```

### In Login Forms
The login form now supports "Remember Me" functionality:

```php
<form method="post">
    <input type="text" name="username" required>
    <input type="password" name="password" required>
    <input type="checkbox" name="remember"> Remember me
    <button type="submit" name="login">Login</button>
</form>
```

### Programmatic Usage
```php
require_once 'include/auth.php';

// Check if logged in
if ($superAuth->isLoggedIn()) {
    // User is authenticated
}

// Get current admin
$admin = $superAuth->getCurrentAdmin();

// Generate CSRF token
$token = $superAuth->generateCSRFToken();

// Validate CSRF token
if ($superAuth->validateCSRFToken($_POST['csrf_token'])) {
    // Token is valid
}
```

## Database Tables

### `admin_login_attempts`
Tracks failed login attempts for rate limiting.

### `admin_remember_tokens`
Stores secure tokens for "Remember Me" functionality.

### `admin` table updates
- Added `password_hash` column for bcrypt passwords
- Legacy `password` column (MD5) still supported for backward compatibility

## Configuration

Security constants can be modified in `super/include/auth.php`:

```php
const MAX_LOGIN_ATTEMPTS = 5;      // Max failed attempts
const LOCKOUT_TIME = 900;          // Lockout duration (seconds)
const SESSION_TIMEOUT = 28800;     // Session timeout (seconds)
```

## Migration Notes

### Existing Passwords
- Existing MD5 passwords will continue to work
- Passwords are automatically upgraded to bcrypt on first login
- Old MD5 passwords are not deleted (for backup/recovery)

### Session Data
The new system stores additional session data:
- `adminid` - Admin ID
- `login` - Username
- `admin_email` - Email address
- `admin_name` - Full name
- `logged_in` - Login status
- `last_activity` - Last activity timestamp
- `ip_address` - IP address (optional)
- `user_agent` - User agent string

## Security Best Practices

1. **Delete Setup Files**: Remove `setup_auth_tables.php` after installation
2. **Use HTTPS**: Enable HTTPS in production for secure cookie transmission
3. **Regular Updates**: Keep PHP and MySQL updated
4. **Strong Passwords**: Enforce strong password policies
5. **Monitor Logs**: Check `admin_login_attempts` for suspicious activity

## Troubleshooting

### "Account temporarily locked"
- Wait 15 minutes or clear `admin_login_attempts` table
- Check `LOCKOUT_TIME` constant

### "Session expired"
- Default timeout is 8 hours
- Adjust `SESSION_TIMEOUT` if needed
- Use "Remember Me" for longer sessions

### Password not working
- Check if password was upgraded from MD5
- Verify `password_hash` column exists
- Check database connection

## Support

For issues or questions, check:
- Error logs in `super/error_log`
- Database connection in `super/include/config.php`
- Session configuration in PHP settings

