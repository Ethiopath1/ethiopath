<?php
/**
 * Administrator Dashboard Overview (FR-06)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();
sync_expired_jobs($pdo);

$metrics = [
    'users'          => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active_jobs'    => (int) $pdo->query("SELECT COUNT(*) FROM jobs WHERE approval_status = 'approved' AND is_active = 1 AND deadline >= CURDATE()")->fetchColumn(),
    'ext_opps'       => (int) $pdo->query("SELECT COUNT(*) FROM external_opportunities WHERE publication_status = 'published'")->fetchColumn(),
    'applications'   => (int) $pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn(),
    'pending_jobs'   => (int) $pdo->query("SELECT COUNT(*) FROM jobs WHERE approval_status = 'pending'")->fetchColumn(),
    'pending_guest'  => (int) $pdo->query("SELECT COUNT(*) FROM guest_job_submissions WHERE review_status = 'pending'")->fetchColumn(),
    'pending_opps'   => (int) $pdo->query("SELECT COUNT(*) FROM opportunity_submissions WHERE review_status = 'pending'")->fetchColumn(),
];

$recentLogs = $pdo->query(
    "SELECT al.*, u.full_name AS admin_name
     FROM admin_logs al
     JOIN users u ON u.id = al.admin_id
     ORDER BY al.created_at DESC
     LIMIT 10"
)->fetchAll();

$pageTitle = 'Admin Overview';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Administrator Overview</h1>
      <a href="<?= e(url('admin/reports.php')) ?>" class="btn btn-outline btn-sm">View Full Reports &amp; Backup</a>
    </div>

    <div class="stats-grid">
      <div class="stat-box"><div class="stat-label">Total Users</div><div class="stat-value"><?= $metrics['users'] ?></div></div>
      <div class="stat-box"><div class="stat-label">Active Local Jobs</div><div class="stat-value"><?= $metrics['active_jobs'] ?></div></div>
      <div class="stat-box"><div class="stat-label">Published Opportunities</div><div class="stat-value"><?= $metrics['ext_opps'] ?></div></div>
      <div class="stat-box"><div class="stat-label">Total Applications</div><div class="stat-value"><?= $metrics['applications'] ?></div></div>
    </div>

    <div class="section-header">
      <h2>Pending Approval Queues</h2>
    </div>

    <div class="card-grid">
      <div class="card">
        <div class="flex-gap" style="justify-content: space-between;">
          <strong>Local Job Vacancies</strong>
          <span class="badge <?= $metrics['pending_jobs'] > 0 ? 'badge-warning' : 'badge-success' ?>"><?= $metrics['pending_jobs'] ?> Pending</span>
        </div>
        <p class="muted" style="margin:0;">Review vacancies posted by registered employers.</p>
        <a href="<?= e(url('admin/job-approvals.php')) ?>" class="btn btn-primary btn-sm">Review Jobs</a>
      </div>

      <div class="card">
        <div class="flex-gap" style="justify-content: space-between;">
          <strong>Guest Employer Submissions</strong>
          <span class="badge <?= $metrics['pending_guest'] > 0 ? 'badge-warning' : 'badge-success' ?>"><?= $metrics['pending_guest'] ?> Pending</span>
        </div>
        <p class="muted" style="margin:0;">Verify contact details and approve non-registered employer vacancies.</p>
        <a href="<?= e(url('admin/guest-job-approvals.php')) ?>" class="btn btn-primary btn-sm">Review Guest Jobs</a>
      </div>

      <div class="card">
        <div class="flex-gap" style="justify-content: space-between;">
          <strong>External Opportunity Links</strong>
          <span class="badge <?= $metrics['pending_opps'] > 0 ? 'badge-warning' : 'badge-success' ?>"><?= $metrics['pending_opps'] ?> Pending</span>
        </div>
        <p class="muted" style="margin:0;">Review submitted URLs or publish new external opportunities directly.</p>
        <a href="<?= e(url('admin/opportunity-approvals.php')) ?>" class="btn btn-primary btn-sm">Manage Opportunities</a>
      </div>
    </div>

    <div class="section-header mt-3">
      <h2>Recent Administrative Activity</h2>
    </div>

    <?php if (empty($recentLogs)): ?>
      <div class="empty-state">No administrative actions recorded yet.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Admin</th>
              <th>Action</th>
              <th>Target</th>
              <th>Details</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentLogs as $log): ?>
              <tr>
                <td><?= e($log['admin_name']) ?></td>
                <td><span class="badge badge-neutral"><?= e($log['action']) ?></span></td>
                <td><?= e($log['target_type']) ?> #<?= (int) $log['target_id'] ?></td>
                <td><?= e($log['details']) ?></td>
                <td><?= time_ago($log['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
