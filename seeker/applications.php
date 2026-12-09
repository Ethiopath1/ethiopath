<?php
/**
 * Job Seeker: My Applications & Status Tracking (FR-04)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('job_seeker');
$pdo = get_db();

$stmt = $pdo->prepare(
    "SELECT a.*, j.title AS job_title, j.company_display_name, j.location, j.employment_type, j.deadline
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     WHERE a.job_seeker_id = ?
     ORDER BY a.applied_at DESC"
);
$stmt->execute([(int) $user['id']]);
$applications = $stmt->fetchAll();

$counts = ['total' => count($applications), 'active' => 0, 'shortlisted' => 0, 'hired' => 0];
foreach ($applications as $app) {
    if (in_array($app['status'], ['Submitted', 'Under review'], true)) $counts['active']++;
    if ($app['status'] === 'Shortlisted') $counts['shortlisted']++;
    if ($app['status'] === 'Hired') $counts['hired']++;
}

$pageTitle = 'My Applications';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>My Applications</h1>
      <a href="<?= e(url('jobs.php')) ?>" class="btn btn-primary btn-sm">Browse More Jobs</a>
    </div>

    <div class="stats-grid">
      <div class="stat-box"><div class="stat-label">Total Applied</div><div class="stat-value"><?= $counts['total'] ?></div></div>
      <div class="stat-box"><div class="stat-label">In Progress</div><div class="stat-value"><?= $counts['active'] ?></div></div>
      <div class="stat-box"><div class="stat-label">Shortlisted</div><div class="stat-value"><?= $counts['shortlisted'] ?></div></div>
      <div class="stat-box"><div class="stat-label">Hired</div><div class="stat-value"><?= $counts['hired'] ?></div></div>
    </div>

    <?php if (empty($applications)): ?>
      <div class="empty-state">
        You haven't applied for any local jobs yet. <a href="<?= e(url('jobs.php')) ?>">Explore open vacancies</a> to get started.
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Job Title</th>
              <th>Company</th>
              <th>Location</th>
              <th>Applied</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($applications as $app): ?>
              <tr>
                <td>
                  <strong><a href="<?= e(url('job-details.php?id=' . (int) $app['job_id'])) ?>"><?= e($app['job_title']) ?></a></strong>
                  <div class="help-text"><?= e($app['employment_type']) ?></div>
                  <?php if (!empty($app['employer_notes'])): ?>
                    <div class="help-text mt-1"><em>Employer note: <?= e($app['employer_notes']) ?></em></div>
                  <?php endif; ?>
                </td>
                <td><?= e($app['company_display_name']) ?></td>
                <td><?= e($app['location']) ?></td>
                <td><?= format_date($app['applied_at']) ?></td>
                <td><span class="badge <?= status_badge_class($app['status']) ?>"><?= e($app['status']) ?></span></td>
                <td>
                  <div class="flex-gap">
                    <a href="<?= e(url('job-details.php?id=' . (int) $app['job_id'])) ?>" class="btn btn-secondary btn-sm">View Job</a>
                    <?php if (!empty($app['cv_snapshot_path'])): ?>
                      <a href="<?= e(url('download-cv.php?app_id=' . (int) $app['id'])) ?>" class="btn btn-outline btn-sm">CV</a>
                    <?php endif; ?>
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
