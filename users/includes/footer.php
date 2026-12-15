                </div>
            </div>
        </div>
    </div>

    <!-- App Footer -->
    <div class="text-center" style="padding: 10px 15px; color:#6c757d; font-size:12px;">
        &copy; <?php echo date('Y'); ?> Alpha Planet Bridge. All rights reserved.
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="<?php echo ($currentPage ?? '') === 'dashboard' ? 'active' : ''; ?>">
            <i class="bi bi-house-door"></i>
            <span>Home</span>
        </a>
        <a href="genealogy.php" class="<?php echo ($currentPage ?? '') === 'genealogy' ? 'active' : ''; ?>">
            <i class="bi bi-diagram-3"></i>
            <span>Network</span>
        </a>
        <a href="commissions.php" class="<?php echo ($currentPage ?? '') === 'wallet' ? 'active' : ''; ?>">
            <i class="bi bi-wallet2"></i>
            <span>Wallet</span>
        </a>
        <a href="team_building.php" class="<?php echo ($currentPage ?? '') === 'leaderboard' ? 'active' : ''; ?>">
            <i class="bi bi-trophy"></i>
            <span>Team Building</span>
        </a>
        <a href="profile.php" class="<?php echo ($currentPage ?? '') === 'profile' ? 'active' : ''; ?>">
            <i class="bi bi-person"></i>
            <span>Profile</span>
        </a>
    </div>

    <!-- Toast Notification System -->
    <?php include 'toast_notifications.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sidebar toggle for desktop
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('sidebar-collapsed');
        }
        
        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            
            sidebar.classList.toggle('mobile-open');
            overlay.style.display = sidebar.classList.contains('mobile-open') ? 'block' : 'none';
        }
        
        function closeMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            
            sidebar.classList.remove('mobile-open');
            overlay.style.display = 'none';
        }
        
        // Close mobile sidebar when clicking menu item
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    closeMobileSidebar();
                }
            });
        });
        
        // Toggle category expand/collapse
        function toggleCategory(header) {
            const category = header.parentElement;
            category.classList.toggle('expanded');
            
            // Save state to localStorage
            const categoryName = header.querySelector('.category-title').textContent;
            const isExpanded = category.classList.contains('expanded');
            localStorage.setItem('category_' + categoryName, isExpanded);
        }
        
        // Restore category states on page load
        document.querySelectorAll('.menu-category').forEach(category => {
            const categoryName = category.querySelector('.category-title').textContent;
            const savedState = localStorage.getItem('category_' + categoryName);
            if (savedState === 'false') {
                category.classList.remove('expanded');
            }
        });
        
        // Global search toggle function
        function toggleSearch() {
            const searchDiv = document.getElementById('globalSearch');
            if (searchDiv) {
                searchDiv.style.display = searchDiv.style.display === 'none' ? 'block' : 'none';
            }
        }
        
        // Dynamically adjust content area padding based on header height
        function adjustContentPadding() {
            const header = document.querySelector('.app-header');
            const contentArea = document.querySelector('.content-area');
            
            if (header && contentArea) {
                const headerHeight = header.offsetHeight;
                // Add 20px extra padding for visual spacing
                const paddingTop = headerHeight + 20;
                contentArea.style.paddingTop = paddingTop + 'px';
            }
        }
        
        // Adjust on page load
        document.addEventListener('DOMContentLoaded', function() {
            adjustContentPadding();
            
            // Adjust on window resize
            window.addEventListener('resize', adjustContentPadding);
            
            // Adjust after a short delay to account for dynamic content
            setTimeout(adjustContentPadding, 100);
        });
    </script>
</body>
</html>