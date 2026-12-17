<?php
/**
 * Rank engine: the ONE place where rank rules live.
 *
 * Used by Super Admin > Rank Processing (super/api/process_ranks.php) and by
 * MLMData::calculateUserRank() on member pages. The whole placement tree
 * (users.position_id) is loaded once and computed bottom-up in one pass.
 *
 * LEGS: a user's legs are their 4 direct children (position_id), whatever
 * their status. A leg is the direct child plus everyone below them, at any
 * depth, active or inactive. Inactive members count like anyone else.
 *
 * RANK RULES:
 *   No Rank (0)             - no package purchase (any status)
 *   Entry Level (1)         - has a package, but personal points < 5,000
 *                             or does not meet Distributor
 *   Distributor (2)         - personal points >= 5,000 AND exactly 4 direct children
 *                             AND in each leg, the direct child, or if not
 *                             someone below them, has >= 200 points
 *   Regional Director (3)   - Distributor AND each leg has someone (the direct child
 *                             or anyone below) with rank Distributor OR HIGHER
 *   National Director (4)   - ... each leg has Regional Director or higher
 *   International Dir. (5)  - ... each leg has National Director or higher
 *   Global Ambassador (6)   - ... each leg has International Director or higher
 *   Royal Crown Diamond (7) - ... each leg has Global Ambassador or higher
 *   Presidential Amb. (8)   - ... each leg has Royal Crown Diamond or higher
 *
 * Users without a row in `points` get No Rank and are not saved (as before).
 * To change the rank system, change RANK_ENGINE_LEVELS and rankEngineDecide().
 */

const RANK_ENGINE_LEVELS = [
    0 => 'No Rank',
    1 => 'Entry Level',
    2 => 'Distributor',
    3 => 'Regional Director',
    4 => 'National Director',
    5 => 'International Director',
    6 => 'Global Ambassador',
    7 => 'Royal Crown Diamond',
    8 => 'Presidential Ambassador',
];
const RANK_ENGINE_MIN_POINTS = 5000;   // personal points needed for Distributor and every rank above it
const RANK_ENGINE_LEG_POINTS = 200;    // points someone in each leg needs for Distributor

/** Make sure downline lookups (users.position_id) are indexed. */
function rankEngineEnsureIndexes(PDO $db) {
    $has = $db->query("SHOW INDEX FROM users WHERE Column_name = 'position_id'")->fetch();
    if (!$has) {
        $db->exec("ALTER TABLE users ADD INDEX idx_position_id (position_id)");
    }
}

/**
 * Compute ranks for all users (any status).
 * @param array|null $tree if given, filled with the loaded tree (users, children, legBest, legPoints)
 * @return array userId => ['rank','level','points','save','legs','legs_qualified']
 */
