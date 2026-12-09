<?php
/**
 * Administrator: Local Job Vacancy Approvals & Content Moderation (FR-02, FR-06)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();
sync_expired_jobs($pdo);

$filter = (string) ($_GET['status'] ?? 'all');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $jobId = (int) ($_POST['job_id'] ?? 0);
    $reason = trim((string) ($_POST['rejection_reason'] ?? ''));

    if ($jobId > 0) {
        $jStmt = $pdo->prepare(
            "SELECT j.*, ep.user_id AS employer_user_id
             FROM jobs j
             LEFT JOIN employer_profiles ep ON ep.id = j.employer_id
             WHERE j.id = ? LIMIT 1"
        );
        $jStmt->execute([$jobId]);
        $job = $jStmt->fetch();

        if ($job) {
            if ($action === 'approve') {
                $pdo->prepare(
                    "UPDATE jobs SET approval_status = 'approved', is_active = 1, rejection_reason = NULL, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?"
                )->execute([(int) $user['id'], $jobId]);

                if (!empty($job['employer_user_id'])) {
                    create_notification(
                        (int) $job['employer_user_id'],
                        'Job Vacancy Approved',
                        'Your job vacancy "' . $job['title'] . '" has been approved and is now live.',
                        'approval',
                        'job-details.php?id=' . $jobId
                    );
                }
                log_admin_action((int) $user['id'], 'approve_job', 'job', $jobId, 'Approved: ' . $job['title']);
                set_flash('success', 'Job vacancy approved and published.');
            } elseif ($action === 'reject') {
                $pdo->prepare(
                    "UPDATE jobs SET approval_status = 'rejected', is_active = 0, rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?"
                )->execute([$reason !== '' ? $reason : 'Did not meet platform guidelines.', (int) $user['id'], $jobId]);

                if (!empty($job['employer_user_id'])) {
                    create_notification(
                        (int) $job['employer_user_id'],
                        'Job Vacancy Rejected',
                        'Your job vacancy "' . $job['title'] . '" was not approved. ' . ($reason ?: ''),
                        'approval',
                        'employer/jobs.php'
                    );
                }
                log_admin_action((int) $user['id'], 'reject_job', 'job', $jobId, 'Rejected: ' . $job['title']);
                set_flash('warning', 'Job vacancy rejected.');
            } elseif ($action === 'delete') {
                $pdo->prepare('DELETE FROM jobs WHERE id = ?')->execute([$jobId]);
                log_admin_action((int) $user['id'], 'delete_job', 'job', $jobId, 'Removed suspicious/expired job: ' . $job['title']);
                set_flash('info', 'Job vacancy removed.');
            }
        }
    }
    redirect('admin/job-approvals.php?status=' . urlencode($filter));
}

$where = '1=1';
$params = [];
if (in_array($filter, ['pending', 'approved', 'rejected'], true)) {
    $where = 'j.approval_status = ?';
    $params[] = $filter;
}

$stmt = $pdo->prepare(
    "SELECT j.*, c.name AS category_name
     FROM jobs j
     JOIN categories c ON c.id = j.category_id
     WHERE $where
     ORDER BY FIELD(j.approval_status, 'pending', 'approved', 'rejected'), j.created_at DESC"
);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Job Approvals';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Job Vacancy Approvals</h1>
      <div class="flex-gap">
        <a href="?status=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">All</a>
        <a href="?status=pending" class="btn btn-sm <?= $filter === 'pending' ? 'btn-primary' : 'btn-secondary' ?>">Pending</a>
        <a href="?status=approved" class="btn btn-sm <?= $filter === 'approved' ? 'btn-primary' : 'btn-secondary' ?>">Approved</a>
        <a href="?status=rejected" class="btn btn-sm <?= $filter === 'rejected' ? 'btn-primary' : 'btn-secondary' ?>">Rejected</a>
      </div>
    </div>

    <?php if (empty($jobs)): ?>
      <div class="empty-state">No job vacancies in this view.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Job &amp; Company</th>
              <th>Location &amp; Deadline</th>
              <th>Status</th>
              <th>Moderation Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($jobs as $job): ?>
              <tr>
                <td>
                  <strong><a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a></strong>
                  <div class="help-text">
                    <?= e($job['company_display_name']) ?> · <?= e($job['category_name']) ?> ·
                    <span class="badge badge-muted"><?= e($job['source_type']) ?></span>
                  </div>
                  <p style="margin:0.35rem 0 0; font-size:0.85rem; max-width:340px;">
                    <?= e(mb_strimwidth(strip_tags($job['description']), 0, 140, '...')) ?>
                  </p>
                </td>
                <td>
                  <?= e($job['location']) ?>
                  <div class="help-text">Due <?= format_date($job['deadline']) ?></div>
                </td>
                <td>
                  <span class="badge <?= status_badge_class($job['approval_status']) ?>"><?= e(ucfirst($job['approval_status'])) ?></span>
                  <?php if (!(int) $job['is_active']): ?>
                    <span class="badge badge-muted">Inactive</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="flex-gap" style="flex-direction:column; align-items:stretch; min-width:190px;">
                    <?php if ($job['approval_status'] !== 'approved'): ?>
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Approve &amp; Publish</button>
                      </form>
                    <?php endif; ?>

                    <?php if ($job['approval_status'] !== 'rejected'): ?>
                      <form method="post" class="flex-gap">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                        <input type="text" name="rejection_reason" class="form-control" style="padding:0.32rem; font-size:0.82rem;" placeholder="Rejection reason">
                        <button type="submit" class="btn btn-secondary btn-sm">Reject</button>
                      </form>
                    <?php endif; ?>

                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" style="width:100%;" data-confirm="Permanently remove this job vacancy?">Remove</button>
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
