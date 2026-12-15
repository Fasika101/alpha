<?php
/**
 * Admin page to sync and calculate user ranks
 */

require_once 'config/auth.php';

$mlmAuth->requireLogin();

// Check if user is admin
if ($currentUser['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = 'Sync User Ranks';
$currentPage = 'admin_sync_ranks';
include 'includes/header.php';

require_once 'config/mlm_data.php';
$mlmData = new MLMData();
?>

<style>
    .sync-card {
        background: white;
        border-radius: 15px;
        padding: 2rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
    }
    .sync-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .status-badge {
        display: inline-block;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }
    .status-idle { background: #e5e7eb; color: #374151; }
    .status-running { background: #dbeafe; color: #1e40af; }
    .status-success { background: #d1fae5; color: #065f46; }
    .status-error { background: #fee2e2; color: #991b1b; }
    .progress-container {
        margin-top: 1rem;
        display: none;
    }
    .progress-bar {
        width: 100%;
        height: 30px;
        background: #e5e7eb;
        border-radius: 15px;
        overflow: hidden;
        position: relative;
    }
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #667eea, #764ba2);
        transition: width 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.85rem;
    }
    .log-container {
        background: #1e1e1e;
        color: #d4d4d4;
        padding: 1rem;
        border-radius: 10px;
        font-family: 'Courier New', monospace;
        font-size: 0.85rem;
        max-height: 400px;
        overflow-y: auto;
        margin-top: 1rem;
        display: none;
    }
    .log-line {
        margin: 0.25rem 0;
        white-space: pre-wrap;
        word-wrap: break-word;
    }
    .log-error { color: #f87171; }
    .log-success { color: #34d399; }
    .log-info { color: #60a5fa; }
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-top: 1.5rem;
    }
    .stat-card {
        background: #f9fafb;
        padding: 1rem;
        border-radius: 10px;
        text-align: center;
    }
    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #667eea;
    }
    .stat-label {
        font-size: 0.85rem;
        color: #6b7280;
        margin-top: 0.5rem;
    }
</style>

<div class="sync-header">
    <h2 style="margin: 0; font-size: 1.5rem;">
        <i class="bi bi-arrow-repeat"></i> Sync User Ranks
    </h2>
    <p style="margin: 0.5rem 0 0; opacity: 0.9;">
        Calculate and update all user ranks in the system. This process calculates ranks bottom-up to ensure accuracy.
    </p>
</div>

<div class="sync-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="margin: 0;">
            <i class="bi bi-gear"></i> Rank Synchronization
        </h5>
        <span id="statusBadge" class="status-badge status-idle">Idle</span>
    </div>
    
    <p style="color: #6b7280; margin-bottom: 1.5rem;">
        Click the button below to start syncing all user ranks. This will:
    </p>
    <ul style="color: #6b7280; margin-bottom: 1.5rem; padding-left: 1.5rem;">
        <li>Calculate ranks for all users (bottom-up approach)</li>
        <li>Update the <code>user_ranks</code> table with calculated ranks</li>
        <li>Show you a summary of changes</li>
    </ul>
    
    <button id="syncBtn" class="btn btn-primary" style="padding: 0.75rem 2rem;">
        <i class="bi bi-arrow-repeat"></i> Start Rank Sync
    </button>
    
    <div id="progressContainer" class="progress-container">
        <div class="progress-bar">
            <div id="progressFill" class="progress-fill" style="width: 0%;">0%</div>
        </div>
    </div>
    
    <div id="statsContainer" class="stats-grid" style="display: none;">
        <div class="stat-card">
            <div id="statUpdated" class="stat-value">0</div>
            <div class="stat-label">Updated</div>
        </div>
        <div class="stat-card">
            <div id="statCreated" class="stat-value">0</div>
            <div class="stat-label">Created</div>
        </div>
        <div class="stat-card">
            <div id="statErrors" class="stat-value">0</div>
            <div class="stat-label">Errors</div>
        </div>
        <div class="stat-card">
            <div id="statTotal" class="stat-value">0</div>
            <div class="stat-label">Total Processed</div>
        </div>
    </div>
    
    <div id="logContainer" class="log-container"></div>
</div>

<script>
document.getElementById('syncBtn').addEventListener('click', function() {
    const btn = this;
    const statusBadge = document.getElementById('statusBadge');
    const progressContainer = document.getElementById('progressContainer');
    const progressFill = document.getElementById('progressFill');
    const logContainer = document.getElementById('logContainer');
    const statsContainer = document.getElementById('statsContainer');
    
    // Disable button and update UI
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Syncing...';
    statusBadge.className = 'status-badge status-running';
    statusBadge.textContent = 'Running...';
    progressContainer.style.display = 'block';
    logContainer.style.display = 'block';
    logContainer.innerHTML = '<div class="log-line log-info">Starting rank synchronization...</div>';
    
    // Start sync
    fetch('config/sync_user_ranks.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            statusBadge.className = 'status-badge status-success';
            statusBadge.textContent = 'Completed';
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Sync Complete';
            
            // Update stats
            document.getElementById('statUpdated').textContent = data.updated || 0;
            document.getElementById('statCreated').textContent = data.created || 0;
            document.getElementById('statErrors').textContent = data.errors || 0;
            document.getElementById('statTotal').textContent = data.total || 0;
            statsContainer.style.display = 'grid';
            
            // Show log output
            const lines = data.output.split('\n');
            logContainer.innerHTML = '';
            lines.forEach(line => {
                if (!line.trim()) return;
                const logLine = document.createElement('div');
                logLine.className = 'log-line';
                if (line.includes('ERROR') || line.includes('WARNING')) {
                    logLine.className += ' log-error';
                } else if (line.includes('Updated') || line.includes('Created') || line.includes('complete')) {
                    logLine.className += ' log-success';
                } else {
                    logLine.className += ' log-info';
                }
                logLine.textContent = line;
                logContainer.appendChild(logLine);
            });
            logContainer.scrollTop = logContainer.scrollHeight;
            
            progressFill.style.width = '100%';
            progressFill.textContent = '100%';
            
            // Show rank changes if any
            if (data.rank_changes && data.rank_changes.length > 0) {
                const changesDiv = document.createElement('div');
                changesDiv.className = 'mt-3';
                changesDiv.innerHTML = '<h6>Rank Changes:</h6><ul>';
                data.rank_changes.forEach(change => {
                    changesDiv.innerHTML += `<li><strong>${change.username}</strong>: ${change.old_rank} → ${change.new_rank}</li>`;
                });
                changesDiv.innerHTML += '</ul>';
                logContainer.parentElement.appendChild(changesDiv);
            }
        } else {
            statusBadge.className = 'status-badge status-error';
            statusBadge.textContent = 'Error';
            btn.innerHTML = '<i class="bi bi-x-circle"></i> Sync Failed';
            logContainer.innerHTML += '<div class="log-line log-error">' + data.message + '</div>';
        }
    })
    .catch(error => {
        statusBadge.className = 'status-badge status-error';
        statusBadge.textContent = 'Error';
        btn.innerHTML = '<i class="bi bi-x-circle"></i> Sync Failed';
        logContainer.innerHTML += '<div class="log-line log-error">Error: ' + error.message + '</div>';
    })
    .finally(() => {
        btn.disabled = false;
        if (btn.textContent.includes('Complete') || btn.textContent.includes('Failed')) {
            setTimeout(() => {
                btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Start Rank Sync';
                statusBadge.className = 'status-badge status-idle';
                statusBadge.textContent = 'Idle';
            }, 3000);
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>

