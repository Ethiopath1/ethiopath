<?php
/**
 * Shared Utility, Validation, Upload, Notification, and Logging Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL !== '' ? BASE_URL . '/' : '/';
    }
    return (BASE_URL !== '' ? BASE_URL : '') . '/' . $clean;
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_date(?string $date): string
{
    if (!$date) {
        return 'Open / Not specified';
    }
    $ts = strtotime($date);
    return $ts ? date('M j, Y', $ts) : e($date);
}

function time_ago(string $datetime): string
{
    $ts = strtotime($datetime);
    if (!$ts) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int) floor($diff / 60);
        return $m . ' min' . ($m > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int) floor($diff / 3600);
        return $h . ' hour' . ($h > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int) floor($diff / 86400);
        return $d . ' day' . ($d > 1 ? 's' : '') . ' ago';
    }
    return date('M j, Y', $ts);
}

function is_valid_external_url(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true);
}

function ethiopian_locations(): array
{
    return [
        'Addis Ababa',
        'Adama',
        'Hawassa',
        'Bahir Dar',
        'Mekelle',
        'Dire Dawa',
        'Gondar',
        'Jimma',
        'Bishoftu',
        'Dessie',
        'Remote / Ethiopia',
        'Remote / Global',
    ];
}

function employment_types(): array
{
    return ['Full-time', 'Part-time', 'Contract', 'Internship', 'Freelance'];
}

function opportunity_types(): array
{
    return ['External Job', 'Freelance', 'Internship', 'Scholarship', 'Fellowship', 'Training', 'Grant'];
}

function application_statuses(): array
{
    return ['Submitted', 'Under review', 'Shortlisted', 'Rejected', 'Hired'];
}

function status_badge_class(string $status): string
{
    return match (strtolower($status)) {
        'approved', 'published', 'active', 'hired' => 'badge-success',
        'shortlisted'                              => 'badge-info',
        'pending', 'submitted', 'under review'     => 'badge-warning',
        'rejected', 'suspended', 'removed'         => 'badge-danger',
        'archived', 'expired', 'inactive'          => 'badge-muted',
        default                                    => 'badge-neutral',
    };
}

function get_categories(PDO $pdo, ?string $type = null): array
{
    if ($type === 'job') {
        $stmt = $pdo->query("SELECT * FROM categories WHERE type IN ('job', 'both') ORDER BY name ASC");
    } elseif ($type === 'opportunity') {
        $stmt = $pdo->query("SELECT * FROM categories WHERE type IN ('opportunity', 'both') ORDER BY name ASC");
    } else {
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    }
    return $stmt->fetchAll();
}

/**
 * Automatically deactivate local jobs whose application deadline has passed (FR-02).
 */
function sync_expired_jobs(PDO $pdo): void
{
    static $synced = false;
    if ($synced) {
        return;
    }
    $synced = true;
    try {
        $pdo->exec("UPDATE jobs SET is_active = 0 WHERE is_active = 1 AND deadline < CURDATE()");
    } catch (Throwable $e) {
        // Ignore if database isn't initialized yet
    }
}

/**
 * Validates and safely stores a PDF CV outside public web access.
 * Returns ['ok' => bool, 'error' => ?string, 'path' => ?string, 'original_name' => ?string].
 */
function validate_and_store_cv(array $file, int $userId): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Please select a PDF file to upload.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code ' . (int) $file['error'] . ').'];
    }

    if ($file['size'] <= 0 || $file['size'] > MAX_CV_SIZE_BYTES) {
        return ['ok' => false, 'error' => 'CV file must be between 1 byte and 5 MB.'];
    }

    $originalName = basename((string) ($file['name'] ?? 'cv.pdf'));
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        return ['ok' => false, 'error' => 'Only PDF (.pdf) CV files are allowed.'];
    }

    // Check MIME type if fileinfo is available
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
        if ($mime && !in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
            return ['ok' => false, 'error' => 'Uploaded file does not appear to be a valid PDF document.'];
        }
    }

    // Verify PDF magic header
    $fh = fopen($file['tmp_name'], 'rb');
    $header = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if ($header !== '%PDF-') {
        return ['ok' => false, 'error' => 'Invalid PDF signature. Please upload a real PDF file.'];
    }

    if (!is_dir(CV_STORAGE_DIR)) {
        mkdir(CV_STORAGE_DIR, 0750, true);
    }

    $storedFilename = sprintf('cv_u%d_%s.pdf', $userId, bin2hex(random_bytes(12)));
    $destPath = CV_STORAGE_DIR . '/' . $storedFilename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded CV file on the server.'];
    }

    return [
        'ok'            => true,
        'path'          => $storedFilename,
        'original_name' => $originalName,
    ];
}

function create_notification(
    int $userId,
    string $title,
    string $message,
    string $type = 'system',
    ?string $link = null
): void {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function notify_admins(string $title, string $message, string $type = 'submission', ?string $link = null): void
{
    $pdo = get_db();
    $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
    foreach ($admins as $admin) {
        create_notification((int) $admin['id'], $title, $message, $type, $link);
    }
}

function get_unread_notification_count(int $userId): int
{
    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function log_admin_action(
    int $adminId,
    string $action,
    string $targetType,
    ?int $targetId = null,
    ?string $details = null
): void {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'INSERT INTO admin_logs (admin_id, action, target_type, target_id, details) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$adminId, $action, $targetType, $targetId, $details]);
}

function render_pagination(int $totalItems, int $perPage, int $currentPage, array $queryParams = []): string
{
    $totalPages = (int) ceil($totalItems / max(1, $perPage));
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $params = array_merge($queryParams, ['page' => $i]);
        $qs = http_build_query(array_filter($params, static fn($v) => $v !== '' && $v !== null));
        $active = $i === $currentPage ? ' active' : '';
        $html .= '<a class="page-link' . $active . '" href="?' . e($qs) . '">' . $i . '</a>';
    }
    $html .= '</nav>';
    return $html;
}
