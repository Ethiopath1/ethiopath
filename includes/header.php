<?php
/**
 * Shared Site Header & Responsive Navigation
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME . ' — ' . APP_TAGLINE;
$currentPath = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$user = current_user();
$unreadCount = $user ? get_unread_notification_count((int) $user['id']) : 0;
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="<?= isset($bodyClass) ? e($bodyClass) : '' ?>">
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark" aria-hidden="true">E</span>
      <span class="brand-text">
        <strong>Ethiopath</strong>
        <small>Ethiopian Job &amp; Opportunity Platform</small>
      </span>
    </a>

    <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <nav class="main-nav" id="mainNav" aria-label="Primary navigation">
      <a href="<?= e(url('index.php')) ?>" class="<?= $currentPath === 'index.php' && strpos($_SERVER['SCRIPT_NAME'], '/admin/') === false && strpos($_SERVER['SCRIPT_NAME'], '/employer/') === false && strpos($_SERVER['SCRIPT_NAME'], '/seeker/') === false ? 'active' : '' ?>">Home</a>
      <a href="<?= e(url('jobs.php')) ?>" class="<?= $currentPath === 'jobs.php' ? 'active' : '' ?>">Browse Jobs</a>
      <a href="<?= e(url('opportunities.php')) ?>" class="<?= $currentPath === 'opportunities.php' ? 'active' : '' ?>">Explore Opportunities</a>
      <div class="nav-dropdown">
        <button type="button" class="nav-drop-btn">Submit ▾</button>
        <div class="nav-drop-menu">
          <a href="<?= e(url('submit-job.php')) ?>">Submit a Job (Guest Employer)</a>
          <a href="<?= e(url('submit-opportunity.php')) ?>">Submit an Opportunity Link</a>
        </div>
      </div>

      <div class="nav-actions">
        <?php if ($user): ?>
          <?php
            $dashUrl = dashboard_url_for_role($user['role']);
            $notifUrl = match ($user['role']) {
                'admin'      => url('admin/notifications.php'),
                'employer'   => url('employer/notifications.php'),
                default      => url('seeker/notifications.php'),
            };
          ?>
          <a href="<?= e($notifUrl) ?>" class="btn btn-ghost btn-sm notif-pill" title="Notifications">
            🔔
            <?php if ($unreadCount > 0): ?>
              <span class="notif-badge"><?= $unreadCount ?></span>
            <?php endif; ?>
          </a>
          <a href="<?= e($dashUrl) ?>" class="btn btn-outline btn-sm">Dashboard</a>
          <a href="<?= e(url('logout.php')) ?>" class="btn btn-primary btn-sm">Log Out</a>
        <?php else: ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-outline btn-sm">Log In</a>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Register</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>

<?php if (!empty($flashes)): ?>
  <div class="container flash-stack" aria-live="polite">
    <?php foreach ($flashes as $flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?>">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<main class="site-main">
