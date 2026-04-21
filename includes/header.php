<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>assets/css/style.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --sidebar-bg: #34495e;
            --sidebar-hover: #1a252f;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ecf0f1;
        }
        
        .navbar {
            background-color: var(--primary-color);
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        @media (max-width: 576px) {
            .navbar-brand {
                font-size: 1.1rem;
            }
            
            .navbar-text {
                font-size: 0.9rem !important;
            }
        }
        
        .sidebar {
            background-color: var(--sidebar-bg);
            min-height: 100vh;
            padding-top: 0;
        }
        
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 0.75rem 1rem;
            border-left: 3px solid transparent;
            transition: all 0.3s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: var(--sidebar-hover);
            border-left-color: #3498db;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
            flex-shrink: 0;
        }
        
        .sidebar-heading {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .main-content {
            padding: 2rem;
        }
        
        /* Responsive Typography */
        h1, h2, h3, h4, h5, h6 {
            word-break: break-word;
        }
        
        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,.1);
            margin-bottom: 1rem;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 8px 8px 0 0;
            padding: 1rem;
        }
        
        /* Tables - Responsive */
        .table-responsive {
            border-radius: 8px;
        }
        
        table {
            font-size: 0.95rem;
        }
        
        table th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            padding: 0.75rem;
        }
        
        table td {
            padding: 0.75rem;
            vertical-align: middle;
        }
        
        /* Stat Cards */
        .stat-card {
            border-radius: 8px;
            color: white;
            transition: transform 0.3s ease;
            min-height: 120px;
            display: flex;
            align-items: center;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
        }
        
        .stat-card.primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-card.success {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .stat-card.warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }
        
        .stat-card.danger {
            background: linear-gradient(135deg, #ffa751 0%, #ffe259 100%);
        }
        
        .stat-card.info {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        }
        
        .stat-card .card-body {
            width: 100%;
        }
        
        .stat-card h6 {
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }
        
        .stat-card h3 {
            font-size: 1.8rem;
            margin-bottom: 0.25rem;
            word-break: break-word;
        }
        
        /* Buttons */
        .btn-sm {
            font-size: 0.875rem;
            padding: 0.25rem 0.5rem;
        }
        
        .btn {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .btn-group-sm {
            flex-wrap: wrap;
        }
        
        .navbar-toggler {
            border: none;
            color: white;
            padding: 0.5rem;
        }
        
        /* Forms */
        .form-control, .form-select {
            border-radius: 4px;
        }
        
        .form-label {
            font-weight: 500;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }
        
        /* Badges */
        .badge {
            font-size: 0.75rem;
            padding: 0.35rem 0.6rem;
            display: inline-block;
        }
        
        /* Modals */
        .modal-body {
            padding: 1.5rem;
        }
        
        .modal-header {
            padding: 1rem 1.5rem;
        }
        
        .modal-footer {
            padding: 1rem 1.5rem;
        }
        
        /* Footer */
        footer {
            margin-top: 3rem;
            padding: 2rem 0;
            text-align: center;
            border-top: 1px solid #ddd;
            background-color: #f8f9fa;
        }
        
        /* Alerts */
        .alert {
            border-radius: 8px;
            border: none;
            font-size: 0.95rem;
        }
        
        /* Pagination */
        .pagination {
            flex-wrap: wrap;
        }
        
        .page-link {
            font-size: 0.85rem;
            padding: 0.4rem 0.6rem;
        }
        
        /* Responsive Media Queries */
        @media (max-width: 1200px) {
            .main-content {
                padding: 1.5rem;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            table td, table th {
                padding: 0.6rem;
            }
        }
        
        @media (max-width: 992px) {
            .col-md-2, .col-md-3, .col-md-4, .col-md-6, .col-md-8, .col-md-10, .col-md-12 {
                width: 100% !important;
            }
            
            /* Sidebar Overlay */
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.5);
                display: none;
                z-index: 999;
                animation: fadeIn 0.3s ease;
            }
            
            .sidebar-overlay.show {
                display: block;
            }
            
            .sidebar {
                position: fixed;
                left: 0;
                top: 56px;
                width: 80%;
                max-width: 300px;
                height: calc(100vh - 56px);
                max-height: calc(100vh - 56px);
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
                z-index: 1000;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
                background-color: var(--sidebar-bg);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                padding: 1.5rem;
                width: 100%;
                position: relative;
                z-index: 1;
            }
            
            .stat-card h3 {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            body {
                font-size: 0.95rem;
            }
            
            .main-content {
                padding: 1rem;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            h2 {
                font-size: 1.3rem;
            }
            
            h3 {
                font-size: 1.1rem;
            }
            
            .card {
                margin-bottom: 0.75rem;
            }
            
            .card-header {
                padding: 0.75rem;
            }
            
            .card-body {
                padding: 1rem;
            }
            
            .stat-card {
                min-height: 100px;
            }
            
            .stat-card h3 {
                font-size: 1.3rem;
            }
            
            .stat-card h6 {
                font-size: 0.75rem;
            }
            
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            table {
                font-size: 0.8rem;
                width: 100%;
            }
            
            table th, table td {
                padding: 0.5rem;
                word-break: break-word;
            }
            
            .btn {
                font-size: 0.85rem;
                padding: 0.4rem 0.75rem;
            }
            
            .btn-sm {
                font-size: 0.75rem;
                padding: 0.25rem 0.4rem;
            }
            
            .btn-group {
                flex-wrap: wrap;
                gap: 0.25rem;
            }
            
            .form-control, .form-select {
                font-size: 0.95rem;
                padding: 0.6rem;
            }
            
            .modal-content {
                border-radius: 8px;
            }
            
            .page-link {
                font-size: 0.75rem;
                padding: 0.35rem 0.5rem;
            }
            
            .row {
                margin-right: -0.5rem;
                margin-left: -0.5rem;
            }
            
            .col-md-3, .col-md-4, .col-md-6 {
                padding-right: 0.5rem;
                padding-left: 0.5rem;
            }
            
            .alert {
                padding: 0.75rem;
                font-size: 0.85rem;
            }
            
            .badge {
                font-size: 0.65rem;
                padding: 0.3rem 0.5rem;
            }
        }
        
        @media (max-width: 576px) {
            body {
                font-size: 0.9rem;
            }
            
            .main-content {
                padding: 0.75rem;
            }
            
            h1 {
                font-size: 1.3rem;
            }
            
            h2 {
                font-size: 1.1rem;
            }
            
            h3 {
                font-size: 1rem;
            }
            
            h5, h6 {
                font-size: 0.9rem;
            }
            
            .navbar-brand {
                font-size: 1rem;
            }
            
            .navbar-text {
                font-size: 0.8rem !important;
                display: none;
            }
            
            .card {
                margin-bottom: 0.5rem;
            }
            
            .card-header {
                padding: 0.5rem;
                font-size: 0.85rem;
            }
            
            .card-body {
                padding: 0.75rem;
            }
            
            .stat-card {
                min-height: 90px;
                padding: 0.75rem;
            }
            
            .stat-card h3 {
                font-size: 1.1rem;
            }
            
            .stat-card h6 {
                font-size: 0.7rem;
            }
            
            .stat-card .text-white-50 {
                font-size: 0.65rem;
            }
            
            .table-responsive {
                font-size: 0.75rem;
            }
            
            table th, table td {
                padding: 0.35rem;
            }
            
            .btn {
                font-size: 0.75rem;
                padding: 0.35rem 0.5rem;
                white-space: normal;
                line-height: 1.2;
            }
            
            .btn-sm {
                font-size: 0.65rem;
                padding: 0.2rem 0.35rem;
            }
            
            .btn-group-sm > .btn {
                font-size: 0.65rem;
                padding: 0.2rem 0.3rem;
            }
            
            .form-control, .form-select {
                font-size: 0.9rem;
                padding: 0.4rem 0.5rem;
            }
            
            .form-label {
                font-size: 0.85rem;
                margin-bottom: 0.25rem;
            }
            
            .modal-header, .modal-body, .modal-footer {
                padding: 0.75rem;
            }
            
            .modal-title {
                font-size: 1rem;
            }
            
            .page-link {
                font-size: 0.65rem;
                padding: 0.2rem 0.35rem;
            }
            
            .row {
                margin-right: -0.375rem;
                margin-left: -0.375rem;
            }
            
            [class*="col-"] {
                padding-right: 0.375rem;
                padding-left: 0.375rem;
            }
            
            .d-flex {
                flex-wrap: wrap;
                gap: 0.25rem;
            }
            
            .gap-2 {
                gap: 0.5rem !important;
            }
            
            .alert {
                padding: 0.5rem;
                font-size: 0.75rem;
                margin-bottom: 0.5rem;
            }
            
            .badge {
                font-size: 0.6rem;
                padding: 0.25rem 0.4rem;
            }
        }
        
        /* Extra small devices */
        @media (max-width: 360px) {
            .navbar-brand {
                font-size: 0.9rem;
            }
            
            h1 {
                font-size: 1.1rem;
            }
            
            h2 {
                font-size: 1rem;
            }
            
            .stat-card h3 {
                font-size: 1rem;
            }
            
            .btn {
                font-size: 0.7rem;
                padding: 0.3rem 0.4rem;
            }
            
            table {
                font-size: 0.7rem;
            }
            
            table th, table td {
                padding: 0.25rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>pages/dashboard.php">
                <i class="bi bi-box-seam"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" id="sidebarToggle" type="button">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isLoggedIn()): $user = getCurrentUser(); ?>
                        <li class="nav-item">
                            <span class="navbar-text me-3">
                                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($user['full_name']); ?>
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <script>
        // Sidebar toggle functionality for mobile devices
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            
            // Toggle sidebar on button click
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Only toggle on mobile/tablet screens
                    if (window.innerWidth <= 992) {
                        sidebar.classList.toggle('show');
                        sidebarOverlay.classList.toggle('show');
                    }
                });
            }
            
            // Close sidebar when overlay is clicked
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    sidebar.classList.remove('show');
                    sidebarOverlay.classList.remove('show');
                });
            }
            
            // Close sidebar when a link is clicked
            if (sidebar) {
                const navLinks = sidebar.querySelectorAll('.nav-link');
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 992) {
                            sidebar.classList.remove('show');
                            sidebarOverlay.classList.remove('show');
                        }
                    });
                });
            }
            
            // Close sidebar on window resize to desktop size
            window.addEventListener('resize', function() {
                if (window.innerWidth > 992) {
                    sidebar.classList.remove('show');
                    sidebarOverlay.classList.remove('show');
                }
            });
        });
    </script>
    
    <div class="container-fluid">
        <div class="row">
            <?php if (isLoggedIn()): 
                // Detect current page for active nav-link
                $current_page = basename($_SERVER['PHP_SELF']);
                $current_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
                
                $is_dashboard = strpos($current_uri, '/pages/dashboard.php') !== false;
                $is_analytics = strpos($current_uri, '/pages/analytics.php') !== false;
                $is_products = strpos($current_uri, '/pages/products.php') !== false;
                $is_stock = strpos($current_uri, '/pages/stock-movements.php') !== false;
                // Check for /pages/sales/ with trailing slash or /pages/sales.php, but NOT /pages/credit_sales
                $is_sales = (strpos($current_uri, '/pages/sales/') !== false || strpos($current_uri, '/pages/sales.php') !== false) 
                            && strpos($current_uri, '/pages/credit_sales') === false;
                $is_credit_sales = strpos($current_uri, '/pages/credit_sales/') !== false || strpos($current_uri, '/pages/credit_sales.php') !== false;
                $is_users = strpos($current_uri, '/pages/users.php') !== false;
                $is_activity = strpos($current_uri, '/pages/activity-log.php') !== false;
            ?>
            <!-- Sidebar Overlay (Mobile) -->
            <div class="sidebar-overlay" id="sidebarOverlay"></div>
            
            <!-- Sidebar -->
            <nav class="col-md-2 sidebar" id="sidebar">
                <div class="nav flex-column">
                    <a class="nav-link <?php echo $is_dashboard ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/dashboard.php">
                        <i class="bi bi-graph-up"></i> Dashboard
                    </a>
                    
                    <hr class="my-2" style="border-color: rgba(255,255,255,0.2);">
                    
                    <h6 class="sidebar-heading px-3 mt-3 mb-2" style="color: rgba(255,255,255,0.5);">REPORTS & ANALYTICS</h6>
                    
                    <a class="nav-link <?php echo $is_analytics ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/analytics.php">
                        <i class="bi bi-bar-chart-fill"></i> Analytics
                    </a>
                    
                    <hr class="my-2" style="border-color: rgba(255,255,255,0.2);">
                    
                    <h6 class="sidebar-heading px-3 mt-3 mb-2" style="color: rgba(255,255,255,0.5);">MANAGEMENT</h6>
                    
                    <a class="nav-link <?php echo $is_products ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/products.php">
                        <i class="bi bi-box"></i> Products
                    </a>
                    <a class="nav-link <?php echo $is_stock ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/stock-movements.php">
                        <i class="bi bi-arrow-left-right"></i> Stock Movements
                    </a>
                    <a class="nav-link <?php echo $is_sales ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/sales.php">
                        <i class="bi bi-cart-check"></i> Sales
                    </a>
                    <a class="nav-link <?php echo $is_credit_sales ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/credit_sales/index.php">
                        <i class="bi bi-credit-card"></i> Collectibles
                    </a>
                    
                    <?php if (hasRole('Admin')): ?>
                    <hr class="my-2" style="border-color: rgba(255,255,255,0.2);">
                    
                    <h6 class="sidebar-heading px-3 mt-3 mb-2" style="color: rgba(255,255,255,0.5);">ADMIN</h6>
                    
                    <!--<a class="nav-link" href="<?php echo SITE_URL; ?>pages/reports.php">
                        <i class="bi bi-file-text"></i> Reports
                    </a>-->

                    <a class="nav-link <?php echo $is_users ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/users.php">
                        <i class="bi bi-people"></i> Users
                    </a>
                    <a class="nav-link <?php echo $is_activity ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>pages/activity-log.php">
                        <i class="bi bi-clock-history"></i> Activity Log
                    </a>
                    <?php endif; ?>
                </div>
            </nav>
            
            <!-- Main Content -->
            <main class="col-md-10 main-content">
            <?php else: ?>
            <main class="container mt-5">
            <?php endif; ?>
