<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $userId = intval($_POST['user_id'] ?? 0);
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($userId <= 0) {
        $_SESSION['error'] = 'Invalid user selected.';
    } elseif (strlen($newPassword) < 6) {
        $_SESSION['error'] = 'Password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $_SESSION['error'] = 'Passwords do not match.';
    } else {
        $checkStmt = $connection->prepare("SELECT id, username FROM users WHERE id = ? LIMIT 1");
        $checkStmt->bind_param("i", $userId);
        $checkStmt->execute();
        $userRow = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if (!$userRow) {
            $_SESSION['error'] = 'User not found.';
        } else {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $connection->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $updateStmt->bind_param("si", $passwordHash, $userId);

            if ($updateStmt->execute()) {
                $_SESSION['success'] = 'Password updated for ' . $userRow['username'] . '.';
            } else {
                $_SESSION['error'] = 'Failed to update password. Please try again.';
            }
            $updateStmt->close();
        }
    }

    $redirect = 'user_passwords.php';
    $returnQ = trim($_POST['return_q'] ?? $_GET['q'] ?? '');
    if ($returnQ !== '') {
        $redirect .= '?q=' . urlencode($returnQ);
    }
    header('Location: ' . $redirect);
    exit();
}

$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$safeSearch = mysqli_real_escape_string($connection, $searchQuery);

$users = [];
if ($searchQuery !== '') {
    $like = '%' . $safeSearch . '%';
    $stmt = $connection->prepare("
        SELECT
            u.id,
            u.username,
            u.email,
            u.status,
            u.created_at,
            up.first_name,
            up.last_name
        FROM users u
        LEFT JOIN user_profiles up ON up.user_id = u.id
        WHERE u.username LIKE ? OR u.email LIKE ?
        ORDER BY u.username ASC
        LIMIT 100
    ");
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
}
?>

<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>

        <div class="content-page">
            <div class="content">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box">
                                <h4 class="page-title">User Password Management</h4>
                                <p class="text-muted mb-0">Search by username or email, then reset a member's password.</p>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row mb-3">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <form method="get" class="row g-2 align-items-end">
                                        <div class="col-md-8">
                                            <label for="q" class="form-label">Search username or email</label>
                                            <input
                                                type="text"
                                                id="q"
                                                name="q"
                                                class="form-control"
                                                placeholder="e.g. cabade71"
                                                value="<?php echo htmlspecialchars($searchQuery); ?>"
                                                autofocus
                                            >
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn btn-primary w-100">
                                                <i class="ri-search-line"></i> Search
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h4 class="header-title mb-0">Search Results</h4>
                                    <?php if ($searchQuery !== ''): ?>
                                        <span class="badge bg-secondary"><?php echo count($users); ?> found</span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <?php if ($searchQuery === ''): ?>
                                        <p class="text-muted mb-0">Enter a username or email above to find users.</p>
                                    <?php elseif (empty($users)): ?>
                                        <p class="text-muted mb-0">No users found for "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>".</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table id="passwords-table" class="table table-striped table-bordered w-100">
                                                <thead>
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Username</th>
                                                        <th>Name</th>
                                                        <th>Email</th>
                                                        <th>Status</th>
                                                        <th>Joined</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($users as $row): ?>
                                                        <?php
                                                            $fullName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                                                            $modalId = 'resetModal' . (int)$row['id'];
                                                        ?>
                                                        <tr>
                                                            <td><?php echo (int)$row['id']; ?></td>
                                                            <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
                                                            <td><?php echo htmlspecialchars($fullName ?: '—'); ?></td>
                                                            <td><?php echo htmlspecialchars($row['email'] ?? '—'); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php echo ($row['status'] === 'active') ? 'success' : 'secondary'; ?>">
                                                                    <?php echo htmlspecialchars($row['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                                            <td>
                                                                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#<?php echo $modalId; ?>">
                                                                    <i class="ri-lock-password-line"></i> Change Password
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>

                                        <?php foreach ($users as $row): ?>
                                            <?php $modalId = 'resetModal' . (int)$row['id']; ?>
                                            <div class="modal fade" id="<?php echo $modalId; ?>" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="post">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title">Reset Password — <?php echo htmlspecialchars($row['username']); ?></h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <input type="hidden" name="user_id" value="<?php echo (int)$row['id']; ?>">
                                                                <input type="hidden" name="return_q" value="<?php echo htmlspecialchars($searchQuery); ?>">
                                                                <div class="mb-3">
                                                                    <label class="form-label">Username</label>
                                                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($row['username']); ?>" readonly>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label for="new_password_<?php echo (int)$row['id']; ?>" class="form-label">New Password</label>
                                                                    <input type="password" class="form-control" id="new_password_<?php echo (int)$row['id']; ?>" name="new_password" minlength="6" required placeholder="Minimum 6 characters">
                                                                </div>
                                                                <div class="mb-0">
                                                                    <label for="confirm_password_<?php echo (int)$row['id']; ?>" class="form-label">Confirm Password</label>
                                                                    <input type="password" class="form-control" id="confirm_password_<?php echo (int)$row['id']; ?>" name="confirm_password" minlength="6" required placeholder="Re-enter password">
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" name="reset_password" value="1" class="btn btn-primary">
                                                                    <i class="ri-save-line"></i> Save Password
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/vendor.min.js"></script>
    <script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
    <script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            if ($('#passwords-table').length) {
                $('#passwords-table').DataTable({
                    responsive: true,
                    order: [[1, 'asc']],
                    pageLength: 25,
                    language: {
                        paginate: {
                            previous: "<i class='ri-arrow-left-s-line'></i>",
                            next: "<i class='ri-arrow-right-s-line'></i>"
                        }
                    },
                    drawCallback: function () {
                        $(".dataTables_paginate > .pagination").addClass("pagination-rounded");
                    }
                });
            }
        });
    </script>
    <script src="assets/js/app.min.js"></script>

<?php include 'footer.php'; ?>

</body>
</html>
