<?php
/**
 * Subscription (membership) renewal for Platinum and Diamond distributors.
 *
 * Members who bought the Platinum or Diamond package must pay a renewal fee
 * to a company bank account, upload a screenshot, and wait for a super admin
 * to approve it before they can use the member area again.
 *
 *  - NEW distributor: has never received company commissions or bonuses.
 *  - OLD distributor: has received commissions / team-building bonuses.
 *
 * Shared by the member portal (PDO) and the super admin panel (PDO too, via
 * renewalPdo()).
 */

if (!defined('RENEWAL_PLATINUM_PACKAGE_ID')) {
    define('RENEWAL_PLATINUM_PACKAGE_ID', 15);
    define('RENEWAL_DIAMOND_PACKAGE_ID', 16);
}

/** Default settings, written to renewal_settings the first time. */
function renewalDefaultSettings() {
    return [
        'enabled'            => '1',
        'cycle'              => '2026',          // approvals count for this cycle only
        'deadline'           => '2026-12-31',    // last day of the normal price
        'platinum_new'       => '19',
        'platinum_old'       => '38',
        'diamond_new'        => '38',
        'diamond_old'        => '76',
        // Prices after the deadline (empty = not yet decided by the admin)
        'platinum_new_late'  => '',
        'platinum_old_late'  => '',
        'diamond_new_late'   => '',
        'diamond_old_late'   => '',
    ];
}

