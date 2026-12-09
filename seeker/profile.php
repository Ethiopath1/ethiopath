<?php
/**
 * Job Seeker: Personal Profile & Private PDF CV Upload (FR-01, FR-03)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_role('job_seeker');
$pdo = get_db();

$stmt = $pdo->prepare('SELECT * FROM job_seeker_profiles WHERE user_id = ? LIMIT 1');
$stmt->execute([(int) $user['id']]);
$profile = $stmt->fetch() ?: [
    'phone'            => '',
    'location'         => 'Addis Ababa',
    'headline'         => '',
    'education'        => '',
    'experience_years' => 0,
    'skills'           => '',
    'bio'              => '',
    'cv_path'          => null,
    'cv_original_name' => null,
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $fullName   = trim((string) ($_POST['full_name'] ?? ''));
    $phone      = trim((string) ($_POST['phone'] ?? ''));
    $location   = trim((string) ($_POST['location'] ?? 'Addis Ababa'));
    $headline   = trim((string) ($_POST['headline'] ?? ''));
    $education  = trim((string) ($_POST['education'] ?? ''));
    $expYears   = max(0, min(60, (int) ($_POST['experience_years'] ?? 0)));
    $skills     = trim((string) ($_POST['skills'] ?? ''));
    $bio        = trim((string) ($_POST['bio'] ?? ''));

    if ($fullName === '') {
        $errors[] = 'Full name is required.';
    }

    $cvPath = $profile['cv_path'];
    $cvOrig = $profile['cv_original_name'];

    if (!empty($_FILES['cv_file']['name'])) {
        $upload = validate_and_store_cv($_FILES['cv_file'], (int) $user['id']);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            // Clean up old CV file if replaced
            if (!empty($cvPath) && is_file(CV_STORAGE_DIR . '/' . basename($cvPath))) {
                @unlink(CV_STORAGE_DIR . '/' . basename($cvPath));
            }
            $cvPath = $upload['path'];
            $cvOrig = $upload['original_name'];
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        $updUser = $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?');
        $updUser->execute([$fullName, (int) $user['id']]);

        $updProf = $pdo->prepare(
            'INSERT INTO job_seeker_profiles (user_id, phone, location, headline, education, experience_years, skills, bio, cv_path, cv_original_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               phone = VALUES(phone),
               location = VALUES(location),
               headline = VALUES(headline),
               education = VALUES(education),
               experience_years = VALUES(experience_years),
               skills = VALUES(skills),
               bio = VALUES(bio),
               cv_path = VALUES(cv_path),
               cv_original_name = VALUES(cv_original_name)'
        );
        $updProf->execute([
            (int) $user['id'],
            $phone,
            $location,
            $headline,
            $education,
            $expYears,
            $skills,
            $bio,
            $cvPath,
            $cvOrig,
        ]);
        $pdo->commit();

        set_flash('success', 'Your profile and CV have been updated.');
        redirect('seeker/profile.php');
    }

    $profile['phone'] = $phone;
    $profile['location'] = $location;
    $profile['headline'] = $headline;
    $profile['education'] = $education;
    $profile['experience_years'] = $expYears;
    $profile['skills'] = $skills;
    $profile['bio'] = $bio;
}

$pageTitle = 'My Profile & CV';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dash-layout">
  <?php require_once __DIR__ . '/../includes/dashboard_sidebar.php'; ?>

  <div class="dash-content">
    <div class="page-head">
      <h1>My Profile &amp; PDF CV</h1>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error mb-2">
        <div><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      </div>
    <?php endif; ?>

    <div class="form-card">
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-grid">
          <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input id="full_name" name="full_name" type="text" class="form-control" value="<?= e($user['full_name']) ?>" required>
          </div>

          <div class="form-group">
            <label for="email">Email (Login)</label>
            <input id="email" type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
          </div>

          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input id="phone" name="phone" type="text" class="form-control" value="<?= e($profile['phone']) ?>" placeholder="+251 9...">
          </div>

          <div class="form-group">
            <label for="location">Location</label>
            <select id="location" name="location" class="form-control">
              <?php foreach (ethiopian_locations() as $loc): ?>
                <option value="<?= e($loc) ?>" <?= ($profile['location'] ?? '') === $loc ? 'selected' : '' ?>><?= e($loc) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="headline">Professional Headline</label>
            <input id="headline" name="headline" type="text" class="form-control" value="<?= e($profile['headline']) ?>" placeholder="e.g. Junior PHP Developer">
          </div>

          <div class="form-group">
            <label for="experience_years">Years of Experience</label>
            <input id="experience_years" name="experience_years" type="number" min="0" max="60" class="form-control" value="<?= (int) $profile['experience_years'] ?>">
          </div>

          <div class="form-group full">
            <label for="education">Highest Education / Qualification</label>
            <input id="education" name="education" type="text" class="form-control" value="<?= e($profile['education']) ?>" placeholder="e.g. BSc in Computer Science, Addis Ababa University">
          </div>

          <div class="form-group full">
            <label for="skills">Key Skills (comma-separated)</label>
            <input id="skills" name="skills" type="text" class="form-control" value="<?= e($profile['skills']) ?>" placeholder="PHP, MySQL, JavaScript, Communication">
          </div>

          <div class="form-group full">
            <label for="bio">Short Bio / Summary</label>
            <textarea id="bio" name="bio" class="form-control"><?= e($profile['bio']) ?></textarea>
          </div>

          <div class="form-group full">
            <label for="cv_file">Upload CV (PDF format only, max 5 MB)</label>
            <?php if (!empty($profile['cv_path'])): ?>
              <div class="alert alert-info mb-2">
                <span>Stored private CV: <strong><?= e($profile['cv_original_name'] ?: 'CV.pdf') ?></strong></span>
                <a href="<?= e(url('download-cv.php?user_id=' . (int) $user['id'])) ?>" class="btn btn-outline btn-sm">View / Download CV</a>
              </div>
            <?php endif; ?>
            <input id="cv_file" name="cv_file" type="file" accept=".pdf,application/pdf" data-pdf-only class="form-control">
            <span class="help-text">CV files are stored securely outside public URLs and are only accessible to you, admins, and employers you apply to.</span>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Profile</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
