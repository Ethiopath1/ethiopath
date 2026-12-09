<?php
/**
 * Employer Dashboard Overview (FR-02, FR-04)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employer');
$pdo = get_db();
sync_expired_jobs($pdo);

$empStmt = $pdo->prepare('SELECT * FROM employer_profiles WHERE user_id = ? LIMIT 1');
$empStmt->execute([(int) $user['id']]);
$employer = $empStmt->fetch();

if (!$employer) {
    $ins = $pdo->prepare('INSERT INTO employer_profiles (user_id, company_name, location) VALUES (?, ?, ?)');
    $ins->execute([(int) $user['id'], $user['full_name'] . ' Organization', 'Addis Ababa']);
    $empStmt->execute([(int) $user['id']]);
    $employer = $empStmt->fetch();
}

$employerId = (int) $employer['id'];

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM jobs WHERE employer_id = ?');
$countStmt->execute([$employerId]);
$totalJobs = (int) $countStmt->fetchColumn();

$activeStmt = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ? AND approval_status = 'approved' AND is_active = 1 AND deadline >= CURDATE()");
$activeStmt->execute([$employerId]);
$activeJobs = (int) $activeStmt->fetchColumn();

$pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ? AND approval_status = 'pending'");
$pendingStmt->execute([$employerId]);
$pendingJobs = (int) $pendingStmt->fetchColumn();

$appsCountStmt = $pdo->prepare('SELECT COUNT(*) FROM applications a JOIN jobs j ON j.id = a.job_id WHERE j.employer_id = ?');
$appsCountStmt->execute([$employerId]);
$totalApps = (int) $appsCountStmt->fetchColumn();

$recentAppsStmt = $pdo->prepare(
    "SELECT a.*, j.title AS job_title, u.full_name AS applicant_name, u.email AS applicant_email
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = a.job_seeker_id
     WHERE j.employer_id = ?
     ORDER BY a.applied_at DESC
     LIMIT 6"
);
$recentAppsStmt->execute([$employerId]);
$recentApps = $recentAppsStmt->fetchAll();

$pageTitle = 'Employer Overview';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <div>
        <h1><?= e($employer['company_name']) ?></h1>
        <p class="muted" style="margin:0;">
          <?= e($employer['industry'] ?: 'Employer Dashboard') ?> ·
          <?= $employer['is_verified'] ? '<span class="badge badge-success">Verified Company</span>' : '<span class="badge badge-muted">Standard Account</span>' ?>
        </p>
      </div>
      <a href="<?= e(url('employer/post-job.php')) ?>" class="btn btn-primary">+ Post a Job</a>
    </div>

    <div class="stats-grid">
      <div class="stat-box"><div class="stat-label">Total Job Posts</div><div class="stat-value"><?= $totalJobs ?></div></div>
      <div class="stat-box"><div class="stat-label">Active Approved Jobs</div><div class="stat-value"><?= $activeJobs ?></div></div>
      <div class="stat-box"><div class="stat-label">Pending Approval</div><div class="stat-value"><?= $pendingJobs ?></div></div>
      <div class="stat-box"><div class="stat-label">Total Applicants</div><div class="stat-value"><?= $totalApps ?></div></div>
    </div>

    <div class="section-header">
      <h2>Recent Applicants</h2>
      <a href="<?= e(url('employer/applicants.php')) ?>" class="btn btn-outline btn-sm">Review All Applicants</a>
    </div>

    <?php if (empty($recentApps)): ?>
      <div class="empty-state">No applications received yet. Post an approved job vacancy to start receiving applications.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Applicant</th>
              <th>Job Vacancy</th>
              <th>Applied</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentApps as $app): ?>
              <tr>
                <td>
                  <strong><?= e($app['applicant_name']) ?></strong>
                  <div class="help-text"><?= e($app['applicant_email']) ?></div>
                </td>
                <td><?= e($app['job_title']) ?></td>
                <td><?= time_ago($app['applied_at']) ?></td>
                <td><span class="badge <?= status_badge_class($app['status']) ?>"><?= e($app['status']) ?></span></td>
                <td>
                  <a href="<?= e(url('employer/applicants.php?job_id=' . (int) $app['job_id'])) ?>" class="btn btn-secondary btn-sm">Review</a>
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
