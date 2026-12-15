<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';

// Get filter parameters
$filterType = $_GET['type'] ?? 'all'; // 'all', 'user', 'admin', 'system'
$filterLevel = $_GET['level'] ?? 'all'; // 'all', 'error', 'warning', 'info', 'debug'
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = 50;
$offset = ($page - 1) * $perPage;

// Build query
$whereConditions = [];
$params = [];
$paramTypes = '';

if ($filterType !== 'all') {
    $whereConditions[] = "error_type = ?";
    $params[] = $filterType;
    $paramTypes .= 's';
}

if ($filterLevel !== 'all') {
    $whereConditions[] = "error_level = ?";
    $params[] = $filterLevel;
    $paramTypes .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM error_logs $whereClause";
$countStmt = $connection->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($paramTypes, ...$params);
}
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalErrors = $countResult->fetch_assoc()['total'] ?? 0;
$totalPages = ceil($totalErrors / $perPage);

// Get error logs
$query = "
    SELECT 
        el.*,
        u.username,
        up.first_name,
        up.last_name
    FROM error_logs el
    LEFT JOIN users u ON el.user_id = u.id
    LEFT JOIN user_profiles up ON u.id = up.user_id
    $whereClause
    ORDER BY el.created_at DESC
    LIMIT ? OFFSET ?
";
$params[] = $perPage;
$params[] = $offset;
$paramTypes .= 'ii';

