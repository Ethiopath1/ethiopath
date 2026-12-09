<?php
/**
 * Browse Local Jobs (FR-03 Search & Filter)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$q        = trim((string) ($_GET['q'] ?? ''));
$location = trim((string) ($_GET['location'] ?? ''));
$catId    = (int) ($_GET['category'] ?? 0);
$empType  = trim((string) ($_GET['type'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 9;

$jobs = [];
$total = 0;
$categories = [];

try {
    $pdo = get_db();
    sync_expired_jobs($pdo);
    $categories = get_categories($pdo, 'job');

    $where = ["j.approval_status = 'approved'", "j.is_active = 1", "j.deadline >= CURDATE()"];
    $params = [];

    if ($q !== '') {
        $where[] = "(j.title LIKE ? OR j.description LIKE ? OR j.company_display_name LIKE ? OR j.qualification LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    if ($location !== '') {
        $where[] = "j.location = ?";
        $params[] = $location;
    }
    if ($catId > 0) {
        $where[] = "j.category_id = ?";
        $params[] = $catId;
    }
    if ($empType !== '' && in_array($empType, employment_types(), true)) {
        $where[] = "j.employment_type = ?";
        $params[] = $empType;
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM jobs j WHERE $whereSql");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $offset = ($page - 1) * $perPage;
    $sql = "SELECT j.*, c.name AS category_name
            FROM jobs j
            JOIN categories c ON c.id = j.category_id
            WHERE $whereSql
            ORDER BY j.created_at DESC
            LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();
} catch (Throwable $e) {
    set_flash('warning', 'Database not ready. Run setup.php first.');
}

$pageTitle = 'Browse Jobs';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container section">
  <div class="section-header">
    <div>
      <h1>Browse Local Job Vacancies</h1>
      <p>Showing <?= $total ?> active approved job<?= $total === 1 ? '' : 's' ?> across Ethiopia.</p>
    </div>
    <a href="<?= e(url('submit-job.php')) ?>" class="btn btn-outline btn-sm">Submit a Guest Vacancy</a>
  </div>

  <form method="get" class="filter-bar">
    <div class="filter-grid">
      <div class="form-group" style="margin-bottom:0;">
        <label for="q">Keyword</label>
        <input id="q" name="q" type="text" class="form-control" value="<?= e($q) ?>" placeholder="Title, company, skill...">
      </div>

      <div class="form-group" style="margin-bottom:0;">
        <label for="location">Location</label>
        <select id="location" name="location" class="form-control">
          <option value="">All Locations</option>
          <?php foreach (ethiopian_locations() as $loc): ?>
            <option value="<?= e($loc) ?>" <?= $location === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
          <?php endforeach; ?>
        </select>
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
        <label for="type">Employment Type</label>
        <select id="type" name="type" class="form-control">
          <option value="">All Types</option>
          <?php foreach (employment_types() as $type): ?>
            <option value="<?= e($type) ?>" <?= $empType === $type ? 'selected' : '' ?>><?= e($type) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= e(url('jobs.php')) ?>" class="btn btn-secondary">Reset</a>
      </div>
    </div>
  </form>

  <?php if (empty($jobs)): ?>
    <div class="empty-state">
      No matching local job vacancies found. Try clearing your filters or explore <a href="<?= e(url('opportunities.php')) ?>">External Opportunities</a>.
    </div>
  <?php else: ?>
    <div class="card-grid">
      <?php foreach ($jobs as $job): ?>
        <article class="card card-hover">
          <div class="flex-gap" style="justify-content: space-between;">
            <span class="badge badge-neutral"><?= e($job['employment_type']) ?></span>
            <span class="badge badge-muted"><?= e($job['category_name']) ?></span>
          </div>
          <h2 class="card-title">
            <a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a>
          </h2>
          <div class="card-meta">
            <span><strong><?= e($job['company_display_name']) ?></strong></span>
            <span>📍 <?= e($job['location']) ?></span>
            <?php if (!empty($job['salary_range'])): ?>
              <span>💰 <?= e($job['salary_range']) ?></span>
            <?php endif; ?>
          </div>
          <p class="muted" style="margin:0; font-size:0.9rem;">
            <?= e(mb_strimwidth(strip_tags($job['description']), 0, 125, '...')) ?>
          </p>
          <div class="card-footer">
            <span class="help-text">Deadline: <?= format_date($job['deadline']) ?></span>
            <a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>" class="btn btn-primary btn-sm">View Details</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?= render_pagination($total, $perPage, $page, ['q' => $q, 'location' => $location, 'category' => $catId ?: '', 'type' => $empType]) ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
