<?php
/**
 * Secure Private CV Download Endpoint (NFR: CV files must not be publicly accessible)
 * Supports:
 *   - ?app_id=X (owning job seeker, owning employer of the job, or admin)
 *   - ?user_id=X (owning job seeker or admin)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();

$cvFilename = null;
$downloadName = 'cv.pdf';

$appId = (int) ($_GET['app_id'] ?? 0);
$targetUserId = (int) ($_GET['user_id'] ?? 0);

if ($appId > 0) {
    $stmt = $pdo->prepare(
        "SELECT a.job_seeker_id, a.cv_snapshot_path, j.employer_id, ep.user_id AS employer_user_id,
                jsp.cv_path, jsp.cv_original_name, u.full_name
         FROM applications a
         JOIN jobs j ON j.id = a.job_id
         LEFT JOIN employer_profiles ep ON ep.id = j.employer_id
         LEFT JOIN job_seeker_profiles jsp ON jsp.user_id = a.job_seeker_id
         JOIN users u ON u.id = a.job_seeker_id
         WHERE a.id = ?
         LIMIT 1"
    );
    $stmt->execute([$appId]);
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        exit('Application not found.');
    }

    $authorized = (
        $user['role'] === 'admin' ||
        (int) $row['job_seeker_id'] === (int) $user['id'] ||
        ($user['role'] === 'employer' && (int) ($row['employer_user_id'] ?? 0) === (int) $user['id'])
    );

    if (!$authorized) {
        http_response_code(403);
        exit('Access denied.');
    }

    $cvFilename = $row['cv_snapshot_path'] ?: $row['cv_path'];
    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $row['full_name'] ?: 'applicant');
    $downloadName = $row['cv_original_name'] ?: ($safeName . '_CV.pdf');
} elseif ($targetUserId > 0) {
    $authorized = ($user['role'] === 'admin' || $targetUserId === (int) $user['id']);
    if (!$authorized) {
        http_response_code(403);
        exit('Access denied.');
    }

    $stmt = $pdo->prepare('SELECT cv_path, cv_original_name FROM job_seeker_profiles WHERE user_id = ? LIMIT 1');
    $stmt->execute([$targetUserId]);
    $row = $stmt->fetch();
    if ($row) {
        $cvFilename = $row['cv_path'];
        $downloadName = $row['cv_original_name'] ?: 'CV.pdf';
    }
}

if (!$cvFilename) {
    http_response_code(404);
    exit('No CV file on record.');
}

$safeBasename = basename($cvFilename);
$fullPath = CV_STORAGE_DIR . '/' . $safeBasename;

if (!is_file($fullPath)) {
    http_response_code(404);
    exit('CV file missing on storage.');
}

header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . str_replace('"', '', basename($downloadName)) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit;
