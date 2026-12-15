<?php
/**
 * Setup Interface for New Users
 */
$currentStep = $setupStatus['step'] ?? 'bank_account';
$bankAccounts = $bankAccounts ?? [];
?>

<style>
    .setup-container {
        max-width: 900px;
        margin: 0 auto;
        padding: 2rem;
    }
    .setup-header {
        text-align: center;
        margin-bottom: 2rem;
    }
    .setup-header h1 {
        color: #FFD700;
        font-size: 2rem;
        margin-bottom: 0.5rem;
    }
    .setup-header p {
        color: #6c757d;
        font-size: 1rem;
    }
    .step-indicator {
        display: flex;
        justify-content: center;
        margin-bottom: 3rem;
        position: relative;
    }
    .step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        z-index: 1;
    }
    .step-number {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        background: #e9ecef;
        color: #6c757d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.2rem;
        margin-bottom: 0.5rem;
        transition: all 0.3s;
    }
    .step-item.active .step-number {
        background: linear-gradient(135deg, #FFD700, #B8860B);
        color: white;
        transform: scale(1.1);
    }
    .step-item.completed .step-number {
        background: #28a745;
        color: white;
    }
    .step-label {
        font-size: 0.85rem;
        color: #6c757d;
        text-align: center;
        max-width: 100px;
    }
    .step-item.active .step-label {
        color: #FFD700;
        font-weight: 600;
    }
    .step-connector {
        position: absolute;
        top: 25px;
        left: 50%;
        right: -50%;
        height: 2px;
        background: #e9ecef;
        z-index: 0;
    }
    .step-item:last-child .step-connector {
        display: none;
    }
    .setup-card {
        background: white;
        border-radius: 15px;
        padding: 2rem;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }
    .form-group {
        margin-bottom: 1.5rem;
    }
    .form-group label {
        font-weight: 600;
        color: #333;
        margin-bottom: 0.5rem;
        display: block;
    }
    .form-group input,
    .form-group select {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
    }
    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: #FFD700;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    .package-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .package-card {
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
    }
    .package-card:hover {
        border-color: #FFD700;
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
    }
    .package-card.selected {
        border-color: #FFD700;
        background: rgba(102, 126, 234, 0.1);
    }
    .package-name {
        font-size: 1.2rem;
        font-weight: bold;
        color: #FFD700;
        margin-bottom: 0.5rem;
    }
    .package-price {
        font-size: 1.5rem;
        font-weight: bold;
        color: #333;
        margin-bottom: 0.25rem;
    }
    .package-points {
        color: #6c757d;
        font-size: 0.9rem;
    }
    .btn-primary {
        background: linear-gradient(135deg, #FFD700, #B8860B);
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 8px;
        color: white;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }
    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1rem;
    }
    .alert-info {
        background: #e7f3ff;
        color: #0066cc;
        border: 1px solid #b3d9ff;
    }
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .alert-warning {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }
    .file-upload-area {
        border: 2px dashed #ddd;
        border-radius: 8px;
        padding: 2rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s;
    }
    .file-upload-area:hover {
        border-color: #FFD700;
        background: rgba(102, 126, 234, 0.05);
    }
    .file-upload-area.dragover {
        border-color: #FFD700;
        background: rgba(102, 126, 234, 0.1);
    }
    #preview-image {
        max-width: 100%;
        max-height: 300px;
        margin-top: 1rem;
        border-radius: 8px;
    }
    .loading {
        display: none;
        text-align: center;
        padding: 1rem;
    }
    
    /* Full-screen loading overlay */
    .loading-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.7);
        z-index: 9999;
        justify-content: center;
        align-items: center;
        flex-direction: column;
    }
    
    .loading-overlay.active {
        display: flex;
    }
    
    .loading-spinner {
        width: 80px;
        height: 80px;
        border: 6px solid rgba(255, 215, 0, 0.3);
        border-top-color: #FFD700;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        margin-bottom: 1.5rem;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
    
    .loading-text {
        color: #FFD700;
        font-size: 1.25rem;
        font-weight: 600;
        text-align: center;
    }
    
    .loading-subtext {
        color: rgba(255, 255, 255, 0.8);
        font-size: 0.9rem;
        margin-top: 0.5rem;
        text-align: center;
    }
    .bank-info-block {
        background: rgba(0, 0, 0, 0.05);
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
        border: 1px solid rgba(255, 215, 0, 0.25);
    }
    .bank-info-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1rem;
        color: #FFD700;
    }
    .bank-info-header i {
        font-size: 1.75rem;
    }
    .bank-info-list {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
    }
    .bank-account-item {
        background: #ffffff;
        border-radius: 10px;
        padding: 1rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        border: 1px solid rgba(0,0,0,0.05);
        box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    }
    .bank-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #f3ba2f, #fcd975);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #2a2273;
        font-size: 1.5rem;
    }
    .bank-details strong {
        display: block;
        font-size: 0.95rem;
        color: #2a2273;
    }
    .bank-details span {
        display: block;
        font-size: 0.85rem;
        color: #565f6c;
    }
    .bank-support-note {
        margin-top: 1rem;
        font-size: 0.85rem;
        color: #6c757d;
    }
