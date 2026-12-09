# Ethiopath Database Migrations (v2, v3, ...)

- `../schema.sql` is **only** for fresh v1 installations (it contains `DROP TABLE IF EXISTS`).
- Never re-run `schema.sql` on an existing database with real user data.
- For **v2**, **v3**, and later updates:
  1. Download a backup first from **Admin → Reports & Backups → Download SQL Backup**.
  2. Add numbered, non-destructive SQL files here (for example: `002_v2_email_notifications.sql`, `003_v3_external_feeds.sql`) using `ALTER TABLE` or `CREATE TABLE IF NOT EXISTS`.
  3. Run the new migration file once on your MySQL database after deploying the new release tag.
