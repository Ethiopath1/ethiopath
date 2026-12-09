<?php
/**
 * Local Job Vacancy Details, Bookmarking & Application Submission (FR-03, FR-04)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$jobId = (int) ($_GET['id'] ?? $_POST['job_id'] ?? 0);
if ($jobId <= 0) {
    set_flash('error', 'Job vacancy not found.');
    redirect('jobs.php');
}

$pdo = get_db();
sync_expired_jobs($pdo);

$stmt = $pdo->prepare(
    "SELECT j.*, c.name AS category_name,
            ep.user_id AS employer_user_id, ep.industry, ep.website, ep.description AS company_description, ep.is_verified,
            gs.contact_person AS guest_contact_person, gs.contact_email AS guest_contact_email, gs.contact_phone AS guest_contact_phone
     FROM jobs j
     JOIN categories c ON c.id = j.category_id
     LEFT JOIN employer_profiles ep ON ep.id = j.employer_id
     LEFT JOIN guest_job_submissions gs ON gs.id = j.guest_submission_id
     WHERE j.id = ?
     LIMIT 1"
);
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('error', 'Job vacancy not found.');
    redirect('jobs.php');
}

$user = current_user();
$isOwnerOrAdmin = $user && (
    $user['role'] === 'admin' ||
    ($user['role'] === 'employer' && (int) ($job['employer_user_id'] ?? 0) === (int) $user['id'])
);

if (($job['approval_status'] !== 'approved' || !(int) $job['is_active']) && !$isOwnerOrAdmin) {
    set_flash('warning', 'This job vacancy is not currently available.');
    redirect('jobs.php');
}

$isExpired = !$job['is_active'] || strtotime($job['deadline']) < strtotime(date('Y-m-d'));
$isSaved = false;
$existingApplication = null;
$seekerProfile = null;

if ($user && $user['role'] === 'job_seeker') {
    $savedStmt = $pdo->prepare('SELECT id FROM saved_jobs WHERE user_id = ? AND job_id = ? LIMIT 1');
    $savedStmt->execute([(int) $user['id'], $jobId]);
    $isSaved = (bool) $savedStmt->fetch();

    $appStmt = $pdo->prepare('SELECT * FROM applications WHERE job_id = ? AND job_seeker_id = ? LIMIT 1');
    $appStmt->execute([$jobId, (int) $user['id']]);
    $existingApplication = $appStmt->fetch();

    $profStmt = $pdo->prepare('SELECT * FROM job_seeker_profiles WHERE user_id = ? LIMIT 1');
    $profStmt->execute([(int) $user['id']]);
    $seekerProfile = $profStmt->fetch();
}

// Handle POST actions (save/unsave or apply)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $user = require_role('job_seeker');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'toggle_save') {
        if ($isSaved) {
            $del = $pdo->prepare('DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?');
            $del->execute([(int) $user['id'], $jobId]);
            set_flash('info', 'Removed from your saved jobs.');
        } else {
            $ins = $pdo->prepare('INSERT IGNORE INTO saved_jobs (user_id, job_id) VALUES (?, ?)');
            $ins->execute([(int) $user['id'], $jobId]);
            set_flash('success', 'Job saved to your bookmarks!');
        }
        redirect('job-details.php?id=' . $jobId);
    }

    if ($action === 'apply') {
        if ($job['approval_status'] !== 'approved' || $isExpired) {
            set_flash('error', 'Applications are closed for this job vacancy.');
            redirect('job-details.php?id=' . $jobId);
        }

        if ($existingApplication) {
            set_flash('warning', 'You have already applied for this vacancy.');
            redirect('job-details.php?id=' . $jobId);
        }

        $coverLetter = trim((string) ($_POST['cover_letter'] ?? ''));
        $cvPath = $seekerProfile['cv_path'] ?? null;

        // Optional CV upload right during application
        if (!empty($_FILES['cv_file']['name'])) {
            $upload = validate_and_store_cv($_FILES['cv_file'], (int) $user['id']);
            if (!$upload['ok']) {
                set_flash('error', $upload['error']);
                redirect('job-details.php?id=' . $jobId);
            }
            $cvPath = $upload['path'];

            // Save uploaded CV to job seeker profile as well
            $updProf = $pdo->prepare(
                'INSERT INTO job_seeker_profiles (user_id, cv_path, cv_original_name) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE cv_path = VALUES(cv_path), cv_original_name = VALUES(cv_original_name)'
            );
            $updProf->execute([(int) $user['id'], $upload['path'], $upload['original_name']]);
        }

        if (empty($cvPath)) {
            set_flash('error', 'Please upload a PDF CV (either here or on your Profile page) before applying.');
            redirect('job-details.php?id=' . $jobId);
        }

        try {
            $insApp = $pdo->prepare(
                'INSERT INTO applications (job_id, job_seeker_id, cover_letter, cv_snapshot_path, status) VALUES (?, ?, ?, ?, ?)'
            );
            $insApp->execute([$jobId, (int) $user['id'], $coverLetter, $cvPath, 'Submitted']);

            if (!empty($job['employer_user_id'])) {
                create_notification(
                    (int) $job['employer_user_id'],
                    'New Application Received',
                    $user['full_name'] . ' applied for "' . $job['title'] . '".',
                    'application',
                    'employer/applicants.php?job_id=' . $jobId
                );
            } else {
                notify_admins(
                    'New Application on Guest Job',
                    $user['full_name'] . ' applied for guest-posted job "' . $job['title'] . '".',
                    'application',
                    'admin/guest-job-approvals.php'
                );
            }

            set_flash('success', 'Application submitted successfully! Track its status in My Applications.');
            redirect('job-details.php?id=' . $jobId);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                set_flash('warning', 'Duplicate application prevented: you already applied for this job.');
            } else {
                set_flash('error', 'Could not submit application.');
            }
            redirect('job-details.php?id=' . $jobId);
        }
    }
}

$pageTitle = $job['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="mt-2">
    <a href="<?= e(url('jobs.php')) ?>" class="help-text">&larr; Back to Browse Jobs</a>
  </div>

  <div class="detail-layout">
    <div class="card">
      <div class="flex-gap" style="justify-content: space-between;">
        <div class="flex-gap">
          <span class="badge badge-neutral"><?= e($job['employment_type']) ?></span>
          <span class="badge badge-muted"><?= e($job['category_name']) ?></span>
          <?php if ($job['source_type'] === 'guest'): ?>
            <span class="badge badge-warning">Guest Employer Post</span>
          <?php elseif (!empty($job['is_verified'])): ?>
            <span class="badge badge-success">Verified Employer</span>
          <?php endif; ?>
        </div>
        <?php if ($isExpired): ?>
          <span class="badge badge-danger">Expired / Closed</span>
        <?php endif; ?>
      </div>

      <h1 style="margin: 0.25rem 0 0;"><?= e($job['title']) ?></h1>
      <div class="card-meta">
        <span><strong><?= e($job['company_display_name']) ?></strong></span>
        <span>📍 <?= e($job['location']) ?></span>
        <span>📅 Deadline: <?= format_date($job['deadline']) ?></span>
      </div>

      <hr style="border: 0; border-top: 1px solid var(--border); width: 100%;">

      <h3>Job Description</h3>
      <div class="detail-description"><?= e($job['description']) ?></div>

      <?php if (!empty($job['qualification'])): ?>
        <h3 class="mt-2">Qualifications &amp; Requirements</h3>
        <div class="detail-description"><?= e($job['qualification']) ?></div>
      <?php endif; ?>
    </div>

    <div>
      <div class="card">
        <h3>Vacancy Summary</h3>
        <ul class="info-list">
          <li><span>Company</span><strong><?= e($job['company_display_name']) ?></strong></li>
          <li><span>Location</span><strong><?= e($job['location']) ?></strong></li>
          <li><span>Type</span><strong><?= e($job['employment_type']) ?></strong></li>
          <li><span>Salary Range</span><strong><?= e($job['salary_range'] ?: 'Negotiable / Not listed') ?></strong></li>
          <li><span>Deadline</span><strong><?= format_date($job['deadline']) ?></strong></li>
          <li><span>Posted</span><strong><?= time_ago($job['created_at']) ?></strong></li>
        </ul>

        <?php if (!empty($job['company_description'])): ?>
          <div class="mt-2">
            <strong style="font-size: 0.9rem;">About Employer</strong>
            <p class="help-text mt-1"><?= e($job['company_description']) ?></p>
            <?php if (!empty($job['website']) && is_valid_external_url($job['website'])): ?>
              <a href="<?= e($job['website']) ?>" target="_blank" rel="noopener noreferrer" class="help-text">Visit Company Website &nearr;</a>
            <?php endif; ?>
          </div>
        <?php elseif ($job['source_type'] === 'guest' && !empty($job['guest_contact_email'])): ?>
          <div class="mt-2">
            <strong style="font-size: 0.9rem;">Guest Employer Contact</strong>
            <p class="help-text mt-1">
              Contact: <?= e($job['guest_contact_person'] ?? '') ?><br>
              Email: <?= e($job['guest_contact_email']) ?>
            </p>
          </div>
        <?php endif; ?>

        <?php if ($user && $user['role'] === 'job_seeker'): ?>
          <form method="post" class="mt-2">
            <?= csrf_field() ?>
            <input type="hidden" name="job_id" value="<?= $jobId ?>">
            <input type="hidden" name="action" value="toggle_save">
            <button type="submit" class="btn btn-outline" style="width: 100%;">
              <?= $isSaved ? '★ Saved (Click to Remove)' : '☆ Save Job for Later' ?>
            </button>
          </form>
        <?php endif; ?>
      </div>

      <div class="card mt-2">
        <h3>Apply for This Position</h3>

        <?php if ($isExpired): ?>
          <div class="alert alert-warning">
            <span>The deadline for this vacancy has passed. Applications are closed.</span>
          </div>
        <?php elseif (!$user): ?>
          <p class="muted">Log in or create a Job Seeker account to apply with your PDF CV and track your application status.</p>
          <div class="flex-gap">
            <a href="<?= e(url('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']))) ?>" class="btn btn-primary">Log In to Apply</a>
            <a href="<?= e(url('register.php?role=job_seeker')) ?>" class="btn btn-outline">Register as Seeker</a>
          </div>
        <?php elseif ($user['role'] !== 'job_seeker'): ?>
          <div class="alert alert-info">
            <span>You are logged in as <strong><?= e($user['role']) ?></strong>. Only Job Seeker accounts can submit applications.</span>
          </div>
        <?php elseif ($existingApplication): ?>
          <div class="alert alert-success">
            <span>
              You applied <?= time_ago($existingApplication['applied_at']) ?>.
              Current status: <strong class="badge <?= status_badge_class($existingApplication['status']) ?>"><?= e($existingApplication['status']) ?></strong>
            </span>
          </div>
          <a href="<?= e(url('seeker/applications.php')) ?>" class="btn btn-outline" style="width: 100%;">View My Applications</a>
        <?php else: ?>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="job_id" value="<?= $jobId ?>">
            <input type="hidden" name="action" value="apply">

            <div class="form-group">
              <label for="cover_letter">Cover Note / Message (Optional)</label>
              <textarea id="cover_letter" name="cover_letter" class="form-control" placeholder="Briefly explain why you fit this role..."></textarea>
            </div>

            <div class="form-group">
              <label for="cv_file">PDF CV (Max 5 MB)</label>
              <?php if (!empty($seekerProfile['cv_path'])): ?>
                <div class="help-text mb-2">
                  Current profile CV: <strong><?= e($seekerProfile['cv_original_name'] ?: 'Uploaded CV') ?></strong>
                  (<a href="<?= e(url('download-cv.php?user_id=' . (int) $user['id'])) ?>">Download</a>). Upload below only if you want to replace it.
                </div>
              <?php endif; ?>
              <input id="cv_file" name="cv_file" type="file" accept=".pdf,application/pdf" data-pdf-only class="form-control" <?= empty($seekerProfile['cv_path']) ? 'required' : '' ?>>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Application</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
