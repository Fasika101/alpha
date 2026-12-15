<?php
/**
 * API Endpoint for Processing User Ranks
 * Called by Super Admin > Rank Processing (rank_processing.php)
 *
 * Uses the in-memory rank engine (users/config/rank_engine.php): the whole tree
 * is calculated bottom-up in one pass, so it finishes in seconds instead of
 * timing out. Rules: see rank_engine.php (also used by MLMData::calculateUserRank()).
 */

require_once __DIR__ . '/../include/boot.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../include/config.php';
require_once '../../users/config/config.php';
require_once '../../users/config/rank_engine.php';

header('Content-Type: application/json');

try {
    // Check if admin is logged in
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || empty($_SESSION['adminid'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
        exit;
    }

    set_time_limit(300);
    $mode = $_POST['mode'] ?? 'all';
    $specificUserId = trim($_POST['user_id'] ?? '');

    $db = getDB();
    rankEngineEnsureIndexes($db);

    $output = [];
    $output[] = "Starting rank processing...\n";
    $output[] = "Mode: $mode\n";

    // Which users to save
    $onlyIds = null;
    if ($mode === 'specific') {
        $stmt = $db->prepare("SELECT id, username FROM users WHERE id = ? OR username = ?");
        $stmt->execute([$specificUserId, $specificUserId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        $onlyIds = [(int)$user['id']];
        $output[] = "Processing specific user: {$user['username']} (ID: {$user['id']})\n";
    } elseif ($mode === 'missing') {
        $onlyIds = array_map('intval', $db->query("
            SELECT u.id FROM users u
            WHERE u.id NOT IN (SELECT user_id FROM user_ranks WHERE user_id IS NOT NULL)
        ")->fetchAll(PDO::FETCH_COLUMN));
        $output[] = "Found " . count($onlyIds) . " users without ranks\n";
    }

    $start = microtime(true);
    $ranks = rankEngineComputeAll($db);
    $total = $onlyIds === null ? count($ranks) : count($onlyIds);
    $output[] = "Calculated ranks for " . count($ranks) . " users, active and inactive (bottom-up)\n";

    $db->beginTransaction();
    $saved = rankEngineSave($db, $ranks, $onlyIds);
    $db->commit();

    // Summary per rank (for the users in scope)
    $perRank = [];
    foreach (($onlyIds === null ? array_keys($ranks) : $onlyIds) as $id) {
        if (isset($ranks[$id])) {
            $perRank[$ranks[$id]['rank']] = ($perRank[$ranks[$id]['rank']] ?? 0) + 1;
        }
    }

    foreach ($saved['changes'] as $c) {
        $verb = $c['old_rank'] === 'None' ? 'Created rank for' : 'Updated';
        $output[] = "$verb user {$c['user_id']} ({$c['username']}): {$c['old_rank']} → {$c['new_rank']} (Level {$c['level']}, " . number_format($c['points'], 2) . " points)\n";
    }

    $output[] = "\n" . str_repeat("=", 50) . "\n";
    $output[] = "Processing complete in " . round(microtime(true) - $start, 2) . "s!\n";
    $output[] = "Updated: {$saved['updated']} users\n";
    $output[] = "Created: {$saved['created']} users\n";
    $output[] = "Unchanged: {$saved['unchanged']} users\n";
    $output[] = "Rank changes: " . count($saved['changes']) . "\n";
    $output[] = "Total processed: $total users\n";
    $output[] = "\nRank totals:\n";
    foreach (RANK_ENGINE_LEVELS as $name) {
        if (!empty($perRank[$name])) $output[] = "  - $name: {$perRank[$name]}\n";
    }

    echo json_encode([
        'success' => true,
        'updated' => $saved['updated'],
        'created' => $saved['created'],
        'errors' => 0,
        'total' => $total,
        'rank_changes' => $saved['changes'],
        'output' => implode('', $output)
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log('process_ranks error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