</style>

<div class="setup-container">
    <div class="setup-header">
        <h1><i class="bi bi-gear"></i> Complete Your Account Setup</h1>
        <p>Please complete the following steps to activate your account</p>
    </div>
    
    <!-- Step Indicator -->
    <div class="step-indicator">
        <div class="step-item <?php echo ($currentStep == 'bank_account' || $currentStep == 'package_purchase' || $currentStep == 'verify_key') ? 'active' : 'completed'; ?>">
            <div class="step-number">1</div>
            <div class="step-label">Bank Account</div>
            <div class="step-connector"></div>
        </div>
        <div class="step-item <?php echo ($currentStep == 'package_purchase' || $currentStep == 'verify_key') ? 'active' : ($currentStep == 'bank_account' ? '' : 'completed'); ?>">
            <div class="step-number">2</div>
            <div class="step-label">Purchase Package</div>
            <div class="step-connector"></div>
        </div>
        <div class="step-item <?php echo $currentStep == 'verify_key' ? 'active' : ($currentStep == 'completed' ? 'completed' : ''); ?>">
            <div class="step-number">3</div>
            <div class="step-label">Verify A-Key</div>
        </div>
    </div>
    
    <!-- Step 1: Bank Account Info -->
    <?php if ($currentStep == 'bank_account'): ?>
    <div class="setup-card">
        <h2 style="margin-bottom: 1.5rem; color: #FFD700;"><i class="bi bi-bank"></i> Step 1: Add Bank Account Information</h2>
        <form id="bankForm">
            <div class="form-group">
                <label>Bank Account Number</label>
                <input type="text" name="bank_account" id="bank_account" value="<?php echo htmlspecialchars($bankInfo['bank_account'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" id="bank_name" value="<?php echo htmlspecialchars($bankInfo['bank_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Account Holder Name</label>
                <input type="text" name="account_holder_name" id="account_holder_name" value="<?php echo htmlspecialchars($bankInfo['account_holder_name'] ?? ''); ?>" required>
            </div>
            <button type="submit" class="btn-primary">Save & Continue</button>
        </form>
        <div class="loading" id="bankLoading">Saving...</div>
    </div>
    <?php endif; ?>
    
    <!-- Step 2: Package Purchase -->
    <?php if ($currentStep == 'package_purchase'): ?>
    <div class="setup-card">
        <h2 style="margin-bottom: 1.5rem; color: #FFD700;"><i class="bi bi-box-seam"></i> Step 2: Purchase a Package</h2>
        
        <?php if ($pendingPurchase): ?>
            <?php if ($pendingPurchase['status'] == 'pending'): ?>
            <div class="alert alert-warning">
                <i class="bi bi-hourglass-split"></i> Your package purchase is pending admin approval. Please wait for admin to process your payment.
            </div>
            <?php elseif ($pendingPurchase['status'] == 'approved'): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> Your payment has been approved! Please proceed to Step 3 to enter your activation key.
            </div>
            <?php endif; ?>
        <?php else: ?>
        <div class="bank-info-block">
            <div class="bank-info-header">
                <i class="bi bi-bank2"></i>
                <div>
                    <strong>Bank Transfer Information</strong>
                    <div style="font-size:0.85rem; color:#d4af37;">Please complete your payment before uploading the receipt.</div>
                </div>
            </div>
            <div class="bank-info-list">
                <?php if (!empty($bankAccounts)): ?>
                    <?php foreach ($bankAccounts as $account): ?>
                        <?php
                            $iconClass = 'bi-bank';
                            if (!empty($account['acc_type'])) {
                                if ($account['acc_type'] === 'crypto') {
                                    $iconClass = 'bi-currency-bitcoin';
                                } elseif ($account['acc_type'] === 'personal') {
                                    $iconClass = 'bi-person-badge';
                                }
                            }
                        ?>
                        <div class="bank-account-item">
                            <div class="bank-icon">
                                <i class="<?php echo $iconClass; ?>"></i>
                            </div>
                            <div class="bank-details">
                                <strong><?php echo htmlspecialchars($account['acc_bank']); ?></strong>
                                <span>Account Name: <?php echo htmlspecialchars($account['acc_name']); ?></span>
                                <span>Account Number: <?php echo htmlspecialchars($account['acc_no']); ?></span>
                                <?php if (!empty($account['acc_type'])): ?>
                                    <span>Type: <?php echo ucfirst(htmlspecialchars($account['acc_type'])); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($account['instructions'])): ?>
                                    <span style="color:#2a2273;"><?php echo nl2br(htmlspecialchars($account['instructions'])); ?></span>
                                <?php endif; ?>
                                <span style="font-weight:600;">Reference: Use your username when transferring</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="bank-account-item">
                        <div class="bank-icon">
                            <i class="bi bi-info-circle"></i>
                        </div>
                        <div class="bank-details">
                            <strong>No bank accounts available yet</strong>
                            <span>Your sponsor or admin is setting up payment channels. Please contact support for assistance.</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="bank-support-note">
                <i class="bi bi-info-circle"></i>
                Need help completing your payment? Call customer support at <strong>+1 (800) 000-0000</strong> or email <strong>support@alphaplanetbridge.com</strong>.
            </div>
        </div>
        <p style="margin-bottom: 1.5rem; color: #6c757d;">Select a package and upload your payment screenshot:</p>
        
        <form id="packageForm" enctype="multipart/form-data">
            <div class="package-grid">
                <?php foreach ($packages as $package): ?>
                <div class="package-card" onclick="selectPackage(<?php echo $package['id']; ?>, '<?php echo htmlspecialchars($package['name']); ?>', <?php echo $package['price']; ?>, <?php echo $package['points']; ?>)">
                    <div class="package-name"><?php echo htmlspecialchars($package['name']); ?></div>
                    <div class="package-price">$<?php echo number_format($package['price'], 2); ?></div>
                    <div class="package-points"><?php echo $package['points']; ?> Points</div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <input type="hidden" name="package_id" id="selected_package_id">
            
            <div class="form-group">
                <label>Payment Screenshot</label>
                <div class="file-upload-area" onclick="document.getElementById('payment_screenshot').click()">
                    <i class="bi bi-cloud-upload" style="font-size: 3rem; color: #FFD700;"></i>
                    <p style="margin-top: 1rem;">Click to upload or drag and drop</p>
                    <p style="color: #6c757d; font-size: 0.85rem;">PNG, JPG, GIF up to 5MB</p>
                    <input type="file" name="payment_screenshot" id="payment_screenshot" accept="image/*" style="display: none;" required>
                    <img id="preview-image" style="display: none;">
                </div>
            </div>
            
            <button type="submit" class="btn-primary">Submit Payment</button>
        </form>
        <div class="loading" id="packageLoading">Submitting...</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <!-- Step 3: Verify Activation Key -->
    <?php if ($currentStep == 'verify_key'): ?>
    <div class="setup-card">
        <h2 style="margin-bottom: 1.5rem; color: #FFD700;"><i class="bi bi-key"></i> Step 3: Enter Activation Key</h2>
        
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> Your activation key has been sent to your email. Please enter it below to activate your package and complete your setup.
        </div>
        
        <form id="verifyForm">
            <div class="form-group">
                <label>Activation Key</label>
                <input type="text" name="activation_key" id="activation_key" placeholder="Enter your activation key" required style="text-transform: uppercase; letter-spacing: 2px; font-size: 1.2rem; text-align: center;">
            </div>
            <button type="submit" class="btn-primary">Verify & Activate</button>
        </form>
        <div class="loading" id="verifyLoading">Verifying...</div>
    </div>
    <?php endif; ?>
