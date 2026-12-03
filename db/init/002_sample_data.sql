-- EduEvent: Sample seed data for development and testing (Module 3)
-- Uses the schema defined in 001_schema.sql without any schema modifications.

SET NAMES utf8mb4;

-- Seed users if not already present
INSERT INTO users (id, role_id, email, password_hash, first_name, last_name) VALUES
(1, 1, 'admin@eduevent.edu', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'System', 'Admin'),
(2, 2, 'prof.smith@eduevent.edu', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'John', 'Smith'),
(3, 2, 'dr.taylor@eduevent.edu', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'Elena', 'Taylor'),
(4, 2, 'organizer.marcus@eduevent.edu', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'Marcus', 'Vance'),
(5, 3, 'student.alice@eduevent.edu', '$2y$10$e8w.K2JqJbFf2mZg3y.5..H8XyQ0n6yYvYwZbV1jU1w4sF8vB5G6a', 'Alice', 'Johnson')
ON DUPLICATE KEY UPDATE email=VALUES(email);

-- Seed sample events
INSERT INTO events (id, organizer_id, category_id, title, description, presenter, venue, starts_at, ends_at, capacity, status) VALUES
(1, 3, 1, 'AI & Machine Learning Symposium 2026', 'Comprehensive symposium covering state-of-the-art advances in deep learning, neural architectures, and ethical artificial intelligence in academic research.', 'Dr. Yoshua Bengio', 'Main Auditorium, Campus Central', '2026-11-15 09:00:00', '2026-11-15 17:00:00', 250, 'published'),
(2, 2, 2, 'Full-Stack Web Development with React & PHP', 'Hands-on workshop building production-grade web applications with modern React frontends and robust PHP REST API backends.', 'Alex Turner, Senior Architect', 'Computer Science Lab B12', '2026-11-20 14:00:00', '2026-11-20 18:00:00', 35, 'published'),
(3, 3, 3, 'Quantum Computing and Cryptography', 'Advanced seminar exploring post-quantum encryption algorithms and quantum error mitigation in scientific applications.', 'Prof. David Deutsch', 'Physics Lecture Hall 3', '2026-12-05 10:00:00', '2026-12-05 12:30:00', 80, 'published'),
(4, 4, 4, 'EduHacks 2026: University Hackathon', '36-hour university hackathon focused on sustainable education technologies, collaboration tools, and accessibility in higher learning.', 'Hackathon Organizing Committee', 'Student Innovation Hub', '2026-12-12 08:00:00', '2026-12-13 20:00:00', 120, 'published'),
(5, 4, 2, 'Cloud-Native Microservices Architecture', 'Virtual workshop covering containerization, Kubernetes orchestration, and resilient microservice design patterns.', 'Sarah Connor, Cloud Specialist', 'Online (Zoom Room Alpha)', '2026-12-18 13:00:00', '2026-12-18 16:30:00', 100, 'published'),
(6, 2, 2, 'Data Science with Python Masterclass', 'Intensive crash course in scientific computing with NumPy, pandas, and matplotlib.', 'Dr. Sarah Connor', 'Computer Science Lab B12', '2026-11-25 10:00:00', '2026-11-25 13:00:00', 0, 'published'),
(7, 2, 3, 'Past Event: Annual Spring Research Colloquium 2026', 'Archive of university spring colloquium presentations and peer reviews.', 'Department Faculty', 'Main Auditorium, Campus Central', '2026-05-10 09:00:00', '2026-05-10 16:00:00', 150, 'published'),
(8, 3, 1, 'Draft Event: Future Robotics Expo', 'Unreleased planning draft for upcoming 2027 robotics expo.', 'Robotics Lab', 'Engineering Hall', '2027-01-15 09:00:00', '2027-01-16 18:00:00', 300, 'draft'),
(9, 4, 2, 'Archived Event: Legacy Systems Migration 2025', 'Historical internal training session.', 'IT Support', 'Lab C4', '2025-09-01 10:00:00', '2025-09-01 12:00:00', 40, 'archived')
ON DUPLICATE KEY UPDATE title=VALUES(title);
