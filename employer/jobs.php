<?php
/**
 * Employer: My Job Posts (Edit, Delete, Status Management - FR-02)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employer');
$pdo = get_db();
sync_expired_jobs($pdo);

$empStmt = $pdo->prepare('SELECT id FROM employer_profiles WHERE user_id = ? LIMIT 1');
$empStmt->execute([(int) $user['id']]);
$employerId = (int) $empStmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $jobId = (int) ($_POST['job_id'] ?? 0);

    if ($action === 'delete' && $jobId > 0) {
        $del = $pdo->prepare('DELETE FROM jobs WHERE id = ? AND employer_id = ?');
        $del->execute([$jobId, $employerId]);
        set_flash('info', 'Job vacancy deleted.');
    } elseif ($action === 'toggle_active' && $jobId > 0) {
        $upd = $pdo->prepare('UPDATE jobs SET is_active = IF(is_active = 1, 0, 1) WHERE id = ? AND employer_id = ? AND deadline >= CURDATE()');
        $upd->execute([$jobId, $employerId]);
        set_flash('success', 'Job active state updated.');
    }
    redirect('employer/jobs.php');
}

$stmt = $pdo->prepare(
    "SELECT j.*, c.name AS category_name,
            (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count
     FROM jobs j
     JOIN categories c ON c.id = j.category_id
     WHERE j.employer_id = ?
     ORDER BY j.created_at DESC"
);
$stmt->execute([$employerId]);
$jobs = $stmt->fetchAll();

$pageTitle = 'My Job Posts';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>My Job Posts</h1>
      <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-primary btn-sm">+ Post New Job</a>
    </div>

    <?php if (empty($jobs)): ?>
      <div class="empty-state">You haven't posted any job vacancies yet.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Job Title</th>
              <th>Location &amp; Deadline</th>
              <th>Approval</th>
              <th>Applicants</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($jobs as $job): ?>
              <?php $expired = strtotime($job['deadline']) < strtotime(date('Y-m-d')); ?>
              <tr>
                <td>
                  <strong><a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a></strong>
                  <div class="help-text"><?= e($job['category_name']) ?> · <?= e($job['employment_type']) ?></div>
                  <?php if ($job['approval_status'] === 'rejected' && !empty($job['rejection_reason'])): ?>
                    <div class="help-text" style="color:var(--danger);">Reason: <?= e($job['rejection_reason']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?= e($job['location']) ?>
                  <div class="help-text">Due <?= format_date($job['deadline']) ?> <?= $expired ? '(Expired)' : '' ?></div>
                </td>
                <td>
                  <span class="badge <?= status_badge_class($job['approval_status']) ?>"><?= e(ucfirst($job['approval_status'])) ?></span>
                  <?php if (!(int) $job['is_active']): ?>
                    <span class="badge badge-muted">Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="<?= e(url('employer/applicants.php?job_id=' . (int) $job['id'])) ?>" class="btn btn-outline btn-sm">
                    <?= (int) $job['applicant_count'] ?> Applicant<?= (int) $job['applicant_count'] === 1 ? '' : 's' ?>
                  </a>
                </td>
                <td>
                  <div class="flex-gap">
                    <a href="<?= e(url('employer/post-job.php?edit=' . (int) $job['id'])) ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <?php if (!$expired): ?>
                      <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_active">
                        <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                        <button type="submit" class="btn btn-secondary btn-sm"><?= (int) $job['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                      </form>
                    <?php endif; ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this job post and its applications?">Delete</button>
                    </form>
                  </div>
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
