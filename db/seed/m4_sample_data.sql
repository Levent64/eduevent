-- EduEvent – Module 4 sample data (loaded by hand, after db/init):
--   docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/seed/m4_sample_data.sql
-- Three participants and one published event with ONLY 2 seats, to try the waiting list.
-- Password of the accounts: same hash as the other sample users.

SET NAMES utf8mb4;

INSERT INTO users (id, role_id, email, password_hash, first_name, last_name) VALUES
(91, 3, 'm4.participant1@eduevent.test', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'Anna', 'First'),
(92, 3, 'm4.participant2@eduevent.test', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'Ben', 'Second'),
(93, 3, 'm4.participant3@eduevent.test', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'Carl', 'Third')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO events (id, organizer_id, category_id, title, description, presenter, venue, starts_at, ends_at, capacity, status) VALUES
(90, 2, 2, 'M4 demo: workshop with 2 seats', 'Small event to try registration, waiting list and promotion.', 'Prof. Demo', 'Lab D1',
 '2027-06-01 10:00:00', '2027-06-01 12:00:00', 2, 'published')
ON DUPLICATE KEY UPDATE title = VALUES(title);
