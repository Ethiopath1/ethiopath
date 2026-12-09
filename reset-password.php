<?php
/**
 * Reset Password with Token (FR-01)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$errors = [];

if ($token === '') {
    set_flash('error', 'Missing password reset token.');
    redirect('forgot-password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        $errors[] = 'New password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db();
            $tokenHash = hash('sha256', $token);
            $stmt = $pdo->prepare(
                'SELECT id FROM users WHERE reset_token = ? AND reset_expires_at > NOW() AND status = ? LIMIT 1'
            );
            $stmt->execute([$tokenHash, 'active']);
            $user = $stmt->fetch();

            if (!$user) {
                $errors[] = 'This reset link is invalid or has expired.';
            } else {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare(
                    'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?'
                );
                $upd->execute([$newHash, (int) $user['id']]);

                set_flash('success', 'Your password has been updated. You may now log in.');
                redirect('login.php');
            }
        } catch (Throwable $e) {
            $errors[] = 'Could not reset password.';
        }
    }
}

$pageTitle = 'Choose New Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-narrow">
    <h1>Choose a New Password</h1>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mt-2">
        <div>
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-2">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <div class="form-group">
        <label for="password">New Password (minimum 8 characters)</label>
        <input id="password" name="password" type="password" class="form-control" minlength="8" required>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm New Password</label>
        <input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="8" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">Update Password</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
