-- EduEvent – Module 4 (participant registration and waiting list)
-- Creates the registrations table. Module 4 is the only writer of this table.
--
-- Runs automatically on the first start of MySQL (fresh db/data).
-- On an existing database run it once by hand:
--   docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/init/004_m4_registrations.sql
-- Safe to run more than once.
--
-- Rules enforced by the database as a second line of defence:
--  * FR3  one ACTIVE registration per user and event: MySQL has no partial unique index, so the generated
--         column active_flag is 1 while the registration is confirmed/waitlisted and NULL when it is cancelled.
--         UNIQUE (user_id, event_id, active_flag) therefore rejects a second active row, but allows any number
--         of cancelled rows (NULLs are never equal in a unique key).
--  * FR5  waiting-list order = created_at (microseconds) of the 'waitlisted' rows, ties broken by id.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS registrations (
    id          INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    event_id    INT UNSIGNED NOT NULL,
    status      ENUM('confirmed', 'waitlisted', 'cancelled') NOT NULL,
    created_at  TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    updated_at  TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
    active_flag TINYINT UNSIGNED GENERATED ALWAYS AS (IF(status = 'cancelled', NULL, 1)) STORED,
    CONSTRAINT fk_registrations_user  FOREIGN KEY (user_id)  REFERENCES users(id),
    CONSTRAINT fk_registrations_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    UNIQUE KEY uq_registrations_one_active (user_id, event_id, active_flag),
    INDEX idx_registrations_event_status (event_id, status, created_at, id),
    INDEX idx_registrations_user_status (user_id, status)
) ENGINE=InnoDB;
