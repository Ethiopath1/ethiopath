<?php
/**
 * Employer: Post or Edit a Job Vacancy (FR-02)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employer');
$pdo = get_db();

$empStmt = $pdo->prepare('SELECT * FROM employer_profiles WHERE user_id = ? LIMIT 1');
$empStmt->execute([(int) $user['id']]);
$employer = $empStmt->fetch();
if (!$employer) {
    $pdo->prepare('INSERT INTO employer_profiles (user_id, company_name, location) VALUES (?, ?, ?)')->execute([
        (int) $user['id'],
        $user['full_name'] . ' Organization',
        'Addis Ababa',
    ]);
    $empStmt->execute([(int) $user['id']]);
    $employer = $empStmt->fetch();
}

$employerId = (int) $employer['id'];
$categories = get_categories($pdo, 'job');

$editId = (int) ($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$editingJob = null;

if ($editId > 0) {
    $jStmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? AND employer_id = ? LIMIT 1');
    $jStmt->execute([$editId, $employerId]);
    $editingJob = $jStmt->fetch();
    if (!$editingJob) {
        set_flash('error', 'Job vacancy not found or you do not have permission to edit it.');
        redirect('employer/jobs.php');
    }
}

$data = [
    'title'           => $editingJob['title'] ?? '',
    'category_id'     => $editingJob['category_id'] ?? '',
    'location'        => $editingJob['location'] ?? ($employer['location'] ?: 'Addis Ababa'),
    'employment_type' => $editingJob['employment_type'] ?? 'Full-time',
    'salary_range'    => $editingJob['salary_range'] ?? '',
    'qualification'   => $editingJob['qualification'] ?? '',
    'deadline'        => $editingJob['deadline'] ?? date('Y-m-d', strtotime('+21 days')),
    'description'     => $editingJob['description'] ?? '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    foreach ($data as $key => $val) {
        $data[$key] = trim((string) ($_POST[$key] ?? $val));
    }

    if ($data['title'] === '') $errors[] = 'Job title is required.';
    if ((int) $data['category_id'] <= 0) $errors[] = 'Please select a category.';
    if ($data['description'] === '' || mb_strlen($data['description']) < 20) {
        $errors[] = 'Job description must be at least 20 characters.';
    }
    if ($data['deadline'] === '' || strtotime($data['deadline']) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Deadline must be today or a future date.';
    }

    if (empty($errors)) {
        if ($editingJob) {
            $upd = $pdo->prepare(
                "UPDATE jobs
                 SET category_id = ?, title = ?, company_display_name = ?, description = ?, location = ?,
                     employment_type = ?, salary_range = ?, qualification = ?, deadline = ?,
                     approval_status = 'pending', is_active = 1, rejection_reason = NULL
                 WHERE id = ? AND employer_id = ?"
            );
            $upd->execute([
                (int) $data['category_id'],
                $data['title'],
                $employer['company_name'],
                $data['description'],
                $data['location'],
                $data['employment_type'],
                $data['salary_range'],
                $data['qualification'],
                $data['deadline'],
                $editId,
                $employerId,
            ]);

            notify_admins(
                'Edited Job Needs Re-Approval',
                $employer['company_name'] . ' updated "' . $data['title'] . '".',
                'submission',
                'admin/job-approvals.php'
            );

            set_flash('success', 'Job post updated and submitted for administrator review.');
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO jobs
                 (employer_id, category_id, title, company_display_name, description, location, employment_type, salary_range, qualification, deadline, source_type, approval_status, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'employer', 'pending', 1)"
            );
            $ins->execute([
                $employerId,
                (int) $data['category_id'],
                $data['title'],
                $employer['company_name'],
                $data['description'],
                $data['location'],
                $data['employment_type'],
                $data['salary_range'],
                $data['qualification'],
                $data['deadline'],
            ]);

            notify_admins(
                'New Job Pending Approval',
                $employer['company_name'] . ' posted "' . $data['title'] . '".',
                'submission',
                'admin/job-approvals.php'
            );

            set_flash('success', 'Job vacancy created! An administrator will review and approve it shortly.');
        }
        redirect('employer/jobs.php');
    }
}

$pageTitle = $editingJob ? 'Edit Job Post' : 'Post a Job';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1><?= $editingJob ? 'Edit Job Vacancy' : 'Post a New Job Vacancy' ?></h1>
      <a href="<?= e(url('employer/jobs.php')) ?>" class="btn btn-outline btn-sm">Back to My Job Posts</a>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mb-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <div class="form-card">
      <form method="post">
        <?= csrf_field() ?>
        <?php if ($editingJob): ?>
          <input type="hidden" name="edit_id" value="<?= $editId ?>">
        <?php endif; ?>

        <div class="form-grid">
          <div class="form-group full">
            <label for="title">Job Title *</label>
            <input id="title" name="title" type="text" class="form-control" value="<?= e($data['title']) ?>" required>
          </div>

          <div class="form-group">
            <label for="category_id">Category *</label>
            <select id="category_id" name="category_id" class="form-control" required>
              <option value="">Select Category</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) $data['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="employment_type">Employment Type *</label>
            <select id="employment_type" name="employment_type" class="form-control" required>
              <?php foreach (employment_types() as $type): ?>
                <option value="<?= e($type) ?>" <?= $data['employment_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="location">Location *</label>
            <select id="location" name="location" class="form-control" required>
              <?php foreach (ethiopian_locations() as $loc): ?>
                <option value="<?= e($loc) ?>" <?= $data['location'] === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="salary_range">Salary Range (Optional)</label>
            <input id="salary_range" name="salary_range" type="text" class="form-control" value="<?= e($data['salary_range']) ?>" placeholder="e.g. 20,000 - 30,000 ETB">
          </div>

          <div class="form-group">
            <label for="qualification">Qualification *</label>
            <input id="qualification" name="qualification" type="text" class="form-control" value="<?= e($data['qualification']) ?>" placeholder="e.g. BSc in Computer Science, 2+ yrs exp">
          </div>

          <div class="form-group">
            <label for="deadline">Application Deadline *</label>
            <input id="deadline" name="deadline" type="date" class="form-control" value="<?= e($data['deadline']) ?>" min="<?= date('Y-m-d') ?>" required>
          </div>

          <div class="form-group full">
            <label for="description">Job Description &amp; Responsibilities *</label>
            <textarea id="description" name="description" class="form-control" required><?= e($data['description']) ?></textarea>
          </div>
        </div>

        <button type="submit" class="btn btn-primary"><?= $editingJob ? 'Update & Submit for Approval' : 'Publish Vacancy (Submit for Approval)' ?></button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
