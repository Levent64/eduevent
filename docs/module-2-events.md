# Module 2 – Event management

Designers group 1 · backend `backend/src/Modules/Events` · frontend `frontend/src/modules/events`

Organizers create, edit, publish, cancel, archive and delete their events;
administrators can act on any event and manage the categories. Module 2 owns the
`events` and `categories` tables; the catalogue (Module 3) only reads them.

## Quick start

```bash
cp .env.example .env                      # contains EVENTS_AUTH_MODE=mock (see "Authentication")
docker compose down && rm -rf db/data      # only if the database already exists (re-runs db/init)
docker compose up -d --build
# sample accounts and events for Module 2
docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/seed/m2_sample_data.sql
curl http://localhost:8080/api/organizer/events
```

Without recreating the database, the new status can be added by hand:
`docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/init/003_m2_event_status.sql`

## Status life cycle (FR-E2, FR-E4)

```
Draft ──publish──> Published ──archive──> Archived
  │                    └──────cancel────> Cancelled
  └─ delete (only drafts)
```

* A new event is always a **draft**.
* Draft and published events can be edited; cancelled and archived events are read-only.
* Only drafts can be deleted; a published event is cancelled or archived instead.
* Publishing validates the stored event again (e.g. the start date must still be in the future).
* The catalogue shows only `status = 'published'`, so cancel / archive hides an event there.

## REST API

All bodies are JSON. Event JSON uses the same field names as the Module 3 catalogue
(`id, title, description, presenter, venue, starts_at, ends_at, capacity, status,
category_id, category, organizer_id, organizer, created_at, updated_at`) plus
`allowed_transitions`, `editable`, `deletable` for the UI. No e-mail is ever returned.

| Method | Path | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/api/organizer/events?status=&scope=mine\|all` | organizer, admin (`scope=all`: admin) | 200 list | 400, 401, 403 |
| GET | `/api/organizer/events/{id}` | owner, admin | 200 event (any status, for the edit form) | 400, 401, 403, 404 |
| POST | `/api/events` | organizer, admin | 201 event (draft) | 400, 401, 403, 422 |
| PUT | `/api/events/{id}` | owner, admin | 200 event | 400, 401, 403, 404, 409, 422 |
| DELETE | `/api/events/{id}` | owner, admin – drafts only | 204 | 400, 401, 403, 404, 409 |
| POST | `/api/events/{id}/publish` | owner, admin | 200 event | 401, 403, 404, 409, 422 |
| POST | `/api/events/{id}/cancel` | owner, admin | 200 event | 401, 403, 404, 409 |
| POST | `/api/events/{id}/archive` | owner, admin | 200 event | 401, 403, 404, 409 |
| GET | `/api/categories` | public | 200 `[{id, name}]` by name | – |
| POST | `/api/categories` | admin | 201 `{id, name}` | 400, 401, 403, 409, 422 |
| PUT | `/api/categories/{id}` | admin | 200 `{id, name}` | 400, 401, 403, 404, 409, 422 |
| DELETE | `/api/categories/{id}` | admin – only if unused | 204 | 400, 401, 403, 404, 409 |

`GET /api/events` and `GET /api/events/{id}` are the public catalogue (Module 3).

### Request body for POST / PUT `/api/events`

```json
{
  "title": "Git for beginners",
  "description": "Branches, commits and pull requests",
  "presenter": "Dr. Smith",
  "venue": "Room A1",
  "starts_at": "2027-03-10 10:00",
  "ends_at": "2027-03-10 12:00",
  "capacity": 30,
  "category_id": 2
}
```

PUT replaces all editable fields (send the whole object). Dates may be
`YYYY-MM-DD HH:MM[:SS]` or the `YYYY-MM-DDTHH:MM` format of `<input type="datetime-local">`.

### Errors

```json
{ "error": "The data is invalid.", "errors": { "starts_at": "The start date cannot be in the past." } }
```

| Code | Meaning |
|---|---|
| 400 | Malformed request: invalid JSON, invalid id, unknown `status` / `scope` value |
| 401 | Not logged in |
| 403 | Role not allowed, or not the owner of the event |
| 404 | Event / category does not exist |
| 409 | Valid request, but the current state forbids it (status rule, category in use, duplicate category name) |
| 422 | Invalid data; `errors` has one message per field |

Checks run in this order: 404 → 403 → 409 → 422, so a user without rights learns nothing about an event.

### Validation (FR-E7)

* `title` (≤ 200), `venue` (≤ 200), `starts_at`, `ends_at`, `capacity`, `category_id` are required; `description`, `presenter` (≤ 150) optional.
* Dates are parsed strictly – `2026-02-30` or `2026-13-45` are rejected, not rolled over.
* `ends_at` > `starts_at`; `capacity` is a whole number from 1 to 100 000; the category must exist.
* `starts_at` must not be in the past when an event is created, when its start date is changed, and when it is published.
  Other fields of a running event can still be corrected.

## Authentication

Module 2 depends only on `Auth/AuthGuardInterface` (`currentUser()`, `requireRole()`).

| `EVENTS_AUTH_MODE` | Guard | Use |
|---|---|---|
| `session` (default) | `SessionAuthGuard` – user id from `$_SESSION['user_id']`, role from `users` / `roles` | production, once Module 1's login exists |
| `mock` | `MockAuthGuard` – acts as the account in `EVENTS_MOCK_USER`; header `X-Mock-User: <e-mail>` switches the account (`none` = not logged in) | development and API tests **only** |

When Module 1 is merged, `EventsModule::authGuard()` returns an adapter around their AuthGuard and nothing else changes.

Sample accounts (`db/seed/m2_sample_data.sql`, password `password123`):
`m2.organizer1@eduevent.test`, `m2.organizer2@eduevent.test`, `m2.admin@eduevent.test`, `m2.participant@eduevent.test`.

## Tests

```bash
# unit tests (no database): validator, status rules, service with fake repositories – 27 tests
docker exec eduevent-backend php /var/www/html/tests/EventManagementTest.php

