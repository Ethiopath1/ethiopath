<?php
/**
 * Change Password for Authenticated Users (FR-01)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $currentPass = (string) ($_POST['current_password'] ?? '');
    $newPass     = (string) ($_POST['new_password'] ?? '');
    $confirmPass = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($newPass) < 8) {
        $errors[] = 'New password must be at least 8 characters long.';
    }
    if ($newPass !== $confirmPass) {
        $errors[] = 'New password and confirmation do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currentPass, $row['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, (int) $user['id']]);
            set_flash('success', 'Your password has been updated.');
            header('Location: ' . dashboard_url_for_role($user['role']));
            exit;
        }
    }
}

$pageTitle = 'Change Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Change Password</h1>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mb-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <div class="form-card" style="max-width: 520px;">
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="current_password">Current Password</label>
          <input id="current_password" name="current_password" type="password" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="new_password">New Password (minimum 8 characters)</label>
          <input id="new_password" name="new_password" type="password" class="form-control" minlength="8" required>
        </div>
        <div class="form-group">
          <label for="confirm_password">Confirm New Password</label>
          <input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary">Update Password</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
