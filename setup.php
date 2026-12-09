<?php
/**
 * One-Click Database Initializer & Demo Seeder for Ethiopath
 * Safe: only initializes when the database or users table is empty.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$statusMessage = '';
$errorMessage = '';
$alreadyInitialized = false;
$isProduction = (getenv('ETHIOPATH_ENV') === 'production');
$lockFile = ROOT_PATH . '/storage/setup.lock';
$isLocked = $isProduction || is_file($lockFile);

if ($isLocked) {
    http_response_code(403);
    $pageTitle = 'Setup Locked';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="form-card form-narrow"><h1>Setup Locked</h1><p class="muted">Database setup is disabled because Ethiopath is already initialized or running in production mode.</p><a href="' . e(url('index.php')) . '" class="btn btn-primary mt-2">Return Home</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

try {
    $pdo = get_db();
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        $alreadyInitialized = true;
    }
} catch (Throwable $e) {
    $alreadyInitialized = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyInitialized) {
    require_valid_csrf();

    try {
        $schemaSql = file_get_contents(__DIR__ . '/database/schema.sql');
        if ($schemaSql === false) {
            throw new RuntimeException('Could not read database/schema.sql.');
        }

        // Connect to pre-created database if available (shared hosting like InfinityFree),
        // otherwise create the database on local XAMPP first.
        try {
            $pdo = get_db();
        } catch (Throwable $connectErr) {
            $serverPdo = get_server_pdo();
            $serverPdo->exec(
                'CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
            $pdo = get_db();
        }

        // Execute table statements inside the active DB (skipping CREATE DATABASE / USE for shared hosts)
        $cleanSchema = preg_replace('/^--.*$/m', '', $schemaSql);
        foreach (array_filter(array_map('trim', explode(';', (string) $cleanSchema))) as $statement) {
            if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            $pdo->exec($statement);
        }

        $seedSql = file_get_contents(__DIR__ . '/database/seed.sql');
        if ($seedSql !== false) {
            $cleanSeed = preg_replace('/^--.*$/m', '', $seedSql);
            foreach (array_filter(array_map('trim', explode(';', (string) $cleanSeed))) as $statement) {
                if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                    continue;
                }
                $pdo->exec($statement);
            }
        }

        $pdo->beginTransaction();

        $demoPasswordHash = password_hash('Ethiopath123!', PASSWORD_DEFAULT);

        // Seed users
        $userStmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)'
        );
        $userStmt->execute(['Selamawit Bekele (Admin)', 'admin@ethiopath.et', $demoPasswordHash, 'admin', 'active']);
        $adminId = (int) $pdo->lastInsertId();

        $userStmt->execute(['Dawit Tadesse', 'hr@addistech.et', $demoPasswordHash, 'employer', 'active']);
        $emp1UserId = (int) $pdo->lastInsertId();

        $userStmt->execute(['Hanna Girma', 'careers@abyssiniafintech.et', $demoPasswordHash, 'employer', 'active']);
        $emp2UserId = (int) $pdo->lastInsertId();

        $userStmt->execute(['Abebe Kebede', 'abebe@ethiopath.et', $demoPasswordHash, 'job_seeker', 'active']);
        $seeker1Id = (int) $pdo->lastInsertId();

        $userStmt->execute(['Tigist Alemu', 'tigist@ethiopath.et', $demoPasswordHash, 'job_seeker', 'active']);
        $seeker2Id = (int) $pdo->lastInsertId();

        // Seed employer profiles
        $empStmt = $pdo->prepare(
            'INSERT INTO employer_profiles (user_id, company_name, industry, location, website, phone, description, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $empStmt->execute([
            $emp1UserId,
            'Addis Tech Solutions',
            'Software & Information Technology',
            'Addis Ababa',
            'https://addistech.example.et',
            '+251 11 550 1234',
            'A growing Ethiopian software engineering company building digital services for local enterprises.',
            1,
        ]);
        $emp1ProfileId = (int) $pdo->lastInsertId();

        $empStmt->execute([
            $emp2UserId,
            'Abyssinia FinTech PLC',
            'Financial Technology',
            'Addis Ababa',
            'https://abyssiniafintech.example.et',
            '+251 11 662 9876',
            'Digital payment and micro-lending platform expanding financial inclusion across Ethiopia.',
            1,
        ]);
        $emp2ProfileId = (int) $pdo->lastInsertId();

        // Seed job seeker profiles
        $seekerStmt = $pdo->prepare(
            'INSERT INTO job_seeker_profiles (user_id, phone, location, headline, education, experience_years, skills, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $seekerStmt->execute([
            $seeker1Id,
            '+251 91 122 3344',
            'Addis Ababa',
            'Full-Stack PHP & JavaScript Developer',
            'BSc in Computer Science, Addis Ababa University',
            2,
            'PHP, MySQL, HTML, CSS, JavaScript, Git, REST APIs',
            'Passionate Ethiopian software developer seeking impactful local and remote roles.',
        ]);
        $seekerStmt->execute([
            $seeker2Id,
            '+251 92 344 5566',
            'Hawassa',
            'Financial Analyst & Project Coordinator',
            'BA in Accounting & Finance, Hawassa University',
            3,
            'Financial Modeling, Excel, QuickBooks, Grant Reporting, Amharic, English',
            'Experienced finance and NGO operations specialist based in Hawassa.',
        ]);

        // Fetch category IDs
        $cats = $pdo->query('SELECT id, slug FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR);
        $catMap = [];
        foreach ($pdo->query('SELECT id, slug FROM categories')->fetchAll() as $row) {
            $catMap[$row['slug']] = (int) $row['id'];
        }

        // Seed local jobs (approved + 1 pending for admin review demo)
        $jobStmt = $pdo->prepare(
            'INSERT INTO jobs (employer_id, category_id, title, company_display_name, description, location, employment_type, salary_range, qualification, deadline, source_type, approval_status, is_active, reviewed_by, reviewed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $in30 = date('Y-m-d', strtotime('+30 days'));
        $in20 = date('Y-m-d', strtotime('+20 days'));
        $in15 = date('Y-m-d', strtotime('+15 days'));
        $now = date('Y-m-d H:i:s');

        $jobStmt->execute([
            $emp1ProfileId,
            $catMap['software-it'],
            'Junior PHP & MySQL Web Developer',
            'Addis Tech Solutions',
            "We are looking for a motivated PHP & MySQL developer to help maintain and build client web portals.\n\nResponsibilities:\n- Build responsive HTML/CSS/JS interfaces\n- Write secure PDO database queries\n- Collaborate via Git and GitHub",
            'Addis Ababa',
            'Full-time',
            '18,000 - 25,000 ETB',
            'BSc in Computer Science, Software Engineering, or equivalent experience',
            $in30,
            'employer',
            'approved',
            1,
            $adminId,
            $now,
        ]);
        $job1Id = (int) $pdo->lastInsertId();

        $jobStmt->execute([
            $emp2ProfileId,
            $catMap['finance-accounting'],
            'Junior Accountant & Reconciliation Officer',
            'Abyssinia FinTech PLC',
            "Support daily digital transaction reconciliation, vendor invoicing, and monthly financial statements.\n\nRequirements:\n- Strong attention to detail\n- Knowledge of Ethiopian tax regulations and IFRS basics",
            'Addis Ababa',
            'Full-time',
            '16,000 - 22,000 ETB',
            'BA in Accounting & Finance with 1+ year experience',
            $in20,
            'employer',
            'approved',
            1,
            $adminId,
            $now,
        ]);

        $jobStmt->execute([
            $emp1ProfileId,
            $catMap['design-creative'],
            'UI/UX & Frontend Intern',
            'Addis Tech Solutions',
            "A 3-month paid internship for fresh graduates eager to learn responsive web design and usability testing in a collaborative team.",
            'Bahir Dar',
            'Internship',
            '6,000 ETB Stipend',
            'Final-year student or fresh graduate in IT, Design, or related field',
            $in15,
            'employer',
            'approved',
            1,
            $adminId,
            $now,
        ]);

        // Pending job for admin approval demo
        $jobStmt->execute([
            $emp2ProfileId,
            $catMap['software-it'],
            'Mobile QA & Support Engineer',
            'Abyssinia FinTech PLC',
            "Test Android/iOS mobile banking releases, log bug reports, and support merchant onboarding.",
            'Adama',
            'Contract',
            '20,000 - 28,000 ETB',
            'BSc in IT or 2 years in software QA',
            $in30,
            'employer',
            'pending',
            1,
            null,
            null,
        ]);

        // Seed external opportunities
        $extStmt = $pdo->prepare(
            'INSERT INTO external_opportunities (category_id, title, organization_source, description, opportunity_type, original_url, location, deadline, submission_method, submitted_by_user_id, publication_status, approved_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $extStmt->execute([
            $catMap['scholarships-fellowships'],
            'East Africa Digital Leadership Fellowship 2027',
            'Africa Innovation Network',
            'A fully funded 6-month hybrid fellowship for young Ethiopian technologists, product builders, and civic innovators.',
            'Fellowship',
            'https://example.org/east-africa-fellowship',
            'Remote / Ethiopia',
            $in30,
            'admin',
            $adminId,
            'published',
            $adminId,
        ]);

        $extStmt->execute([
            $catMap['freelance-remote-tech'],
            'Freelance WordPress & PHP Support Specialist',
            'Global Remote Studio',
            'Part-time remote freelance engagement (15-20 hrs/week) supporting international NGO websites.',
            'Freelance',
            'https://example.org/freelance-php-role',
            'Remote / Global',
            $in20,
            'admin',
            $adminId,
            'published',
            $adminId,
        ]);

        $extStmt->execute([
            $catMap['ngo-development'],
            'Program Monitoring & Evaluation Officer (UN Partner)',
            'UN Partner Portal',
            'External vacancy posted on the partner organization portal for field monitoring across Oromia and Sidama regions.',
            'External Job',
            'https://example.org/me-officer-ethiopia',
            'Hawassa',
            $in15,
            'user_link',
            $seeker2Id,
            'published',
            $adminId,
        ]);

        // Seed 1 pending user opportunity link submission
        $oppSubStmt = $pdo->prepare(
            'INSERT INTO opportunity_submissions (submitted_by_user_id, submitter_name, submitter_email, category_id, title, organization_source, description, opportunity_type, original_url, location, deadline, review_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $oppSubStmt->execute([
            null,
            'Biniyam Tesfaye',
            'biniyam@example.com',
            $catMap['education-training'],
            'Free Full-Stack Web Bootcamp for Ethiopian Youth',
            'SheCodes & Addis Hub',
            '12-week intensive scholarship-based web development training for Ethiopian university graduates.',
            'Training',
            'https://example.org/ethiopia-web-bootcamp',
            'Addis Ababa',
            $in20,
            'pending',
        ]);

        // Seed 1 pending guest employer job submission
        $guestStmt = $pdo->prepare(
            'INSERT INTO guest_job_submissions (company_name, contact_person, contact_email, contact_phone, verification_note, category_id, title, description, location, employment_type, salary_range, qualification, deadline, review_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $guestStmt->execute([
            'Rift Valley Agro-Processing',
            'Mekdes Tsegaye',
            'mekdes@riftvalleyagro.et',
            '+251 91 300 7788',
            'TIN: 0045129876 — Registered in Adama Industrial Zone',
            $catMap['engineering-construction'],
            'Industrial Maintenance Technician',
            'Maintain food-grade packaging machinery and perform preventive electrical/mechanical checks.',
            'Adama',
            'Full-time',
            '15,000 - 20,000 ETB',
            'TVET Level IV or Diploma in Industrial Mechanics',
            $in30,
            'pending',
        ]);

        // Seed 1 sample application + notification
        $appStmt = $pdo->prepare(
            'INSERT INTO applications (job_id, job_seeker_id, cover_letter, status) VALUES (?, ?, ?, ?)'
        );
        $appStmt->execute([
            $job1Id,
            $seeker1Id,
            'I have 2 years of hands-on experience building PHP/PDO and MySQL web applications and would love to contribute to Addis Tech Solutions.',
            'Under review',
        ]);

        $notifStmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)'
        );
        $notifStmt->execute([
            $seeker1Id,
            'Application Status Updated',
            'Your application for "Junior PHP & MySQL Web Developer" at Addis Tech Solutions is now Under review.',
            'application',
            'seeker/applications.php',
        ]);
        $notifStmt->execute([
            $emp1UserId,
            'New Job Application',
            'Abebe Kebede applied for "Junior PHP & MySQL Web Developer".',
            'application',
            'employer/applicants.php',
        ]);
        $notifStmt->execute([
            $adminId,
            'Pending Reviews Waiting',
            'There are pending job posts, guest vacancies, and external opportunity submissions awaiting review.',
            'submission',
            'admin/index.php',
        ]);

        $pdo->commit();
        @file_put_contents($lockFile, 'Locked on ' . date('c') . "\n");
        $alreadyInitialized = true;
        $statusMessage = 'Ethiopath database initialized, demo data seeded, and setup locked!';
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = 'Setup error: ' . $e->getMessage();
    }
}

$pageTitle = 'Database Setup';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="form-card form-medium">
    <h1>Ethiopath Database Setup</h1>
    <p class="muted">
      This utility creates the 12 MySQL tables in <code><?= e(DB_NAME) ?></code> and seeds realistic Ethiopian sample data and demo accounts.
    </p>

    <?php if ($statusMessage): ?>
      <div class="alert alert-success mt-2"><span><?= e($statusMessage) ?></span></div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
      <div class="alert alert-error mt-2"><span><?= e($errorMessage) ?></span></div>
    <?php endif; ?>

    <?php if ($alreadyInitialized): ?>
      <div class="alert alert-info mt-2">
        <span>The database is already initialized and contains user accounts. You can start using Ethiopath right away.</span>
      </div>

      <h3 class="mt-3">Demo Accounts (Password: <code>Ethiopath123!</code>)</h3>
      <div class="table-wrap mt-1">
        <table class="data-table">
          <thead>
            <tr>
              <th>Role</th>
              <th>Email</th>
              <th>Password</th>
            </tr>
          </thead>
          <tbody>
            <tr><td>Administrator</td><td><code>admin@ethiopath.et</code></td><td><code>Ethiopath123!</code></td></tr>
            <tr><td>Employer (Addis Tech)</td><td><code>hr@addistech.et</code></td><td><code>Ethiopath123!</code></td></tr>
            <tr><td>Employer (Abyssinia FinTech)</td><td><code>careers@abyssiniafintech.et</code></td><td><code>Ethiopath123!</code></td></tr>
            <tr><td>Job Seeker (Abebe)</td><td><code>abebe@ethiopath.et</code></td><td><code>Ethiopath123!</code></td></tr>
            <tr><td>Job Seeker (Tigist)</td><td><code>tigist@ethiopath.et</code></td><td><code>Ethiopath123!</code></td></tr>
          </tbody>
        </table>
      </div>

      <div class="flex-gap mt-3">
        <a href="<?= e(url('index.php')) ?>" class="btn btn-primary">Go to Homepage</a>
        <a href="<?= e(url('login.php')) ?>" class="btn btn-outline">Go to Login</a>
      </div>
    <?php else: ?>
      <div class="mt-2">
        <p><strong>Target MySQL Server:</strong> <code><?= e(DB_HOST) ?>:<?= e(DB_PORT) ?></code> (User: <code><?= e(DB_USER) ?></code>)</p>
        <p class="help-text">Make sure Apache and MySQL are running in XAMPP Control Panel before clicking the button below.</p>
      </div>
      <form method="post" class="mt-2">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary btn-lg">Initialize Database &amp; Seed Demo Data</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