# API tests: 42 requests / 58 assertions (needs EVENTS_AUTH_MODE=mock + sample data)
npx newman run docs/postman/m2-event-management.postman_collection.json
```

The collection can also be imported into Postman and run with the Collection Runner.

## Code structure

```
backend/src/Modules/Events/
  bootstrap.php            autoloader for EduEvent\Modules\Events
  EventsModule.php         wiring + route registration (called from index.php)
  Auth/                    AuthGuardInterface, AuthUser, SessionAuthGuard, MockAuthGuard
  Controller/              EventController, CategoryController (HTTP only)
  Service/EventService.php business rules: ownership, status life cycle
  Validation/              EventValidator (FR-E7)
  Repository/              EventRepository, CategoryRepository (+ interfaces) – the only SQL
  Model/                   Event, EventStatus, EventData, Category
  Exception/               400 / 401 / 403 / 404 / 409 / 422
frontend/src/modules/events/   pages, components, API calls, CSS (see its README)
db/init/003_m2_event_status.sql   adds the 'cancelled' status
db/seed/m2_sample_data.sql        sample data, loaded by hand
```

## Decisions to confirm with the architects

1. **`cancelled` status.** `001_schema.sql` has no `cancelled`, but FR-E2 requires it → added in a separate
   `003_m2_event_status.sql` (001 untouched to avoid conflicts). Module 3 is not affected (it lists only `published`).
2. **`GET /api/categories`.** Owned by Module 2 in the architecture, but Module 3 (PR #1) also defined it.
   Both returned `[{id, name}]` ordered by name; when merging main, the Module 3 handler was removed from
   `index.php` and the route is served by Module 2. The Module 3 frontend and tests are unchanged and still pass.
3. **Catalogue paths.** The architecture planned `/api/catalog/events`; Module 3 uses `GET /api/events`.
   Module 2 only uses POST / PUT / DELETE on `/api/events…`, so there is no route clash either way.
4. **AuthGuard.** Module 1 has no working AuthGuard yet → own interface + mock. Assumed session key: `$_SESSION['user_id']`.
5. **Extra endpoint** `GET /api/organizer/events/{id}` – the edit form needs drafts, which the public catalogue hides.
6. **CORS.** For a session cookie from the React dev server, `index.php` will need
   `Access-Control-Allow-Credentials: true` (shared file, left to Module 1 / architects).
7. **Tests** follow the Module 3 style (plain PHP, no Composer); PHPUnit can be added later without changing the code.
