<?php
/**
 * Administrator: Employer Profiles & Verification (FR-06)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $empId = (int) ($_POST['employer_id'] ?? 0);
    $verify = (int) ($_POST['verify'] ?? 0) ? 1 : 0;
    if ($empId > 0) {
        $pdo->prepare('UPDATE employer_profiles SET is_verified = ? WHERE id = ?')->execute([$verify, $empId]);
        log_admin_action((int) $user['id'], $verify ? 'verify_employer' : 'unverify_employer', 'employer', $empId, 'Employer verification updated.');
        set_flash('success', 'Employer verification status updated.');
    }
    redirect('admin/employers.php');
}

$employers = $pdo->query(
    "SELECT ep.*, u.full_name AS contact_name, u.email, u.status AS user_status,
            (SELECT COUNT(*) FROM jobs j WHERE j.employer_id = ep.id) AS total_jobs
     FROM employer_profiles ep
     JOIN users u ON u.id = ep.user_id
     ORDER BY ep.is_verified ASC, ep.company_name ASC"
)->fetchAll();

$pageTitle = 'Employers';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Registered Employers</h1>
    </div>

    <?php if (empty($employers)): ?>
      <div class="empty-state">No registered employers yet.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Company</th>
              <th>Contact</th>
              <th>Location</th>
              <th>Jobs Posted</th>
              <th>Verification</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($employers as $emp): ?>
              <tr>
                <td>
                  <strong><?= e($emp['company_name']) ?></strong>
                  <div class="help-text"><?= e($emp['industry'] ?: 'Industry not specified') ?></div>
                </td>
                <td>
                  <?= e($emp['contact_name']) ?>
                  <div class="help-text"><?= e($emp['email']) ?></div>
                </td>
                <td><?= e($emp['location'] ?: '-') ?></td>
                <td><?= (int) $emp['total_jobs'] ?></td>
                <td>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="employer_id" value="<?= (int) $emp['id'] ?>">
                    <?php if ($emp['is_verified']): ?>
                      <span class="badge badge-success">Verified</span>
                      <input type="hidden" name="verify" value="0">
                      <button type="submit" class="btn btn-secondary btn-sm">Revoke</button>
                    <?php else: ?>
                      <span class="badge badge-muted">Unverified</span>
                      <input type="hidden" name="verify" value="1">
                      <button type="submit" class="btn btn-primary btn-sm">Verify</button>
                    <?php endif; ?>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
