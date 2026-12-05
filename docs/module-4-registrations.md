# Module 4 – Participant registration and waiting list

Designer: Kairolla Aldiyar · backend `backend/src/Modules/Registrations` · tests `backend/tests/RegistrationTest.php`

Participants register for published events. If a seat is free they are **confirmed**, otherwise they join a
**FIFO waiting list**. A cancelled seat (or a higher capacity) goes automatically to the first person in the queue.
Module 4 owns the `registrations` table; the other modules only read it through `RegistrationQuery`.

## Quick start

```bash
cp .env.example .env                       # EVENTS_AUTH_MODE=mock (shared with Module 2)
docker compose down && rm -rf db/data      # only if the database already exists (re-runs db/init)
docker compose up -d --build
# sample participants and an event with 2 seats (id 90)
docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/seed/m4_sample_data.sql
```

Without recreating the database, add the table by hand:
`docker exec -i eduevent-db sh -c 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' < db/init/004_m4_registrations.sql`

Try the waiting list (mock login: the header `X-Mock-User` picks the account):

```bash
H='-H X-Mock-User:m4.participant1@eduevent.test'
curl -X POST $H http://localhost:8080/api/events/90/registrations        # 201 confirmed
curl -X POST -H X-Mock-User:m4.participant2@eduevent.test http://localhost:8080/api/events/90/registrations   # 201 confirmed
curl -X POST -H X-Mock-User:m4.participant3@eduevent.test http://localhost:8080/api/events/90/registrations   # 201 waitlisted, position 1
curl http://localhost:8080/api/events/90/seats                            # free_seats 0, waitlist_size 1
curl -X DELETE $H http://localhost:8080/api/registrations/1               # 200 cancelled -> user 3 is promoted
curl -H X-Mock-User:m4.participant3@eduevent.test http://localhost:8080/api/events/90/registrations/me   # confirmed
```

(`registrations/1` is the id returned by the first POST; use the id you got.)

## Status life cycle

```
(new) ──seat free──> Confirmed ──cancel──> Cancelled
  └────no seat────> Waitlisted ──promote──> Confirmed
                         └──────cancel────> Cancelled
```

* Only **Confirmed** holds a seat. Free seats = capacity − confirmed (FR7).
* The waiting list is ordered by `created_at` of the `waitlisted` rows (ties: id) → strict FIFO.
* **Cancelled is final.** Registering again creates a new registration at the end of the queue.
* A new user never jumps the queue: if people are waiting, the newcomer waits behind them even when a seat is free.
* A registration can be cancelled until the end, also after the event started. Registering needs a **published** event
  that **has not started**.
* A lower capacity never removes confirmed users; it only stops promotions until seats free up.

## REST API

All bodies are JSON. Registration JSON: `id, user_id, event_id, status, position, created_at`
(`position` = place in the queue, only for `waitlisted`, otherwise `null`). No e-mail is ever returned.

| Method | Path | Who | Success | Errors |
|---|---|---|---|---|
| POST | `/api/events/{id}/registrations` | participant | 201 registration (`confirmed` or `waitlisted`) | 400, 401, 403, 404, 409 |
| DELETE | `/api/registrations/{id}` | owner of the registration | 200 registration (`cancelled`) | 400, 401, 403, 404, 409 |
| GET | `/api/events/{id}/registrations/me` | participant | 200 my registration with `position` | 400, 401, 403, 404 |
| GET | `/api/users/me/registrations` | participant | 200 list (confirmed + waitlisted) | 401, 403 |
| GET | `/api/events/{id}/seats` | public | 200 `{capacity, confirmed, free_seats, waitlist_size}` | 400, 404 |
| GET | `/api/events/{id}/waiting-list` | organizer of the event, admin | 200 list in promotion order, each with `position` | 400, 401, 403, 404 |

| Code | Meaning |
|---|---|
| 400 | Malformed id |
| 401 | Not logged in |
| 403 | Role not allowed, or not your registration, or not the organizer of the event |
| 404 | Event (or draft event) / registration does not exist |
| 409 | Duplicate active registration · event not published or already started · registration already cancelled |

Checks run in this order: 404 → 403 → 409, so a user without rights learns nothing about a registration.
Errors use the Module 2 format `{ "error": "..." }`.

## Requirements → code

