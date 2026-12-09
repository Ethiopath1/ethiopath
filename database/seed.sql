-- Ethiopath Reference Categories Seed
-- Note: Run setup.php in your browser (e.g. http://localhost/ethiopath/setup.php)
-- to initialize schema.sql and seed all demo users (with PHP password_hash),
-- local jobs, external opportunities, guest submissions, and notifications.

USE `ethiopath`;

INSERT INTO `categories` (`name`, `slug`, `type`) VALUES
('Software & IT', 'software-it', 'both'),
('Engineering & Construction', 'engineering-construction', 'job'),
('Finance & Accounting', 'finance-accounting', 'job'),
('NGO & Development', 'ngo-development', 'both'),
('Healthcare & Medical', 'healthcare-medical', 'job'),
('Marketing & Sales', 'marketing-sales', 'both'),
('Education & Training', 'education-training', 'both'),
('Design & Creative', 'design-creative', 'both'),
('Freelance & Remote Tech', 'freelance-remote-tech', 'opportunity'),
('Scholarships & Fellowships', 'scholarships-fellowships', 'opportunity')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `type` = VALUES(`type`);
