<?php
/**
 * User Login (FR-01)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    $u = current_user();
    header('Location: ' . dashboard_url_for_role($u['role']));
    exit;
}

$errors = [];
$email = '';
$redirectTarget = (string) ($_GET['redirect'] ?? $_POST['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = 'Invalid email or password.';
            } elseif ($user['status'] !== 'active') {
                $errors[] = 'Your account is currently suspended. Please contact an administrator.';
            } else {
                login_user($user);
                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

                // Only allow safe local path redirects
                if ($redirectTarget !== '' && str_starts_with($redirectTarget, '/') && !str_starts_with($redirectTarget, '//')) {
                    header('Location: ' . $redirectTarget);
                    exit;
                }
                header('Location: ' . dashboard_url_for_role($user['role']));
                exit;
            }
        } catch (Throwable $e) {
            $errors[] = 'Database connection error. Have you run setup.php?';
        }
    }
}

$pageTitle = 'Log In';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-narrow">
    <h1>Log In to Ethiopath</h1>
    <p class="muted">Access your job seeker, employer, or administrator dashboard.</p>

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
      <input type="hidden" name="redirect" value="<?= e($redirectTarget) ?>">

      <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" name="email" type="email" class="form-control" value="<?= e($email) ?>" required autocomplete="email">
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
      </div>

      <div class="flex-gap" style="justify-content: space-between; margin-bottom: 1rem;">
        <a href="<?= e(url('forgot-password.php')) ?>" class="help-text">Forgot password?</a>
        <a href="<?= e(url('register.php')) ?>" class="help-text">Need an account? Register</a>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">Log In</button>
    </form>

    <?php
      $isLocalHost = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);
      if ($isLocalHost && getenv('ETHIOPATH_ENV') !== 'production'):
    ?>
    <div class="mt-3" style="padding-top: 1rem; border-top: 1px solid var(--border);">
      <div class="help-text">
        Local demo password (see <code>README.md</code>): <code>Ethiopath123!</code><br>
        Admin: <code>admin@ethiopath.et</code> · Employer: <code>hr@addistech.et</code> · Seeker: <code>abebe@ethiopath.et</code>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
