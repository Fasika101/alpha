<?php if (!isset($currentPage)) { $currentPage = ''; } ?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-close" onclick="toggleSidebar()">
        <i class="bi bi-chevron-left"></i>
    </div>
    <div class="sidebar-logo">
        <h5 style="font-size: 16px;"><i class="bi bi-diagram-3"></i> <span class="sidebar-text">Alpha Planet Bridge</span></h5>
    </div>
    <ul class="sidebar-menu">
        <!-- Core Category -->
        <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-grid"></i>
                <span class="category-title sidebar-text">Core</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'dashboard' ? 'active' : ''; ?>">
                    <a href="dashboard.php"><i class="bi bi-speedometer2"></i> <span class="sidebar-text">Dashboard</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'profile' ? 'active' : ''; ?>">
                    <a href="profile.php"><i class="bi bi-person"></i> <span class="sidebar-text">Profile</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'register_user' ? 'active' : ''; ?>">
                    <a href="register_user.php"><i class="bi bi-person-plus"></i> <span class="sidebar-text">Register User</span></a>
                </div>
            </div>
        </div>

        <!-- Network Category -->
        <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-diagram-3"></i>
                <span class="category-title sidebar-text">Network</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'genealogy' ? 'active' : ''; ?>">
                    <a href="genealogy.php"><i class="bi bi-diagram-3"></i> <span class="sidebar-text">Genealogy</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'referring_tree' ? 'active' : ''; ?>">
                    <a href="referring_tree.php"><i class="bi bi-share"></i> <span class="sidebar-text">Referring Tree</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'ranking' ? 'active' : ''; ?>">
                    <a href="ranking.php"><i class="bi bi-award"></i> <span class="sidebar-text">Ranking</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'leaderboard' ? 'active' : ''; ?>">
                    <a href="leaderboard.php"><i class="bi bi-trophy"></i> <span class="sidebar-text">Leaderboard</span></a>
                </div>
            </div>
        </div>

        <!-- Financial Category -->
        <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-wallet2"></i>
                <span class="category-title sidebar-text">Financial</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'commissions' ? 'active' : ''; ?>">
                    <a href="commissions.php"><i class="bi bi-cash-coin"></i> <span class="sidebar-text">Wallet</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'referral_history' ? 'active' : ''; ?>">
                    <a href="referral_history.php"><i class="bi bi-cash-stack"></i> <span class="sidebar-text">Referral History</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'matching_history' ? 'active' : ''; ?>">
                    <a href="matching_history.php"><i class="bi bi-people-fill"></i> <span class="sidebar-text">Matching History</span></a>
                </div>
               
            </div>
        </div>

        <!-- Points Category -->
        <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-stars"></i>
                <span class="category-title sidebar-text">Points</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'personal_points' ? 'active' : ''; ?>">
                    <a href="personal_points.php"><i class="bi bi-person-badge"></i> <span class="sidebar-text">Personal Points</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'group_points' ? 'active' : ''; ?>">
                    <a href="group_points.php"><i class="bi bi-people"></i> <span class="sidebar-text">Group Points</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'team_building' ? 'active' : ''; ?>">
                    <a href="team_building.php"><i class="bi bi-people-fill"></i> <span class="sidebar-text">Team Building</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'referrals' ? 'active' : ''; ?>">
                    <a href="referrals.php"><i class="bi bi-cash-stack"></i> <span class="sidebar-text">Referrals</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'stats' ? 'active' : ''; ?>">
                    <a href="stats.php"><i class="bi bi-bar-chart-line"></i> <span class="sidebar-text">Statistics</span></a>
                </div>
            </div>
        </div>

        <!-- Business Category -->
        <!-- <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-briefcase"></i>
                <span class="category-title sidebar-text">Business</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'products' ? 'active' : ''; ?>">
                    <a href="products.php"><i class="bi bi-cart"></i> <span class="sidebar-text">Products</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'store' ? 'active' : ''; ?>">
                    <a href="store.php"><i class="bi bi-shop"></i> <span class="sidebar-text">Store</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'wishlist' ? 'active' : ''; ?>">
                    <a href="wishlist.php"><i class="bi bi-heart"></i> <span class="sidebar-text">Wishlist</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'business' ? 'active' : ''; ?>">
                    <a href="business.php"><i class="bi bi-briefcase"></i> <span class="sidebar-text">Business Tools</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'analytics' ? 'active' : ''; ?>">
                    <a href="analytics.php"><i class="bi bi-graph-up"></i> <span class="sidebar-text">Business Analytics</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'cart' ? 'active' : ''; ?>">
                    <a href="cart.php"><i class="bi bi-cart-check"></i> <span class="sidebar-text">Shopping Cart</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'checkout' ? 'active' : ''; ?>">
                    <a href="checkout.php"><i class="bi bi-credit-card"></i> <span class="sidebar-text">Checkout</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'help' ? 'active' : ''; ?>">
                    <a href="help.php"><i class="bi bi-question-circle"></i> <span class="sidebar-text">Help Center</span></a>
                </div>
            </div>
        </div> -->

        <!-- Management Category -->
        <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-people"></i>
                <span class="category-title sidebar-text">Management</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'support' ? 'active' : ''; ?>">
                    <a href="support.php"><i class="bi bi-headset"></i> <span class="sidebar-text">Support</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'notifications' ? 'active' : ''; ?>">
                    <a href="notifications.php"><i class="bi bi-bell"></i> <span class="sidebar-text">Notifications</span></a>
                </div>
               
            </div>
        </div>

        <!-- Marketing Category -->
        <!-- <div class="menu-category">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-bullhorn"></i>
                <span class="category-title sidebar-text">Marketing</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'marketing' ? 'active' : ''; ?>">
                    <a href="marketing.php"><i class="bi bi-megaphone"></i> <span class="sidebar-text">Marketing Tools</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'memberships' ? 'active' : ''; ?>">
                    <a href="memberships.php"><i class="bi bi-credit-card"></i> <span class="sidebar-text">Memberships</span></a>
                </div>
            </div>
        </div> -->

        <!-- Training Category -->
        <div class="menu-category">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-book"></i>
                <span class="category-title sidebar-text">Training</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'training' ? 'active' : ''; ?>">
                    <a href="training.php"><i class="bi bi-mortarboard"></i> <span class="sidebar-text">Training & Resources</span></a>
                </div>
            </div>
        </div>

        <!-- Products Category -->
        <div class="menu-category">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-box-seam"></i>
                <span class="category-title sidebar-text">Products</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'package_upgrade' ? 'active' : ''; ?>">
                    <a href="package_upgrade.php"><i class="bi bi-arrow-up-circle"></i> <span class="sidebar-text">Available</span></a>
                </div>
            </div>
        </div>

        <!-- Settings Category -->
        <!-- <div class="menu-category expanded">
            <div class="menu-category-header" onclick="toggleCategory(this)">
                <i class="bi bi-gear"></i>
                <span class="category-title sidebar-text">Settings</span>
                <i class="bi bi-chevron-right chevron"></i>
            </div>
            <div class="sub-menu">
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'mlm_config' ? 'active' : ''; ?>">
                    <a href="mlm_config.php"><i class="bi bi-sliders"></i> <span class="sidebar-text">MLM Configuration</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'system_settings' ? 'active' : ''; ?>">
                    <a href="system_settings.php"><i class="bi bi-server"></i> <span class="sidebar-text">System Settings</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'reports' ? 'active' : ''; ?>">
                    <a href="reports.php"><i class="bi bi-file-text"></i> <span class="sidebar-text">Reports</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'addons' ? 'active' : ''; ?>">
                    <a href="addons.php"><i class="bi bi-puzzle"></i> <span class="sidebar-text">Add-ons</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'settings' ? 'active' : ''; ?>">
                    <a href="settings.php"><i class="bi bi-gear"></i> <span class="sidebar-text">Settings</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'privacy' ? 'active' : ''; ?>">
                    <a href="privacy.php"><i class="bi bi-shield-lock"></i> <span class="sidebar-text">Privacy</span></a>
                </div>
                <div class="sub-menu-item <?php echo ($currentPage ?? '') === 'terms' ? 'active' : ''; ?>">
                    <a href="terms.php"><i class="bi bi-file-text"></i> <span class="sidebar-text">Terms</span></a>
                </div>
            </div>
        </div> -->
        
       
    </ul>
</div>
