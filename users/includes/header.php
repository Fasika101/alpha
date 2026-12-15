<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Dashboard'; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    <style>
        :root {
            --primary: #FFD700;
            --secondary: #B8860B;
        }
        * {
            font-size: 14px;
        }
        body {
            background: #f8f9fa;
        }
        
        /* Layout */
        .main-layout {
            display: flex;
            height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            padding: 1rem;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease, width 0.3s ease;
        }
        .sidebar.collapsed {
            width: 70px;
        }
        .sidebar.collapsed .sidebar-text {
            display: none;
        }
        .sidebar-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            cursor: pointer;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }
        .sidebar-close:hover {
            background: #f0f0f0;
        }
        .sidebar-logo {
            padding: 1rem;
            text-align: center;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 1rem;
            position: relative;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
        }
        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            text-decoration: none;
            color: #6c757d;
            transition: all 0.3s;
            font-size: 14px;
        }
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        .sidebar-menu li a i {
            margin-right: 0.75rem;
            font-size: 18px;
            min-width: 18px;
        }
        .sidebar.collapsed .sidebar-menu li a {
            justify-content: center;
            padding: 0.75rem;
        }
        
        /* Collapsible Menu Styles */
        .menu-category {
            margin-bottom: 0.25rem;
        }
        .menu-category-header {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            cursor: pointer;
            transition: all 0.3s;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            color: #6c757d;
        }
        .menu-category-header:hover {
            background: #f8f9fa;
        }
        .menu-category-header i {
            margin-right: 0.75rem;
            font-size: 16px;
        }
        .menu-category-header .category-title {
            flex: 1;
        }
        .menu-category-header .chevron {
            font-size: 12px;
            transition: transform 0.3s ease;
        }
        .menu-category.expanded .menu-category-header .chevron {
            transform: rotate(90deg);
        }
        .sub-menu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        .menu-category.expanded .sub-menu {
            max-height: 1000px;
        }
        .sub-menu-item {
            padding: 0.5rem 1rem 0.5rem 2.5rem;
            display: flex;
            align-items: center;
            border-radius: 8px;
            margin-bottom: 0.25rem;
            transition: all 0.3s;
        }
        .sub-menu-item a {
            color: #6c757d;
            text-decoration: none;
            display: flex;
            align-items: center;
            width: 100%;
        }
        .sub-menu-item:hover,
        .sub-menu-item.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }
        .sub-menu-item:hover a,
        .sub-menu-item.active a {
            color: white;
        }
        .sub-menu-item i {
            margin-right: 0.75rem;
            font-size: 14px;
        }
        .sidebar.collapsed .menu-category-header,
        .sidebar.collapsed .sub-menu {
            justify-content: center;
            padding: 0.75rem;
        }
        .sidebar.collapsed .category-title,
        .sidebar.collapsed .chevron {
            display: none;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease, width 0.3s ease;
        }
        .main-content.sidebar-collapsed {
            margin-left: 70px;
            width: calc(100% - 70px);
        }
        
        /* App Header */
        .app-header {
            background: #f8fafc;
            padding: 0.85rem 2rem;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
            border-bottom: 1px solid rgba(15, 23, 42, 0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            width: calc(100% - 250px);
            top: 0;
            z-index: 900;
            transition: width 0.3s ease;
            min-height: 70px;
            height: auto;
        }
        .main-content.sidebar-collapsed .app-header {
            width: calc(100% - 70px);
        }
        .content-area {
            margin-top: 0;
            padding-top: 90px;
            padding-left: 1.5rem;
            padding-right: 1.5rem;
            padding-bottom: 1.5rem;
            overflow-y: auto;
            min-height: calc(100vh - 90px);
        }
        
        /* Bottom Navigation */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: white;
            box-shadow: 0 -2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-around;
            padding: 0.75rem 0;
            z-index: 1000;
        }
        .bottom-nav a {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: #6c757d;
            font-size: 11px;
        }
        .bottom-nav a i {
            font-size: 20px;
        }
        .bottom-nav a.active {
            color: var(--primary);
        }
        
        /* Mobile Menu Toggle */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 2000;
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .mobile-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            .main-content.sidebar-collapsed {
                margin-left: 0;
                width: 100%;
            }
            .app-header {
                width: 100%;
                padding-left: 4rem;
                padding-right: 1rem;
                padding-top: 0.75rem;
                padding-bottom: 0.75rem;
                min-height: 70px;
            }
            .mobile-menu-toggle {
                display: flex;
            }
            .sidebar-close {
                display: block;
            }
            .bottom-nav {
                display: flex;
            }
            .content-area {
                padding-top: 90px;
                padding-left: 1rem;
                padding-right: 1rem;
                padding-bottom: 1rem;
                margin-bottom: 70px;
                min-height: calc(100vh - 160px);
            }
        }
        @media (min-width: 769px) {
            .sidebar-close {
                display: block;
            }
            .bottom-nav {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <div class="mobile-menu-toggle" onclick="toggleMobileSidebar()">
        <i class="bi bi-list"></i>
    </div>
    
    <!-- Mobile Overlay -->
    <div class="mobile-overlay" onclick="closeMobileSidebar()" id="mobileOverlay"></div>
    
    <div class="main-layout">
        <!-- Sidebar -->
        <?php // moved to includes/sidebar.php ?>
        <?php  include 'includes/sidebar.php'; ?>
        

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Header -->
            <?php // moved to includes/navbar.php ?>
            <?php include 'includes/navbar.php'; ?>
          

            <!-- Content Area -->
            <div class="content-area">
                <div class="container-fluid px-3">