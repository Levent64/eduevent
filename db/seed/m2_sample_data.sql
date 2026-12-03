-- EduEvent – Module 2 (event management): sample data for development and tests.
--
-- NOT run automatically (it lives in db/seed/, not db/init/), so it never collides
-- with accounts created by Module 1. Load it by hand after the containers are up:
--   docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/seed/m2_sample_data.sql
--
-- Users are matched by e-mail, never by a fixed id, and the script can be run again
-- without creating duplicates. All accounts use the password: password123
--
--   m2.organizer1@eduevent.test  organizer  owns six of the events below (one per status + extra)
--   m2.organizer2@eduevent.test  organizer  owns one draft event (used for the ownership tests)
--   m2.admin@eduevent.test       admin
--   m2.participant@eduevent.test participant (must get 403 on every Module 2 write endpoint)

SET NAMES utf8mb4;

INSERT INTO users (role_id, email, password_hash, first_name, last_name)
SELECT r.id, s.email, '$2y$10$ffRlsSPzwQLWlfyto/BxNOlBHDmRI0AATHihHMcyJHGFwVCPhqkCu', s.first_name, s.last_name
FROM (
    SELECT 'organizer' AS role_name, 'm2.organizer1@eduevent.test' AS email, 'Olivia' AS first_name, 'Organizer' AS last_name
    UNION ALL SELECT 'organizer', 'm2.organizer2@eduevent.test', 'Oscar', 'Organizer'
    UNION ALL SELECT 'admin', 'm2.admin@eduevent.test', 'Ada', 'Admin'
    UNION ALL SELECT 'participant', 'm2.participant@eduevent.test', 'Paul', 'Participant'
) AS s
JOIN roles r ON r.name = s.role_name
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email = s.email);

-- Events in every status, so each transition can be tried out.
-- Only inserted when the organizer has no event with the same title yet.
INSERT INTO events (organizer_id, category_id, title, description, presenter, venue, starts_at, ends_at, capacity, status)
SELECT u.id, c.id, s.title, s.description, s.presenter, s.venue, s.starts_at, s.ends_at, s.capacity, s.status
FROM (
    SELECT 'm2.organizer1@eduevent.test' AS email, 'Workshop' AS category,
           'Git for beginners (M2 sample)' AS title,
           'Branches, commits and pull requests explained step by step.' AS description,
           'Olivia Organizer' AS presenter, 'Room A1, Building 15' AS venue,
           '2027-03-10 10:00:00' AS starts_at, '2027-03-10 12:00:00' AS ends_at, 30 AS capacity, 'draft' AS status
    UNION ALL SELECT 'm2.organizer1@eduevent.test', 'Seminar',
           'Research methods seminar (M2 sample)', 'How to plan and report a small research project.',
           'Prof. Jan Kowalski', 'Lecture Hall 3', '2027-03-17 14:00:00', '2027-03-17 16:00:00', 80, 'draft'
    UNION ALL SELECT 'm2.organizer1@eduevent.test', 'Conference',
           'Student Science Day 2027 (M2 sample)', 'Short talks by student research groups.',
           'Student Council', 'Main Auditorium', '2027-04-22 09:00:00', '2027-04-22 17:00:00', 200, 'published'
    UNION ALL SELECT 'm2.organizer1@eduevent.test', 'Hackathon',
           'Green Campus Hackathon (M2 sample)', '24-hour hackathon on sustainable campus ideas.',
           'IT Club', 'Innovation Hub', '2027-05-08 09:00:00', '2027-05-09 09:00:00', 60, 'published'
    UNION ALL SELECT 'm2.organizer1@eduevent.test', 'Workshop',
           'Docker basics (cancelled) (M2 sample)', 'Cancelled because the room was not available.',
           'Olivia Organizer', 'Lab B12', '2027-02-24 10:00:00', '2027-02-24 13:00:00', 25, 'cancelled'
    UNION ALL SELECT 'm2.organizer1@eduevent.test', 'Seminar',
           'Autumn colloquium 2026 (archived) (M2 sample)', 'Finished event kept for the history.',
           'Department Faculty', 'Lecture Hall 1', '2026-10-15 10:00:00', '2026-10-15 12:00:00', 100, 'archived'
    UNION ALL SELECT 'm2.organizer2@eduevent.test', 'Workshop',
           'Intro to UML (other organizer) (M2 sample)', 'Owned by organizer 2 – organizer 1 must not be able to change it.',
           'Oscar Organizer', 'Room C4', '2027-03-03 12:00:00', '2027-03-03 14:00:00', 40, 'draft'
) AS s
JOIN users u ON u.email = s.email
JOIN categories c ON c.name = s.category
WHERE NOT EXISTS (SELECT 1 FROM events e WHERE e.organizer_id = u.id AND e.title = s.title);
