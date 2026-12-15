<?php require_once __DIR__ . '/include/boot.php'; ?>
<!DOCTYPE html>
<html lang="en"> 

<?php
include 'header.php';
require_once 'include/require_auth.php';

// Get rank distribution stats from database
$rankStatsQuery = "
    SELECT 
        mr.rank_name,
        mr.rank_level,
        COUNT(ur.user_id) as user_count
    FROM mlm_ranks mr
    LEFT JOIN user_ranks ur ON mr.id = ur.rank_id
    LEFT JOIN users u ON ur.user_id = u.id AND u.status = 'active'
    GROUP BY mr.id, mr.rank_name, mr.rank_level
    ORDER BY mr.rank_level ASC
";
$rankStatsResult = mysqli_query($connection, $rankStatsQuery);
$rankStats = [];
while ($row = mysqli_fetch_assoc($rankStatsResult)) {
    $rankStats[] = $row;
}

// Get total active users
$totalUsersQuery = "SELECT COUNT(*) as total FROM users WHERE status = 'active'";
$totalUsersResult = mysqli_query($connection, $totalUsersQuery);
$totalUsers = mysqli_fetch_assoc($totalUsersResult)['total'] ?? 0;

// Get users without ranks
$usersWithoutRanksQuery = "
    SELECT COUNT(*) as total 
    FROM users u 
    WHERE u.status = 'active' 
    AND u.id NOT IN (SELECT user_id FROM user_ranks WHERE user_id IS NOT NULL)
";
$usersWithoutRanksResult = mysqli_query($connection, $usersWithoutRanksQuery);
$usersWithoutRanks = mysqli_fetch_assoc($usersWithoutRanksResult)['total'] ?? 0;

// Handle clear all ranks
$clearMessage = '';
$clearError = '';
if (isset($_POST['clear_all_ranks'])) {
    $confirmText = trim($_POST['confirm_text'] ?? '');
    if ($confirmText === 'CLEAR ALL RANKS') {
        $deleteResult = mysqli_query($connection, "DELETE FROM user_ranks");
        if ($deleteResult) {
            $affectedRows = mysqli_affected_rows($connection);
            $clearMessage = "Successfully cleared all ranks! Deleted {$affectedRows} rank records.";
            $_SESSION['success'] = $clearMessage;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $clearError = "Error clearing ranks: " . mysqli_error($connection);
        }
    } else {
        $clearError = "Confirmation text does not match. Please type 'CLEAR ALL RANKS' exactly.";
    }
}

// Get recent rank changes (last 20)
$recentChangesQuery = "
    SELECT 
        u.id,
        u.username,
        ur.rank_title,
        ur.points,
        ur.id as rank_record_id
    FROM user_ranks ur
    JOIN users u ON ur.user_id = u.id
    WHERE u.status = 'active'
    ORDER BY ur.id DESC
    LIMIT 20
