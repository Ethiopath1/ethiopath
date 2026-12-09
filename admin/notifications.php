<?php
/**
 * Administrator: Notifications (FR-07)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$selfUrl = 'admin/notifications.php';
$pageTitle = 'Admin Notifications';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>
  <div class="dash-content">
    <?php require_once __DIR__ . '/../includes/notifications_view.php'; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
