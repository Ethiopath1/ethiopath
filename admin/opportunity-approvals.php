<?php
/**
 * Administrator: External Opportunity Approvals & Direct Publishing (FR-05, FR-06, Success Criterion 7)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();
$categories = get_categories($pdo, 'opportunity');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'approve_sub' || $action === 'reject_sub') {
        $subId = (int) ($_POST['submission_id'] ?? 0);
        $notes = trim((string) ($_POST['review_notes'] ?? ''));

        $stmt = $pdo->prepare('SELECT * FROM opportunity_submissions WHERE id = ? LIMIT 1');
        $stmt->execute([$subId]);
        $sub = $stmt->fetch();

        if ($sub && $sub['review_status'] === 'pending') {
            if ($action === 'approve_sub') {
                $pdo->beginTransaction();
                $ins = $pdo->prepare(
                    "INSERT INTO external_opportunities
                     (category_id, title, organization_source, description, opportunity_type, original_url, location, deadline, submission_method, submitted_by_user_id, publication_status, date_submitted, approved_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'user_link', ?, 'published', ?, ?)"
                );
                $ins->execute([
                    (int) $sub['category_id'],
                    $sub['title'],
                    $sub['organization_source'],
                    $sub['description'],
                    $sub['opportunity_type'],
                    $sub['original_url'],
                    $sub['location'],
                    $sub['deadline'],
                    $sub['submitted_by_user_id'],
                    $sub['created_at'],
                    (int) $user['id'],
                ]);
                $newOppId = (int) $pdo->lastInsertId();

                $pdo->prepare(
                    "UPDATE opportunity_submissions
                     SET review_status = 'approved', review_notes = ?, reviewed_by = ?, reviewed_at = NOW(), published_opportunity_id = ?
                     WHERE id = ?"
                )->execute([$notes !== '' ? $notes : null, (int) $user['id'], $newOppId, $subId]);

                if (!empty($sub['submitted_by_user_id'])) {
                    create_notification(
                        (int) $sub['submitted_by_user_id'],
                        'Submitted Opportunity Approved',
                        'Your submitted opportunity "' . $sub['title'] . '" is now published.',
                        'approval',
                        'opportunity-details.php?id=' . $newOppId
                    );
                }

                $pdo->commit();
                log_admin_action((int) $user['id'], 'approve_opportunity', 'opportunity_submission', $subId, 'Published #' . $newOppId . ': ' . $sub['title']);
                set_flash('success', 'External opportunity approved and published!');
            } else {
                $pdo->prepare(
                    "UPDATE opportunity_submissions
                     SET review_status = 'rejected', review_notes = ?, reviewed_by = ?, reviewed_at = NOW()
                     WHERE id = ?"
                )->execute([$notes !== '' ? $notes : 'Link invalid or off-topic.', (int) $user['id'], $subId]);

                if (!empty($sub['submitted_by_user_id'])) {
                    create_notification(
                        (int) $sub['submitted_by_user_id'],
                        'Submitted Opportunity Rejected',
                        'Your submitted link "' . $sub['title'] . '" was not approved.',
                        'approval',
                        'opportunities.php'
                    );
                }
                log_admin_action((int) $user['id'], 'reject_opportunity', 'opportunity_submission', $subId, 'Rejected: ' . $sub['title']);
                set_flash('warning', 'External opportunity submission rejected.');
            }
        }
    } elseif ($action === 'admin_add') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $org = trim((string) ($_POST['organization_source'] ?? ''));
        $catId = (int) ($_POST['category_id'] ?? 0);
        $oppType = (string) ($_POST['opportunity_type'] ?? 'External Job');
        $urlStr = trim((string) ($_POST['original_url'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? 'Remote / Ethiopia'));
        $deadline = trim((string) ($_POST['deadline'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));

        if ($title === '' || $org === '' || $catId <= 0 || !is_valid_external_url($urlStr) || $desc === '') {
            set_flash('error', 'Please fill all required fields with a valid http(s) URL.');
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO external_opportunities
                 (category_id, title, organization_source, description, opportunity_type, original_url, location, deadline, submission_method, submitted_by_user_id, publication_status, approved_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'admin', ?, 'published', ?)"
            );
            $ins->execute([
                $catId,
                $title,
                $org,
                $desc,
                $oppType,
                $urlStr,
                $location,
                $deadline !== '' ? $deadline : null,
                (int) $user['id'],
                (int) $user['id'],
            ]);
            $newId = (int) $pdo->lastInsertId();
            log_admin_action((int) $user['id'], 'create_external_opportunity', 'external_opportunity', $newId, 'Direct admin publish: ' . $title);
            set_flash('success', 'External opportunity published directly!');
        }
    } elseif ($action === 'remove_published') {
        $oppId = (int) ($_POST['opportunity_id'] ?? 0);
        if ($oppId > 0) {
            $pdo->prepare("UPDATE external_opportunities SET publication_status = 'removed' WHERE id = ?")->execute([$oppId]);
            log_admin_action((int) $user['id'], 'remove_opportunity', 'external_opportunity', $oppId, 'Removed published external opportunity.');
            set_flash('info', 'External opportunity removed from public listings.');
        }
    }

    redirect('admin/opportunity-approvals.php');
}

$submissions = $pdo->query(
    "SELECT os.*, c.name AS category_name
     FROM opportunity_submissions os
     JOIN categories c ON c.id = os.category_id
     ORDER BY FIELD(os.review_status, 'pending', 'approved', 'rejected'), os.created_at DESC"
)->fetchAll();

$published = $pdo->query(
    "SELECT eo.*, c.name AS category_name
     FROM external_opportunities eo
     JOIN categories c ON c.id = eo.category_id
     WHERE eo.publication_status = 'published'
     ORDER BY eo.created_at DESC
     LIMIT 25"
)->fetchAll();

$pageTitle = 'External Opportunities';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>External Opportunity Approvals &amp; Publishing</h1>
    </div>

    <div class="form-card mb-2">
      <h2 style="margin-top:0;">Add External Opportunity Directly (Admin)</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="admin_add">
        <div class="form-grid">
          <div class="form-group">
            <label for="title">Title *</label>
            <input id="title" name="title" type="text" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="organization_source">Organization / Source *</label>
            <input id="organization_source" name="organization_source" type="text" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="category_id">Category *</label>
            <select id="category_id" name="category_id" class="form-control" required>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="opportunity_type">Type *</label>
            <select id="opportunity_type" name="opportunity_type" class="form-control" required>
              <?php foreach (opportunity_types() as $type): ?>
                <option value="<?= e($type) ?>"><?= e($type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="original_url">Original URL *</label>
            <input id="original_url" name="original_url" type="url" class="form-control" placeholder="https://..." required>
          </div>
          <div class="form-group">
            <label for="deadline">Deadline (Optional)</label>
            <input id="deadline" name="deadline" type="date" class="form-control">
          </div>
          <div class="form-group full">
            <label for="location">Location</label>
            <input id="location" name="location" type="text" class="form-control" value="Remote / Ethiopia">
          </div>
          <div class="form-group full">
            <label for="description">Description *</label>
            <textarea id="description" name="description" class="form-control" required></textarea>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Publish External Opportunity</button>
      </form>
    </div>

    <h2 class="mt-3">User &amp; Visitor Link Submissions</h2>
    <?php if (empty($submissions)): ?>
      <div class="empty-state">No external opportunity submissions yet.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Opportunity &amp; URL</th>
              <th>Submitted By</th>
              <th>Status</th>
              <th>Review Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($submissions as $sub): ?>
              <tr>
                <td>
                  <strong><?= e($sub['title']) ?></strong>
                  <div class="help-text"><?= e($sub['organization_source']) ?> · <?= e($sub['opportunity_type']) ?> · <?= e($sub['category_name']) ?></div>
                  <a href="<?= e($sub['original_url']) ?>" target="_blank" rel="noopener noreferrer" class="help-text"><?= e($sub['original_url']) ?> &nearr;</a>
                </td>
                <td>
                  <?= e($sub['submitter_name']) ?>
                  <?php if (!empty($sub['submitter_email'])): ?>
                    <div class="help-text"><?= e($sub['submitter_email']) ?></div>
                  <?php endif; ?>
                </td>
                <td><span class="badge <?= status_badge_class($sub['review_status']) ?>"><?= e(ucfirst($sub['review_status'])) ?></span></td>
                <td>
                  <?php if ($sub['review_status'] === 'pending'): ?>
                    <div class="flex-gap" style="flex-direction:column; align-items:stretch; min-width:185px;">
                      <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="approve_sub">
                        <input type="hidden" name="submission_id" value="<?= (int) $sub['id'] ?>">
                        <button type="submit" class="btn btn-primary btn-sm" style="width:100%;">Approve &amp; Publish</button>
                      </form>
                      <form method="post" class="flex-gap">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reject_sub">
                        <input type="hidden" name="submission_id" value="<?= (int) $sub['id'] ?>">
                        <input type="text" name="review_notes" class="form-control" style="padding:0.3rem; font-size:0.82rem;" placeholder="Rejection reason">
                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                      </form>
                    </div>
                  <?php else: ?>
                    <span class="help-text">Reviewed <?= $sub['reviewed_at'] ? time_ago($sub['reviewed_at']) : '' ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <h2 class="mt-3">Currently Published External Opportunities</h2>
    <?php if (empty($published)): ?>
      <div class="empty-state">No published external opportunities.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Source &amp; Method</th>
              <th>Deadline</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($published as $p): ?>
              <tr>
                <td>
                  <a href="<?= e(url('opportunity-details.php?id=' . (int) $p['id'])) ?>"><strong><?= e($p['title']) ?></strong></a>
                  <div class="help-text"><?= e($p['opportunity_type']) ?> · <?= e($p['category_name']) ?></div>
                </td>
                <td>
                  <?= e($p['organization_source']) ?>
                  <div class="help-text">Method: <?= e($p['submission_method']) ?></div>
                </td>
                <td><?= format_date($p['deadline']) ?></td>
                <td>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove_published">
                    <input type="hidden" name="opportunity_id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove this external opportunity from public listings?">Remove</button>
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
