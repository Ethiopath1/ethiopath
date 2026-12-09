<?php
/**
 * Ethiopath Home Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$stats = ['jobs' => 0, 'opportunities' => 0, 'employers' => 0, 'categories' => 0];
$latestJobs = [];
$latestOpps = [];
$categories = [];
$dbReady = true;

try {
    $pdo = get_db();
    sync_expired_jobs($pdo);

    $stats['jobs'] = (int) $pdo->query("SELECT COUNT(*) FROM jobs WHERE approval_status = 'approved' AND is_active = 1 AND deadline >= CURDATE()")->fetchColumn();
    $stats['opportunities'] = (int) $pdo->query("SELECT COUNT(*) FROM external_opportunities WHERE publication_status = 'published'")->fetchColumn();
    $stats['employers'] = (int) $pdo->query("SELECT COUNT(*) FROM employer_profiles")->fetchColumn();
    $stats['categories'] = (int) $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

    $latestJobs = $pdo->query(
        "SELECT j.*, c.name AS category_name
         FROM jobs j
         JOIN categories c ON c.id = j.category_id
         WHERE j.approval_status = 'approved' AND j.is_active = 1 AND j.deadline >= CURDATE()
         ORDER BY j.created_at DESC
         LIMIT 6"
    )->fetchAll();

    $latestOpps = $pdo->query(
        "SELECT eo.*, c.name AS category_name
         FROM external_opportunities eo
         JOIN categories c ON c.id = eo.category_id
         WHERE eo.publication_status = 'published'
           AND (eo.deadline IS NULL OR eo.deadline >= CURDATE())
         ORDER BY eo.date_submitted DESC
         LIMIT 6"
    )->fetchAll();

    $categories = get_categories($pdo);
} catch (Throwable $e) {
    $dbReady = false;
}

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="hero-eyebrow">Ethiopia's Unified Job &amp; Opportunity Hub</span>
      <h1>Discover Local Vacancies, Freelance Work &amp; External Opportunities</h1>
      <p>
        Browse verified Ethiopian jobs, apply directly with your PDF CV, or explore curated scholarships, fellowships, and remote opportunities — no complicated network required.
      </p>

      <form action="<?= e(url('jobs.php')) ?>" method="get" class="hero-search">
        <input type="text" name="q" placeholder="Job title, keyword, or company..." aria-label="Search keyword">
        <select name="location" aria-label="Location">
          <option value="">All Locations</option>
          <?php foreach (ethiopian_locations() as $loc): ?>
            <option value="<?= e($loc) ?>"><?= e($loc) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search Jobs</button>
      </form>
    </div>

    <div class="hero-stats">
      <div class="hero-stat-card">
        <strong><?= $stats['jobs'] ?></strong>
        <span>Active Local Jobs</span>
      </div>
      <div class="hero-stat-card">
        <strong><?= $stats['opportunities'] ?></strong>
        <span>External Opportunities</span>
      </div>
      <div class="hero-stat-card">
        <strong><?= $stats['employers'] ?></strong>
        <span>Registered Employers</span>
      </div>
      <div class="hero-stat-card">
        <strong><?= $stats['categories'] ?></strong>
        <span>Career Categories</span>
      </div>
    </div>
  </div>
</section>

<?php if (!$dbReady): ?>
  <div class="container mt-3">
    <div class="alert alert-warning">
      <span>
        <strong>Database not initialized yet.</strong>
        Run <a href="<?= e(url('setup.php')) ?>"><strong>setup.php</strong></a> to create the MySQL tables and seed demo jobs &amp; accounts.
      </span>
      <a href="<?= e(url('setup.php')) ?>" class="btn btn-primary btn-sm">Run Setup</a>
    </div>
  </div>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>Latest Local Job Vacancies</h2>
        <p>Approved roles published by registered Ethiopian employers and verified guest employers.</p>
      </div>
      <a href="<?= e(url('jobs.php')) ?>" class="btn btn-outline btn-sm">Browse All Jobs &rarr;</a>
    </div>

    <?php if (empty($latestJobs)): ?>
      <div class="empty-state">No active local jobs available right now. Check back soon or post a job!</div>
    <?php else: ?>
      <div class="card-grid">
        <?php foreach ($latestJobs as $job): ?>
          <article class="card card-hover">
            <div class="flex-gap" style="justify-content: space-between;">
              <span class="badge badge-neutral"><?= e($job['employment_type']) ?></span>
              <span class="badge badge-muted"><?= e($job['category_name']) ?></span>
            </div>
            <h3 class="card-title">
              <a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a>
            </h3>
            <div class="card-meta">
              <span><strong><?= e($job['company_display_name']) ?></strong></span>
              <span>📍 <?= e($job['location']) ?></span>
              <?php if (!empty($job['salary_range'])): ?>
                <span>💰 <?= e($job['salary_range']) ?></span>
              <?php endif; ?>
            </div>
            <div class="card-footer">
              <span class="help-text">Deadline: <?= format_date($job['deadline']) ?></span>
              <a href="<?= e(url('job-details.php?id=' . (int) $job['id'])) ?>" class="btn btn-primary btn-sm">View &amp; Apply</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <h2>External Opportunities &amp; Freelance</h2>
        <p>Curated remote gigs, fellowships, scholarships, and partner vacancies from external platforms.</p>
      </div>
      <a href="<?= e(url('opportunities.php')) ?>" class="btn btn-outline btn-sm">Explore Opportunities &rarr;</a>
    </div>

    <?php if (empty($latestOpps)): ?>
      <div class="empty-state">No external opportunities published yet.</div>
    <?php else: ?>
      <div class="card-grid">
        <?php foreach ($latestOpps as $opp): ?>
          <article class="card card-hover">
            <div class="flex-gap" style="justify-content: space-between;">
              <span class="badge badge-external">External · <?= e($opp['opportunity_type']) ?></span>
              <span class="badge badge-muted"><?= e($opp['category_name']) ?></span>
            </div>
            <h3 class="card-title">
              <a href="<?= e(url('opportunity-details.php?id=' . (int) $opp['id'])) ?>"><?= e($opp['title']) ?></a>
            </h3>
            <div class="card-meta">
              <span><strong><?= e($opp['organization_source']) ?></strong></span>
              <span>📍 <?= e($opp['location'] ?: 'Remote / Ethiopia') ?></span>
            </div>
            <div class="card-footer">
              <span class="help-text">Deadline: <?= format_date($opp['deadline']) ?></span>
              <div class="flex-gap">
                <a href="<?= e(url('opportunity-details.php?id=' . (int) $opp['id'])) ?>" class="btn btn-secondary btn-sm">Details</a>
                <a href="<?= e($opp['original_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-accent btn-sm">Apply &nearr;</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="cta-banner">
      <div>
        <h2 style="margin: 0 0 0.35rem; color: var(--primary-dark);">Want to Share an Opportunity Without Registering?</h2>
        <p class="muted" style="margin: 0;">
          Non-registered employers can submit a local vacancy for review, and any visitor can share an external opportunity link.
        </p>
      </div>
      <div class="flex-gap">
        <a href="<?= e(url('submit-job.php')) ?>" class="btn btn-primary">Submit a Job (Guest)</a>
        <a href="<?= e(url('submit-opportunity.php')) ?>" class="btn btn-outline">Submit an Opportunity Link</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
