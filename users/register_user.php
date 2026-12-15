<?php
require_once 'config/auth.php';
$mlmAuth->requireLogin();
require_once 'config/mlm_data.php';

$db = getDB();

// Ensure helper table exists outside of transactional logic to avoid implicit commits
try {
    $db->exec("CREATE TABLE IF NOT EXISTS position_id_usage (
        id INT PRIMARY KEY AUTO_INCREMENT,
        position_id INT NOT NULL,
        used_by_user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_position_user (position_id, used_by_user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {
    error_log('Failed to ensure position_id_usage table: ' . $e->getMessage());
}

// Fetch countries
$countries = [];
try {
    $stmt = $db->query("SELECT id, name, code FROM countries WHERE status = 'active' ORDER BY name");
    $countries = $stmt->fetchAll();
} catch (PDOException $e) {
    $countries = [];
}

$success_message = '';
$error_message = '';
$generated_username = '';

function fetchLocationId($db, $table, $name, $parentColumn = null, $parentId = null) {
    if (empty($name)) return null;
    $query = "SELECT id FROM {$table} WHERE name = ?";
    $params = [$name];
    if ($parentColumn && $parentId) {
        $query .= " AND {$parentColumn} = ?";
        $params[] = $parentId;
    }
    $query .= " LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row['id'] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_user'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $referral_id_input = trim($_POST['referral_id'] ?? '');
    $position_id_input = trim($_POST['position_id'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $branch = trim($_POST['branch'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $zone = trim($_POST['zone'] ?? '');

    $errors = [];

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    if (empty($password) || strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    foreach (['first_name' => 'First name', 'middle_name' => 'Middle name', 'last_name' => 'Last name', 'phone' => 'Phone number'] as $field => $label) {
        if (empty($$field)) {
            $errors[] = "{$label} is required";
        }
    }

    if (empty($country)) {
        $errors[] = "Country is required";
    }

    $referral_id = null;
    if (!empty($referral_id_input)) {
        $refStmt = $db->prepare("
            SELECT DISTINCT u.id 
            FROM users u
            INNER JOIN package_purchases pp ON u.id = pp.user_id
            WHERE (u.id = ? OR u.username = ?) 
              AND u.status = 'active'
              AND pp.verified_at IS NOT NULL
            LIMIT 1
        ");
        $refStmt->execute([$referral_id_input, $referral_id_input]);
        $refUser = $refStmt->fetch();
        if ($refUser) {
            $referral_id = $refUser['id'];
        } else {
            $errors[] = "Referral ID '{$referral_id_input}' does not exist, is not active, or has not activated a package";
        }
    }

    $position_id = null;
    if (empty($position_id_input)) {
        $errors[] = "Position ID is required";
    } else {
        $posStmt = $db->prepare("
            SELECT DISTINCT u.id 
            FROM users u
            INNER JOIN package_purchases pp ON u.id = pp.user_id
            WHERE (u.id = ? OR u.username = ?) 
              AND u.status = 'active'
              AND pp.verified_at IS NOT NULL
            LIMIT 1
        ");
        $posStmt->execute([$position_id_input, $position_id_input]);
        $posUser = $posStmt->fetch();
        if ($posUser) {
            $usageStmt = $db->prepare("SELECT COUNT(*) as usage_count FROM position_id_usage WHERE position_id = ?");
            $usageStmt->execute([$posUser['id']]);
            $usage = $usageStmt->fetch();
            if ($usage && $usage['usage_count'] >= 4) {
                $errors[] = "Position ID '{$position_id_input}' has already been used maximum times (4)";
            } else {
                $position_id = $posUser['id'];
            }
        } else {
            $errors[] = "Position ID '{$position_id_input}' does not exist, is not active, or has not activated a package";
        }
    }

    // Check email uniqueness
    if (empty($errors)) {
        $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            $errors[] = "Email already exists";
        }
    }

    if (empty($errors)) {
        try {
            $transactionStarted = false;
            $db->beginTransaction();
            $transactionStarted = true;

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sponsor_id = $referral_id ?: null;

            $country_id = fetchLocationId($db, 'countries', $country);
            $branch_id = fetchLocationId($db, 'branches', $branch, 'country_id', $country_id);
            $region_id = fetchLocationId($db, 'regions', $region, 'country_id', $country_id);
            $zone_id = fetchLocationId($db, 'zones', $zone, 'region_id', $region_id);

            $tempUsername = 'temp_' . time();
            $userStmt = $db->prepare("INSERT INTO users (username, email, password_hash, role, status, sponsor_id, referral_id, position_id) VALUES (?, ?, ?, 'user', 'active', ?, ?, ?)");
            $userStmt->execute([$tempUsername, $email, $password_hash, $sponsor_id, $referral_id, $position_id]);
            $user_id = $db->lastInsertId();

            $firstThree = strtoupper(substr($first_name, 0, 3));
            $middleThree = strtoupper(substr($middle_name, 0, 3));
            $generated_username = $firstThree . $middleThree . $user_id;

            $updateUsernameStmt = $db->prepare("UPDATE users SET username = ? WHERE id = ?");
            $updateUsernameStmt->execute([$generated_username, $user_id]);

            $profileStmt = $db->prepare("
                INSERT INTO user_profiles (user_id, first_name, middle_name, last_name, phone, referral_id, position_id, country_id, branch_id, region_id, zone_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $profileStmt->execute([$user_id, $first_name, $middle_name, $last_name, $phone, $referral_id, $position_id, $country_id, $branch_id, $region_id, $zone_id]);

            if (!empty($position_id)) {
                $trackStmt = $db->prepare("INSERT INTO position_id_usage (position_id, used_by_user_id) VALUES (?, ?)");
                $trackStmt->execute([$position_id, $user_id]);
            }

            $walletStmt = $db->prepare("INSERT INTO wallets (user_id, balance, total_earned, total_withdrawn) VALUES (?, 0.00, 0.00, 0.00)");
            $walletStmt->execute([$user_id]);

            $db->commit();
            $transactionStarted = false;
            $success_message = "User registered successfully! Generated username: {$generated_username}";
            $_POST = [];
        } catch (PDOException $e) {
            if (isset($transactionStarted) && $transactionStarted && $db->inTransaction()) {
                $db->rollBack();
            }
            $message = $e->getMessage();
            if (stripos($message, 'no active transaction') !== false) {
                $message = 'A database error occurred after saving the user. Please refresh to verify the account.';
            }
            $error_message = "Registration failed: " . $message;
            error_log("Admin register user error: " . $e->getMessage());
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

$pageTitle = 'Register User';
$currentPage = 'register_user';
include 'includes/header.php';
?>

<div class="card mb-4">
    <div class="card-body">
        <h4 class="card-title mb-3">Register New User</h4>
        <p class="text-muted mb-4">Use the form below to create a new member account with the same requirements as the public registration form.</p>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>Success!</strong> <?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> <?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form method="POST" id="admin-register-form">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Middle Name</label>
                    <input type="text" name="middle_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Phone</label>
                    <input type="tel" name="phone" class="form-control" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Referral ID</label>
                    <input type="text" name="referral_id" id="referral_id_input" class="form-control" placeholder="Username or ID" value="<?php echo htmlspecialchars($_POST['referral_id'] ?? ''); ?>">
                    <div id="referral_id_results" class="autocomplete-results"></div>
                    <small id="referral_id_status" class="validation-status"></small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Position ID <span class="text-danger">*</span></label>
                    <input type="text" name="position_id" id="position_id_input" class="form-control" placeholder="Username or ID" required value="<?php echo htmlspecialchars($_POST['position_id'] ?? ''); ?>" autocomplete="off">
                    <div id="position_id_results" class="autocomplete-results"></div>
                    <small id="position_id_status" class="validation-status"></small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Country <span class="text-danger">*</span></label>
                    <select name="country" id="country_select" class="form-select" required>
                        <option value="">Choose a country</option>
                        <?php foreach ($countries as $countryRow): ?>
                            <option value="<?php echo htmlspecialchars($countryRow['name']); ?>" data-country-id="<?php echo $countryRow['id']; ?>" <?php echo (($_POST['country'] ?? '') === $countryRow['name']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($countryRow['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Branch</label>
                    <select name="branch" id="branch_select" class="form-select">
                        <option value="">Choose a branch</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Region</label>
                    <select name="region" id="region_select" class="form-select">
                        <option value="">Choose a region</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Zone</label>
                    <select name="zone" id="zone_select" class="form-select">
                        <option value="">Choose a zone</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" id="password" class="form-control" minlength="6" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                    <small id="password-match" class="form-text"></small>
                </div>
            </div>
            <div class="mt-4 text-end">
                <button type="submit" name="register_user" class="btn btn-primary">Register User</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<style>
.autocomplete-results {
    position: absolute;
    background: white;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
    width: 100%;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    display: none;
}
.autocomplete-results .result-item {
    padding: 10px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f3f4f6;
}
.autocomplete-results .result-item:last-child {
    border-bottom: none;
}
.validation-status {
    display: block;
    margin-top: 6px;
    font-size: 12px;
}
.validation-status.success { color: #059669; }
.validation-status.error { color: #dc2626; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const matchMessage = document.getElementById('password-match');

    function checkPasswordMatch() {
        if (password.value === '' || confirmPassword.value === '') {
            matchMessage.textContent = '';
            return;
        }
        if (password.value === confirmPassword.value) {
            matchMessage.textContent = '✓ Passwords match';
            matchMessage.style.color = '#28a745';
        } else {
            matchMessage.textContent = '✗ Passwords do not match';
            matchMessage.style.color = '#dc3545';
        }
    }

    password.addEventListener('input', checkPasswordMatch);
    confirmPassword.addEventListener('input', checkPasswordMatch);

    const countrySelect = document.getElementById('country_select');
    const branchSelect = document.getElementById('branch_select');
    const regionSelect = document.getElementById('region_select');
    const zoneSelect = document.getElementById('zone_select');

    countrySelect.addEventListener('change', function() {
        const countryId = this.options[this.selectedIndex].getAttribute('data-country-id');
        branchSelect.innerHTML = '<option value="">Choose a branch</option>';
        regionSelect.innerHTML = '<option value="">Choose a region</option>';
        zoneSelect.innerHTML = '<option value="">Choose a zone</option>';

        if (countryId) {
            fetch('../api/get_branches.php?country_id=' + countryId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.branches) {
                        data.branches.forEach(function(branch) {
                            const option = document.createElement('option');
                            option.value = branch.name;
                            option.textContent = branch.name;
                            branchSelect.appendChild(option);
                        });
                    }
                });

            fetch('../api/get_regions_public.php?country_id=' + countryId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.regions) {
                        data.regions.forEach(function(region) {
                            const option = document.createElement('option');
                            option.value = region.name;
                            option.setAttribute('data-region-id', region.id);
                            option.textContent = region.name;
                            regionSelect.appendChild(option);
                        });
                    }
                });
        }
    });

    regionSelect.addEventListener('change', function() {
        const regionId = this.options[this.selectedIndex].getAttribute('data-region-id');
        zoneSelect.innerHTML = '<option value="">Choose a zone</option>';
        if (regionId) {
            fetch('../api/get_zones_public.php?region_id=' + regionId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.zones) {
                        data.zones.forEach(function(zone) {
                            const option = document.createElement('option');
                            option.value = zone.name;
                            option.textContent = zone.name;
                            zoneSelect.appendChild(option);
                        });
                    }
                });
        }
    });

    function setupUsernameValidation(inputId, resultsId, statusId, checkUsage) {
        const inputEl = document.getElementById(inputId);
        const resultsEl = document.getElementById(resultsId);
        const statusEl = document.getElementById(statusId);
        let timeout;

        // Hide the results dropdown (we're not using it anymore)
        resultsEl.style.display = 'none';

        inputEl.addEventListener('input', function() {
            const query = this.value.trim();
            clearTimeout(timeout);
            
            // Only validate username (no spaces, at least 1 character)
            if (query.length < 1 || query.includes(' ')) {
                statusEl.textContent = '';
                statusEl.className = 'validation-status';
                return;
            }
            
            // Debounce validation
            timeout = setTimeout(function() {
                fetch('../api/search_users.php?q=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.users && data.users.length > 0) {
                            // Find exact match by username or ID
                            const matchedUser = data.users.find(user => 
                                user.username.toLowerCase() === query.toLowerCase() || 
                                String(user.id) === query
                            );
                            
                            if (matchedUser) {
                                const displayName = matchedUser.full_name ? matchedUser.full_name : matchedUser.username;
                                statusEl.textContent = '✓ Valid - ' + displayName;
                                statusEl.className = 'validation-status success';
                                
                                if (checkUsage) {
                                    fetch('../api/check_position_usage.php?position_id=' + matchedUser.id)
                                        .then(response => response.json())
                                        .then(usageData => {
                                            if (usageData.success) {
                                                if (usageData.usage_count >= 4) {
                                                    statusEl.textContent = '✗ Position ID has been used maximum times (4)';
                                                    statusEl.className = 'validation-status error';
                                                } else {
                                                    statusEl.textContent = '✓ Valid - ' + displayName + ' (Used: ' + usageData.usage_count + '/4)';
                                                    statusEl.className = 'validation-status success';
                                                }
                                            }
                                        });
                                }
                            } else {
                                statusEl.textContent = '✗ Username not found';
                                statusEl.className = 'validation-status error';
                            }
                        } else {
                            statusEl.textContent = '✗ Username not found';
                            statusEl.className = 'validation-status error';
                        }
                    })
                    .catch(error => {
                        statusEl.textContent = '';
                        statusEl.className = 'validation-status';
                    });
            }, 500); // Increased debounce to 500ms
        });

        inputEl.addEventListener('blur', function() {
            const value = this.value.trim();
            if (!value) {
                statusEl.textContent = '';
                statusEl.className = 'validation-status';
                return;
            }
            
            // Only validate username (no spaces)
            if (value.includes(' ')) {
                statusEl.textContent = '✗ Please enter a username (no spaces)';
                statusEl.className = 'validation-status error';
                return;
            }
            
            fetch('../api/search_users.php?q=' + encodeURIComponent(value))
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.users && data.users.length > 0) {
                        const matchedUser = data.users.find(user => 
                            user.username.toLowerCase() === value.toLowerCase() || 
                            String(user.id) === value
                        );
                        
                        if (matchedUser) {
                            const displayName = matchedUser.full_name ? matchedUser.full_name : matchedUser.username;
                            statusEl.textContent = '✓ Valid - ' + displayName;
                            statusEl.className = 'validation-status success';
                            
                            if (checkUsage) {
                                fetch('../api/check_position_usage.php?position_id=' + matchedUser.id)
                                    .then(response => response.json())
                                    .then(usageData => {
                                        if (usageData.success) {
                                            if (usageData.usage_count >= 4) {
                                                statusEl.textContent = '✗ Position ID has been used maximum times (4)';
                                                statusEl.className = 'validation-status error';
                                            } else {
                                                statusEl.textContent = '✓ Valid - ' + displayName + ' (Used: ' + usageData.usage_count + '/4)';
                                                statusEl.className = 'validation-status success';
                                            }
                                        }
                                    });
                            }
                        } else {
                            statusEl.textContent = '✗ Username not found';
                            statusEl.className = 'validation-status error';
                        }
                    } else {
                        statusEl.textContent = '✗ Username not found';
                        statusEl.className = 'validation-status error';
                    }
                });
        });
    }

    setupUsernameValidation('referral_id_input', 'referral_id_results', 'referral_id_status', false);
    setupUsernameValidation('position_id_input', 'position_id_results', 'position_id_status', true);
});
</script>

