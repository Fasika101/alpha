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
 *  - Members whose paid Direct + Team Building commission reaches a level in
 *    renewal_commission_tiers pay that level's reactivation fee instead.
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
        // Charge by commission received (levels are in renewal_commission_tiers)
        'commission_fees_enabled' => '1',
    ];
}

/** Fee levels from the "Former Members Account Reactivation" notice: [commission from, fee]. */
function renewalDefaultCommissionTiers() {
    return [[2000, 250], [4000, 350], [6000, 900], [8000, 1000], [10000, 1200], [15000, 2500], [20000, 2800], [25000, 3200]];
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

    $db->exec("CREATE TABLE IF NOT EXISTS renewal_commission_tiers (
        min_commission DECIMAL(12,2) NOT NULL PRIMARY KEY,
        fee DECIMAL(10,2) NOT NULL,
        late_fee DECIMAL(10,2) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Fill in the notice's levels once, so levels the admin removes do not come back
    $stmt->execute(['commission_tiers_seeded', '1']);
    if ($stmt->rowCount()) {
        $tier = $db->prepare("INSERT IGNORE INTO renewal_commission_tiers (min_commission, fee) VALUES (?, ?)");
        foreach (renewalDefaultCommissionTiers() as $t) $tier->execute($t);
    }

    // Commission total the fee was based on (NULL = normal package price)
    if (!$db->query("SHOW COLUMNS FROM subscription_renewals LIKE 'commission_total'")->fetch()) {
        $db->exec("ALTER TABLE subscription_renewals ADD COLUMN commission_total DECIMAL(12,2) NULL AFTER amount");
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

/**
 * Changes every time an approval is revoked. Member sessions remember the value they were allowed in with
 * ($_SESSION['renewal_ok']), so after a revoke every logged-in member is checked again on their next click.
 */
function renewalAccessStamp(PDO $db) {
    try {
        return 'ok:' . $db->query("SELECT setting_value FROM renewal_settings WHERE setting_key = 'access_stamp'")->fetchColumn();
    } catch (PDOException $e) {
        return 'ok:'; // table not created yet
    }
}

/**
 * Take back an approval. $newStatus 'pending' = review the same payment again,
 * 'rejected' = the member sees $reason and must submit a new payment. Returns false if it was not approved.
 */
function renewalRevoke(PDO $db, $id, $newStatus, $reason, $adminId) {
    if (!in_array($newStatus, ['pending', 'rejected'], true)) return false;
    // The member never sees the note of a pending request, so it can say what happened
    $note = $newStatus === 'pending' ? trim('Approval revoked. ' . $reason) : $reason;
    $stmt = $db->prepare("UPDATE subscription_renewals
        SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW()
        WHERE id = ? AND status = 'approved'");
    $stmt->execute([$newStatus, $note, $adminId, $id]);
    if (!$stmt->rowCount()) return false;

    $db->prepare("INSERT INTO renewal_settings (setting_key, setting_value) VALUES ('access_stamp', ?)
                  ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")->execute([bin2hex(random_bytes(8))]);
    return true;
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

/** Commission fee levels, lowest first. */
function renewalCommissionTiers(PDO $db) {
    renewalEnsureTables($db);
    return $db->query("SELECT min_commission, fee, late_fee FROM renewal_commission_tiers ORDER BY min_commission")
              ->fetchAll(PDO::FETCH_ASSOC);
}

/** Replace all levels. Each: ['min_commission' => float, 'fee' => float, 'late_fee' => float|null]. */
function renewalSaveCommissionTiers(PDO $db, array $tiers) {
    renewalEnsureTables($db);
    $db->beginTransaction();
    try {
        $db->exec("DELETE FROM renewal_commission_tiers");
        $stmt = $db->prepare("INSERT INTO renewal_commission_tiers (min_commission, fee, late_fee) VALUES (?, ?, ?)");
        foreach ($tiers as $t) $stmt->execute([$t['min_commission'], $t['fee'], $t['late_fee']]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * Commission already paid to members: ['direct', 'team', 'total'] per user id.
 * Direct commissions are saved with a blank type: process_weekly_commissions.php writes 'referral',
 * which is not in the column's ENUM. 'matching' is Team Building. The C Wallet (monthly commission)
 * and every other bonus are excluded, as the notice says.
 */
function renewalCommissionTotals(PDO $db, $userId = null) {
    $stmt = $db->prepare("SELECT user_id,
            SUM(IF(commission_type = 'matching', 0, amount)) AS direct,
            SUM(IF(commission_type = 'matching', amount, 0)) AS team,
            SUM(amount) AS total
        FROM commissions
        WHERE status = 'paid' AND commission_type IN ('', 'direct', 'matching')" .
        ($userId !== null ? " AND user_id = ?" : "") . "
        GROUP BY user_id");
    $stmt->execute($userId !== null ? [$userId] : []);
    $totals = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $totals[(int)$r['user_id']] = ['direct' => (float)$r['direct'], 'team' => (float)$r['team'], 'total' => (float)$r['total']];
    }
    return $totals;
}

/** Highest level the commission total has reached, or null when below the first level. */
function renewalTierFor(array $tiers, $total) {
    $match = null;
    foreach ($tiers as $t) {
        if ($total >= (float)$t['min_commission']) $match = $t;
    }
    return $match;
}

/** Fee of a level today (its late fee after the deadline, when one is set). */
function renewalTierFee(array $settings, array $tier, &$isLatePrice = null) {
    $isLatePrice = renewalIsLate($settings) && (float)$tier['late_fee'] > 0;
    return (float)($isLatePrice ? $tier['late_fee'] : $tier['fee']);
}

/** Every Platinum/Diamond member who is charged by commission, highest commission first. */
function renewalCommissionMembers(PDO $db, array $settings) {
    if ($settings['commission_fees_enabled'] !== '1') return [];
    $tiers = renewalCommissionTiers($db);
    $totals = renewalCommissionTotals($db);

    $stmt = $db->prepare("SELECT u.id, u.username, up.first_name, up.last_name, up.phone,
               (SELECT r.status FROM subscription_renewals r WHERE r.user_id = u.id AND r.cycle = ? ORDER BY r.id DESC LIMIT 1) AS renewal_status,
               (SELECT r.amount FROM subscription_renewals r WHERE r.user_id = u.id AND r.cycle = ? ORDER BY r.id DESC LIMIT 1) AS renewal_amount
        FROM users u
        LEFT JOIN user_profiles up ON up.user_id = u.id
        WHERE u.role <> 'admin' AND EXISTS (SELECT 1 FROM package_purchases pp
              WHERE pp.user_id = u.id AND pp.package_id IN (?, ?) AND pp.status IN ('approved','completed'))");
    $stmt->execute([$settings['cycle'], $settings['cycle'], RENEWAL_PLATINUM_PACKAGE_ID, RENEWAL_DIAMOND_PACKAGE_ID]);

    $members = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $commission = $totals[(int)$u['id']] ?? null;
        $tier = $commission ? renewalTierFor($tiers, $commission['total']) : null;
        if ($tier) $members[] = $u + ['commission' => $commission, 'tier' => $tier, 'fee' => renewalTierFee($settings, $tier)];
    }
    usort($members, fn($a, $b) => $b['commission']['total'] <=> $a['commission']['total']);
    return $members;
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
    $lateAmount = (float)$settings["{$pkg['package_key']}_{$type}_late"];

    // Members who received a lot of commission pay by commission level instead
    $commission = $tier = null;
    $tiers = [];
    if ($settings['commission_fees_enabled'] === '1') {
        $commission = renewalCommissionTotals($db, $userId)[(int)$userId] ?? null;
        $tiers = renewalCommissionTiers($db);
        $tier = $commission ? renewalTierFor($tiers, $commission['total']) : null;
        if ($tier) {
            $amount = renewalTierFee($settings, $tier, $isLatePrice);
            $lateAmount = (float)$tier['late_fee'];
        }
    }

    return $pkg + [
        'type'          => $type,
        'amount'        => $amount,
        'late_amount'   => $lateAmount > 0 ? $lateAmount : null,
        'is_late_price' => $isLatePrice,
        'commission'    => $commission,
        'tier'          => $tier,      // null = normal package price
        'tiers'         => $tiers,
        'settings'      => $settings,
        'latest'        => $latest,
    ];
}
