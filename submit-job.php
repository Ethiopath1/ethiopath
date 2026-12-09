<?php
/**
 * Guest Employer Job Submission Form (Public / Visitor Role - FR-05 & Success Criterion 8)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$categories = get_categories($pdo, 'job');
$errors = [];

$data = [
    'company_name'      => '',
    'contact_person'    => '',
    'contact_email'     => '',
    'contact_phone'     => '',
    'verification_note' => '',
    'category_id'       => '',
    'title'             => '',
    'location'          => 'Addis Ababa',
    'employment_type'   => 'Full-time',
    'salary_range'      => '',
    'qualification'     => '',
    'deadline'          => date('Y-m-d', strtotime('+21 days')),
    'description'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    foreach ($data as $key => $default) {
        $data[$key] = trim((string) ($_POST[$key] ?? $default));
    }

    if ($data['company_name'] === '') $errors[] = 'Company / organization name is required.';
    if ($data['contact_person'] === '') $errors[] = 'Contact person name is required.';
    if (!filter_var($data['contact_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid contact email is required.';
    if ($data['contact_phone'] === '') $errors[] = 'Contact phone number is required for verification.';
    if ((int) $data['category_id'] <= 0) $errors[] = 'Please select a job category.';
    if ($data['title'] === '') $errors[] = 'Job title is required.';
    if ($data['description'] === '' || mb_strlen($data['description']) < 20) $errors[] = 'Please provide a clear job description (at least 20 characters).';
    if ($data['deadline'] === '' || strtotime($data['deadline']) < strtotime(date('Y-m-d'))) {
        $errors[] = 'Please set a valid future application deadline.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO guest_job_submissions
                 (company_name, contact_person, contact_email, contact_phone, verification_note, category_id, title, description, location, employment_type, salary_range, qualification, deadline)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['company_name'],
                $data['contact_person'],
                $data['contact_email'],
                $data['contact_phone'],
                $data['verification_note'],
                (int) $data['category_id'],
                $data['title'],
                $data['description'],
                $data['location'],
                $data['employment_type'],
                $data['salary_range'],
                $data['qualification'],
                $data['deadline'],
            ]);

            notify_admins(
                'New Guest Employer Job Submission',
                $data['company_name'] . ' submitted "' . $data['title'] . '" for review.',
                'submission',
                'admin/guest-job-approvals.php'
            );

            set_flash('success', 'Thank you! Your guest job vacancy has been submitted and is awaiting administrator review.');
            redirect('jobs.php');
        } catch (Throwable $e) {
            $errors[] = 'Could not submit vacancy. Please try again.';
        }
    }
}

$pageTitle = 'Submit a Job (Guest Employer)';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-medium">
    <h1>Submit a Local Job Vacancy (No Account Required)</h1>
    <p class="muted">
      Non-registered employers can submit a job vacancy for administrator review. Once approved, it appears on Ethiopath for job seekers.
    </p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mt-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-2">
      <?= csrf_field() ?>

      <h3>1. Employer Contact &amp; Verification</h3>
      <div class="form-grid">
        <div class="form-group">
          <label for="company_name">Company / Organization Name *</label>
          <input id="company_name" name="company_name" type="text" class="form-control" value="<?= e($data['company_name']) ?>" required>
        </div>
        <div class="form-group">
          <label for="contact_person">Contact Person *</label>
          <input id="contact_person" name="contact_person" type="text" class="form-control" value="<?= e($data['contact_person']) ?>" required>
        </div>
        <div class="form-group">
          <label for="contact_email">Contact Email *</label>
          <input id="contact_email" name="contact_email" type="email" class="form-control" value="<?= e($data['contact_email']) ?>" required>
        </div>
        <div class="form-group">
          <label for="contact_phone">Contact Phone *</label>
          <input id="contact_phone" name="contact_phone" type="text" class="form-control" value="<?= e($data['contact_phone']) ?>" placeholder="+251 9..." required>
        </div>
        <div class="form-group full">
          <label for="verification_note">Verification Reference (TIN, License #, Website, or Office Address)</label>
          <input id="verification_note" name="verification_note" type="text" class="form-control" value="<?= e($data['verification_note']) ?>" placeholder="Helps admins verify your vacancy quickly">
        </div>
      </div>

      <h3 class="mt-2">2. Vacancy Details</h3>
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
          <input id="salary_range" name="salary_range" type="text" class="form-control" value="<?= e($data['salary_range']) ?>" placeholder="e.g. 15,000 - 22,000 ETB">
        </div>
        <div class="form-group">
          <label for="qualification">Qualification</label>
          <input id="qualification" name="qualification" type="text" class="form-control" value="<?= e($data['qualification']) ?>">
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

      <button type="submit" class="btn btn-primary btn-lg">Submit Vacancy for Admin Review</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