$stmt = $connection->prepare($query);
if (!empty($paramTypes)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$errorLogs = $result->fetch_all(MYSQLI_ASSOC);

// Get statistics
$statsQuery = "
    SELECT 
        error_type,
        error_level,
        COUNT(*) as count
    FROM error_logs
    GROUP BY error_type, error_level
";
$statsResult = mysqli_query($connection, $statsQuery);
$stats = [];
while ($row = mysqli_fetch_assoc($statsResult)) {
    $stats[$row['error_type']][$row['error_level']] = $row['count'];
}

// Get totals by type
$typeStatsQuery = "
    SELECT 
        error_type,
        COUNT(*) as total
    FROM error_logs
    GROUP BY error_type
";
$typeStatsResult = mysqli_query($connection, $typeStatsQuery);
$typeStats = [];
while ($row = mysqli_fetch_assoc($typeStatsResult)) {
    $typeStats[$row['error_type']] = $row['total'];
}
?>

<body>
    <!-- Begin page -->
    <div class="wrapper">
        <!-- sidebar --> 
        <?php include 'sidebar.php'; ?>
        
        <!-- ============================================================== -->
        <!-- Start Page Content here -->
        <!-- ============================================================== -->
        <div class="content-page">
            <div class="content">
                <!-- Start Content-->
                <div class="container-fluid">
                    <!-- start page title -->
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box">
                                <h4 class="page-title">Error Logs</h4>
                                <div class="page-title-right">
                                    <form method="GET" style="display: inline-block; margin-right: 10px;">
                                        <input type="hidden" name="type" value="<?php echo htmlspecialchars($filterType); ?>">
                                        <input type="hidden" name="level" value="<?php echo htmlspecialchars($filterLevel); ?>">
                                        <button type="submit" name="clear" value="1" class="btn btn-danger" onclick="return confirm('Clear all error logs? This cannot be undone.');">
                                            <i class="ri-delete-bin-line me-1"></i> Clear All Logs
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <?php
                    // Handle clear logs
                    if (isset($_GET['clear']) && $_GET['clear'] == '1') {
                        mysqli_query($connection, "DELETE FROM error_logs");
                        echo '<div class="alert alert-success">All error logs cleared successfully!</div>';
                    }
                    ?>

                    <!-- Statistics Cards -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">User Errors</h5>
                                            <h3 class="my-2 text-danger"><?php echo number_format($typeStats['user'] ?? 0); ?></h3>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-danger align-self-center">
                                                <span class="avatar-title bg-danger rounded-circle">
                                                    <i class="ri-user-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">Admin Errors</h5>
                                            <h3 class="my-2 text-warning"><?php echo number_format($typeStats['admin'] ?? 0); ?></h3>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-warning align-self-center">
                                                <span class="avatar-title bg-warning rounded-circle">
                                                    <i class="ri-admin-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">System Errors</h5>
                                            <h3 class="my-2 text-info"><?php echo number_format($typeStats['system'] ?? 0); ?></h3>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-info align-self-center">
                                                <span class="avatar-title bg-info rounded-circle">
                                                    <i class="ri-server-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h5 class="text-muted fw-normal mt-0 mb-1">Total Errors</h5>
                                            <h3 class="my-2"><?php echo number_format($totalErrors); ?></h3>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-soft-primary align-self-center">
                                                <span class="avatar-title bg-primary rounded-circle">
                                                    <i class="ri-file-warning-line font-22"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">Filters</h4>
                                    <form method="GET" class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label">Error Type</label>
                                            <select name="type" class="form-select">
                                                <option value="all" <?php echo $filterType === 'all' ? 'selected' : ''; ?>>All Types</option>
                                                <option value="user" <?php echo $filterType === 'user' ? 'selected' : ''; ?>>User Errors</option>
                                                <option value="admin" <?php echo $filterType === 'admin' ? 'selected' : ''; ?>>Admin Errors</option>
                                                <option value="system" <?php echo $filterType === 'system' ? 'selected' : ''; ?>>System Errors</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Error Level</label>
                                            <select name="level" class="form-select">
                                                <option value="all" <?php echo $filterLevel === 'all' ? 'selected' : ''; ?>>All Levels</option>
                                                <option value="error" <?php echo $filterLevel === 'error' ? 'selected' : ''; ?>>Error</option>
                                                <option value="warning" <?php echo $filterLevel === 'warning' ? 'selected' : ''; ?>>Warning</option>
                                                <option value="info" <?php echo $filterLevel === 'info' ? 'selected' : ''; ?>>Info</option>
                                                <option value="debug" <?php echo $filterLevel === 'debug' ? 'selected' : ''; ?>>Debug</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">&nbsp;</label>
                                            <div>
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="ri-filter-line me-1"></i> Apply Filters
                                                </button>
                                                <a href="error_logs.php" class="btn btn-secondary">
                                                    <i class="ri-refresh-line me-1"></i> Reset
                                                </a>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Error Logs Table -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">Error Logs</h4>
                                    
                                    <?php if (empty($errorLogs)): ?>
                                        <div class="alert alert-info">
                                            <i class="ri-information-line me-1"></i> No error logs found with the current filters.
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table id="errorLogsTable" class="table table-striped table-bordered dt-responsive nowrap" style="border-collapse: collapse; border-spacing: 0; width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Type</th>
                                                        <th>Level</th>
                                                        <th>Message</th>
                                                        <th>User</th>
                                                        <th>File</th>
                                                        <th>Line</th>
                                                        <th>Date</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($errorLogs as $log): ?>
                                                    <tr>
                                                        <td><?php echo $log['id']; ?></td>
                                                        <td>
                                                            <?php 
                                                            $typeColors = [
                                                                'user' => 'danger',
                                                                'admin' => 'warning',
                                                                'system' => 'info'
                                                            ];
                                                            $color = $typeColors[$log['error_type']] ?? 'secondary';
                                                            ?>
                                                            <span class="badge bg-<?php echo $color; ?>">
                                                                <?php echo ucfirst($log['error_type']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <?php 
                                                            $levelColors = [
                                                                'error' => 'danger',
                                                                'warning' => 'warning',
                                                                'info' => 'info',
                                                                'debug' => 'secondary'
                                                            ];
                                                            $levelColor = $levelColors[$log['error_level']] ?? 'secondary';
                                                            ?>
                                                            <span class="badge bg-<?php echo $levelColor; ?>">
                                                                <?php echo ucfirst($log['error_level']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div style="max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($log['error_message']); ?>">
                                                                <?php echo htmlspecialchars($log['error_message']); ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <?php if ($log['user_id']): ?>
                                                                <?php 
                                                                $name = trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''));
                                                                echo htmlspecialchars($name ?: $log['username'] ?? 'User #' . $log['user_id']); 
                                                                ?>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small style="font-size: 0.75rem;">
                                                                <?php 
                                                                $file = $log['error_file'] ?? 'N/A';
                                                                $shortFile = basename($file);
                                                                echo htmlspecialchars($shortFile);
                                                                ?>
                                                            </small>
                                                        </td>
                                                        <td><?php echo $log['error_line'] ?? '-'; ?></td>
                                                        <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                                                        <td>
                                                            <button type="button" class="btn btn-sm btn-info" onclick="showErrorDetails(<?php echo htmlspecialchars(json_encode($log)); ?>)">
                                                                <i class="ri-eye-line"></i> Details
                                                            </button>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- Pagination -->
                                        <?php if ($totalPages > 1): ?>
                                        <div class="row mt-3">
                                            <div class="col-12">
                                                <nav>
                                                    <ul class="pagination justify-content-center">
                                                        <?php if ($page > 1): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?type=<?php echo $filterType; ?>&level=<?php echo $filterLevel; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                                                        </li>
                                                        <?php endif; ?>
                                                        
                                                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                                            <a class="page-link" href="?type=<?php echo $filterType; ?>&level=<?php echo $filterLevel; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                                        </li>
                                                        <?php endfor; ?>
                                                        
                                                        <?php if ($page < $totalPages): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?type=<?php echo $filterType; ?>&level=<?php echo $filterLevel; ?>&page=<?php echo $page + 1; ?>">Next</a>
                                                        </li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </nav>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- container -->

            </div> <!-- content -->

            <?php include 'footer.php'; ?>
                <!-- Vendor core (includes jQuery) -->
    <script src="assets/js/vendor.min.js"></script>

        </div>
        <!-- ============================================================== -->
        <!-- End Page content -->
        <!-- ============================================================== -->

    </div>
    <!-- END wrapper -->

    <!-- Error Details Modal -->
    <div class="modal fade" id="errorDetailsModal" tabindex="-1" aria-labelledby="errorDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="errorDetailsModalLabel">Error Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="errorDetailsContent">
                    <!-- Content will be populated by JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- DataTables -->
    <script>
        $(document).ready(function() {
            $('#errorLogsTable').DataTable({
                "order": [[7, "desc"]], // Sort by date descending
                "pageLength": 25,
                "responsive": true,
                "paging": false // Use custom pagination
            });
        });

        function showErrorDetails(log) {
            let html = '<div class="row">';
            html += '<div class="col-md-6"><strong>Error Type:</strong> ' + log.error_type + '</div>';
            html += '<div class="col-md-6"><strong>Error Level:</strong> ' + log.error_level + '</div>';
            html += '<div class="col-md-12 mt-2"><strong>Message:</strong><br><pre style="background: #f5f5f5; padding: 10px; border-radius: 5px; white-space: pre-wrap;">' + escapeHtml(log.error_message) + '</pre></div>';
            if (log.error_file) {
                html += '<div class="col-md-12 mt-2"><strong>File:</strong> ' + escapeHtml(log.error_file) + '</div>';
            }
            if (log.error_line) {
                html += '<div class="col-md-12 mt-2"><strong>Line:</strong> ' + log.error_line + '</div>';
            }
            if (log.error_context) {
                try {
                    const context = JSON.parse(log.error_context);
                    html += '<div class="col-md-12 mt-2"><strong>Context:</strong><br><pre style="background: #f5f5f5; padding: 10px; border-radius: 5px;">' + JSON.stringify(context, null, 2) + '</pre></div>';
                } catch(e) {
                    html += '<div class="col-md-12 mt-2"><strong>Context:</strong> ' + escapeHtml(log.error_context) + '</div>';
                }
            }
            if (log.user_id) {
                html += '<div class="col-md-6 mt-2"><strong>User ID:</strong> ' + log.user_id + '</div>';
            }
            if (log.ip_address) {
                html += '<div class="col-md-6 mt-2"><strong>IP Address:</strong> ' + log.ip_address + '</div>';
            }
            if (log.user_agent) {
                html += '<div class="col-md-12 mt-2"><strong>User Agent:</strong> ' + escapeHtml(log.user_agent) + '</div>';
            }
            html += '<div class="col-md-12 mt-2"><strong>Date:</strong> ' + log.created_at + '</div>';
            html += '</div>';
            
            document.getElementById('errorDetailsContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('errorDetailsModal')).show();
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text ? text.replace(/[&<>"']/g, m => map[m]) : '';
        }
    </script>

</body>
</html>

