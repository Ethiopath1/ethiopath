<?php
/**
 * Administrator: Platform Statistics, Audit Logs & Data Backups (FR-06, NFR)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('admin');
$pdo = get_db();

// Handle CSV or SQL backup download
if (isset($_GET['export'])) {
    $exportType = (string) $_GET['export'];

    if ($exportType === 'applications_csv') {
        log_admin_action((int) $user['id'], 'export_csv', 'applications', null, 'Exported applications CSV.');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="ethiopath_applications_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Application ID', 'Job Title', 'Company', 'Applicant Name', 'Applicant Email', 'Status', 'Applied At']);
        $rows = $pdo->query(
            "SELECT a.id, j.title, j.company_display_name, u.full_name, u.email, a.status, a.applied_at
             FROM applications a
             JOIN jobs j ON j.id = a.job_id
             JOIN users u ON u.id = a.job_seeker_id
             ORDER BY a.applied_at DESC"
        )->fetchAll();
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }

    if ($exportType === 'sql_backup') {
        log_admin_action((int) $user['id'], 'export_sql_backup', 'database', null, 'Downloaded SQL backup.');
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="ethiopath_backup_' . date('Ymd_His') . '.sql"');
        $tables = [
            'users', 'job_seeker_profiles', 'employer_profiles', 'categories',
            'guest_job_submissions', 'jobs', 'applications', 'saved_jobs',
            'external_opportunities', 'opportunity_submissions', 'notifications', 'admin_logs'
        ];
        echo "-- Ethiopath SQL Backup generated " . date('c') . "\n";
        echo "SET FOREIGN_KEY_CHECKS=0;\n\n";
        foreach ($tables as $tbl) {
            $rows = $pdo->query("SELECT * FROM `$tbl`")->fetchAll();
            if (empty($rows)) {
                continue;
            }
            $cols = array_keys($rows[0]);
            $colList = '`' . implode('`, `', $cols) . '`';
            foreach ($rows as $row) {
                $vals = array_map(static function ($v) use ($pdo) {
                    return $v === null ? 'NULL' : $pdo->quote((string) $v);
                }, array_values($row));
                echo "INSERT INTO `$tbl` ($colList) VALUES (" . implode(', ', $vals) . ");\n";
            }
            echo "\n";
        }
        echo "SET FOREIGN_KEY_CHECKS=1;\n";
        exit;
    }
}

$byCategory = $pdo->query(
    "SELECT c.name,
            COUNT(DISTINCT j.id) AS local_jobs,
            COUNT(DISTINCT eo.id) AS ext_opps
     FROM categories c
     LEFT JOIN jobs j ON j.category_id = c.id AND j.approval_status = 'approved'
     LEFT JOIN external_opportunities eo ON eo.category_id = c.id AND eo.publication_status = 'published'
     GROUP BY c.id, c.name
     ORDER BY local_jobs DESC, ext_opps DESC"
)->fetchAll();

$byAppStatus = $pdo->query(
    "SELECT status, COUNT(*) AS total FROM applications GROUP BY status ORDER BY total DESC"
)->fetchAll();

$logs = $pdo->query(
    "SELECT al.*, u.full_name AS admin_name
     FROM admin_logs al
     JOIN users u ON u.id = al.admin_id
     ORDER BY al.created_at DESC
     LIMIT 30"
)->fetchAll();

$pageTitle = 'Reports & Backups';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Platform Reports &amp; Backups</h1>
      <div class="flex-gap">
        <a href="?export=applications_csv" class="btn btn-outline btn-sm">Export Applications CSV</a>
        <a href="?export=sql_backup" class="btn btn-primary btn-sm">Download SQL Backup</a>
      </div>
    </div>

    <div class="form-grid">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Category</th>
              <th>Approved Local Jobs</th>
              <th>External Opportunities</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byCategory as $row): ?>
              <tr>
                <td><strong><?= e($row['name']) ?></strong></td>
                <td><?= (int) $row['local_jobs'] ?></td>
                <td><?= (int) $row['ext_opps'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Application Status</th>
              <th>Count</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($byAppStatus)): ?>
              <tr><td colspan="2" class="muted">No applications recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($byAppStatus as $st): ?>
                <tr>
                  <td><span class="badge <?= status_badge_class($st['status']) ?>"><?= e($st['status']) ?></span></td>
                  <td><strong><?= (int) $st['total'] ?></strong></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <h2 class="mt-3">Administrator Audit Log (Latest 30)</h2>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Time</th>
            <th>Admin</th>
            <th>Action</th>
            <th>Target</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($logs)): ?>
            <tr><td colspan="5" class="muted">No audit logs recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td><?= format_date($log['created_at']) ?></td>
                <td><?= e($log['admin_name']) ?></td>
                <td><span class="badge badge-neutral"><?= e($log['action']) ?></span></td>
                <td><?= e($log['target_type']) ?> <?= $log['target_id'] ? '#' . (int) $log['target_id'] : '' ?></td>
                <td><?= e($log['details']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