</div>

<!-- Full-screen loading overlay -->
<div class="loading-overlay" id="paymentLoadingOverlay">
    <div class="loading-spinner"></div>
    <div class="loading-text">Submitting Payment...</div>
    <div class="loading-subtext">Please wait while we process your payment screenshot</div>
</div>

<!-- Full-screen loading overlay for activation key -->
<div class="loading-overlay" id="verifyLoadingOverlay">
    <div class="loading-spinner"></div>
    <div class="loading-text">Verifying Activation Key...</div>
    <div class="loading-subtext">Please wait while we verify your activation key</div>
</div>

<script>
let selectedPackageId = null;

function selectPackage(id, name, price, points) {
    selectedPackageId = id;
    document.getElementById('selected_package_id').value = id;
    
    // Update UI
    document.querySelectorAll('.package-card').forEach(card => {
        card.classList.remove('selected');
    });
    event.currentTarget.classList.add('selected');
}

// Bank Account Form
document.getElementById('bankForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'save_bank_info');
    
    document.getElementById('bankLoading').style.display = 'block';
    
    try {
        const response = await fetch('setup_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            location.reload();
        } else {
            alert(result.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    } finally {
        document.getElementById('bankLoading').style.display = 'none';
    }
});

// Package Purchase Form
document.getElementById('packageForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    if (!selectedPackageId) {
        alert('Please select a package');
        return;
    }
    
    // Validate file upload
    const fileInput = document.getElementById('payment_screenshot');
    if (!fileInput.files || fileInput.files.length === 0) {
        alert('Please upload a payment screenshot');
        return;
    }
    
    const formData = new FormData(this);
    formData.append('action', 'purchase_package');
    formData.append('package_id', selectedPackageId);
    
    // Show full-screen loading overlay
    const loadingOverlay = document.getElementById('paymentLoadingOverlay');
    loadingOverlay.classList.add('active');
    
    // Disable form submission button
    const submitButton = this.querySelector('button[type="submit"]');
    const originalButtonText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Submitting...';
    
    try {
        const response = await fetch('setup_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            // Update loading text to show success
            loadingOverlay.querySelector('.loading-text').textContent = 'Payment Submitted Successfully!';
            loadingOverlay.querySelector('.loading-subtext').textContent = 'Redirecting...';
            
            // Wait a moment to show success message, then reload
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            // Hide loading overlay on error
            loadingOverlay.classList.remove('active');
            alert(result.message);
            submitButton.disabled = false;
            submitButton.innerHTML = originalButtonText;
        }
    } catch (error) {
        // Hide loading overlay on error
        loadingOverlay.classList.remove('active');
        alert('Error: ' + error.message);
        submitButton.disabled = false;
        submitButton.innerHTML = originalButtonText;
    }
});