| Req. | Realized by |
|---|---|
| FR1 | `RegistrationController::register` (participants only) → `RegistrationService::register` (published, not started) |
| FR2 | `CapacityService::seatInfoFor` → `Confirmed` or `Waitlisted` |
| FR3 | `findActiveByUserAndEvent` in the service **and** `UNIQUE (user_id, event_id, active_flag)` in the database |
| FR4 | `RegistrationService::cancel` → status `cancelled` |
| FR5 | `WaitingListService::positionOf` / `queue` (users see `position`, organizers `GET …/waiting-list`) |
| FR6 | `WaitingListService::promoteNext` after a cancel; `onCapacityChanged` for a higher capacity |
| FR7 | `register` and `promoteNext` only confirm while `freeSeats() > 0`, inside one transaction |
| FR8 | `NotificationPublisherInterface::publish` after every status change (after the commit) |
| NFR1 | One transaction per request that first locks the event row (`SELECT … FOR UPDATE`), see "Concurrency" |
| NFR2 | `AuthGuardInterface::requireRole` in the controller; owner check in `cancel`; organizer check for the queue |
| NFR3 | A request touches one event row and a few indexed rows (`idx_registrations_event_status`) |
| NFR4 | Services depend on interfaces (`RegistrationRepositoryInterface`, `EventProviderInterface`, `NotificationPublisherInterface`) |
| NFR5 | New rules (e.g. a deadline) go into `RegistrationService::register`; no API change |

## Concurrency (NFR1)

`register`, `cancel`, `onCapacityChanged` and `onEventCancelled` all start a transaction and first read the event
with `SELECT … FOR UPDATE`. Requests for the same event therefore run one after another: the seat check, the insert
and the promotion cannot interleave, so confirmed never exceeds the capacity. After the lock, `cancel` reads the
registration again, so two simultaneous cancels cannot both free a seat. Notifications are sent after the commit.

The unit tests use fakes (no database), so this is checked by hand: start two terminals and send ~20 parallel
`POST /api/events/90/registrations` with different `X-Mock-User` accounts, then `GET /api/events/90/seats`
must show `confirmed` ≤ 2.

## Integration with other modules

| Module | How |
|---|---|
| M1 authorization | Uses the same `AuthGuardInterface` as Module 2 (`EventsModule::authGuard`). When M1 delivers its guard, it is replaced in that one place. Roles are `participant` / `organizer` / `admin`. |
| M2 events | Reads `events` (`status`, `starts_at`, `capacity`, `organizer_id`), never writes. **M2 must call** `RegistrationsModule::waitingListService($pdo)->onCapacityChanged($eventId)` after saving a new capacity and `->onEventCancelled($eventId)` after cancelling an event. |
| M3 catalogue | `RegistrationsModule::query($pdo)->getSeatInfo($eventId)` → free seats and waiting-list size (or `GET /api/events/{id}/seats`). |
| M5 calendar | `RegistrationQuery::getByUser($userId)` → confirmed registrations. |
| M6 attendance | `RegistrationQuery::getByEvent($eventId)` → confirmed participants. |
| M7 notifications | `NotificationPublisherInterface` (`registered`, `waitlisted`, `promoted`, `cancelled`). Until M7 exists, `NullNotificationPublisher` does nothing; replace it in `RegistrationsModule::notifier()`. |
| M8 reports | `RegistrationQuery` (read-only). |

## Tests

```bash
# unit tests (no database): registration, waiting list, promotion, callbacks, notifications, controller roles
docker exec eduevent-backend php /var/www/html/tests/RegistrationTest.php
```

## Code structure

```
backend/src/Modules/Registrations/
  bootstrap.php                autoloader for EduEvent\Modules\Registrations
  RegistrationsModule.php      wiring + routes (called from index.php) + entry points for other modules
  Controller/                  RegistrationController (HTTP only)
  Service/                     RegistrationService, CapacityService, WaitingListService, RegistrationQuery
  Repository/                  RegistrationRepository, EventProvider (+ interfaces) – the only SQL
  Model/                       Registration, RegistrationStatus, EventInfo, SeatInfo
  Notification/                NotificationPublisherInterface, NullNotificationPublisher
backend/tests/RegistrationTest.php
db/init/004_m4_registrations.sql   registrations table
db/seed/m4_sample_data.sql         sample participants + event with 2 seats, loaded by hand
```

Module 4 reuses from Module 2: `Auth/AuthGuardInterface`, `Auth/AuthUser`, `Exception/*`, `Http/Request`, `Model/EventStatus`.

## Decisions to confirm with the architects

1. **Reuse of Module 2 classes** (guard, exceptions, `Request`) to keep one error format and one login mock.
   If Module 1 moves them to a shared namespace, only the `use` lines change.
2. **Only participants register** (FR1). Organizers and admins can cancel their own registrations and see waiting lists.
3. **`registrations` table** is new (`004_m4_registrations.sql`); `001_schema.sql` is untouched. Needs MySQL 8 (generated column).
4. **Callbacks for Module 2** (`onCapacityChanged`, `onEventCancelled`) have to be called by Module 2's `EventService`;
   Module 4 does not edit Module 2's code.
5. **Draft events** answer 404 (hidden from participants); cancelled / archived / started events answer 409.
