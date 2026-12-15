<?php
/**
 * MLM System MLM Configuration
 */  

require_once 'config/auth.php';

$mlmAuth->requireLogin();

$pageTitle = 'MLM Configuration';
$currentPage = 'mlm_config';
include 'includes/header.php';
?>

<style>
    .config-header {
        background: linear-gradient(135deg, #FFD700 0%, #B8860B 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 15px;
        margin-bottom: 1.5rem;
    }
    .config-card {
        background: white;
        border-radius: 15px;
        padding: 1.5rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 1rem;
    }
    .rank-structure {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-top: 1rem;
    }
    .rank-item {
        border: 1px solid #f0f0f0;
        border-radius: 10px;
        padding: 1rem;
        text-align: center;
        transition: all 0.3s;
    }
    .rank-item:hover {
        border-color: #FFD700;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.1);
    }
</style>

<!-- Configuration Header -->
<div class="config-header">
    <h2 style="font-size: 1.25rem; margin-bottom: 0.5rem;">
        <i class="bi bi-diagram-3"></i> MLM Configuration
    </h2>
    <p style="margin: 0; font-size: 0.9rem;">Manage rank structure and commission rules</p>
</div>

<!-- Rank Structure -->
<div class="config-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 style="font-size: 1rem; margin: 0;">
            <i class="bi bi-award"></i> Rank Structure
        </h5>
        <button class="btn btn-sm btn-primary" style="font-size: 0.8rem;">
            <i class="bi bi-plus-circle"></i> Add Rank
        </button>
    </div>
    
    <div class="rank-structure">
        <div class="rank-item">
            <i class="bi bi-award" style="font-size: 2rem; color: #cd7f32;"></i>
            <h6 style="margin: 0.5rem 0; font-size: 0.9rem; font-weight: 600;">Bronze</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Level 1</p>
            <div style="font-size: 0.8rem; color: #FFD700; font-weight: 600;">100 Points</div>
            <div style="font-size: 0.75rem; color: #6c757d;">5% Commission</div>
            <button class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
        
        <div class="rank-item">
            <i class="bi bi-award" style="font-size: 2rem; color: #c0c0c0;"></i>
            <h6 style="margin: 0.5rem 0; font-size: 0.9rem; font-weight: 600;">Silver</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Level 2</p>
            <div style="font-size: 0.8rem; color: #FFD700; font-weight: 600;">300 Points</div>
            <div style="font-size: 0.75rem; color: #6c757d;">7.5% Commission</div>
            <button class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
        
        <div class="rank-item">
            <i class="bi bi-award" style="font-size: 2rem; color: #ffd700;"></i>
            <h6 style="margin: 0.5rem 0; font-size: 0.9rem; font-weight: 600;">Gold</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Level 3</p>
            <div style="font-size: 0.8rem; color: #FFD700; font-weight: 600;">600 Points</div>
            <div style="font-size: 0.75rem; color: #6c757d;">10% Commission</div>
            <button class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
        
        <div class="rank-item">
            <i class="bi bi-award" style="font-size: 2rem; color: #4facfe;"></i>
            <h6 style="margin: 0.5rem 0; font-size: 0.9rem; font-weight: 600;">Platinum</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Level 4</p>
            <div style="font-size: 0.8rem; color: #FFD700; font-weight: 600;">1200 Points</div>
            <div style="font-size: 0.75rem; color: #6c757d;">12.5% Commission</div>
            <button class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
        
        <div class="rank-item">
            <i class="bi bi-gem" style="font-size: 2rem; color: #f093fb;"></i>
            <h6 style="margin: 0.5rem 0; font-size: 0.9rem; font-weight: 600;">Diamond</h6>
            <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Level 5</p>
            <div style="font-size: 0.8rem; color: #FFD700; font-weight: 600;">2500 Points</div>
            <div style="font-size: 0.75rem; color: #6c757d;">15% Commission</div>
            <button class="btn btn-sm btn-outline-primary mt-2" style="font-size: 0.7rem;">
                <i class="bi bi-pencil"></i> Edit
            </button>
        </div>
    </div>
</div>

<!-- Commission Rules -->
<div class="config-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-cash-coin"></i> Commission Rules
    </h5>
    
    <div class="form-section">
        <label class="form-label" style="font-size: 0.9rem; font-weight: 600; display: block; margin-bottom: 1rem;">Commission Types</label>
        <div style="display: grid; gap: 1rem;">
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong style="font-size: 0.9rem;">Direct Commission</strong>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Earn from direct referrals</p>
                    </div>
                    <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
                </div>
                <div class="form-group mt-2">
                    <input type="number" class="form-control" value="10" step="0.5" placeholder="Rate %" style="font-size: 0.85rem;">
                </div>
            </div>
            
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong style="font-size: 0.9rem;">Binary Commission</strong>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Left/Right leg volume matching</p>
                    </div>
                    <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
                </div>
                <div class="form-group mt-2">
                    <input type="number" class="form-control" value="8" step="0.5" placeholder="Rate %" style="font-size: 0.85rem;">
                </div>
            </div>
            
            <div style="border: 1px solid #f0f0f0; border-radius: 10px; padding: 1rem;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong style="font-size: 0.9rem;">Leadership Bonus</strong>
                        <p style="font-size: 0.75rem; color: #6c757d; margin: 0.25rem 0;">Performance-based leadership rewards</p>
                    </div>
                    <div class="toggle-switch active" onclick="toggleSwitch(this)"></div>
                </div>
                <div class="form-group mt-2">
                    <input type="number" class="form-control" value="5" step="0.5" placeholder="Rate %" style="font-size: 0.85rem;">
                </div>
            </div>
        </div>
    </div>
    
    <button class="btn btn-primary mt-3" style="font-size: 0.85rem;">
        <i class="bi bi-check-circle"></i> Save Configuration
    </button>
</div>

<!-- Bonus Configuration -->
<div class="config-card">
    <h5 style="font-size: 1rem; margin-bottom: 1rem;">
        <i class="bi bi-gift"></i> Bonus Configuration
    </h5>
    
    <div class="form-group">
        <label class="form-label" style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.5rem;">Signup Bonus</label>
        <input type="number" class="form-control" value="100" placeholder="Points" style="font-size: 0.85rem;">
    </div>
    
    <div class="form-group">
        <label class="form-label" style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.5rem;">Recruitment Bonus (per recruit)</label>
        <input type="number" class="form-control" value="50" placeholder="Points" style="font-size: 0.85rem;">
    </div>
    
    <div class="form-group">
        <label class="form-label" style="font-size: 0.85rem; font-weight: 600; display: block; margin-bottom: 0.5rem;">Sales Volume Bonus Threshold</label>
        <input type="number" class="form-control" value="1000" placeholder="USD" style="font-size: 0.85rem;">
    </div>
    
    <button class="btn btn-primary" style="font-size: 0.85rem;">
        <i class="bi bi-check-circle"></i> Save Bonuses
    </button>
</div>

<?php include 'includes/footer.php'; ?>

<script>
function toggleSwitch(element) {
    element.classList.toggle('active');
}
</script>





