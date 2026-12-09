<?php
/**
 * Job Seeker: Saved Jobs (FR-03)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('job_seeker');
$pdo = get_db();
sync_expired_jobs($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'unsave') {
    require_valid_csrf();
    $jobId = (int) ($_POST['job_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?');
    $del->execute([(int) $user['id'], $jobId]);
    set_flash('info', 'Removed job from saved list.');
    redirect('seeker/saved-jobs.php');
}

$stmt = $pdo->prepare(
    "SELECT sj.created_at AS saved_at, j.*, c.name AS category_name
     FROM saved_jobs sj
     JOIN jobs j ON j.id = sj.job_id
     JOIN categories c ON c.id = j.category_id
     WHERE sj.user_id = ?
     ORDER BY sj.created_at DESC"
);
$stmt->execute([(int) $user['id']]);
$savedJobs = $stmt->fetchAll();

$pageTitle = 'Saved Jobs';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Saved Jobs</h1>
      <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-sm">Find More Jobs</a>
    </div>

    <?php if (empty($savedJobs)): ?>
      <div class="empty-state">No bookmarked vacancies yet. Click "Save Job" on any job detail page to keep track of it here.</div>
    <?php else: ?>
      <div class="card-grid">
        <?php foreach ($savedJobs as $job): ?>
          <?php $expired = !(int) $job['is_active'] || strtotime($job['deadline']) < strtotime(date('Y-m-d')); ?>
          <article class="card">
            <div class="flex-gap" style="justify-content: space-between;">
              <span class="badge badge-neutral"><?= e($job['employment_type']) ?></span>
              <?php if ($expired): ?>
                <span class="badge badge-danger">Expired</span>
              <?php else: ?>
                <span class="badge badge-success">Active</span>
              <?php endif; ?>
            </div>
            <h3 class="card-title">
              <a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a>
            </h3>
            <div class="card-meta">
              <span><strong><?= e($job['company_display_name']) ?></strong></span>
              <span>📍 <?= e($job['location']) ?></span>
            </div>
            <div class="card-footer">
              <a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>" class="btn btn-primary btn-sm">Open</a>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="unsave">
                <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                <button type="submit" class="btn btn-secondary btn-sm">Remove</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
