<?php
/**
 * Explore External Opportunities (FR-05)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$q       = trim((string) ($_GET['q'] ?? ''));
$catId   = (int) ($_GET['category'] ?? 0);
$oppType = trim((string) ($_GET['type'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;

$opportunities = [];
$total = 0;
$categories = [];

try {
    $pdo = get_db();
    $categories = get_categories($pdo, 'opportunity');

    $where = ["eo.publication_status = 'published'", "(eo.deadline IS NULL OR eo.deadline >= CURDATE())"];
    $params = [];

    if ($q !== '') {
        $where[] = "(eo.title LIKE ? OR eo.organization_source LIKE ? OR eo.description LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if ($catId > 0) {
        $where[] = "eo.category_id = ?";
        $params[] = $catId;
    }
    if ($oppType !== '' && in_array($oppType, opportunity_types(), true)) {
        $where[] = "eo.opportunity_type = ?";
        $params[] = $oppType;
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM external_opportunities eo WHERE $whereSql");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $sql = "SELECT eo.*, c.name AS category_name
            FROM external_opportunities eo
            JOIN categories c ON c.id = eo.category_id
            WHERE $whereSql
            ORDER BY eo.date_submitted DESC
            LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $opportunities = $stmt->fetchAll();
} catch (Throwable $e) {
    set_flash('warning', 'Database not ready. Run setup.php first.');
}

$pageTitle = 'Explore Opportunities';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <div>
      <h1>Explore External Opportunities</h1>
      <p>Curated freelance gigs, scholarships, fellowships, trainings, and partner job links (<?= $total ?> published).</p>
    </div>
    <a href="<?= e(url('submit-opportunity.php')) ?>" class="btn btn-accent btn-sm">Submit Opportunity Link</a>
  </div>

  <form method="get" class="filter-bar">
    <div class="filter-grid">
      <div class="form-group" style="margin-bottom:0;">
        <label for="q">Keyword</label>
        <input id="q" name="q" type="text" class="form-control" value="<?= e($q) ?>" placeholder="Title, source, keyword...">
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label for="category">Category</label>
        <select id="category" name="category" class="form-control">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $catId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label for="type">Opportunity Type</label>
        <select id="type" name="type" class="form-control">
          <option value="">All Opportunity Types</option>
          <?php foreach (opportunity_types() as $type): ?>
            <option value="<?= e($type) ?>" <?= $oppType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= e(url('opportunities.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </div>
  </form>

  <?php if (empty($opportunities)): ?>
    <div class="empty-state">
      No external opportunities matched your search. Have a good opportunity link? <a href="<?= e(url('submit-opportunity.php')) ?>">Submit it for review</a>!
    </div>
  <?php else: ?>
    <div class="card-grid">
      <?php foreach ($opportunities as $opp): ?>
        <article class="card card-hover">
          <div class="flex-gap" style="justify-content: space-between;">
            <span class="badge badge-external">External · <?= e($opp['opportunity_type']) ?></span>
            <span class="badge badge-muted"><?= e($opp['category_name']) ?></span>
          </div>
          <h2 class="card-title">
            <a href="<?= e(url('opportunity-details.php?id=' . (int) $opp['id'])) ?>"><?= e($opp['title']) ?></a>
          </h2>
          <div class="card-meta">
            <span><strong><?= e($opp['organization_source']) ?></strong></span>
            <span>📍 <?= e($opp['location'] ?: 'Remote / Ethiopia') ?></span>
          </div>
          <p class="muted" style="margin:0; font-size:0.9rem;">
            <?= e(mb_strimwidth(strip_tags($opp['description']), 0, 125, '...')) ?>
          </p>
          <div class="card-footer">
            <span class="help-text">Deadline: <?= format_date($opp['deadline']) ?></span>
            <div class="flex-gap">
              <a href="<?= e(url('opportunity-details.php?id=' . (int) $opp['id'])) ?>" class="btn btn-secondary btn-sm">Details</a>
              <a href="<?= e($opp['original_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-accent btn-sm">Apply on original website &nearr;</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?= render_pagination($total, $perPage, $page, ['q' => $q, 'category' => $catId ?: '', 'type' => $oppType]) ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
