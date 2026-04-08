<?php
// includes/footer.php
$isAdminNav = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
?>
    </main>

    <?php if (!$isAdminNav && !isset($isDashboard) && basename($_SERVER['PHP_SELF']) != 'login.php' && basename($_SERVER['PHP_SELF']) != 'register.php'): ?>
    <!-- Premium Sonic Pulse Footer -->
    <footer class="container py-5 mt-5 border-top border-secondary border-opacity-10 px-lg-5">
        <div class="row g-5">
            <div class="col-lg-4">
                <h4 class="fw-800 ls-tight mb-4">The Sonic Pulse</h4>
                <p class="text-muted small mb-4 pe-lg-5">Redefining the live music experience through iconic design and immersive technology. Join the movement.</p>
                <div class="d-flex gap-3">
                    <a href="#" class="btn btn-sonic-outline border-0 p-0 text-muted fs-5"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="btn btn-sonic-outline border-0 p-0 text-muted fs-5"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="btn btn-sonic-outline border-0 p-0 text-muted fs-5"><i class="bi bi-discord"></i></a>
                </div>
            </div>
            <div class="col-lg-2 offset-lg-2">
                <h6 class="fw-800 text-uppercase mb-4">Platform</h6>
                <ul class="list-unstyled text-muted small lh-lg">
                    <li><a href="#" class="text-reset text-decoration-none">About Us</a></li>
                    <li><a href="#" class="text-reset text-decoration-none">Press Kit</a></li>
                    <li><a href="#" class="text-reset text-decoration-none">Careers</a></li>
                </ul>
            </div>
            <div class="col-lg-2">
                <h6 class="fw-800 text-uppercase mb-4">Legal</h6>
                <ul class="list-unstyled text-muted small lh-lg">
                    <li><a href="#" class="text-reset text-decoration-none">Terms of Service</a></li>
                    <li><a href="#" class="text-reset text-decoration-none">Privacy Policy</a></li>
                    <li><a href="#" class="text-reset text-decoration-none">Cookie Policy</a></li>
                </ul>
            </div>
            <div class="col-lg-2">
                <h6 class="fw-800 text-uppercase mb-4">Support</h6>
                <ul class="list-unstyled text-muted small lh-lg">
                    <li><a href="#" class="text-reset text-decoration-none">Contact</a></li>
                    <li><a href="#" class="text-reset text-decoration-none">FAQs</a></li>
                    <li><a href="#" class="text-reset text-decoration-none">Venues Portal</a></li>
                </ul>
            </div>
        </div>
        <hr class="my-5 border-secondary border-opacity-10">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <div class="text-muted small">© 2024 The Sonic Pulse. All rights reserved.</div>
            <div class="d-flex align-items-center gap-4 text-muted small">
                <span class="text-pink fw-bold">English (UK)</span>
                <span>System Status: <span class="text-success fw-bold">Online</span></span>
            </div>
        </div>
    </footer>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
