<?php
if (!isset($path)) $path = '.';
$pageTitle = isset($pageTitle) ? $pageTitle : "Velvet Vogue | Modern Fashion";
$pageDescription = isset($pageDescription) ? $pageDescription : "Discover the latest trends in fashion at Velvet Vogue. Premium quality clothing for men and women.";
$pageImage = isset($pageImage) ? $pageImage : $path . "/assets/images/logo.png";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <title>Velvet Vogue | Modern Fashion</title>
    <meta name="description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($currentUrl); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($pageDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($pageImage); ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo $path; ?>/assets/css/style.css">
    <!-- Remix Icon -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Assistant:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Assistant', sans-serif; }
        .navbar-brand span { color: var(--primary-color); }
        .nav-link { color: var(--text-color); font-weight: 500; }
        .nav-link:hover { color: var(--primary-color); }
        .nav-icon { font-size: 1.2rem; color: var(--text-color); margin-left: 15px; }
        .nav-icon:hover { color: var(--primary-color); }
    </style>
</head>
<body>
    <header>
        <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top">
            <div class="container">
                <a class="navbar-brand fw-bold fs-3" href="<?php echo $path; ?>/">Velvet <span>Vogue</span></a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>/pages/products.php?gender=male">Men</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>/pages/products.php?gender=female">Women</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>/pages/products.php?category=5">Accessories</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>/pages/products.php?gender=unisex">Unisex</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>/pages/products.php?season=summer">Summer</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>/pages/products.php">All</a>
                        </li>

                    </ul>
                    <div class="d-flex align-items-center">
                        <a href="<?php echo $path; ?>/pages/search.php" class="nav-icon"><i class="ri-search-line"></i></a>
                        <a href="<?php echo $path; ?>/pages/profile.php" class="nav-icon"><i class="ri-user-line"></i></a>
                        <a href="<?php echo $path; ?>/pages/wishlist.php" class="nav-icon" style="color: #e74c3c;"><i class="ri-heart-fill"></i></a>
                        <a href="<?php echo $path; ?>/pages/cart.php" class="nav-icon position-relative">
                            <i class="ri-shopping-cart-line"></i>
                            <!-- Optional: Add badge for cart count here -->
                        </a>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <a href="<?php echo $path; ?>/pages/logout.php" class="nav-icon"><i class="ri-logout-box-line"></i></a>
                        <?php else: ?>
                            <a href="<?php echo $path; ?>/pages/login.php" class="nav-icon"><i class="ri-login-box-line"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
        <!-- Spacer for fixed navbar -->
        <div style="height: 80px;"></div>
    </header>
    <main>
