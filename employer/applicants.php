<?php
/**
 * Employer: Review Applicants & Update Statuses (FR-04, FR-07)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employer');
$pdo = get_db();

$empStmt = $pdo->prepare('SELECT id, company_name FROM employer_profiles WHERE user_id = ? LIMIT 1');
$empStmt->execute([(int) $user['id']]);
$employer = $empStmt->fetch();
$employerId = (int) ($employer['id'] ?? 0);

$filterJobId = (int) ($_GET['job_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    require_valid_csrf();
    $appId = (int) ($_POST['application_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');
    $notes = trim((string) ($_POST['employer_notes'] ?? ''));

    if ($appId > 0 && in_array($newStatus, application_statuses(), true)) {
        // Verify ownership
        $check = $pdo->prepare(
            "SELECT a.id, a.job_seeker_id, j.title, j.id AS job_id
             FROM applications a
             JOIN jobs j ON j.id = a.job_id
             WHERE a.id = ? AND j.employer_id = ?
             LIMIT 1"
        );
        $check->execute([$appId, $employerId]);
        $appRow = $check->fetch();

        if ($appRow) {
            $upd = $pdo->prepare('UPDATE applications SET status = ?, employer_notes = ? WHERE id = ?');
            $upd->execute([$newStatus, $notes !== '' ? $notes : null, $appId]);

            create_notification(
                (int) $appRow['job_seeker_id'],
                'Application Status Updated',
                'Your application for "' . $appRow['title'] . '" at ' . $employer['company_name'] . ' is now: ' . $newStatus . '.',
                'application',
                'seeker/applications.php'
            );

            set_flash('success', 'Application status updated to "' . $newStatus . '" and job seeker notified.');
        }
    }

    redirect('employer/applicants.php' . ($filterJobId > 0 ? '?job_id=' . $filterJobId : ''));
}

// Fetch employer's jobs for filter dropdown
$myJobsStmt = $pdo->prepare('SELECT id, title FROM jobs WHERE employer_id = ? ORDER BY created_at DESC');
$myJobsStmt->execute([$employerId]);
$myJobs = $myJobsStmt->fetchAll();

$where = 'j.employer_id = ?';
$params = [$employerId];
if ($filterJobId > 0) {
    $where .= ' AND j.id = ?';
    $params[] = $filterJobId;
}

$stmt = $pdo->prepare(
    "SELECT a.*, j.title AS job_title, u.full_name AS applicant_name, u.email AS applicant_email,
            jsp.phone, jsp.location, jsp.headline, jsp.experience_years, jsp.skills
     FROM applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = a.job_seeker_id
     LEFT JOIN job_seeker_profiles jsp ON jsp.user_id = u.id
     WHERE $where
     ORDER BY a.applied_at DESC"
);
$stmt->execute($params);
$applicants = $stmt->fetchAll();

$pageTitle = 'Applicants';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Review Applicants</h1>
      <form method="get" class="inline-form">
        <select name="job_id" class="form-control" onchange="this.form.submit()">
          <option value="0">All My Job Posts</option>
          <?php foreach ($myJobs as $mj): ?>
            <option value="<?= (int) $mj['id'] ?>" <?= $filterJobId === (int) $mj['id'] ? 'selected' : '' ?>>
              <?= e($mj['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if (empty($applicants)): ?>
      <div class="empty-state">No applications found for the selected criteria.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Applicant &amp; Profile</th>
              <th>Job &amp; Cover Note</th>
              <th>CV</th>
              <th>Status &amp; Review</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($applicants as $app): ?>
              <tr>
                <td>
                  <strong><?= e($app['applicant_name']) ?></strong>
                  <div class="help-text"><?= e($app['applicant_email']) ?><?= !empty($app['phone']) ? ' · ' . e($app['phone']) : '' ?></div>
                  <?php if (!empty($app['headline'])): ?>
                    <div class="help-text"><?= e($app['headline']) ?> (<?= (int) ($app['experience_years'] ?? 0) ?> yrs exp)</div>
                  <?php endif; ?>
                  <?php if (!empty($app['skills'])): ?>
                    <div class="help-text">Skills: <?= e($app['skills']) ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($app['job_title']) ?></strong>
                  <div class="help-text">Applied <?= time_ago($app['applied_at']) ?></div>
                  <?php if (!empty($app['cover_letter'])): ?>
                    <p style="margin:0.35rem 0 0; font-size:0.86rem; max-width:300px;"><?= e($app['cover_letter']) ?></p>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($app['cv_snapshot_path'])): ?>
                    <a href="<?= e(url('download-cv.php?app_id=' . (int) $app['id'])) ?>" class="btn btn-outline btn-sm" target="_blank">Download PDF</a>
                  <?php else: ?>
                    <span class="help-text">No CV</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="mb-2">
                    <span class="badge <?= status_badge_class($app['status']) ?>"><?= e($app['status']) ?></span>
                  </div>
                  <form method="post" style="min-width:210px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="application_id" value="<?= (int) $app['id'] ?>">
                    <select name="status" class="form-control mb-2" style="padding:0.4rem;">
                      <?php foreach (application_statuses() as $st): ?>
                        <option value="<?= e($st) ?>" <?= $app['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="text" name="employer_notes" class="form-control mb-2" style="padding:0.4rem;" value="<?= e($app['employer_notes'] ?? '') ?>" placeholder="Optional note to applicant">
                    <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Update Status</button>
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
