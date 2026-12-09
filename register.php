<?php
/**
 * User Registration (FR-01: Job Seeker or Registered Employer)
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
$fullName = '';
$email = '';
$role = $_GET['role'] ?? 'job_seeker';
if (!in_array($role, ['job_seeker', 'employer'], true)) {
    $role = 'job_seeker';
}
$companyName = '';
$location = 'Addis Ababa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $fullName    = trim((string) ($_POST['full_name'] ?? ''));
    $email       = trim((string) ($_POST['email'] ?? ''));
    $role        = (string) ($_POST['role'] ?? 'job_seeker');
    $companyName = trim((string) ($_POST['company_name'] ?? ''));
    $location    = trim((string) ($_POST['location'] ?? 'Addis Ababa'));
    $password    = (string) ($_POST['password'] ?? '');
    $confirm     = (string) ($_POST['confirm_password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $errors[] = 'Please enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($role, ['job_seeker', 'employer'], true)) {
        $errors[] = 'Please choose a valid account role.';
    }
    if ($role === 'employer' && $companyName === '') {
        $errors[] = 'Company / Organization name is required for employer accounts.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirmation do not match.';
    }

    if (empty($errors)) {
        try {
            $pdo = get_db();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account with this email address already exists.';
            } else {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$fullName, $email, $hash, $role, 'active']);
                $userId = (int) $pdo->lastInsertId();

                if ($role === 'employer') {
                    $empStmt = $pdo->prepare(
                        'INSERT INTO employer_profiles (user_id, company_name, location) VALUES (?, ?, ?)'
                    );
                    $empStmt->execute([$userId, $companyName, $location]);
                    notify_admins(
                        'New Employer Registered',
                        $companyName . ' (' . $fullName . ') registered as an employer.',
                        'system',
                        'admin/employers.php'
                    );
                } else {
                    $seekerStmt = $pdo->prepare(
                        'INSERT INTO job_seeker_profiles (user_id, location) VALUES (?, ?)'
                    );
                    $seekerStmt->execute([$userId, $location]);
                }

                $pdo->commit();

                login_user([
                    'id'   => $userId,
                    'role' => $role,
                ]);
                set_flash('success', 'Account created! Complete your profile to get started.');
                header('Location: ' . dashboard_url_for_role($role));
                exit;
            }
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-narrow">
    <h1>Create Your Account</h1>
    <p class="muted">Join Ethiopath as a job seeker or registered employer.</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mt-2">
        <div>
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-2" id="registerForm">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="role">Account Type</label>
        <select id="role" name="role" class="form-control" required>
          <option value="job_seeker" <?= $role === 'job_seeker' ? 'selected' : '' ?>>Job Seeker (Find jobs &amp; track applications)</option>
          <option value="employer" <?= $role === 'employer' ? 'selected' : '' ?>>Registered Employer (Post vacancies &amp; review applicants)</option>
        </select>
      </div>

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input id="full_name" name="full_name" type="text" class="form-control" value="<?= e($fullName) ?>" required>
      </div>

      <div class="form-group" id="companyGroup" style="<?= $role === 'employer' ? '' : 'display:none;' ?>">
        <label for="company_name">Company / Organization Name</label>
        <input id="company_name" name="company_name" type="text" class="form-control" value="<?= e($companyName) ?>">
      </div>

      <div class="form-group">
        <label for="location">City / Region</label>
        <select id="location" name="location" class="form-control">
          <?php foreach (ethiopian_locations() as $loc): ?>
            <option value="<?= e($loc) ?>" <?= $location === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" name="email" type="email" class="form-control" value="<?= e($email) ?>" required>
      </div>

      <div class="form-group">
        <label for="password">Password (minimum 8 characters)</label>
        <input id="password" name="password" type="password" class="form-control" minlength="8" required>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input id="confirm_password" name="confirm_password" type="password" class="form-control" minlength="8" required>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">Create Account</button>
    </form>

    <p class="help-text mt-2" style="text-align: center;">
      Already registered? <a href="<?= e(url('login.php')) ?>">Log in here</a>.
    </p>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const roleSelect = document.getElementById('role');
  const companyGroup = document.getElementById('companyGroup');
  const companyInput = document.getElementById('company_name');
  function syncRoleUI() {
    const isEmployer = roleSelect.value === 'employer';
    companyGroup.style.display = isEmployer ? 'block' : 'none';
    companyInput.required = isEmployer;
  }
  roleSelect.addEventListener('change', syncRoleUI);
  syncRoleUI();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
