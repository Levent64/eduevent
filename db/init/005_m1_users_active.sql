-- EduEvent – Module 1 (user management)
-- Adds users.is_active: an administrator can deactivate an account without deleting it.
-- Inactive users cannot log in and their tokens are rejected (backend/src/Auth.php).
--
-- Runs automatically on the first start of MySQL (fresh db/data).
-- On an existing database run it once by hand:
--   docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/init/005_m1_users_active.sql

SET NAMES utf8mb4;

ALTER TABLE users
    ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE AFTER last_name;
