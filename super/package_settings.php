<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
include_once('include/config.php');
require_once 'include/require_auth.php';
    // Ensure packages table and commission_rate column exist
    $createPackagesTable = "CREATE TABLE IF NOT EXISTS packages (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        points INT NOT NULL,
        commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        team_building_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        status ENUM('active','inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_name (name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($connection, $createPackagesTable);

    // Ensure commission_rate column exists for legacy tables
    $checkColumn = mysqli_query($connection, "SHOW COLUMNS FROM packages LIKE 'commission_rate'");
    if ($checkColumn && mysqli_num_rows($checkColumn) == 0) {
        mysqli_query($connection, "ALTER TABLE packages ADD COLUMN commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER points");
    }

    // Ensure team_building_rate column exists for legacy tables
    $checkTeamBuildingColumn = mysqli_query($connection, "SHOW COLUMNS FROM packages LIKE 'team_building_rate'");
    if ($checkTeamBuildingColumn && mysqli_num_rows($checkTeamBuildingColumn) == 0) {
        mysqli_query($connection, "ALTER TABLE packages ADD COLUMN team_building_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER commission_rate");
    }

    // Handle add package
    if (isset($_POST['add_package'])) {
        $name = trim($_POST['package_name']);
        $price = floatval($_POST['package_price']);
        $points = intval($_POST['package_points']);
        $commissionRate = floatval($_POST['commission_rate']);
        $teamBuildingRate = floatval($_POST['team_building_rate']);
        $status = isset($_POST['status']) && $_POST['status'] === 'inactive' ? 'inactive' : 'active';

        if (!empty($name) && $price >= 0 && $points >= 0) {
            $checkStmt = $connection->prepare("SELECT id FROM packages WHERE name = ?");
            $checkStmt->bind_param("s", $name);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();

            if ($checkResult && $checkResult->num_rows > 0) {
                $_SESSION['error'] = "Package '{$name}' already exists.";
                $checkStmt->close();
            } else {
                $checkStmt->close();
                $insertStmt = $connection->prepare("INSERT INTO packages (name, price, points, commission_rate, team_building_rate, status) VALUES (?, ?, ?, ?, ?, ?)");
                $insertStmt->bind_param("sdddds", $name, $price, $points, $commissionRate, $teamBuildingRate, $status);
                if ($insertStmt->execute()) {
                    $_SESSION['success'] = "Package added successfully.";
                } else {
                    $_SESSION['error'] = "Error adding package: " . mysqli_error($connection);
                }
                $insertStmt->close();
            }
        } else {
            $_SESSION['error'] = "Please provide valid package details.";
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Handle update package
    if (isset($_POST['update_package'])) {
        $packageId = intval($_POST['package_id']);
        $name = trim($_POST['edit_package_name']);
        $price = floatval($_POST['edit_package_price']);
        $points = intval($_POST['edit_package_points']);
        $commissionRate = floatval($_POST['edit_commission_rate']);
        $teamBuildingRate = floatval($_POST['edit_team_building_rate']);
        $status = isset($_POST['edit_status']) && $_POST['edit_status'] === 'inactive' ? 'inactive' : 'active';

        if ($packageId > 0 && !empty($name)) {
            $updateStmt = $connection->prepare("UPDATE packages SET name = ?, price = ?, points = ?, commission_rate = ?, team_building_rate = ?, status = ? WHERE id = ?");
            $updateStmt->bind_param("sddddsi", $name, $price, $points, $commissionRate, $teamBuildingRate, $status, $packageId);
            if ($updateStmt->execute()) {
                $_SESSION['success'] = "Package updated successfully.";
            } else {
                $_SESSION['error'] = "Error updating package: " . mysqli_error($connection);
            }
            $updateStmt->close();
        } else {
            $_SESSION['error'] = "Invalid package information.";
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Handle delete package
    if (isset($_POST['delete_package'])) {
        $packageId = intval($_POST['delete_package_id']);
        if ($packageId > 0) {
            $deleteStmt = $connection->prepare("DELETE FROM packages WHERE id = ?");
            $deleteStmt->bind_param("i", $packageId);
            if ($deleteStmt->execute()) {
                $_SESSION['success'] = "Package deleted successfully.";
            } else {
                $_SESSION['error'] = "Error deleting package: " . mysqli_error($connection);
            }
            $deleteStmt->close();
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Fetch packages
    $packagesResult = mysqli_query($connection, "SELECT * FROM packages ORDER BY points ASC");
    ?>

    <body>
        <div class="wrapper">

            <?php include 'sidebar.php'; ?>

            <div class="content-page">
                <div class="content">
                    <div class="container-fluid">
                    <div class="row">
                        <div class="col-12">
                            <h4 class="page-title">Package Settings</h4>
                        </div>
                    </div>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-lg-5">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Add New Package</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="mb-3">
                                            <label class="form-label">Package Name</label>
                                            <input type="text" name="package_name" class="form-control" placeholder="e.g., Blue IBO" required>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Price (USD)</label>
                                                <input type="number" step="0.01" min="0" name="package_price" class="form-control" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Points</label>
                                                <input type="number" min="0" name="package_points" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Commission Rate (%)</label>
                                                <input type="number" step="0.01" min="0" name="commission_rate" class="form-control" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Team Building Rate (%)</label>
                                                <input type="number" step="0.01" min="0" name="team_building_rate" class="form-control" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="active" selected>Active</option>
                                                    <option value="inactive">Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                        <button type="submit" name="add_package" class="btn btn-primary">Add Package</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Existing Packages</h5>
                                </div>
                                <div class="card-body table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Name</th>
                                                <th>Price ($)</th>
                                                <th>Points</th>
                                                <th>Commission (%)</th>
                                                <th>Team Building (%)</th>
                                                <th>Status</th>
                                                <th class="text-end">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($packagesResult && mysqli_num_rows($packagesResult) > 0): ?>
                                                <?php while ($package = mysqli_fetch_assoc($packagesResult)): ?>
                                                    <?php $formId = 'update_form_' . intval($package['id']); ?>
                                                    <tr>
                                                        <td>
                                                            <input type="text" name="edit_package_name" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo htmlspecialchars($package['name']); ?>" required>
                                                        </td>
                                                        <td>
                                                            <input type="number" step="0.01" min="0" name="edit_package_price" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo number_format($package['price'], 2, '.', ''); ?>" required>
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" name="edit_package_points" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo intval($package['points']); ?>" required>
                                                        </td>
                                                        <td>
                                                            <input type="number" step="0.01" min="0" name="edit_commission_rate" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo number_format($package['commission_rate'] ?? 0, 2, '.', ''); ?>" required>
                                                        </td>
                                                        <td>
                                                            <input type="number" step="0.01" min="0" name="edit_team_building_rate" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo number_format($package['team_building_rate'] ?? 0, 2, '.', ''); ?>" required>
                                                        </td>
                                                        <td>
                                                            <select name="edit_status" form="<?php echo $formId; ?>" class="form-select form-select-sm">
                                                                <option value="active" <?php echo $package['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                                <option value="inactive" <?php echo $package['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                            </select>
                                                        </td>
                                                        <td class="text-end">
                                                            <div class="btn-group" role="group">
                                                                <form id="<?php echo $formId; ?>" method="POST" class="d-inline">
                                                                    <input type="hidden" name="package_id" value="<?php echo intval($package['id']); ?>">
                                                                    <button type="submit" name="update_package" class="btn btn-sm btn-success">Update</button>
                                                                </form>
                                                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this package?');">
                                                                    <input type="hidden" name="delete_package_id" value="<?php echo intval($package['id']); ?>">
                                                                    <button type="submit" name="delete_package" class="btn btn-sm btn-danger">Delete</button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted">No packages found. Add a new package to get started.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div> <!-- content -->

                <?php include 'footer.php'; ?>

            </div> <!-- content-page -->

        </div> <!-- wrapper -->

        <!-- Vendor js -->
        <script src="assets/js/vendor.min.js"></script>

        <!-- App js -->
        <script src="assets/js/app.min.js"></script>
    </body>

</html>
