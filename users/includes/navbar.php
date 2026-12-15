<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fetch user data from database
$userFirstName = 'Admin User';
$userRank = 'New User'; // Default to first rank (New User)
$userPhoto = null;

// Check if we're using MLM system (with user_id) or old admin system (with adminid)
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    // MLM System - use PDO
    try {
        require_once __DIR__ . '/../config/config.php';
        $db = getDB();
        
        // Check if user has completed package purchase (verified)
        $packageCheck = $db->prepare("
            SELECT COUNT(*) as has_completed 
            FROM package_purchases 
            WHERE user_id = ? AND status = 'completed' AND verified_at IS NOT NULL
        ");
        $packageCheck->execute([$_SESSION['user_id']]);
        $hasCompletedPackage = $packageCheck->fetchColumn() > 0;
        
        if ($hasCompletedPackage) {
            // User has completed package - show actual rank
            $stmt = $db->prepare("
                SELECT up.first_name, up.photo, m.rank_name 
                FROM users u
                LEFT JOIN user_profiles up ON u.id = up.user_id
                LEFT JOIN user_ranks ur ON u.id = ur.user_id
                LEFT JOIN mlm_ranks m ON ur.rank_id = m.id
                WHERE u.id = ? AND u.status = 'active'
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $userData = $stmt->fetch();
            
            if ($userData) {
                $userFirstName = !empty($userData['first_name']) ? $userData['first_name'] : 'Admin User';
                $userRank = !empty($userData['rank_name']) ? $userData['rank_name'] : 'New User';
                $userPhoto = !empty($userData['photo']) ? $userData['photo'] : null;
            }
        } else {
            // User hasn't completed package - show first rank (New User)
            $stmt = $db->prepare("SELECT up.first_name, up.photo FROM user_profiles up WHERE up.user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userData = $stmt->fetch();
            
            if ($userData) {
                $userFirstName = !empty($userData['first_name']) ? $userData['first_name'] : 'Admin User';
                $userPhoto = !empty($userData['photo']) ? $userData['photo'] : null;
            }
            // $userRank remains 'New User' (first rank)
        }
    } catch (Exception $e) {
        error_log("Error fetching user data in navbar: " . $e->getMessage());
    }
} elseif (isset($_SESSION['adminid']) && !empty($_SESSION['adminid'])) {
    // Old Admin System - use mysqli (for super admin compatibility)
    try {
        // Check if super admin config exists (for backward compatibility)
        $superConfigPath = __DIR__ . '/../../super/include/config.php';
        if (file_exists($superConfigPath)) {
            require_once $superConfigPath;
            $adminId = intval($_SESSION['adminid']);
            // For old admin system, we might not have rank info, so just get name if available
            // This is a fallback for old admin system
            if (isset($connection)) {
                $adminQuery = mysqli_query($connection, "SELECT full_name FROM admin WHERE id = $adminId");
                if ($adminQuery && $adminRow = mysqli_fetch_assoc($adminQuery)) {
                    $userFirstName = !empty($adminRow['full_name']) ? $adminRow['full_name'] : 'Admin User';
                    $userRank = 'Admin'; // Default rank for old admin system
                }
            }
        } else {
            // If super admin config doesn't exist, just use default values
            $userFirstName = 'Admin User';
            $userRank = 'Admin';
        }
    } catch (Exception $e) {
        error_log("Error fetching admin data in navbar: " . $e->getMessage());
        // Use default values on error
        $userFirstName = 'Admin User';
        $userRank = 'Admin';
    }
}
?>
<div class="app-header">
    <div class="header-left">
       
        <h5 style="font-size: 16px; margin: 0;">Alpha Planet Bridge</h5>
    </div>
    <div style="display: flex; align-items: center; gap: 1rem;">
        <!-- Global Search -->
        <div style="position: relative; display: none;" id="globalSearch" class="d-none d-md-block">
            <input type="text" class="form-control" placeholder="Search..." style="width: 250px; font-size: 0.85rem; padding: 0.5rem 2.5rem 0.5rem 1rem;">
            <i class="bi bi-search" style="position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); color: #6c757d;"></i>
        </div>
        <button onclick="toggleSearch()" style="background: none; border: none; cursor: pointer; font-size: 20px; color: #6c757d;" class="d-md-none">
            <i class="bi bi-search"></i>
        </button>
        
        <div id="userMenu" style="position: relative;">
            <i class="bi bi-bell" onclick="toggleNotificationDropdown()" style="font-size: 20px; cursor: pointer;"></i>
            <?php
            // Fetch most recent activity for notification
            $mostRecentActivity = null;
            $activityCount = 0;
            if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
                try {
                    require_once __DIR__ . '/../config/config.php';
                    $db = getDB();
                    $stmt = $db->prepare("SELECT * FROM activities WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
                    $stmt->execute([$_SESSION['user_id']]);
                    $mostRecentActivity = $stmt->fetch();
                    
                    // Get count of recent activities (last 7 days)
                    $countStmt = $db->prepare("SELECT COUNT(*) FROM activities WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
                    $countStmt->execute([$_SESSION['user_id']]);
                    $activityCount = $countStmt->fetchColumn();
                } catch (Exception $e) {
                    error_log("Error fetching recent activity in navbar: " . $e->getMessage());
                }
            }
            if ($mostRecentActivity || $activityCount > 0):
            ?>
            <span id="notificationBadge" style="position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center;"><?php echo $activityCount > 0 ? ($activityCount > 9 ? '9+' : $activityCount) : '1'; ?></span>
            <?php endif; ?>
            <div id="notificationDropdown" style="display: none; position: absolute; top: 100%; right: 0; margin-top: 0.5rem; background: white; border-radius: 10px; padding: 0.75rem; box-shadow: 0 5px 15px rgba(0,0,0,0.2); min-width: 300px; max-width: 400px; z-index: 2000;">
                <div style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px solid #f0f0f0;">
                    <i class="bi bi-bell-fill"></i> Recent Notification
                </div>
                <?php if ($mostRecentActivity): ?>
                <div style="padding: 0.5rem 0;">
                    <div style="font-size: 0.85rem; color: #333; margin-bottom: 0.25rem;">
                        <i class="bi bi-<?php echo $mostRecentActivity['activity_type'] === 'rank_up' ? 'arrow-up-circle text-success' : ($mostRecentActivity['activity_type'] === 'commission' ? 'cash-coin text-primary' : 'check-circle text-info'); ?>"></i>
                        <strong><?php echo htmlspecialchars($mostRecentActivity['activity_message'] ?? 'No message'); ?></strong>
                    </div>
                    <small style="color: #6c757d; font-size: 0.75rem;">
                        <?php echo date('M d, Y g:i A', strtotime($mostRecentActivity['created_at'])); ?>
                    </small>
                </div>
                <a href="dashboard.php" style="display: block; text-align: center; margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #f0f0f0; color: #667eea; text-decoration: none; font-size: 0.85rem;">
                    View All Activities <i class="bi bi-arrow-right"></i>
                </a>
                <?php else: ?>
                <div style="padding: 0.5rem 0; color: #6c757d; font-size: 0.85rem;">
                    No recent notifications
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div id="userToggle" onclick="toggleUserDropdown()" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; position: relative;">
            <?php if (!empty($userPhoto)): ?>
                <?php 
                // Handle both old path (super/uploads/profile) and new path (uploads/profile)
                $photoPath = $userPhoto;
                if (strpos($photoPath, 'super/uploads/profile') === 0) {
                    $photoPath = '../' . $photoPath;
                } elseif (strpos($photoPath, 'uploads/profile') === 0) {
                    $photoPath = $photoPath;
                }
                ?>
                <img src="<?php echo htmlspecialchars($photoPath); ?>" alt="Profile Photo" style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(102, 126, 234, 0.3);">
            <?php else: ?>
                <div style="width: 35px; height: 35px; border-radius: 50%; background: #ffffff; display: flex; align-items: center; justify-content: center; color: #2a2273; border: 1px solid rgba(15,23,42,0.08); box-shadow: 0 4px 10px rgba(15,23,42,0.08);">
                    <i class="bi bi-person"></i>
                </div>
            <?php endif; ?>
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <div>
                    <div style="font-size: 13px; font-weight: 600;"><?php echo htmlspecialchars($userFirstName); ?></div>
                    <small style="font-size: 11px; color: #6c757d;"><?php echo htmlspecialchars($userRank); ?></small>
                </div>
                <i class="bi bi-chevron-down" id="userDropdownArrow" style="font-size: 12px; color: #6c757d; transition: transform 0.3s ease;"></i>
            </div>
            <div id="userDropdown" style="display: none; position: absolute; top: 100%; right: 0; margin-top: 0.5rem; background: white; border-radius: 10px; padding: 0; box-shadow: 0 5px 15px rgba(0,0,0,0.2); min-width: 200px; z-index: 2000;">
                <a href="profile.php" style="padding: 0.75rem 1rem; display: flex; align-items: center; text-decoration: none; color: #333; border-bottom: 1px solid #f0f0f0; transition: background 0.2s;">
                    <i class="bi bi-person" style="margin-right: 0.75rem;"></i> View Profile
                </a>
                <a href="#" style="padding: 0.75rem 1rem; display: flex; align-items: center; text-decoration: none; color: #333; border-bottom: 1px solid #f0f0f0; transition: background 0.2s;">
                    <i class="bi bi-gear" style="margin-right: 0.75rem;"></i> Settings
                </a>
                <a id="logoutLink" href="config/logout.php" style="padding: 0.75rem 1rem; display: flex; align-items: center; text-decoration: none; color: #dc3545; transition: background 0.2s;">
                    <i class="bi bi-box-arrow-right" style="margin-right: 0.75rem;"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle user dropdown
    function toggleUserDropdown() {
        const dropdown = document.getElementById('userDropdown');
        const arrow = document.getElementById('userDropdownArrow');
        
        // Close notification dropdown if open
        const notificationDropdown = document.getElementById('notificationDropdown');
        if (notificationDropdown) {
            notificationDropdown.style.display = 'none';
        }
        
        if (dropdown.style.display === 'none' || dropdown.style.display === '') {
            dropdown.style.display = 'block';
            arrow.style.transform = 'rotate(180deg)';
        } else {
            dropdown.style.display = 'none';
            arrow.style.transform = 'rotate(0deg)';
        }
    }
    
    // Toggle notification dropdown
    function toggleNotificationDropdown() {
        const notificationDropdown = document.getElementById('notificationDropdown');
        const userDropdown = document.getElementById('userDropdown');
        const userDropdownArrow = document.getElementById('userDropdownArrow');
        
        // Close user dropdown if open
        if (userDropdown) {
            userDropdown.style.display = 'none';
        }
        if (userDropdownArrow) {
            userDropdownArrow.style.transform = 'rotate(0deg)';
        }
        
        if (notificationDropdown) {
            if (notificationDropdown.style.display === 'none' || notificationDropdown.style.display === '') {
                notificationDropdown.style.display = 'block';
            } else {
                notificationDropdown.style.display = 'none';
            }
        }
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const userToggle = document.getElementById('userToggle');
        const dropdown = document.getElementById('userDropdown');
        const userMenu = document.getElementById('userMenu');
        const notificationDropdown = document.getElementById('notificationDropdown');
        
        if (userToggle && !userToggle.contains(event.target)) {
            if (dropdown) {
                dropdown.style.display = 'none';
            }
            const arrow = document.getElementById('userDropdownArrow');
            if (arrow) {
                arrow.style.transform = 'rotate(0deg)';
            }
        }
        
        if (userMenu && notificationDropdown && !userMenu.contains(event.target)) {
            notificationDropdown.style.display = 'none';
        }
    });
    
    // Add hover effect to dropdown items
    document.addEventListener('DOMContentLoaded', function() {
        const dropdownLinks = document.querySelectorAll('#userDropdown a');
        dropdownLinks.forEach(link => {
            link.addEventListener('mouseenter', function() {
                this.style.background = '#f8f9fa';
            });
            link.addEventListener('mouseleave', function() {
                this.style.background = 'transparent';
            });
        });
    });
</script>
