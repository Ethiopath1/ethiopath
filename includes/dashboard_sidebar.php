<?php
/**
 * Role-aware Dashboard Sidebar Component
 */

declare(strict_types=1);

$dashUser = current_user();
$activeScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$unread = $dashUser ? get_unread_notification_count((int) $dashUser['id']) : 0;

$menuItems = [];
$panelLabel = 'Dashboard';

if ($dashUser) {
    if ($dashUser['role'] === 'job_seeker') {
        $panelLabel = 'Job Seeker Portal';
        $menuItems = [
            ['href' => url('seeker/applications.php'), 'label' => 'My Applications', 'file' => 'applications.php'],
            ['href' => url('seeker/saved-jobs.php'), 'label' => 'Saved Jobs', 'file' => 'saved-jobs.php'],
            ['href' => url('seeker/profile.php'), 'label' => 'My Profile & CV', 'file' => 'profile.php'],
            ['href' => url('seeker/notifications.php'), 'label' => 'Notifications' . ($unread > 0 ? " ($unread)" : ''), 'file' => 'notifications.php'],
        ];
    } elseif ($dashUser['role'] === 'employer') {
        $panelLabel = 'Employer Portal';
        $menuItems = [
            ['href' => url('employer/index.php'), 'label' => 'Overview', 'file' => 'index.php'],
            ['href' => url('employer/post-job.php'), 'label' => 'Post a Job', 'file' => 'post-job.php'],
            ['href' => url('employer/jobs.php'), 'label' => 'My Job Posts', 'file' => 'jobs.php'],
            ['href' => url('employer/applicants.php'), 'label' => 'Applicants', 'file' => 'applicants.php'],
            ['href' => url('employer/profile.php'), 'label' => 'Company Profile', 'file' => 'profile.php'],
            ['href' => url('employer/notifications.php'), 'label' => 'Notifications' . ($unread > 0 ? " ($unread)" : ''), 'file' => 'notifications.php'],
        ];
    } elseif ($dashUser['role'] === 'admin') {
        $panelLabel = 'Admin Control Center';
        $menuItems = [
            ['href' => url('admin/index.php'), 'label' => 'Overview', 'file' => 'index.php'],
            ['href' => url('admin/job-approvals.php'), 'label' => 'Job Approvals', 'file' => 'job-approvals.php'],
            ['href' => url('admin/guest-job-approvals.php'), 'label' => 'Guest Job Approvals', 'file' => 'guest-job-approvals.php'],
            ['href' => url('admin/opportunity-approvals.php'), 'label' => 'External Opportunities', 'file' => 'opportunity-approvals.php'],
            ['href' => url('admin/users.php'), 'label' => 'Users & Roles', 'file' => 'users.php'],
            ['href' => url('admin/employers.php'), 'label' => 'Employers', 'file' => 'employers.php'],
            ['href' => url('admin/reports.php'), 'label' => 'Reports & Backups', 'file' => 'reports.php'],
            ['href' => url('admin/notifications.php'), 'label' => 'Notifications' . ($unread > 0 ? " ($unread)" : ''), 'file' => 'notifications.php'],
        ];
    }
    $menuItems[] = ['href' => url('change-password.php'), 'label' => 'Change Password', 'file' => 'change-password.php'];
}
?>
<aside class="dash-sidebar">
  <div class="dash-user-card">
    <div class="dash-avatar"><?= e(strtoupper(substr($dashUser['full_name'] ?? 'U', 0, 1))) ?></div>
    <div>
      <strong><?= e($dashUser['full_name'] ?? '') ?></strong>
      <span class="dash-role-pill"><?= e(ucwords(str_replace('_', ' ', $dashUser['role'] ?? ''))) ?></span>
    </div>
  </div>
  <div class="dash-nav-title"><?= e($panelLabel) ?></div>
  <nav class="dash-nav" aria-label="Dashboard navigation">
    <?php foreach ($menuItems as $item): ?>
      <a href="<?= e($item['href']) ?>" class="dash-nav-link <?= $activeScript === $item['file'] ? 'active' : '' ?>">
        <?= e($item['label']) ?>
      </a>
    <?php endforeach; ?>
  </nav>
</aside>