// File Upload Preview
document.getElementById('payment_screenshot')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('preview-image');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Drag and Drop
const uploadArea = document.querySelector('.file-upload-area');
uploadArea?.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.classList.add('dragover');
});

uploadArea?.addEventListener('dragleave', function() {
    this.classList.remove('dragover');
});

uploadArea?.addEventListener('drop', function(e) {
    e.preventDefault();
    this.classList.remove('dragover');
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        document.getElementById('payment_screenshot').files = e.dataTransfer.files;
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('preview-image');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Verify Activation Key Form
document.getElementById('verifyForm')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const activationKey = document.getElementById('activation_key').value.trim();
    if (!activationKey) {
        alert('Please enter your activation key');
        return;
    }
    
    const formData = new FormData(this);
    formData.append('action', 'verify_key');
    
    // Show full-screen loading overlay
    const loadingOverlay = document.getElementById('verifyLoadingOverlay');
    loadingOverlay.classList.add('active');
    
    // Disable form submission button
    const submitButton = this.querySelector('button[type="submit"]');
    const originalButtonText = submitButton.innerHTML;
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Verifying...';
    
    try {
        const response = await fetch('setup_action.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        
        if (result.success) {
            // Update loading text to show success
            loadingOverlay.querySelector('.loading-text').textContent = 'Activation Successful!';
            loadingOverlay.querySelector('.loading-subtext').textContent = 'Your account has been activated. Redirecting...';
            
            // Wait a moment to show success message, then reload
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            // Hide loading overlay on error
            loadingOverlay.classList.remove('active');
            alert(result.message);
            submitButton.disabled = false;
            submitButton.innerHTML = originalButtonText;
        }
    } catch (error) {
        // Hide loading overlay on error
        loadingOverlay.classList.remove('active');
        alert('Error: ' + error.message);
        submitButton.disabled = false;
        submitButton.innerHTML = originalButtonText;
    }
});
</script>

