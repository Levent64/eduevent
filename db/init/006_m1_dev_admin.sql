-- New accounts always register as participants, so the first admin has to be seeded.
--
--   email:    admin@eduevent.local
--   password: Admin123!
--
-- Development only: change the password or delete this account on any shared deployment.

SET NAMES utf8mb4;

INSERT INTO users (role_id, email, password_hash, first_name, last_name)
SELECT id, 'admin@eduevent.local', '$2y$10$eoKvPQLZpuxEDLe8lRqHTOmsopayCfpoQ9f1N4/y60.myVtp8Tipu', 'Dev', 'Admin'
FROM roles
WHERE name = 'admin';
