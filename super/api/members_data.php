<?php
/**
 * Data for the admin members lists (members.php and members-new.php).
 *  - default:            one page of rows for DataTables (server-side processing), as JSON
 *  - ?action=detail&id=: the "Member Details" pop-up body, as HTML
 *
 * Only the rows on screen are loaded. Filters: package=<name>, zero_points=1.
 */
require_once __DIR__ . '/../include/boot.php';
require_once __DIR__ . '/../include/config.php';

// adminid is only set by the admin login (members also have logged_in in their session)
if (empty($_SESSION['logged_in']) || empty($_SESSION['adminid'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized. Please log in.']);
    exit;
}
session_write_close(); // do not block other admin requests

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection->set_charset('utf8mb4');

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function fetchRows(mysqli $db, $sql, array $params = []) {
    $stmt = $db->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

try {
    if (($_GET['action'] ?? '') === 'detail') {
        $rows = fetchRows($connection, "
            SELECT u.username, u.email, u.status, u.role, u.created_at,
                   up.first_name, up.middle_name, up.last_name, up.phone, up.bank_account, up.bank_name, up.account_holder_name,
                   ur.rank_title, p.total_points, w.balance, w.total_earned,
                   c.name AS country, b.name AS branch, r.name AS region, z.name AS zone,
                   ref.username AS ref_username, ref.email AS ref_email,
                   pos.username AS pos_username, pos.email AS pos_email,
                   EXISTS(SELECT 1 FROM package_purchases pp WHERE pp.user_id = u.id
                          AND pp.status = 'completed' AND pp.verified_at IS NOT NULL) AS has_package
            FROM users u
            LEFT JOIN user_profiles up ON up.user_id = u.id
            LEFT JOIN user_ranks ur ON ur.user_id = u.id
            LEFT JOIN points p ON p.user_id = u.id
            LEFT JOIN wallets w ON w.user_id = u.id
            LEFT JOIN countries c ON c.id = up.country_id
            LEFT JOIN branches b ON b.id = up.branch_id
            LEFT JOIN regions r ON r.id = up.region_id
            LEFT JOIN zones z ON z.id = up.zone_id
            LEFT JOIN users ref ON ref.id = u.referral_id
            LEFT JOIN users pos ON pos.id = u.position_id
            WHERE u.id = ? LIMIT 1", [(int)($_GET['id'] ?? 0)]);
        header('Content-Type: text/html; charset=utf-8');
        if (!$rows) {
            http_response_code(404);
            echo '<div class="text-danger">Member not found.</div>';
            exit;
        }
        $m = $rows[0];
        $fields = [
            'Username'       => $m['username'],
            'Email'          => $m['email'],
            'Full Name'      => implode(' ', array_filter([$m['first_name'], $m['middle_name'], $m['last_name']])),
            'Phone'          => $m['phone'],
            'Country'        => $m['country'],
            'Branch'         => $m['branch'],
            'Region'         => $m['region'],
            'Zone'           => $m['zone'],
            'Bank Account'   => $m['bank_account'],
            'Bank Name'      => $m['bank_name'],
            'Account Holder' => $m['account_holder_name'],
            'Referral ID'    => $m['ref_username'] ? "{$m['ref_username']} ({$m['ref_email']})" : '',
            'Position ID'    => $m['pos_username'] ? "{$m['pos_username']} ({$m['pos_email']})" : '',
            'Rank'           => $m['has_package'] && $m['rank_title'] ? $m['rank_title'] : 'Bronze',
            'Points (GPV)'   => number_format((float)$m['total_points'], 2),
            'Wallet Balance' => '$' . number_format((float)$m['balance'], 2),
            'Total Earned'   => '$' . number_format((float)$m['total_earned'], 2),
            'Status'         => ucfirst((string)$m['status']),
            'Role'           => $m['role'] === 'admin' ? 'Admin' : 'User',
            'Member Since'   => date('F d, Y H:i', strtotime($m['created_at'])),
        ];
        echo '<div class="row">';
        foreach ($fields as $label => $value) {
            echo '<div class="col-md-6 mb-3"><strong>' . $label . ':</strong> ' . h($value ?: 'N/A') . '</div>';
        }
        echo '</div>';
        exit;
    }

    // ---------- One page of the list ----------
    $latestPackage = "(SELECT pp.package_name FROM package_purchases pp
                       WHERE pp.user_id = u.id AND pp.status = 'completed' AND pp.verified_at IS NOT NULL
                       ORDER BY pp.verified_at DESC, pp.id DESC LIMIT 1)";
    // Table column number => what to sort by
    $sortable = ['u.id', 'u.username', 'up.first_name', 'u.email', 'up.phone', 'c.name', $latestPackage,
                 'IFNULL(p.total_points, 0)', 'u.status', "u.role = 'admin'", 'u.created_at'];

    $from = " FROM users u
              LEFT JOIN user_profiles up ON up.user_id = u.id
              LEFT JOIN points p ON p.user_id = u.id
              LEFT JOIN countries c ON c.id = up.country_id";
    $where = [];
    $params = [];
    if (!empty($_GET['zero_points'])) $where[] = 'IFNULL(p.total_points, 0) = 0';
    $package = trim((string)($_GET['package'] ?? 'all'));
    if ($package !== '' && $package !== 'all') {
        $where[] = "$latestPackage = ?";
        $params[] = $package;
    }
    $sqlWhere = fn($w) => $w ? ' WHERE ' . implode(' AND ', $w) : '';
    $total = (int)fetchRows($connection, "SELECT COUNT(*) n $from" . $sqlWhere($where), $params)[0]['n'];

    // Every word typed must appear somewhere in the row
    $search = $_GET['search']['value'] ?? '';
    $words = preg_split('/\s+/u', trim(is_string($search) ? $search : ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    foreach (array_slice($words, 0, 8) as $word) {
        $where[] = "CONCAT_WS(' ', u.id, u.username, up.first_name, up.middle_name, up.last_name, u.email, up.phone,
                    c.name, $latestPackage, FORMAT(IFNULL(p.total_points, 0), 0), u.status,
                    IF(u.role = 'admin', 'admin', 'user'), DATE_FORMAT(u.created_at, '%b %d, %Y')) LIKE ?";
        $params[] = '%' . addcslashes($word, '%_\\') . '%';
    }
    $filtered = $words ? (int)fetchRows($connection, "SELECT COUNT(*) n $from" . $sqlWhere($where), $params)[0]['n'] : $total;

    $sort = $sortable[(int)($_GET['order'][0]['column'] ?? 0)] ?? 'u.id';
    $dir = ($_GET['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
    $length = min(100, max(1, (int)($_GET['length'] ?? 10)));
    $start = max(0, (int)($_GET['start'] ?? 0));

    $rows = fetchRows($connection, "
        SELECT u.id, u.username, u.email, u.status, u.role, u.created_at,
               up.first_name, up.middle_name, up.last_name, up.phone, c.name AS country,
               IFNULL(p.total_points, 0) AS total_points, $latestPackage AS package,
               EXISTS(SELECT 1 FROM package_purchases x WHERE x.user_id = u.id) AS has_purchases
        $from" . $sqlWhere($where) . "
        ORDER BY $sort $dir, u.id DESC
        LIMIT $length OFFSET $start", $params);

    // Plain values: the page escapes them when drawing
    $data = array_map(fn($r) => [
        'id'         => (int)$r['id'],
        'username'   => $r['username'],
        'name'       => implode(' ', array_filter([$r['first_name'], $r['middle_name'], $r['last_name']])) ?: 'N/A',
        'email'      => $r['email'],
        'phone'      => $r['phone'] ?: 'N/A',
        'country'    => $r['country'] ?: 'N/A',
        'package'    => $r['package'] ?: 'None',
        'points'     => number_format((float)$r['total_points']),
        'status'     => $r['status'],
        'role'       => $r['role'] === 'admin' ? 'admin' : 'user',
        'joined'     => date('M d, Y', strtotime($r['created_at'])),
        'can_delete' => !$r['has_purchases'],
    ], $rows);

    header('Content-Type: application/json');
    echo json_encode([
        'draw' => (int)($_GET['draw'] ?? 0),
        'recordsTotal' => $total,
        'recordsFiltered' => $filtered,
        'data' => $data,
    ], JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $e) {
    error_log('members_data: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Could not load members.']);
}
