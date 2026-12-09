<?php
/**
 * External Opportunity Details (FR-05)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$oppId = (int) ($_GET['id'] ?? 0);
if ($oppId <= 0) {
    set_flash('error', 'External opportunity not found.');
    redirect('opportunities.php');
}

$pdo = get_db();
$stmt = $pdo->prepare(
    "SELECT eo.*, c.name AS category_name
     FROM external_opportunities eo
     JOIN categories c ON c.id = eo.category_id
     WHERE eo.id = ?
     LIMIT 1"
);
$stmt->execute([$oppId]);
$opp = $stmt->fetch();

if (!$opp || ($opp['publication_status'] !== 'published' && !has_role('admin'))) {
    set_flash('warning', 'This external opportunity is not available.');
    redirect('opportunities.php');
}

$pageTitle = $opp['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="mt-2">
    <a href="<?= e(url('opportunities.php')) ?>" class="help-text">&larr; Back to Explore Opportunities</a>
  </div>

  <div class="detail-layout">
    <div class="card">
      <div class="flex-gap">
        <span class="badge badge-external">External</span>
        <span class="badge badge-neutral"><?= e($opp['opportunity_type']) ?></span>
        <span class="badge badge-muted"><?= e($opp['category_name']) ?></span>
      </div>

      <h1 style="margin: 0.25rem 0 0;"><?= e($opp['title']) ?></h1>
      <div class="card-meta">
        <span><strong>Source / Organization: <?= e($opp['organization_source']) ?></strong></span>
        <span>📍 <?= e($opp['location'] ?: 'Remote / Ethiopia') ?></span>
      </div>

      <hr style="border: 0; border-top: 1px solid var(--border); width: 100%;">

      <h3>Opportunity Details</h3>
      <div class="detail-description"><?= e($opp['description']) ?></div>

      <div class="alert alert-info mt-2">
        <span>
          This is an external opportunity hosted outside Ethiopath. Click below to visit the original website and complete your application there.
        </span>
      </div>

      <div class="mt-1">
        <a href="<?= e($opp['original_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-accent btn-lg">
          Apply on original website &nearr;
        </a>
      </div>
    </div>

    <div class="card">
      <h3>Summary</h3>
      <ul class="info-list">
        <li><span>Label</span><span class="badge badge-external">External</span></li>
        <li><span>Organization / Source</span><strong><?= e($opp['organization_source']) ?></strong></li>
        <li><span>Opportunity Type</span><strong><?= e($opp['opportunity_type']) ?></strong></li>
        <li><span>Category</span><strong><?= e($opp['category_name']) ?></strong></li>
        <li><span>Location</span><strong><?= e($opp['location'] ?: 'Remote / Ethiopia') ?></strong></li>
        <li><span>Deadline</span><strong><?= format_date($opp['deadline']) ?></strong></li>
        <li><span>Date Submitted</span><strong><?= format_date($opp['date_submitted']) ?></strong></li>
        <li><span>Status</span><span class="badge <?= status_badge_class($opp['publication_status']) ?>"><?= e(ucfirst($opp['publication_status'])) ?></span></li>
      </ul>

      <a href="<?= e($opp['original_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary mt-2" style="width: 100%;">
        Open Original Website &nearr;
      </a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
