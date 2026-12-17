<?php
/**
 * LostLink - Shared Footer
 */
?>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="<?= e(BASE_URL) ?>/index.php" class="brand-logo footer-logo">
                    <img src="<?= e(BASE_URL) ?>/assets/images/logo.svg" alt="LostLink Logo" class="brand-icon">
                    <div class="brand-text">
                        <span class="brand-name">Lost<span>Link</span></span>
                        <span class="brand-tag">Campus Lost &amp; Found Portal</span>
                    </div>
                </a>
                <p class="footer-desc">
                    A smarter, centralized campus platform replacing scattered group chats to help students report, match, and recover lost belongings quickly.
                </p>
            </div>

            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="<?= e(BASE_URL) ?>/index.php#home">Home</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/index.php#browse">Browse Lost &amp; Found</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/index.php#matches">Suggested Matches</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/dashboard.php">Student Dashboard</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Report an Item</h4>
                <ul>
                    <li><a href="<?= e(BASE_URL) ?>/report_lost.php">Report Lost Item</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/report_found.php">Report Found Item</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/register.php">Student Registration</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/login.php">Student Login</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Administration</h4>
                <ul>
                    <li><a href="<?= e(BASE_URL) ?>/admin/login.php">Admin Portal Login</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/admin/dashboard.php">Admin Dashboard</a></li>
                </ul>
                <p class="footer-note">Campus Helpdesk: Student Center Ground Floor</p>
            </div>
        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <p>&copy; <?= date('Y') ?> LostLink – Campus Lost &amp; Found Portal. Built for Students.</p>
                <p class="footer-tech">Powered by PHP &amp; MySQL</p>
            </div>
        </div>
    </footer>

    <script src="<?= e(BASE_URL) ?>/assets/js/script.js"></script>
</body>
</html>
