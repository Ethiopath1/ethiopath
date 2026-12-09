<?php
/**
 * Shared In-App Notifications Handler & Renderer (FR-07)
 * Expects $user (authenticated user array) and $selfUrl (e.g. 'seeker/notifications.php').
 */

declare(strict_types=1);

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'mark_read') {
        $notifId = (int) ($_POST['notification_id'] ?? 0);
        if ($notifId > 0) {
            $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
            $stmt->execute([$notifId, (int) $user['id']]);
        }
    } elseif ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->execute([(int) $user['id']]);
        set_flash('success', 'All notifications marked as read.');
    }
    redirect($selfUrl);
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
$stmt->execute([(int) $user['id']]);
$notifications = $stmt->fetchAll();
?>

<div class="page-head">
  <h1>Notifications</h1>
  <?php if (!empty($notifications)): ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="mark_all_read">
      <button type="submit" class="btn btn-outline btn-sm">Mark All as Read</button>
    </form>
  <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
  <div class="empty-state">You have no notifications yet.</div>
<?php else: ?>
  <div class="table-wrap">
    <?php foreach ($notifications as $n): ?>
      <div class="notif-item <?= !(int) $n['is_read'] ? 'unread' : '' ?>">
        <div>
          <div class="flex-gap">
            <strong><?= e($n['title']) ?></strong>
            <?php if (!(int) $n['is_read']): ?>
              <span class="badge badge-success">New</span>
            <?php endif; ?>
            <span class="help-text"><?= time_ago($n['created_at']) ?></span>
          </div>
          <p style="margin: 0.35rem 0 0;"><?= e($n['message']) ?></p>
          <?php if (!empty($n['link'])): ?>
            <a href="<?= e(url($n['link'])) ?>" class="help-text" style="display:inline-block; margin-top:0.35rem;">Open related page &rarr;</a>
          <?php endif; ?>
        </div>

        <?php if (!(int) $n['is_read']): ?>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_read">
            <input type="hidden" name="notification_id" value="<?= (int) $n['id'] ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Mark Read</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
