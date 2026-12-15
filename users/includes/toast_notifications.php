<?php
/**
 * Toast Notification System
 */

/**
 * Display toast notification
 */
function showToast($message, $type = 'info', $duration = 5000) {
    ?>
    <script>
        // Create toast notification
        const toast = document.createElement('div');
        toast.className = 'toast-notification toast-<?php echo $type; ?>';
        toast.innerHTML = `
            <div class="toast-content">
                <i class="bi bi-<?php echo getToastIcon($type); ?>"></i>
                <span><?php echo htmlspecialchars($message); ?></span>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="bi bi-x"></i>
            </button>
        `;
        
        document.getElementById('toast-container').appendChild(toast);
        
        // Auto-dismiss after duration
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, <?php echo $duration; ?>);
    </script>
    <style>
        /* Toast Notification Styles */
        #toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 400px;
        }
        .toast-notification {
            background: white;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            justify-content: space-between;
            animation: slideIn 0.3s ease;
            min-width: 300px;
        }
        .toast-success {
            border-left: 4px solid #28a745;
        }
        .toast-error {
            border-left: 4px solid #dc3545;
        }
        .toast-warning {
            border-left: 4px solid #ffc107;
        }
        .toast-info {
            border-left: 4px solid #17a2b8;
        }
        .toast-content {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex: 1;
        }
        .toast-content i {
            font-size: 1.2rem;
        }
        .toast-success .toast-content i {
            color: #28a745;
        }
        .toast-error .toast-content i {
            color: #dc3545;
        }
        .toast-warning .toast-content i {
            color: #ffc107;
        }
        .toast-info .toast-content i {
            color: #17a2b8;
        }
        .toast-close {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: #6c757d;
            padding: 0.25rem;
        }
        .toast-close:hover {
            color: #333;
        }
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        @media (max-width: 767px) {
            #toast-container {
                right: 10px;
                left: 10px;
                max-width: none;
            }
            .toast-notification {
                min-width: auto;
            }
        }
    </style>
    <?php
}

function getToastIcon($type) {
    switch($type) {
        case 'success': return 'check-circle-fill';
        case 'error': return 'x-circle-fill';
        case 'warning': return 'exclamation-triangle-fill';
        case 'info': return 'info-circle-fill';
        default: return 'info-circle-fill';
    }
}
?>

<!-- Toast Container -->
<div id="toast-container"></div>

