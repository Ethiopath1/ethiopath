<?php
/**
 * Forgot Password — Generate Reset Token (FR-01)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$email = '';
$message = '';
$demoResetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Please enter a valid email address.');
    } else {
        try {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND status = ? LIMIT 1');
            $stmt->execute([$email, 'active']);
            $user = $stmt->fetch();

            if ($user) {
                $rawToken = bin2hex(random_bytes(24));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600);

                $upd = $pdo->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?');
                $upd->execute([$tokenHash, $expiresAt, (int) $user['id']]);

                $isLocalHost = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true)
                    && getenv('ETHIOPATH_ENV') !== 'production';
                if ($isLocalHost) {
                    $demoResetLink = url('reset-password.php?token=' . urlencode($rawToken));
                }
            }

            if (in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true) && getenv('ETHIOPATH_ENV') !== 'production') {
                $message = 'If an active account exists for that email, a local password reset link has been generated below (valid for 1 hour).';
            } else {
                $message = 'Automated email delivery is not configured on this server yet. Please contact the platform administrator to reset your password.';
            }
        } catch (Throwable $e) {
            set_flash('error', 'Unable to process password reset request.');
        }
    }
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-narrow">
    <h1>Reset Your Password</h1>
    <p class="muted">Enter your registered email address to request a password reset link.</p>

    <?php if ($message): ?>
      <div class="alert alert-success mt-2"><span><?= e($message) ?></span></div>
    <?php endif; ?>

    <?php if ($demoResetLink): ?>
      <div class="alert alert-info mt-2">
        <div>
          <strong>Local XAMPP Reset Link (no SMTP configured):</strong><br>
          <a href="<?= e($demoResetLink) ?>"><?= e($demoResetLink) ?></a>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" name="email" type="email" class="form-control" value="<?= e($email) ?>" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width: 100%;">Send Reset Link</button>
    </form>

    <p class="help-text mt-2" style="text-align: center;">
      <a href="<?= e(url('login.php')) ?>">Back to Login</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
