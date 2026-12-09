<?php
/**
 * Administrator: Guest Employer Job Submission Approvals (FR-05, FR-06, Success Criterion 8)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $subId = (int) ($_POST['submission_id'] ?? 0);
    $notes = trim((string) ($_POST['review_notes'] ?? ''));

    if ($subId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM guest_job_submissions WHERE id = ? LIMIT 1');
        $stmt->execute([$subId]);
        $sub = $stmt->fetch();

        if ($sub) {
            if ($action === 'approve' && $sub['review_status'] !== 'approved') {
                $pdo->beginTransaction();
                $insJob = $pdo->prepare(
                    "INSERT INTO jobs
                     (employer_id, guest_submission_id, category_id, title, company_display_name, description, location, employment_type, salary_range, qualification, deadline, source_type, approval_status, is_active, reviewed_by, reviewed_at)
                     VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'guest', 'approved', 1, ?, NOW())"
                );
                $insJob->execute([
                    $subId,
                    (int) $sub['category_id'],
                    $sub['title'],
                    $sub['company_name'],
                    $sub['description'],
                    $sub['location'],
                    $sub['employment_type'],
                    $sub['salary_range'],
                    $sub['qualification'],
                    $sub['deadline'],
                    (int) $user['id'],
                ]);
                $newJobId = (int) $pdo->lastInsertId();

                $pdo->prepare(
                    "UPDATE guest_job_submissions
                     SET review_status = 'approved', review_notes = ?, reviewed_by = ?, reviewed_at = NOW(), published_job_id = ?
                     WHERE id = ?"
                )->execute([$notes !== '' ? $notes : null, (int) $user['id'], $newJobId, $subId]);

                $pdo->commit();
                log_admin_action((int) $user['id'], 'approve_guest_job', 'guest_job_submission', $subId, 'Published job #' . $newJobId . ': ' . $sub['title']);
                set_flash('success', 'Guest vacancy approved and published to Local Jobs!');
            } elseif ($action === 'reject') {
                $pdo->prepare(
                    "UPDATE guest_job_submissions
                     SET review_status = 'rejected', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
                     WHERE id = ?"
                )->execute([$notes !== '' ? $notes : 'Verification insufficient or suspicious content.', (int) $user['id'], $subId]);

                log_admin_action((int) $user['id'], 'reject_guest_job', 'guest_job_submission', $subId, 'Rejected guest job: ' . $sub['title']);
                set_flash('warning', 'Guest job submission rejected.');
            }
        }
    }
    redirect('admin/guest-job-approvals.php');
}

$submissions = $pdo->query(
    "SELECT g.*, c.name AS category_name
     FROM guest_job_submissions g
     JOIN categories c ON c.id = g.category_id
     ORDER BY FIELD(g.review_status, 'pending', 'approved', 'rejected'), g.created_at DESC"
)->fetchAll();

$pageTitle = 'Guest Job Approvals';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Guest Employer Job Approvals</h1>
    </div>

    <?php if (empty($submissions)): ?>
      <div class="empty-state">No guest employer submissions yet.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Vacancy Details</th>
              <th>Guest Contact &amp; Verification</th>
              <th>Status</th>
              <th>Review Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($submissions as $sub): ?>
              <tr>
                <td>
                  <strong><?= e($sub['title']) ?></strong>
                  <div class="help-text"><?= e($sub['company_name']) ?> · <?= e($sub['category_name']) ?> · <?= e($sub['location']) ?></div>
                  <div class="help-text">Deadline: <?= format_date($sub['deadline']) ?></div>
                  <p style="margin:0.35rem 0 0; font-size:0.85rem; max-width:320px;">
                    <?= e(mb_strimwidth($sub['description'], 0, 140, '...')) ?>
                  </p>
                </td>
                <td>
                  <div><strong><?= e($sub['contact_person']) ?></strong></div>
                  <div class="help-text"><?= e($sub['contact_email']) ?></div>
                  <div class="help-text"><?= e($sub['contact_phone']) ?></div>
                  <?php if (!empty($sub['verification_note'])): ?>
                    <div class="help-text mt-1"><em>Verification: <?= e($sub['verification_note']) ?></em></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?= status_badge_class($sub['review_status']) ?>"><?= e(ucfirst($sub['review_status'])) ?></span>
                  <?php if (!empty($sub['published_job_id'])): ?>
                    <div class="mt-1"><a href="<?= e(url('job-details.php?id=' . (int) $sub['published_job_id'])) ?>" class="help-text">View Live Job &nearr;</a></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($sub['review_status'] === 'pending'): ?>
                    <div class="flex-gap" style="flex-direction:column; align-items:stretch; min-width:185px;">
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="submission_id" value="<?= (int) $sub['id'] ?>">
                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Approve &amp; Publish</button>
                      </form>
                      <form method="post" class="flex-gap">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="submission_id" value="<?= (int) $sub['id'] ?>">
                        <input type="text" name="review_notes" class="form-control" style="padding:0.3rem; font-size:0.82rem;" placeholder="Rejection reason">
                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                      </form>
                    </div>
                  <?php else: ?>
                    <span class="help-text">Reviewed <?= $sub['reviewed_at'] ? time_ago($sub['reviewed_at']) : '' ?></span>
                    <?php if (!empty($sub['review_notes'])): ?>
                      <div class="help-text"><?= e($sub['review_notes']) ?></div>
                    <?php endif; ?>
                  <?php endif; ?>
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
