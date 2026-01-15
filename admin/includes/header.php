<?php
// Ensure session is started if not already
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper to check active page
function is_active($page) {
    return strpos($_SERVER['PHP_SELF'], $page) !== false ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Velvet Vogue</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome (for icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Admin Custom CSS -->
    <link rel="stylesheet" href="../assets/css/admin-style.css?v=<?php echo time(); ?>"> 
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="admin-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">Velvet <span>Vogue</span></div>
        </div>
        
        <nav class="sidebar-menu">
            <div class="menu-label">Main Menu</div>
            
            <a href="dashboard.php" class="menu-item <?php echo is_active('dashboard.php'); ?>">
                <i class="fas fa-th-large"></i> Dashboard
            </a>
            
            <a href="products.php" class="menu-item <?php echo is_active('products.php'); ?>">
                <i class="fas fa-box-open"></i> Products
            </a>
            
            <a href="orders.php" class="menu-item <?php echo is_active('orders.php'); ?>">
                <i class="fas fa-shopping-bag"></i> Orders
            </a>
            
            <a href="categories.php" class="menu-item <?php echo is_active('categories.php'); ?>">
                <i class="fas fa-tags"></i> Categories
            </a>
            
            <a href="reports.php" class="menu-item <?php echo is_active('reports.php'); ?>">
                <i class="fas fa-chart-line"></i> Reports
            </a>

            <div class="menu-label">Management</div>
            
            <a href="users.php" class="menu-item <?php echo is_active('users.php'); ?>">
                <i class="fas fa-users"></i> Customers
            </a>

            <a href="offers.php" class="menu-item <?php echo is_active('offers.php'); ?>">
                <i class="fas fa-percent"></i> Offers
            </a>
            
            <a href="inquiries.php" class="menu-item <?php echo is_active('inquiries.php'); ?>">
                <i class="fas fa-envelope"></i> Inquiries
            </a>
            
            <a href="feedback.php" class="menu-item <?php echo is_active('feedback.php'); ?>">
                <i class="fas fa-comment-alt"></i> Feedback
            </a>
            
            <div style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
                <a href="logout.php" class="menu-item" style="color: #ff6b6b;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>
    </aside>
    
    <!-- MAIN CONTENT AREA -->
    <main class="main-content">
        <!-- TOP NAVBAR -->
        <header class="top-header">
            <div class="header-left">
                <button id="sidebar-toggle" style="background:none; border:none; cursor:pointer; font-size: 20px; color: var(--primary); margin-right: 15px; display: none;">
                    <i class="fas fa-bars"></i>
                </button>
                <h2 style="font-size: 18px; margin: 0;">
                    <?php 
                        $page = basename($_SERVER['PHP_SELF'], ".php");
                        echo ucwords($page == 'index' ? 'Dashboard' : $page); 
                    ?>
                </h2>
            </div>
            
            <div class="header-right">
                <div class="user-profile">
                    <div class="user-info">
                        <div><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></div>
                        <span class="user-role">Administrator</span>
                    </div>
                    <a href="profile.php">
                        <div class="avatar-circle">
                            <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
                        </div>
                    </a>
                </div>
            </div>
        </header>

        <!-- PAGE CONTENT WRAPPER -->
        <div class="page-content-wrapper">