/** Create tables if they do not exist yet. Cheap; runs once per request at most. */
function renewalEnsureTables(PDO $db) {
    static $done = false;
    if ($done) return;
    $done = true;

    $db->exec("CREATE TABLE IF NOT EXISTS subscription_renewals (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        package_id INT NOT NULL,
        package_name VARCHAR(100) NOT NULL,
        distributor_type ENUM('new','old') NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        cycle VARCHAR(20) NOT NULL,
        account_id INT NULL,
        transaction_ref VARCHAR(100) NULL,
        payment_screenshot VARCHAR(255) NOT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        admin_notes TEXT NULL,
        reviewed_by INT NULL,
        reviewed_at TIMESTAMP NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_user_cycle (user_id, cycle),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->exec("CREATE TABLE IF NOT EXISTS renewal_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value VARCHAR(255) NOT NULL DEFAULT '',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $db->prepare("INSERT IGNORE INTO renewal_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach (renewalDefaultSettings() as $k => $v) {
        $stmt->execute([$k, $v]);
    }
}

function renewalGetSettings(PDO $db) {
    renewalEnsureTables($db);
    $settings = renewalDefaultSettings();
    foreach ($db->query("SELECT setting_key, setting_value FROM renewal_settings") as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function renewalSaveSettings(PDO $db, array $values) {
    renewalEnsureTables($db);
    $allowed = array_keys(renewalDefaultSettings());
    $stmt = $db->prepare("INSERT INTO renewal_settings (setting_key, setting_value) VALUES (?, ?)
                          ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($values as $k => $v) {
        if (in_array($k, $allowed, true)) {
            $stmt->execute([$k, trim((string)$v)]);
        }
    }
}

/** True once the normal-price deadline has passed. */
function renewalIsLate(array $settings) {
    $deadline = strtotime(($settings['deadline'] ?: '2026-12-31') . ' 23:59:59');
    return time() > $deadline;
}

/** Amount a member owes, given package key ('platinum'|'diamond') and type ('new'|'old'). */
function renewalPrice(array $settings, $packageKey, $type, &$isLatePrice = null) {
    $base = (float)($settings["{$packageKey}_{$type}"] ?? 0);
    $late = $settings["{$packageKey}_{$type}_late"] ?? '';
    $isLatePrice = false;
    if (renewalIsLate($settings) && $late !== '' && (float)$late > 0) {
        $isLatePrice = true;
        return (float)$late;
    }
    return $base;
}

/**
 * Which renewal package applies to a user: Diamond wins over Platinum.
 * Returns ['package_id','package_key','package_label'] or null.
 */
function renewalUserPackage(PDO $db, $userId) {
    $stmt = $db->prepare("SELECT package_id FROM package_purchases
                          WHERE user_id = ? AND package_id IN (?, ?) AND status IN ('approved','completed')
                          ORDER BY package_id = ? DESC LIMIT 1");
    $stmt->execute([$userId, RENEWAL_PLATINUM_PACKAGE_ID, RENEWAL_DIAMOND_PACKAGE_ID, RENEWAL_DIAMOND_PACKAGE_ID]);
    $pid = $stmt->fetchColumn();
    if (!$pid) return null;
    $pid = (int)$pid;
    return $pid === RENEWAL_DIAMOND_PACKAGE_ID
        ? ['package_id' => $pid, 'package_key' => 'diamond',  'package_label' => 'Diamond Distributor']
        : ['package_id' => $pid, 'package_key' => 'platinum', 'package_label' => 'Platinum Distributor'];
}

/** 'old' if the user ever received company commissions or bonuses, else 'new'. */
function renewalDistributorType(PDO $db, $userId) {
    $stmt = $db->prepare("SELECT
        EXISTS(SELECT 1 FROM commissions c WHERE c.user_id = ? AND c.status IN ('approved','paid'))
        OR EXISTS(SELECT 1 FROM c_wallet cw WHERE cw.user_id = ? AND cw.amount > 0)
        OR EXISTS(SELECT 1 FROM wallet_transactions wt JOIN wallets w ON w.id = wt.wallet_id
                  WHERE w.user_id = ? AND wt.transaction_type = 'commission')");
    $stmt->execute([$userId, $userId, $userId]);
    return $stmt->fetchColumn() ? 'old' : 'new';
}

/** Latest renewal request of a user in the given cycle (or null). */
function renewalLatestRequest(PDO $db, $userId, $cycle) {
    $stmt = $db->prepare("SELECT * FROM subscription_renewals WHERE user_id = ? AND cycle = ?
                          ORDER BY id DESC LIMIT 1");
    $stmt->execute([$userId, $cycle]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * Dates of the member's yearly subscription, from their last approved payment (any cycle).
 * Returns null when no payment was ever approved, otherwise
 * ['verified_at' => admin approval, 'expires_at' => one year later, 'expired' => bool].
 */
function renewalSubscriptionDates(PDO $db, $userId) {
    renewalEnsureTables($db);
    $stmt = $db->prepare("SELECT reviewed_at FROM subscription_renewals
                          WHERE user_id = ? AND status = 'approved' AND reviewed_at IS NOT NULL
                          ORDER BY reviewed_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    $verifiedAt = $stmt->fetchColumn();
    if (!$verifiedAt) return null;

    $expiresAt = date('Y-m-d', strtotime($verifiedAt . ' +1 year'));
    return ['verified_at' => $verifiedAt, 'expires_at' => $expiresAt, 'expired' => $expiresAt < date('Y-m-d')];
}

/**
 * Full renewal status for a user.
 * Returns null when the user does not need to renew (not Platinum/Diamond,
 * feature disabled, admin, or already approved this cycle).
 */
function renewalRequirement(PDO $db, $userId, $role = null) {
    if ($role === 'admin') return null;
    $settings = renewalGetSettings($db);
    if ($settings['enabled'] !== '1') return null;

    $pkg = renewalUserPackage($db, $userId);
    if (!$pkg) return null;

    $latest = renewalLatestRequest($db, $userId, $settings['cycle']);
    if ($latest && $latest['status'] === 'approved') return null;

    $type = renewalDistributorType($db, $userId);
    $isLatePrice = false;
    $amount = renewalPrice($settings, $pkg['package_key'], $type, $isLatePrice);

    return $pkg + [
        'type'          => $type,
        'amount'        => $amount,
        'is_late_price' => $isLatePrice,
        'settings'      => $settings,
        'latest'        => $latest,
    ];
}
