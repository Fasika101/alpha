<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en">

<?php
include 'header.php';
require_once 'include/require_auth.php';

    // Ensure table exists with all necessary columns
    $createBankTable = "CREATE TABLE IF NOT EXISTS tbl_account (
        id INT PRIMARY KEY AUTO_INCREMENT,
        acc_name VARCHAR(150) NOT NULL,
        acc_no VARCHAR(150) NOT NULL,
        acc_bank VARCHAR(150) NOT NULL,
        acc_type VARCHAR(50) DEFAULT 'company',
        status ENUM('active','inactive') DEFAULT 'active',
        instructions TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($connection, $createBankTable);

    // Ensure new columns exist for legacy installs
    $checkStatusCol = mysqli_query($connection, "SHOW COLUMNS FROM tbl_account LIKE 'status'");
    if ($checkStatusCol && mysqli_num_rows($checkStatusCol) == 0) {
        mysqli_query($connection, "ALTER TABLE tbl_account ADD COLUMN status ENUM('active','inactive') DEFAULT 'active' AFTER acc_type");
    }
    $checkInstructionsCol = mysqli_query($connection, "SHOW COLUMNS FROM tbl_account LIKE 'instructions'");
    if ($checkInstructionsCol && mysqli_num_rows($checkInstructionsCol) == 0) {
        mysqli_query($connection, "ALTER TABLE tbl_account ADD COLUMN instructions TEXT NULL AFTER status");
    }

    // Handle add bank account
    if (isset($_POST['add_account'])) {
        $bankName = trim($_POST['bank_name']);
        $accountHolder = trim($_POST['account_holder_name']);
        $accountNumber = trim($_POST['account_number']);
        $accountType = trim($_POST['account_type']);
        $instructions = trim($_POST['instructions']);
        $status = isset($_POST['status']) && $_POST['status'] === 'inactive' ? 'inactive' : 'active';

        if (!empty($bankName) && !empty($accountHolder) && !empty($accountNumber)) {
            $insertStmt = $connection->prepare("INSERT INTO tbl_account (acc_name, acc_no, acc_bank, acc_type, status, instructions) VALUES (?, ?, ?, ?, ?, ?)");
            $insertStmt->bind_param("ssssss", $accountHolder, $accountNumber, $bankName, $accountType, $status, $instructions);
            if ($insertStmt->execute()) {
                $_SESSION['success'] = "Bank account added successfully.";
            } else {
                $_SESSION['error'] = "Error adding bank account: " . mysqli_error($connection);
            }
            $insertStmt->close();
        } else {
            $_SESSION['error'] = "Please provide bank name, account holder name, and account number.";
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Handle update bank account
    if (isset($_POST['update_account'])) {
        $accountId = intval($_POST['account_id']);
        $bankName = trim($_POST['edit_bank_name']);
        $accountHolder = trim($_POST['edit_account_holder_name']);
        $accountNumber = trim($_POST['edit_account_number']);
        $accountType = trim($_POST['edit_account_type']);
        $instructions = trim($_POST['edit_instructions']);
        $status = isset($_POST['edit_status']) && $_POST['edit_status'] === 'inactive' ? 'inactive' : 'active';

        if ($accountId > 0 && !empty($bankName) && !empty($accountHolder) && !empty($accountNumber)) {
            $updateStmt = $connection->prepare("UPDATE tbl_account SET acc_name = ?, acc_no = ?, acc_bank = ?, acc_type = ?, status = ?, instructions = ? WHERE id = ?");
            $updateStmt->bind_param("ssssssi", $accountHolder, $accountNumber, $bankName, $accountType, $status, $instructions, $accountId);
            if ($updateStmt->execute()) {
                $_SESSION['success'] = "Bank account updated successfully.";
            } else {
                $_SESSION['error'] = "Error updating bank account: " . mysqli_error($connection);
            }
            $updateStmt->close();
        } else {
            $_SESSION['error'] = "Invalid bank account information.";
        }

        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Handle delete bank account
    if (isset($_POST['delete_account'])) {
        $accountId = intval($_POST['delete_account_id']);
        if ($accountId > 0) {
            $deleteStmt = $connection->prepare("DELETE FROM tbl_account WHERE id = ?");
            $deleteStmt->bind_param("i", $accountId);
            if ($deleteStmt->execute()) {
                $_SESSION['success'] = "Bank account deleted successfully.";
            } else {
                $_SESSION['error'] = "Error deleting bank account: " . mysqli_error($connection);
            }
            $deleteStmt->close();
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Fetch bank accounts
    $accountsResult = mysqli_query($connection, "SELECT * FROM tbl_account ORDER BY status DESC, acc_bank ASC");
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
                                    <h4 class="page-title">Bank Account Settings</h4>
                                </div>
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
                                        <h5 class="card-title mb-0">Add Bank Account</h5>
                                    </div>
                                    <div class="card-body">
                                        <form method="POST" action="">
                                            <div class="mb-3">
                                                <label class="form-label">Bank Name</label>
                                                <input type="text" name="bank_name" class="form-control" placeholder="Bank name" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Account Holder Name</label>
                                                <input type="text" name="account_holder_name" class="form-control" placeholder="Account holder" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Account Number</label>
                                                <input type="text" name="account_number" class="form-control" placeholder="Account number" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Account Type</label>
                                                <select name="account_type" class="form-select">
                                                    <option value="company">Company Account</option>
                                                    <option value="personal">Personal Account</option>
                                                    <option value="crypto">Crypto Wallet</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Instructions / Notes</label>
                                                <textarea name="instructions" class="form-control" placeholder="Optional payment instructions" rows="3"></textarea>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="active" selected>Active (visible to users)</option>
                                                    <option value="inactive">Inactive (hidden)</option>
                                                </select>
                                            </div>
                                            <button type="submit" name="add_account" class="btn btn-primary">Save Bank Account</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-7">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">Saved Bank Accounts</h5>
                                    </div>
                                    <div class="card-body table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Bank</th>
                                                    <th>Account Name</th>
                                                    <th>Account Number</th>
                                                    <th>Type</th>
                                                    <th style="width: 200px;">Instructions</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if ($accountsResult && mysqli_num_rows($accountsResult) > 0): ?>
                                                    <?php while ($account = mysqli_fetch_assoc($accountsResult)): ?>
                                                        <?php $formId = 'account_form_' . intval($account['id']); ?>
                                                        <tr>
                                                            <td>
                                                                <input type="text" name="edit_bank_name" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo htmlspecialchars($account['acc_bank']); ?>" required>
                                                            </td>
                                                            <td>
                                                                <input type="text" name="edit_account_holder_name" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo htmlspecialchars($account['acc_name']); ?>" required>
                                                            </td>
                                                            <td>
                                                                <input type="text" name="edit_account_number" form="<?php echo $formId; ?>" class="form-control form-control-sm" value="<?php echo htmlspecialchars($account['acc_no']); ?>" required>
                                                            </td>
                                                            <td>
                                                                <select name="edit_account_type" form="<?php echo $formId; ?>" class="form-select form-select-sm">
                                                                    <option value="company" <?php echo $account['acc_type'] === 'company' ? 'selected' : ''; ?>>Company</option>
                                                                    <option value="personal" <?php echo $account['acc_type'] === 'personal' ? 'selected' : ''; ?>>Personal</option>
                                                                    <option value="crypto" <?php echo $account['acc_type'] === 'crypto' ? 'selected' : ''; ?>>Crypto</option>
                                                                </select>
                                                            </td>
                                                            <td>
                                                                <textarea name="edit_instructions" form="<?php echo $formId; ?>" class="form-control form-control-sm" rows="2" placeholder="Optional notes"><?php echo htmlspecialchars($account['instructions'] ?? ''); ?></textarea>
                                                            </td>
                                                            <td>
                                                                <select name="edit_status" form="<?php echo $formId; ?>" class="form-select form-select-sm">
                                                                    <option value="active" <?php echo $account['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                                    <option value="inactive" <?php echo $account['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                                </select>
                                                            </td>
                                                            <td class="text-end">
                                                                <div class="btn-group" role="group">
                                                                    <form id="<?php echo $formId; ?>" method="POST" class="d-inline">
                                                                        <input type="hidden" name="account_id" value="<?php echo intval($account['id']); ?>">
                                                                        <button type="submit" name="update_account" class="btn btn-sm btn-success">Update</button>
                                                                    </form>
                                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this bank account?');">
                                                                        <input type="hidden" name="delete_account_id" value="<?php echo intval($account['id']); ?>">
                                                                        <button type="submit" name="delete_account" class="btn btn-sm btn-danger">Delete</button>
                                                                    </form>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">No bank accounts saved yet.</td>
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
