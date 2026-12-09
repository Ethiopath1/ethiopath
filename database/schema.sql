-- Ethiopath: Ethiopian Job & Opportunity Platform
-- MySQL Database Schema (12 Core Tables)
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP)

CREATE DATABASE IF NOT EXISTS `ethiopath`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ethiopath`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `admin_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `saved_jobs`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `guest_job_submissions`;
DROP TABLE IF EXISTS `opportunity_submissions`;
DROP TABLE IF EXISTS `external_opportunities`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `employer_profiles`;
DROP TABLE IF EXISTS `job_seeker_profiles`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. users: Accounts and roles
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('job_seeker', 'employer', 'admin') NOT NULL DEFAULT 'job_seeker',
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `reset_token` VARCHAR(100) NULL DEFAULT NULL,
  `reset_expires_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. job_seeker_profiles: Job seeker information & private CV reference
CREATE TABLE `job_seeker_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `phone` VARCHAR(30) NULL DEFAULT NULL,
  `location` VARCHAR(100) NULL DEFAULT NULL,
  `headline` VARCHAR(150) NULL DEFAULT NULL,
  `education` VARCHAR(180) NULL DEFAULT NULL,
  `experience_years` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `skills` TEXT NULL,
  `bio` TEXT NULL,
  `cv_path` VARCHAR(255) NULL DEFAULT NULL,
  `cv_original_name` VARCHAR(255) NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seeker_user` (`user_id`),
  CONSTRAINT `fk_seeker_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. employer_profiles: Company information
CREATE TABLE `employer_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `company_name` VARCHAR(160) NOT NULL,
  `industry` VARCHAR(100) NULL DEFAULT NULL,
  `location` VARCHAR(100) NULL DEFAULT NULL,
  `website` VARCHAR(255) NULL DEFAULT NULL,
  `phone` VARCHAR(30) NULL DEFAULT NULL,
  `description` TEXT NULL,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employer_user` (`user_id`),
  CONSTRAINT `fk_employer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. categories: Job & opportunity categories
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `type` ENUM('job', 'opportunity', 'both') NOT NULL DEFAULT 'both',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. guest_job_submissions: Non-registered employer posts with own contact & verification fields
CREATE TABLE `guest_job_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_name` VARCHAR(160) NOT NULL,
  `contact_person` VARCHAR(120) NOT NULL,
  `contact_email` VARCHAR(160) NOT NULL,
  `contact_phone` VARCHAR(40) NOT NULL,
  `verification_note` VARCHAR(255) NULL DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(120) NOT NULL,
  `employment_type` ENUM('Full-time', 'Part-time', 'Contract', 'Internship', 'Freelance') NOT NULL DEFAULT 'Full-time',
  `salary_range` VARCHAR(100) NULL DEFAULT NULL,
  `qualification` VARCHAR(255) NULL DEFAULT NULL,
  `deadline` DATE NOT NULL,
  `review_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `review_notes` VARCHAR(255) NULL DEFAULT NULL,
  `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `published_job_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_guest_status` (`review_status`),
  CONSTRAINT `fk_guest_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_guest_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. jobs: Local job vacancies
CREATE TABLE `jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NULL DEFAULT NULL,
  `guest_submission_id` INT UNSIGNED NULL DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `company_display_name` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(120) NOT NULL,
  `employment_type` ENUM('Full-time', 'Part-time', 'Contract', 'Internship', 'Freelance') NOT NULL DEFAULT 'Full-time',
  `salary_range` VARCHAR(100) NULL DEFAULT NULL,
  `qualification` VARCHAR(255) NULL DEFAULT NULL,
  `deadline` DATE NOT NULL,
  `source_type` ENUM('employer', 'guest') NOT NULL DEFAULT 'employer',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `rejection_reason` VARCHAR(255) NULL DEFAULT NULL,
  `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_jobs_listing` (`approval_status`, `is_active`, `deadline`),
  KEY `idx_jobs_location` (`location`),
  KEY `idx_jobs_type` (`employment_type`),
  CONSTRAINT `fk_jobs_employer` FOREIGN KEY (`employer_id`) REFERENCES `employer_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jobs_guest` FOREIGN KEY (`guest_submission_id`) REFERENCES `guest_job_submissions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_jobs_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_jobs_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. applications: Job applications (unique constraint prevents duplicate applications)
