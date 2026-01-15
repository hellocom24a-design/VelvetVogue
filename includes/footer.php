    </main>
    
    <footer class="bg-dark text-light pt-5 pb-3 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-3 mb-4">
                    <h5 class="text-uppercase mb-3" style="color: var(--primary-color);">Online Shopping</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $path; ?>/pages/products.php?gender=male" class="text-light text-decoration-none">Men</a></li>
                        <li><a href="<?php echo $path; ?>/pages/products.php?gender=female" class="text-light text-decoration-none">Women</a></li>
                        <li><a href="<?php echo $path; ?>/pages/products.php?category=5" class="text-light text-decoration-none">Accessories</a></li>
                        <li><a href="<?php echo $path; ?>/pages/products.php" class="text-light text-decoration-none">Velvet Vogue Insider</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5 class="text-uppercase mb-3" style="color: var(--primary-color);">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $path; ?>/index.php" class="text-light text-decoration-none">Home</a></li>
                        <li><a href="<?php echo $path; ?>/pages/products.php" class="text-light text-decoration-none">Shop Now</a></li>
                        <li><a href="<?php echo $path; ?>/pages/about.php" class="text-light text-decoration-none">About Us</a></li>
                        <li><a href="<?php echo $path; ?>/pages/contact.php" class="text-light text-decoration-none">Contact Us</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5 class="text-uppercase mb-3" style="color: var(--primary-color);">Customer Policies</h5>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-light text-decoration-none">Contact Us</a></li>
                        <li><a href="#" class="text-light text-decoration-none">FAQ</a></li>
                        <li><a href="#" class="text-light text-decoration-none">T&C</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Terms Of Use</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Track Orders</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Shipping</a></li>
                        <li><a href="#" class="text-light text-decoration-none">Cancellation</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5 class="text-uppercase mb-3" style="color: var(--primary-color);">Keep In Touch</h5>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-light fs-4"><i class="ri-instagram-line"></i></a>
                        <a href="#" class="text-light fs-4"><i class="ri-twitter-x-line"></i></a>
                        <a href="#" class="text-light fs-4"><i class="ri-facebook-circle-fill"></i></a>
                    </div>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="text-center text-secondary small">
                © 2025 www.velvetvogue.com. All rights reserved.
            </div>
        </div>
    </footer>
    
    <?php include 'floating_inquiry.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $path; ?>/assets/js/main.js"></script>
</body>
</html>
