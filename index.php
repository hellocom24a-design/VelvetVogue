<?php
include 'includes/session.php';

include 'config/database.php';

$path = '.';
$pageTitle = "Velvet Vogue | Home - Elegance in Every Stitch";
$pageDescription = "Welcome to Velvet Vogue. Explore our exclusive collection of premium silk and velvet clothing. Shop the latest winter collection now.";
include 'includes/header.php';
?>


<div class="hero-section" style="background-image: url('<?php echo $path; ?>/assets/images/banners/hero.png');">
    <div class="container">
        <div class="hero-content ps-lg-5">
            <span class="d-block text-uppercase fw-bold text-danger mb-3" style="letter-spacing: 4px;">Limited Edition</span>
            <h1 class="display-3 fw-bold mb-4">Elegance in Every Stitch</h1>
            <p class="lead mb-5 text-white-50">Discover the new winter collection featuring hand-crafted velvets and premium silks designed for the modern vogue.</p>
            <a href="<?php echo $path; ?>/pages/products.php" class="btn btn-danger btn-lg text-uppercase fw-bold px-5 py-3 rounded-1">Explore Collection</a>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="text-center mb-5">
        <h2 class="fw-bold text-uppercase mb-2">Curated Categories</h2>
        <p class="text-muted">Explore our handpicked selections for the season</p>
    </div>
    
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <a href="<?php echo $path; ?>/pages/products.php?category=4" class="text-decoration-none">
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?q=80&w=2070&auto=format&fit=crop" alt="Women">
                    <div class="category-overlay">
                        <h3 class="fw-bold mb-1">Women's Luxe</h3>
                        <p class="small opacity-75 mb-0">Sophisticated elegance for her</p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="<?php echo $path; ?>/pages/products.php?category=1" class="text-decoration-none">
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1507679799987-c73779587ccf?q=80&w=2071&auto=format&fit=crop" alt="Men">
                    <div class="category-overlay">
                        <h3 class="fw-bold mb-1">Men's Tailored</h3>
                        <p class="small opacity-75 mb-0">Sharp, timeless, and classic</p>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="<?php echo $path; ?>/pages/products.php?category=5" class="text-decoration-none">
                <div class="category-card">
                    <img src="https://images.unsplash.com/photo-1584917865442-de89df76afd3?q=80&w=1935&auto=format&fit=crop" alt="Accessories">
                    <div class="category-overlay">
                        <h3 class="fw-bold mb-1">Accessories</h3>
                        <p class="small opacity-75 mb-0">The perfect finishing touches</p>
                    </div>
                </div>
            </a>
        </div>

    </div>

    <!-- Feature Section -->
    <div class="bg-light p-5 rounded-4 mb-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h3 class="fw-bold mb-4 text-dark">The Velvet Promise</h3>
                <p class="text-muted mb-5 lh-lg">Every garment at Velvet Vogue is a testament to our commitment to quality. We source the finest materials and partner with master tailors to ensure that when you wear our collection, you're not just wearing clothes—you're wearing an experience.</p>
                <div class="d-flex gap-4">
                    <div>
                        <div class="h4 fw-bold text-danger mb-0">100%</div>
                        <div class="small text-muted text-uppercase">Silk & Velvet</div>
                    </div>
                    <div class="vr"></div>
                    <div>
                        <div class="h4 fw-bold text-danger mb-0">Premium</div>
                        <div class="small text-muted text-uppercase">Handcrafted</div>
                    </div>
                    <div class="vr"></div>
                    <div>
                        <div class="h4 fw-bold text-danger mb-0">Global</div>
                        <div class="small text-muted text-uppercase">Shipping</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="rounded-3 overflow-hidden shadow-lg" style="height: 400px;">
                    <img src="https://images.unsplash.com/photo-1558769132-cb1aea458c5e?q=80&w=1974&auto=format&fit=crop" class="w-100 h-100 object-fit-cover">
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include Footer
include 'includes/footer.php';
?>
