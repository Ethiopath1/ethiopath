<?php
/**
 * Employer: Company Profile Management (FR-01)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('employer');
$pdo = get_db();

$stmt = $pdo->prepare('SELECT * FROM employer_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([(int) $user['id']]);
$employer = $stmt->fetch() ?: [
    'company_name' => $user['full_name'] . ' Company',
    'industry'     => '',
    'location'     => 'Addis Ababa',
    'website'      => '',
    'phone'        => '',
    'description'  => '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $fullName    = trim((string) ($_POST['full_name'] ?? ''));
    $companyName = trim((string) ($_POST['company_name'] ?? ''));
    $industry    = trim((string) ($_POST['industry'] ?? ''));
    $location    = trim((string) ($_POST['location'] ?? 'Addis Ababa'));
    $website     = trim((string) ($_POST['website'] ?? ''));
    $phone       = trim((string) ($_POST['phone'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    if ($fullName === '') $errors[] = 'Account contact name is required.';
    if ($companyName === '') $errors[] = 'Company name is required.';
    if ($website !== '' && !is_valid_external_url($website)) {
        $errors[] = 'Company website must start with http:// or https://.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([$fullName, (int) $user['id']]);
        $pdo->prepare(
            'INSERT INTO employer_profiles (user_id, company_name, industry, location, website, phone, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               company_name = VALUES(company_name),
               industry = VALUES(industry),
               location = VALUES(location),
               website = VALUES(website),
               phone = VALUES(phone),
               description = VALUES(description)'
        )->execute([(int) $user['id'], $companyName, $industry, $location, $website, $phone, $description]);
        $pdo->commit();

        set_flash('success', 'Company profile updated successfully.');
        redirect('employer/profile.php');
    }

    $employer = compact('companyName', 'industry', 'location', 'website', 'phone', 'description');
    $employer['company_name'] = $companyName;
}

$pageTitle = 'Company Profile';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>Company Profile</h1>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mb-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <div class="form-card">
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label for="full_name">Contact Person Name *</label>
            <input id="full_name" name="full_name" type="text" class="form-control" value="<?= e($user['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label for="company_name">Company / Organization Name *</label>
            <input id="company_name" name="company_name" type="text" class="form-control" value="<?= e($employer['company_name']) ?>" required>
          </div>
          <div class="form-group">
            <label for="industry">Industry</label>
            <input id="industry" name="industry" type="text" class="form-control" value="<?= e($employer['industry'] ?? '') ?>" placeholder="e.g. Software, Banking, NGO">
          </div>
          <div class="form-group">
            <label for="location">Headquarters / Location</label>
            <select id="location" name="location" class="form-control">
              <?php foreach (ethiopian_locations() as $loc): ?>
                <option value="<?= e($loc) ?>" <?= ($employer['location'] ?? '') === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="text" class="form-control" value="<?= e($employer['phone'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="website">Website URL</label>
            <input id="website" name="website" type="url" class="form-control" value="<?= e($employer['website'] ?? '') ?>" placeholder="https://...">
          </div>
          <div class="form-group full">
            <label for="description">Company Overview</label>
            <textarea id="description" name="description" class="form-control"><?= e($employer['description'] ?? '') ?></textarea>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Save Company Profile</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
