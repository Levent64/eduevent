-- EduEvent – Module 2 (event management)
-- Adds the 'cancelled' status required by FR-E2:
--   Draft -> Published -> Archived, and Published -> Cancelled.
-- 001_schema.sql only defines draft / published / archived.
--
-- Runs automatically on the first start of MySQL (fresh db/data).
-- On an existing database run it once by hand:
--   docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/init/003_m2_event_status.sql
-- Safe to run more than once.
--
-- Module 3 is not affected: the catalogue only lists status = 'published'.

ALTER TABLE events
    MODIFY status ENUM('draft', 'published', 'cancelled', 'archived') NOT NULL DEFAULT 'draft';