";
$recentChangesResult = mysqli_query($connection, $recentChangesQuery);
$recentChanges = [];
while ($row = mysqli_fetch_assoc($recentChangesResult)) {
    $recentChanges[] = $row;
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
                                <h4 class="page-title">Rank Processing & Analytics</h4>
                            </div>
                        </div>
                    </div>
                    <!-- end page title -->

                    <!-- Display Messages -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($clearError)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($clearError); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Rank Processing Card -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-refresh-line"></i> Process User Ranks
                                    </h4>
                                    <p class="text-muted">
                                        Calculate and update all user ranks in the system. This process calculates ranks bottom-up to ensure accuracy.
                                    </p>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Processing Mode</label>
                                                <select class="form-select" id="processingMode">
                                                    <option value="all">Process All Users</option>
                                                    <option value="missing">Process Users Without Ranks Only</option>
                                                    <option value="specific">Process Specific User</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6" id="specificUserContainer" style="display: none;">
                                            <div class="mb-3">
                                                <label class="form-label">User ID or Username</label>
                                                <input type="text" class="form-control" id="specificUserId" placeholder="Enter user ID or username">
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2 flex-wrap">
                                        <button id="processRanksBtn" class="btn btn-primary btn-lg">
                                            <i class="ri-play-line"></i> Start Processing Ranks
                                        </button>
                                        <button type="button" class="btn btn-danger btn-lg" id="clearRanksBtn" data-bs-toggle="modal" data-bs-target="#clearRanksModal">
                                            <i class="ri-delete-bin-line"></i> Clear All Ranks
                                        </button>
                                    </div>

                                    <!-- Progress Section -->
                                    <div id="progressSection" style="display: none;" class="mt-4">
                                        <div class="progress" style="height: 30px;">
                                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" 
                                                 role="progressbar" style="width: 0%">0%</div>
                                        </div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <span id="progressText">Initializing...</span>
                                            </small>
                                        </div>
                                    </div>

                                    <!-- Results Section -->
                                    <div id="resultsSection" style="display: none;" class="mt-4">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="card bg-primary text-white">
                                                    <div class="card-body">
                                                        <h3 id="statUpdated" class="mb-0">0</h3>
                                                        <p class="mb-0">Updated</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="card bg-success text-white">
                                                    <div class="card-body">
                                                        <h3 id="statCreated" class="mb-0">0</h3>
                                                        <p class="mb-0">Created</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="card bg-danger text-white">
                                                    <div class="card-body">
                                                        <h3 id="statErrors" class="mb-0">0</h3>
                                                        <p class="mb-0">Errors</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="card bg-info text-white">
                                                    <div class="card-body">
                                                        <h3 id="statTotal" class="mb-0">0</h3>
                                                        <p class="mb-0">Total Processed</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Rank Changes Table -->
                                        <div id="rankChangesTable" class="mt-4" style="display: none;">
                                            <h5>Rank Changes</h5>
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>User ID</th>
                                                            <th>Username</th>
                                                            <th>Old Rank</th>
                                                            <th>New Rank</th>
                                                            <th>Level</th>
                                                            <th>Points</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="rankChangesBody">
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Log Output -->
                                        <div class="mt-4">
                                            <h5>Processing Log</h5>
                                            <div id="logOutput" class="bg-dark text-light p-3 rounded" 
                                                 style="max-height: 400px; overflow-y: auto; font-family: monospace; font-size: 12px;">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Rank Distribution Card -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-bar-chart-line"></i> Rank Distribution
                                    </h4>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h2 class="mb-0"><?php echo $totalUsers; ?></h2>
                                                    <p class="mb-0 text-muted">Total Active Users</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h2 class="mb-0"><?php echo $usersWithoutRanks; ?></h2>
                                                    <p class="mb-0 text-muted">Users Without Ranks</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card bg-light">
                                                <div class="card-body text-center">
                                                    <h2 class="mb-0"><?php echo count($rankStats); ?></h2>
                                                    <p class="mb-0 text-muted">Total Rank Levels</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Rank Name</th>
                                                    <th>Level</th>
                                                    <th>User Count</th>
                                                    <th>Percentage</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($rankStats as $stat): 
                                                    $percentage = $totalUsers > 0 ? round(($stat['user_count'] / $totalUsers) * 100, 2) : 0;
                                                ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($stat['rank_name']); ?></strong></td>
                                                    <td><?php echo $stat['rank_level']; ?></td>
                                                    <td><?php echo $stat['user_count']; ?></td>
                                                    <td>
                                                        <div class="progress" style="height: 20px;">
                                                            <div class="progress-bar" role="progressbar" 
                                                                 style="width: <?php echo $percentage; ?>%">
                                                                <?php echo $percentage; ?>%
                                                            </div>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Rank Changes -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h4 class="header-title mb-3">
                                        <i class="ri-history-line"></i> Recent Rank Updates
                                    </h4>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>User ID</th>
                                                    <th>Username</th>
                                                    <th>Rank</th>
                                                    <th>Points</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($recentChanges as $change): ?>
                                                <tr>
                                                    <td><?php echo $change['id']; ?></td>
                                                    <td><?php echo htmlspecialchars($change['username']); ?></td>
                                                    <td><strong><?php echo htmlspecialchars($change['rank_title']); ?></strong></td>
                                                    <td><?php echo number_format($change['points'], 2); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div> <!-- container -->
            </div> <!-- content -->
        </div> <!-- content-page -->
    </div> <!-- wrapper -->

    <script>
    // Show/hide specific user input
    document.getElementById('processingMode').addEventListener('change', function() {
        const specificContainer = document.getElementById('specificUserContainer');
        if (this.value === 'specific') {
            specificContainer.style.display = 'block';
        } else {
            specificContainer.style.display = 'none';
        }
    });

    // Process ranks
    document.getElementById('processRanksBtn').addEventListener('click', function() {
        const btn = this;
        const mode = document.getElementById('processingMode').value;
        const specificUserId = document.getElementById('specificUserId').value;
        
        // Disable button
        btn.disabled = true;
        btn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Processing...';
        
        // Show progress
        document.getElementById('progressSection').style.display = 'block';
        document.getElementById('resultsSection').style.display = 'block';
        document.getElementById('logOutput').innerHTML = '<div class="text-info">Starting rank processing...</div>';
        
        // Prepare request data
        const formData = new FormData();
        formData.append('mode', mode);
        if (mode === 'specific' && specificUserId) {
            formData.append('user_id', specificUserId);
        }
        
        // Start processing
        fetch('api/process_ranks.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stats
                document.getElementById('statUpdated').textContent = data.updated || 0;
                document.getElementById('statCreated').textContent = data.created || 0;
                document.getElementById('statErrors').textContent = data.errors || 0;
                document.getElementById('statTotal').textContent = data.total || 0;
                
                // Update progress
                document.getElementById('progressBar').style.width = '100%';
                document.getElementById('progressBar').textContent = '100%';
                document.getElementById('progressText').textContent = 'Processing complete!';
                
                // Show rank changes
                if (data.rank_changes && data.rank_changes.length > 0) {
                    const tbody = document.getElementById('rankChangesBody');
                    tbody.innerHTML = '';
                    data.rank_changes.forEach(change => {
                        const row = tbody.insertRow();
                        row.innerHTML = `
                            <td>${change.user_id}</td>
                            <td>${change.username}</td>
                            <td>${change.old_rank}</td>
                            <td><strong>${change.new_rank}</strong></td>
                            <td>${change.level}</td>
                            <td>${change.points}</td>
                        `;
                    });
                    document.getElementById('rankChangesTable').style.display = 'block';
                }
                
                // Show log
                const logOutput = document.getElementById('logOutput');
                const lines = data.output.split('\n');
                logOutput.innerHTML = '';
                lines.forEach(line => {
                    if (!line.trim()) return;
                    const div = document.createElement('div');
                    div.className = 'mb-1';
                    if (line.includes('ERROR') || line.includes('WARNING')) {
                        div.className += ' text-danger';
                    } else if (line.includes('Updated') || line.includes('Created') || line.includes('complete')) {
                        div.className += ' text-success';
                    } else {
                        div.className += ' text-info';
                    }
                    div.textContent = line;
                    logOutput.appendChild(div);
                });
                logOutput.scrollTop = logOutput.scrollHeight;
                
                btn.innerHTML = '<i class="ri-check-line"></i> Processing Complete';
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-success');
            } else {
                document.getElementById('logOutput').innerHTML = 
                    '<div class="text-danger">Error: ' + data.message + '</div>';
                btn.innerHTML = '<i class="ri-close-line"></i> Processing Failed';
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-danger');
            }
        })
        .catch(error => {
            document.getElementById('logOutput').innerHTML = 
                '<div class="text-danger">Error: ' + error.message + '</div>';
            btn.innerHTML = '<i class="ri-close-line"></i> Processing Failed';
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-danger');
        })
        .finally(() => {
            btn.disabled = false;
            setTimeout(() => {
                btn.innerHTML = '<i class="ri-play-line"></i> Start Processing Ranks';
                btn.classList.remove('btn-success', 'btn-danger');
                btn.classList.add('btn-primary');
            }, 5000);
        });
    });
    
    // Ensure Clear All Ranks button works
    document.addEventListener('DOMContentLoaded', function() {
        const clearBtn = document.getElementById('clearRanksBtn');
        const modalElement = document.getElementById('clearRanksModal');
        
        if (clearBtn && modalElement) {
            // Function to show modal
            function showModal() {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const modal = new bootstrap.Modal(modalElement);
                    modal.show();
                } else {
                    // Fallback: show modal manually
                    modalElement.style.display = 'block';
                    modalElement.classList.add('show');
                    document.body.classList.add('modal-open');
                    const backdrop = document.createElement('div');
                    backdrop.className = 'modal-backdrop fade show';
                    backdrop.id = 'modalBackdrop';
                    backdrop.addEventListener('click', hideModal);
                    document.body.appendChild(backdrop);
                }
            }
            
            // Function to hide modal
            function hideModal() {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const modal = bootstrap.Modal.getInstance(modalElement);
                    if (modal) modal.hide();
                } else {
                    // Fallback: hide modal manually
                    modalElement.style.display = 'none';
                    modalElement.classList.remove('show');
                    document.body.classList.remove('modal-open');
                    const backdrop = document.getElementById('modalBackdrop');
                    if (backdrop) backdrop.remove();
                }
            }
            
            // Button click handler
            clearBtn.addEventListener('click', function(e) {
                e.preventDefault();
                showModal();
            });
            
            // Close button handlers
            const closeButtons = modalElement.querySelectorAll('[data-bs-dismiss="modal"], .btn-close, .btn-secondary');
            closeButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    hideModal();
                });
            });
        }
    });
    </script>

    <!-- Clear All Ranks Modal -->
    <div class="modal fade" id="clearRanksModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="ri-alert-line"></i> Clear All Ranks
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="alert alert-danger">
                            <strong><i class="ri-alert-line"></i> Warning!</strong> This action cannot be undone!
                        </div>
                        <p>This will <strong>permanently delete</strong> all rank records from the <code>user_ranks</code> table.</p>
                        <p class="mb-3">After clearing, you will need to process ranks again to recalculate them with the new logic.</p>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                Type <strong>CLEAR ALL RANKS</strong> to confirm:
                            </label>
                            <input type="text" name="confirm_text" class="form-control" placeholder="CLEAR ALL RANKS" required>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="ri-information-line"></i> 
                            <strong>Current Status:</strong><br>
                            Total Active Users: <strong><?php echo number_format($totalUsers); ?></strong><br>
                            Users with Ranks: <strong><?php echo number_format($totalUsers - $usersWithoutRanks); ?></strong><br>
                            Users without Ranks: <strong><?php echo number_format($usersWithoutRanks); ?></strong>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="clear_all_ranks" class="btn btn-danger">
                            <i class="ri-delete-bin-line"></i> Clear All Ranks
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
        <!-- Vendor core (includes jQuery) -->
        <script src="assets/js/vendor.min.js"></script>

<!-- Datatables js -->
<script src="assets/vendor/datatables.net/js/jquery.dataTables.min.js"></script>
<script src="assets/vendor/datatables.net-bs5/js/dataTables.bootstrap5.min.js"></script>
<script src="assets/vendor/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
<script src="assets/vendor/datatables.net-responsive-bs5/js/responsive.bootstrap5.min.js"></script>
    <?php include 'footer.php'; ?>
</body>
</html>