CREATE TABLE `applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id` INT UNSIGNED NOT NULL,
  `job_seeker_id` INT UNSIGNED NOT NULL,
  `cover_letter` TEXT NULL,
  `cv_snapshot_path` VARCHAR(255) NULL DEFAULT NULL,
  `status` ENUM('Submitted', 'Under review', 'Shortlisted', 'Rejected', 'Hired') NOT NULL DEFAULT 'Submitted',
  `employer_notes` TEXT NULL,
  `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_seeker_application` (`job_id`, `job_seeker_id`),
  KEY `idx_applications_status` (`status`),
  CONSTRAINT `fk_app_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_seeker` FOREIGN KEY (`job_seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. saved_jobs: Bookmarked vacancies
CREATE TABLE `saved_jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saved_job` (`user_id`, `job_id`),
  CONSTRAINT `fk_saved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saved_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. external_opportunities: External opportunity listings
CREATE TABLE `external_opportunities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `organization_source` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `opportunity_type` ENUM('External Job', 'Freelance', 'Internship', 'Scholarship', 'Fellowship', 'Training', 'Grant') NOT NULL DEFAULT 'External Job',
  `original_url` VARCHAR(500) NOT NULL,
  `location` VARCHAR(120) NULL DEFAULT 'Remote / Ethiopia',
  `deadline` DATE NULL DEFAULT NULL,
  `submission_method` ENUM('admin', 'user_link', 'guest_employer') NOT NULL DEFAULT 'admin',
  `submitted_by_user_id` INT UNSIGNED NULL DEFAULT NULL,
  `publication_status` ENUM('published', 'archived', 'removed') NOT NULL DEFAULT 'published',
  `date_submitted` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ext_pub_type` (`publication_status`, `opportunity_type`),
  CONSTRAINT `fk_ext_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_ext_submitter` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ext_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. opportunity_submissions: External links submitted by visitors or registered users
CREATE TABLE `opportunity_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submitted_by_user_id` INT UNSIGNED NULL DEFAULT NULL,
  `submitter_name` VARCHAR(120) NOT NULL,
  `submitter_email` VARCHAR(160) NULL DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `organization_source` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `opportunity_type` ENUM('External Job', 'Freelance', 'Internship', 'Scholarship', 'Fellowship', 'Training', 'Grant') NOT NULL DEFAULT 'External Job',
  `original_url` VARCHAR(500) NOT NULL,
  `location` VARCHAR(120) NULL DEFAULT 'Remote / Ethiopia',
  `deadline` DATE NULL DEFAULT NULL,
  `review_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `review_notes` VARCHAR(255) NULL DEFAULT NULL,
  `reviewed_by` INT UNSIGNED NULL DEFAULT NULL,
  `reviewed_at` DATETIME NULL DEFAULT NULL,
  `published_opportunity_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_opp_sub_status` (`review_status`),
  CONSTRAINT `fk_opp_sub_user` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_opp_sub_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_opp_sub_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_opp_sub_published` FOREIGN KEY (`published_opportunity_id`) REFERENCES `external_opportunities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. notifications: In-app notifications
CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('application', 'approval', 'submission', 'system') NOT NULL DEFAULT 'system',
  `link` VARCHAR(255) NULL DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. admin_logs: Administrative activity records
CREATE TABLE `admin_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `action` VARCHAR(100) NOT NULL,
  `target_type` VARCHAR(60) NOT NULL,
  `target_id` INT UNSIGNED NULL DEFAULT NULL,
  `details` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_logs_time` (`created_at`),
  CONSTRAINT `fk_admin_logs_user` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
