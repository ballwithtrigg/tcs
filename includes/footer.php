<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer__grid">
            <div class="footer__brand">
                <h3>YOURSTORE</h3>
                <p>Premium streetwear and fashion essentials. Crafted for those who dare to stand out.</p>
            </div>
            <div>
                <h4>Shop</h4>
                <ul>
                    <li><a href="/tcs/index.php">All Products</a></li>
                    <?php
                    $footerCats = getDB()->query("SELECT name FROM categories ORDER BY id")->fetchAll();
                    foreach ($footerCats as $fc): ?>
                        <li><a href="/tcs/index.php?category=<?= urlencode($fc['name']) ?>"><?= htmlspecialchars($fc['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div>
                <h4>Account</h4>
                <ul>
                    <li><a href="/tcs/login.php">Login</a></li>
                    <li><a href="/tcs/signup.php">Sign Up</a></li>
                    <li><a href="/tcs/cart.php">Cart</a></li>
                    <li><a href="/tcs/track-order.php">Track Order</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    <li><a href="#">Contact Us</a></li>
                    <li><a href="#">Terms &amp; Conditions</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer__bottom">
            <p>&copy; <?= date('Y') ?> YOURSTORE. All rights reserved.</p>
            <div class="footer__socials">
                <a href="#" title="TikTok">TikTok</a>
                <a href="#" title="Instagram">Instagram</a>
            </div>
        </div>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Theme toggle
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
        });
    }

    // Mobile menu toggle
    const menuToggle = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    const hamburgerIcon = document.getElementById('hamburger-icon');
    const closeIcon = document.getElementById('close-icon');

    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', function() {
            const isOpen = mobileMenu.classList.toggle('active');
            menuToggle.setAttribute('aria-expanded', isOpen);
            menuToggle.setAttribute('aria-label', isOpen ? 'Close Menu' : 'Open Menu');
            if (hamburgerIcon && closeIcon) {
                hamburgerIcon.style.display = isOpen ? 'none' : 'block';
                closeIcon.style.display = isOpen ? 'block' : 'none';
            }
        });

        // Close menu when clicking a link inside it
        mobileMenu.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                mobileMenu.classList.remove('active');
                menuToggle.setAttribute('aria-expanded', 'false');
                menuToggle.setAttribute('aria-label', 'Open Menu');
                if (hamburgerIcon && closeIcon) {
                    hamburgerIcon.style.display = 'block';
                    closeIcon.style.display = 'none';
                }
            });
        });

        // Close menu on outside click
        document.addEventListener('click', function(e) {
            if (!mobileMenu.contains(e.target) && !menuToggle.contains(e.target) && mobileMenu.classList.contains('active')) {
                mobileMenu.classList.remove('active');
                menuToggle.setAttribute('aria-expanded', 'false');
                menuToggle.setAttribute('aria-label', 'Open Menu');
                if (hamburgerIcon && closeIcon) {
                    hamburgerIcon.style.display = 'block';
                    closeIcon.style.display = 'none';
                }
            }
        });
    }
});
</script>

</body>
</html>
