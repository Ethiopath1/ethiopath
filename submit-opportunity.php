<?php
/**
 * Public / User External Opportunity Link Submission (FR-05 & Success Criterion 6)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$categories = get_categories($pdo, 'opportunity');
$user = current_user();
$errors = [];

$data = [
    'submitter_name'      => $user['full_name'] ?? '',
    'submitter_email'     => $user['email'] ?? '',
    'title'               => '',
    'organization_source' => '',
    'category_id'         => '',
    'opportunity_type'    => 'External Job',
    'original_url'        => '',
    'location'            => 'Remote / Ethiopia',
    'deadline'            => '',
    'description'         => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    foreach ($data as $key => $default) {
        $data[$key] = trim((string) ($_POST[$key] ?? $default));
    }

    if ($data['submitter_name'] === '') $errors[] = 'Your name is required.';
    if ($data['submitter_email'] !== '' && !filter_var($data['submitter_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address (or leave it blank).';
    }
    if ($data['title'] === '') $errors[] = 'Opportunity title is required.';
    if ($data['organization_source'] === '') $errors[] = 'Organization or source name is required.';
    if ((int) $data['category_id'] <= 0) $errors[] = 'Please select a category.';
    if (!is_valid_external_url($data['original_url'])) {
        $errors[] = 'Please enter a valid http:// or https:// original opportunity URL.';
    }
    if ($data['description'] === '' || mb_strlen($data['description']) < 15) {
        $errors[] = 'Please provide a brief description (at least 15 characters).';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO opportunity_submissions
                 (submitted_by_user_id, submitter_name, submitter_email, category_id, title, organization_source, description, opportunity_type, original_url, location, deadline)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $user ? (int) $user['id'] : null,
                $data['submitter_name'],
                $data['submitter_email'] !== '' ? $data['submitter_email'] : null,
                (int) $data['category_id'],
                $data['title'],
                $data['organization_source'],
                $data['description'],
                $data['opportunity_type'],
                $data['original_url'],
                $data['location'],
                $data['deadline'] !== '' ? $data['deadline'] : null,
            ]);

            notify_admins(
                'New External Opportunity Submitted',
                $data['submitter_name'] . ' submitted "' . $data['title'] . '" for review.',
                'submission',
                'admin/opportunity-approvals.php'
            );

            set_flash('success', 'Opportunity link submitted! An administrator will review and publish it shortly.');
            redirect('opportunities.php');
        } catch (Throwable $e) {
            $errors[] = 'Could not submit opportunity link.';
        }
    }
}

$pageTitle = 'Submit an Opportunity';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-medium">
    <h1>Submit an External Opportunity Link</h1>
    <p class="muted">
      Found a helpful scholarship, fellowship, remote freelance gig, or external vacancy? Share the link here for admin review — no login required.
    </p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mt-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-2">
      <?= csrf_field() ?>

      <div class="form-grid">
        <div class="form-group">
          <label for="submitter_name">Your Name *</label>
          <input id="submitter_name" name="submitter_name" type="text" class="form-control" value="<?= e($data['submitter_name']) ?>" required>
        </div>
        <div class="form-group">
          <label for="submitter_email">Your Email (Optional)</label>
          <input id="submitter_email" name="submitter_email" type="email" class="form-control" value="<?= e($data['submitter_email']) ?>">
        </div>

        <div class="form-group full">
          <label for="title">Opportunity Title *</label>
          <input id="title" name="title" type="text" class="form-control" value="<?= e($data['title']) ?>" required>
        </div>

        <div class="form-group">
          <label for="organization_source">Organization or Source *</label>
          <input id="organization_source" name="organization_source" type="text" class="form-control" value="<?= e($data['organization_source']) ?>" placeholder="e.g. UNDP, Upwork, Mastercard Foundation" required>
        </div>

        <div class="form-group">
          <label for="opportunity_type">Opportunity Type *</label>
          <select id="opportunity_type" name="opportunity_type" class="form-control" required>
            <?php foreach (opportunity_types() as $type): ?>
              <option value="<?= e($type) ?>" <?= $data['opportunity_type'] === $type ? 'selected' : '' ?>><?= e($type) ?></option>
            <?php endforeach; ?>
          </select>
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
          <label for="location">Location</label>
          <input id="location" name="location" type="text" class="form-control" value="<?= e($data['location']) ?>">
        </div>

        <div class="form-group">
          <label for="original_url">Original Website URL *</label>
          <input id="original_url" name="original_url" type="url" class="form-control" value="<?= e($data['original_url']) ?>" placeholder="https://..." required>
        </div>

        <div class="form-group">
          <label for="deadline">Deadline (If available)</label>
          <input id="deadline" name="deadline" type="date" class="form-control" value="<?= e($data['deadline']) ?>">
        </div>

        <div class="form-group full">
          <label for="description">Description *</label>
          <textarea id="description" name="description" class="form-control" required><?= e($data['description']) ?></textarea>
        </div>
      </div>

      <button type="submit" class="btn btn-accent btn-lg">Submit Link for Review</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