function rankEngineComputeAll(PDO $db, &$tree = null) {
    // ---- Load everything once ----
    $users = []; // id => ['parent' => id|null, 'points' => float|null, 'has_package' => bool]
    $stmt = $db->query("SELECT u.id, u.position_id, p.total_points,
                               EXISTS(SELECT 1 FROM package_purchases pp WHERE pp.user_id = u.id) AS has_package
                        FROM users u
                        LEFT JOIN points p ON p.user_id = u.id");
    foreach ($stmt as $r) {
        $users[(int)$r['id']] = [
            'parent'      => $r['position_id'] !== null ? (int)$r['position_id'] : null,
            'points'      => $r['total_points'] !== null ? (float)$r['total_points'] : null,
            'has_package' => (bool)$r['has_package'],
        ];
    }

    $children = [];
    foreach ($users as $id => $u) {
        if ($u['parent'] !== null && $u['parent'] !== $id && isset($users[$u['parent']])) {
            $children[$u['parent']][] = $id;
        }
    }

    // ---- Order: deepest first (BFS from roots, cycle safe) ----
    $order = [];
    $seen = [];
    $queue = [];
    foreach ($users as $id => $u) {
        if ($u['parent'] === null || $u['parent'] === $id || !isset($users[$u['parent']])) {
            $queue[] = $id;
        }
    }
    for ($i = 0; $i < count($queue); $i++) {
        $id = $queue[$i];
        if (isset($seen[$id])) continue;
        $seen[$id] = true;
        $order[] = $id;
        foreach ($children[$id] ?? [] as $c) {
            if (!isset($seen[$c])) $queue[] = $c;
        }
    }
    foreach ($users as $id => $u) {       // users stuck in a placement loop
        if (!isset($seen[$id])) $order[] = $id;
    }
    $order = array_reverse($order);       // leaves first

    // ---- Compute bottom-up ----
    // legBest[id]   = highest rank level of this user OR anyone below them
    // legPoints[id] = highest points of this user OR anyone below them
    $result = [];
    $legBest = [];
    $legPoints = [];
    foreach ($order as $id) {
        $kids = $children[$id] ?? [];
        $result[$id] = rankEngineDecide($users[$id], $kids, $legBest, $legPoints);
        $best = $result[$id]['level'];
        $pts = (float)($users[$id]['points'] ?? 0);
        foreach ($kids as $c) {
            $best = max($best, $legBest[$c] ?? 0);
            $pts = max($pts, $legPoints[$c] ?? 0);
        }
        $legBest[$id] = $best;
        $legPoints[$id] = $pts;
    }
    $tree = ['users' => $users, 'children' => $children, 'legBest' => $legBest, 'legPoints' => $legPoints];
    return $result;
}

/** The rank rules for one user. $legBest / $legPoints are already filled for all children. */
function rankEngineDecide(array $user, array $kids, array $legBest, array $legPoints) {
    $points = $user['points'];
    $make = function ($level, $save = true, $qualified = 0) use ($points, $kids) {
        return ['rank' => RANK_ENGINE_LEVELS[$level], 'level' => $level, 'points' => (float)($points ?? 0),
                'save' => $save, 'legs' => count($kids), 'legs_qualified' => $qualified];
    };

    if ($points === null) return $make(0, false);   // no row in `points`
    if (!$user['has_package']) return $make(0);
    if ($points < RANK_ENGINE_MIN_POINTS) return $make(1);

    // Distributor: exactly 4 legs, each with someone (child or below) having >= 200 points
    $qualified = 0;
    foreach ($kids as $c) {
        if (($legPoints[$c] ?? 0) >= RANK_ENGINE_LEG_POINTS) $qualified++;
    }
    if (count($kids) !== 4 || $qualified < 4) return $make(1, true, $qualified);

    // Higher ranks: each leg must contain the previous rank or higher
    $level = 2;
    while ($level < 8) {
        foreach ($kids as $c) {
            if (($legBest[$c] ?? 0) < $level) {
                return $make($level, true, 4);
            }
        }
        $level++;
    }
    return $make(8, true, 4);
}

/**
 * Requirement checklist for one user's next rank (used by users/ranking.php).
 * Evaluated live with the same rules as rankEngineDecide().
 *
 * @param string|null $currentRank the rank the user is shown (saved rank); next = one level above it.
 *                                  null = use the live calculated rank.
 * @return array ['current','calculated','next','next_level','met','items' => [...], 'legs' => [...]]
 *   items: ['key','label','met','have','need','detail']
 *   legs:  ['id','username','name','status','points','best_rank','best_points','met']
 */
function rankEngineProgress(PDO $db, $userId, $currentRank = null) {
    $tree = null;
    $all = rankEngineComputeAll($db, $tree);
    $userId = (int)$userId;
    $calc = $all[$userId] ?? ['rank' => 'No Rank', 'level' => 0, 'points' => 0];
    $levels = array_flip(RANK_ENGINE_LEVELS);
    $curLevel = ($currentRank !== null && isset($levels[$currentRank])) ? $levels[$currentRank] : $calc['level'];
    $nextLevel = $curLevel < 8 ? $curLevel + 1 : null;
    $u = $tree['users'][$userId] ?? ['points' => null, 'has_package' => false];
    $points = (float)($u['points'] ?? 0);
    $kids = $tree['children'][$userId] ?? [];

    $out = ['current' => RANK_ENGINE_LEVELS[$curLevel], 'calculated' => $calc['rank'], 'next' => null,
            'next_level' => $nextLevel, 'met' => false, 'items' => [], 'legs' => []];
    if ($nextLevel === null) return $out;
    $out['next'] = RANK_ENGINE_LEVELS[$nextLevel];

    $items = [];
    $items[] = ['key' => 'package', 'label' => 'Buy a package', 'met' => (bool)$u['has_package'],
                'have' => null, 'need' => null, 'detail' => $u['has_package'] ? 'Package purchased' : 'No package purchased yet'];

    if ($nextLevel >= 2) {
        $items[] = ['key' => 'points', 'label' => 'Personal points', 'met' => $points >= RANK_ENGINE_MIN_POINTS,
                    'have' => $points, 'need' => RANK_ENGINE_MIN_POINTS,
                    'detail' => $points >= RANK_ENGINE_MIN_POINTS ? 'You have enough personal points'
                              : number_format(RANK_ENGINE_MIN_POINTS - $points, 2) . ' more points needed'];
        $n = count($kids);
        $items[] = ['key' => 'legs', 'label' => 'Exactly 4 direct legs', 'met' => $n === 4,
                    'have' => $n, 'need' => 4,
                    'detail' => $n === 4 ? 'You have 4 direct legs'
                              : ($n < 4 ? (4 - $n) . ' more direct leg(s) needed'
                                        : 'You have ' . $n . ' direct legs; exactly 4 are allowed')];

        // Per-leg requirement: Distributor = points, higher ranks = rank
        $legRule = $nextLevel === 2 ? 'points' : 'rank';
        $needRankLevel = $nextLevel - 1;
        $info = [];
        if ($kids) {
            $in = implode(',', array_map('intval', $kids));
            foreach ($db->query("SELECT u.id, u.username, u.status, up.first_name, up.last_name
                                 FROM users u LEFT JOIN user_profiles up ON up.user_id = u.id
                                 WHERE u.id IN ($in)") as $r) {
                $info[(int)$r['id']] = $r;
            }
        }
        $legsMet = 0;
        foreach ($kids as $c) {
            $best = $tree['legBest'][$c] ?? 0;
            $bestPts = $tree['legPoints'][$c] ?? 0;
            $met = $legRule === 'points' ? $bestPts >= RANK_ENGINE_LEG_POINTS : $best >= $needRankLevel;
            if ($met) $legsMet++;
            $r = $info[$c] ?? [];
            $out['legs'][] = [
                'id' => $c, 'username' => $r['username'] ?? ('#' . $c),
                'name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
                'status' => $r['status'] ?? '', 'points' => (float)($tree['users'][$c]['points'] ?? 0),
                'best_rank' => RANK_ENGINE_LEVELS[$best], 'best_points' => (float)$bestPts, 'met' => $met,
            ];
        }
        $items[] = ['key' => 'leg_rule',
                    'label' => $legRule === 'points'
                        ? 'Each leg has someone with ' . RANK_ENGINE_LEG_POINTS . '+ points'
                        : 'Each leg has a ' . RANK_ENGINE_LEVELS[$needRankLevel] . ' or higher',
                    'met' => $n === 4 && $legsMet === 4, 'have' => $legsMet, 'need' => 4,
                    'detail' => $legsMet . ' of 4 legs qualify',
                    'rule' => $legRule, 'need_rank' => $legRule === 'rank' ? RANK_ENGINE_LEVELS[$needRankLevel] : null];
    }

    $out['items'] = $items;
    $out['met'] = !in_array(false, array_column($items, 'met'), true);
    return $out;
}

/**
 * Save computed ranks into user_ranks (only rows that changed).
 * @param array|null $onlyUserIds limit saving to these users (null = all)
 * @return array ['updated' => n, 'created' => n, 'changes' => [...]]
 */
function rankEngineSave(PDO $db, array $ranks, $onlyUserIds = null) {
    $rankIds = [];
    foreach ($db->query("SELECT id, rank_name FROM mlm_ranks") as $r) {
        $rankIds[$r['rank_name']] = (int)$r['id'];
    }
    $current = [];
    foreach ($db->query("SELECT ur.user_id, ur.rank_id, ur.rank_title, ur.points FROM user_ranks ur ORDER BY ur.id") as $r) {
        if (!isset($current[(int)$r['user_id']])) $current[(int)$r['user_id']] = $r;
    }
    $names = [];
    foreach ($db->query("SELECT id, username FROM users") as $r) {
        $names[(int)$r['id']] = $r['username'];
    }

    $upd = $db->prepare("UPDATE user_ranks SET rank_id = ?, rank_title = ?, points = ? WHERE user_id = ?");
    $ins = $db->prepare("INSERT INTO user_ranks (user_id, rank_id, rank_title, points) VALUES (?, ?, ?, ?)");
    $updated = $created = $unchanged = 0;
    $changes = [];

    $ids = $onlyUserIds === null ? array_keys($ranks) : array_values(array_intersect(array_keys($ranks), $onlyUserIds));
    foreach ($ids as $id) {
        $r = $ranks[$id];
        if (!$r['save']) continue;
        $rankId = $rankIds[$r['rank']] ?? ($rankIds['No Rank'] ?? null);
        if ($rankId === null) continue;
        $old = $current[$id] ?? null;
        if ($old) {
            if ((int)$old['rank_id'] === $rankId && $old['rank_title'] === $r['rank'] && (float)$old['points'] == (float)$r['points']) {
                $unchanged++;
                continue;
            }
            $upd->execute([$rankId, $r['rank'], $r['points'], $id]);
            $updated++;
            if ($old['rank_title'] !== $r['rank']) {
                $changes[] = ['user_id' => $id, 'username' => $names[$id] ?? '', 'old_rank' => $old['rank_title'],
                              'new_rank' => $r['rank'], 'level' => $r['level'], 'points' => $r['points']];
            }
        } else {
            $ins->execute([$id, $rankId, $r['rank'], $r['points']]);
            $created++;
            $changes[] = ['user_id' => $id, 'username' => $names[$id] ?? '', 'old_rank' => 'None',
                          'new_rank' => $r['rank'], 'level' => $r['level'], 'points' => $r['points']];
        }
    }
    return ['updated' => $updated, 'created' => $created, 'unchanged' => $unchanged, 'changes' => $changes];
}
