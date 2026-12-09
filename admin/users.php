<?php
/**
 * Administrator: User Account & Role Management (FR-01, FR-06)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $targetId = (int) ($_POST['user_id'] ?? 0);

    if ($targetId === (int) $user['id']) {
        set_flash('warning', 'You cannot modify your own active admin role or status here.');
        redirect('admin/users.php');
    }

    if ($targetId > 0) {
        if ($action === 'toggle_status') {
            $newStatus = (string) ($_POST['new_status'] ?? 'active');
            if (in_array($newStatus, ['active', 'suspended'], true)) {
                $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $targetId]);
                log_admin_action((int) $user['id'], 'set_user_status', 'user', $targetId, 'Status -> ' . $newStatus);
                set_flash('success', 'User status updated to ' . $newStatus . '.');
            }
        } elseif ($action === 'change_role') {
            $newRole = (string) ($_POST['new_role'] ?? 'job_seeker');
            if (in_array($newRole, ['job_seeker', 'employer', 'admin'], true)) {
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, $targetId]);
                log_admin_action((int) $user['id'], 'change_user_role', 'user', $targetId, 'Role -> ' . $newRole);
                set_flash('success', 'User role updated to ' . $newRole . '.');
            }
        }
    }
    redirect('admin/users.php');
}

$roleFilter = (string) ($_GET['role'] ?? 'all');
$where = '1=1';
$params = [];
if (in_array($roleFilter, ['job_seeker', 'employer', 'admin'], true)) {
    $where = 'role = ?';
    $params[] = $roleFilter;
}

$stmt = $pdo->prepare("SELECT id, full_name, email, role, status, created_at FROM users WHERE $where ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>User Accounts &amp; Roles</h1>
      <div class="flex-gap">
        <a href="?role=all" class="btn btn-sm <?= $roleFilter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">All</a>
        <a href="?role=job_seeker" class="btn btn-sm <?= $roleFilter === 'job_seeker' ? 'btn-primary' : 'btn-secondary' ?>">Job Seekers</a>
        <a href="?role=employer" class="btn btn-sm <?= $roleFilter === 'employer' ? 'btn-primary' : 'btn-secondary' ?>">Employers</a>
        <a href="?role=admin" class="btn btn-sm <?= $roleFilter === 'admin' ? 'btn-primary' : 'btn-secondary' ?>">Admins</a>
      </div>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Role</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Controls</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <strong><?= e($u['full_name']) ?></strong>
                <div class="help-text"><?= e($u['email']) ?></div>
              </td>
              <td><span class="badge badge-neutral"><?= e($u['role']) ?></span></td>
              <td><span class="badge <?= status_badge_class($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
              <td><?= format_date($u['created_at']) ?></td>
              <td>
                <?php if ((int) $u['id'] === (int) $user['id']): ?>
                  <span class="help-text">Current Admin</span>
                <?php else: ?>
                  <div class="flex-gap">
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="change_role">
                      <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                      <select name="new_role" class="form-control" style="padding:0.3rem; font-size:0.82rem;">
                        <option value="job_seeker" <?= $u['role'] === 'job_seeker' ? 'selected' : '' ?>>job_seeker</option>
                        <option value="employer" <?= $u['role'] === 'employer' ? 'selected' : '' ?>>employer</option>
                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                      </select>
                      <button type="submit" class="btn btn-secondary btn-sm">Set Role</button>
                    </form>

                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_status">
                      <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                      <?php if ($u['status'] === 'active'): ?>
                        <input type="hidden" name="new_status" value="suspended">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Suspend this account?">Suspend</button>
                      <?php else: ?>
                        <input type="hidden" name="new_status" value="active">
                        <button type="submit" class="btn btn-primary btn-sm">Activate</button>
                      <?php endif; ?>
                    </form>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
