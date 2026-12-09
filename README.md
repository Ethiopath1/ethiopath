# Ethiopath — Ethiopian Job & Opportunity Platform

A web-based job portal and external opportunity aggregator built with **HTML, CSS, JavaScript, PHP (PDO), and MySQL** for **XAMPP**.

## Features Implemented

- **4 User Roles**:
  - **Visitor**: Browse local jobs and external opportunities, submit external opportunity links (`submit-opportunity.php`), and submit guest employer vacancies (`submit-job.php`) without registering.
  - **Job Seeker**: Register/login, manage profile, upload private PDF CVs (`seeker/profile.php`), search & filter jobs (`jobs.php`), save jobs (`seeker/saved-jobs.php`), apply with duplicate prevention (`job-details.php`), track application statuses (`Submitted`, `Under review`, `Shortlisted`, `Rejected`, `Hired`), and receive in-app notifications.
  - **Registered Employer**: Manage company profile (`employer/profile.php`), create/edit/delete/toggle job vacancies (`employer/post-job.php`, `employer/jobs.php`), review applicants, download protected PDF CVs (`download-cv.php`), update application statuses, and receive new-applicant notifications.
  - **Administrator**: Overview dashboard (`admin/index.php`), approve/reject/remove local job vacancies (`admin/job-approvals.php`), review & publish guest employer submissions (`admin/guest-job-approvals.php`), review external link submissions & directly publish external opportunities (`admin/opportunity-approvals.php`), manage users & roles (`admin/users.php`), verify employers (`admin/employers.php`), view reports, audit logs, CSV export, and SQL backup download (`admin/reports.php`).

## Security & Non-Functional Safeguards

- **PDO Prepared Statements** across all database queries.
- **Password Hashing** with PHP `password_hash()` / `password_verify()` and secure reset tokens.
- **CSRF Protection** on all state-changing `POST` forms (`csrf_field()` / `require_valid_csrf()`).
- **Private CV Storage**: Uploaded PDF CVs are validated by extension, MIME type, size (max 5 MB), and `%PDF-` file header, stored in `storage/cvs/` (blocked by `.htaccess` and `index.php`), and served strictly through `download-cv.php` with role/ownership authorization.
- **Automatic Expiration**: Jobs past their deadline are automatically deactivated via `sync_expired_jobs()`.

## XAMPP Setup Instructions

1. Install **XAMPP** (Apache + MySQL + PHP 8+).
2. Copy or clone this project folder into `C:\xampp\htdocs\ethiopath\`.
3. Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
4. Open your browser and visit:
   `http://localhost/ethiopath/setup.php`
5. Click **Initialize Database & Seed Demo Data** (creates the `ethiopath` database, all 12 tables from `database/schema.sql`, categories from `database/seed.sql`, and demo accounts/listings).
   - Alternatively, you can manually import `database/schema.sql` and `database/seed.sql` via `http://localhost/phpmyadmin`.
6. Update `config/config.php` if your MySQL host, username, or password differ from XAMPP defaults (`127.0.0.1`, `root`, empty password).

## Demo Accounts (Password: `Ethiopath123!`)

| Role | Email |
|------|-------|
| Administrator | `admin@ethiopath.et` |
| Employer (Addis Tech Solutions) | `hr@addistech.et` |
| Employer (Abyssinia FinTech) | `careers@abyssiniafintech.et` |
| Job Seeker (Abebe Kebede) | `abebe@ethiopath.et` |
| Job Seeker (Tigist Alemu) | `tigist@ethiopath.et` |

## Database Tables (`database/schema.sql`)

1. `users`
2. `job_seeker_profiles`
3. `employer_profiles`
4. `categories`
5. `jobs`
6. `applications`
7. `saved_jobs`
8. `external_opportunities`
9. `opportunity_submissions`
10. `guest_job_submissions`
11. `notifications`
12. `admin_logs`
