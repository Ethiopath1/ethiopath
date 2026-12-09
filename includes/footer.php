<?php
/**
 * Shared Site Footer
 */

declare(strict_types=1);
?>
</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <div class="brand">
        <span class="brand-mark" aria-hidden="true">E</span>
        <span class="brand-text">
          <strong>Ethiopath</strong>
          <small>Ethiopian Job &amp; Opportunity Platform</small>
        </span>
      </div>
      <p class="muted mt-2">
        Discover local Ethiopian job vacancies, freelance roles, and curated external opportunities in one clean, accessible place.
      </p>
    </div>

    <div>
      <h4>Discover</h4>
      <ul class="footer-links">
        <li><a href="<?= e(url('jobs.php')) ?>">Browse Local Jobs</a></li>
        <li><a href="<?= e(url('opportunities.php')) ?>">Explore Opportunities</a></li>
        <li><a href="<?= e(url('submit-job.php')) ?>">Post as Guest Employer</a></li>
        <li><a href="<?= e(url('submit-opportunity.php')) ?>">Submit Opportunity Link</a></li>
      </ul>
    </div>

    <div>
      <h4>Accounts</h4>
      <ul class="footer-links">
        <li><a href="<?= e(url('register.php')) ?>">Create Account</a></li>
        <li><a href="<?= e(url('login.php')) ?>">Log In</a></li>
        <li><a href="<?= e(url('forgot-password.php')) ?>">Reset Password</a></li>
        <?php if (in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true) && !is_file(ROOT_PATH . '/storage/setup.lock') && getenv('ETHIOPATH_ENV') !== 'production'): ?>
          <li><a href="<?= e(url('setup.php')) ?>">Database Setup</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>&copy; <?= date('Y') ?> Ethiopath. Built for Ethiopian job seekers, employers, and organizations.</span>
    <span>HTML · CSS · JS · PHP (PDO) · MySQL</span>
  </div>
</footer>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
