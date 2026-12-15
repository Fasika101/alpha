# Password Reset Deployment Checklist

## Files to Upload

### Core Password Reset Files
1. **users/forgot-password.php** - Request password reset page
2. **users/reset-password.php** - Verify code and set new password page
3. **users/config/password_reset_helper.php** - All password reset functions

### Configuration Files
4. **users/config/config.php** - Database configuration (if not already uploaded)
5. **users/secret/email_config.php** - Email SMTP configuration
   - ⚠️ **IMPORTANT**: Contains sensitive credentials - ensure it's not publicly accessible

### Dependencies
6. **users/vendor/** - PHPMailer library (if not already uploaded)
   - Or ensure PHPMailer is installed via Composer on server

### Logs Directory (Create if doesn't exist)
7. **users/logs/** - Directory for error logs
   - Create directory: `users/logs/`
   - Set permissions: 755 or 775
   - File will be auto-created: `users/logs/password_reset_email_errors.log`

### Optional Setup File
8. **users/config/create_password_reset_table.php** - Run once to create table (optional, can use SQL directly)

---

## Database Tables

### Required Table: `password_reset_codes`

**SQL to create table:**
```sql
CREATE TABLE IF NOT EXISTS password_reset_codes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    email VARCHAR(100) NOT NULL,
    reset_code VARCHAR(10) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_email (email),
    INDEX idx_reset_code (reset_code),
    INDEX idx_expires_at (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Or run:** `users/config/create_password_reset_table.php` once via browser

### Required Existing Tables
- **users** - Must exist (for user_id foreign key)
- **user_profiles** - Used to get user's name for email (optional, but recommended)

---

## File Structure on Server

```
users/
├── forgot-password.php          ✅ Upload
├── reset-password.php            ✅ Upload
├── config/
│   ├── config.php                ✅ Upload (if not exists)
│   ├── password_reset_helper.php ✅ Upload
│   └── create_password_reset_table.php (optional)
├── secret/
│   └── email_config.php         ✅ Upload (⚠️ contains credentials)
├── logs/                         ✅ Create directory
│   └── password_reset_email_errors.log (auto-created)
└── vendor/
    └── phpmailer/                 ✅ Upload (if not exists)
        └── phpmailer/
            └── src/
                └── PHPMailer.php
```

---

## Deployment Steps

### 1. Upload Files
Upload all files listed above to your server maintaining the directory structure.

### 2. Create Database Table
Run the SQL query above or visit `users/config/create_password_reset_table.php` once.

### 3. Configure Email Settings
Edit `users/secret/email_config.php` and verify:
- SMTP host: `mail.alphaplanetbridge.com`
- Port: `587` (or `465` if 587 doesn't work)
- Encryption: `tls` (or `ssl` if using port 465)
- Username: `no-reply@alphaplanetbridge.com`
- Password: (the mailbox password; kept only in `users/secret/email_config.php`, not in git)

### 4. Set Permissions
```bash
chmod 755 users/logs/
chmod 644 users/logs/password_reset_email_errors.log
chmod 600 users/secret/email_config.php  # Protect credentials
```

### 5. Test
1. Visit: `https://yourdomain.com/users/forgot-password.php`
2. Enter an email address
3. Check email for reset code
4. Enter code at: `https://yourdomain.com/users/reset-password.php`
5. Set new password

### 6. Check Error Logs
If issues occur, check: `users/logs/password_reset_email_errors.log`

---

## Quick Upload Checklist

- [ ] `users/forgot-password.php`
- [ ] `users/reset-password.php`
- [ ] `users/config/password_reset_helper.php`
- [ ] `users/config/config.php` (if needed)
- [ ] `users/secret/email_config.php` (update credentials)
- [ ] `users/vendor/phpmailer/` (if not already on server)
- [ ] Create `users/logs/` directory
- [ ] Create `password_reset_codes` table in database
- [ ] Set proper file permissions
- [ ] Test password reset flow

---

## Notes

- The `users/secret/email_config.php` file contains sensitive credentials - ensure it's protected
- The logs directory must be writable by the web server
- PHPMailer must be installed (via Composer or manual upload)
- Email sending will only work on the live server (not localhost due to SMTP restrictions)

