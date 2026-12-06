# EduEvent

A system for managing academic educational and scientific events.
Project for the Software Engineering laboratory 2026/2027.

**Scope: modules 1 to 4**

| Module | Topic |
|---|---|
| 1 | Users, login and authorization (admin / organizer / participant) |
| 2 | Event management (create, edit, publish, cancel, categories) |
| 3 | Event catalog, search and filtering |
| 4 | Participant registration and waiting list |

## How it works

```
Browser (React, :5173)  ──/api/...──>  PHP API (Apache, :8080)  ──PDO──>  MySQL 8 (:3307)
```

- **One API, one router.** `backend/public/index.php` creates a single `EduEvent\Router` and every module registers its
  routes on it (Module 1 directly, Modules 2 and 4 through `EventsModule` / `RegistrationsModule`).
- **One login for everything.** `POST /api/login` returns a signed token. The frontend stores it and sends
  `Authorization: Bearer <token>` on every call. Modules 2 and 4 read the logged-in user from that same token
  (`TokenAuthGuard`).
- **Roles.** `participant` (default at sign-up) can browse and register; `organizer` can create and manage their own
  events; `admin` can do everything.
- **Event life cycle.** `draft` → `published` → `cancelled` / `archived`. Only **published** events appear in the catalog.
- **Registration (Module 4).** A participant registers for a published event. If a seat is free they are **Confirmed**,
  otherwise **Waitlisted** (first in, first out). When someone cancels, the first person in the waiting list is
  promoted automatically.
- **Frontend.** One React app, one page set per module (`frontend/src/modules/...`), a shared navbar and a single API
  base URL (`VITE_API_URL`).

Typical user journey: sign up → log in → browse the catalog → open an event → **Register** → see it in
**My registrations** → **Cancel** if needed. An organizer creates an event in **My events**, clicks **Publish**, and can
open the event's **Waiting list**.

## Tech stack

| Layer | Technology |
|---|---|
| Frontend | React (Vite) |
| Backend | Plain PHP 8.3 (PDO), JSON REST API |
| Database | MySQL 8 |
| Environment | Docker Compose |

## Repository structure

```
backend/    PHP API (public/ = entry point, src/ = code)
frontend/   React application
db/init/    SQL scripts run on the first start of MySQL
docs/       Documentation deliverables (UML, mockups, tests, report)
```

## Getting started

Requirements: Docker with Docker Compose, and Node.js 20.19 or newer (`node -v`; Node 22 recommended).

1. Copy the configuration: `cp .env.example .env`, then change the passwords and set a long random `AUTH_SECRET`.
2. Start the backend and the database: `docker compose up -d --build`
3. Wait about 40 seconds (MySQL initializes on the first start), then check the API:
   http://localhost:8080/api/health should return `{"status":"ok"}`
4. Start the frontend:
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
5. Open **http://localhost:5173** (use `localhost`, not `127.0.0.1`: the backend CORS only allows `localhost:5173`).
6. phpMyAdmin (optional): http://localhost:8081

Log in as the development admin (`admin@eduevent.local` / `Admin123!`) or register a new participant.
More about the frontend: `frontend/README.md`.

### Quick demo (waiting list)

1. As admin, open **My events**, create an event with **1 seat**, then click **Publish**.
2. Register two participant accounts. The first clicks **Register** → *Confirmed*; the second → *Waitlisted*.
3. The first participant clicks **Cancel** (in the event page or in **My registrations**): the second one becomes *Confirmed*.
4. As organizer/admin, open the event's **Waiting list** to see the queue.

### Stop

`Ctrl+C` in the frontend terminal, then `docker compose down`.

To recreate the database from scratch: `docker compose down && rm -rf db/data && docker compose up -d`.

Troubleshooting (Linux): if `curl http://localhost:8080/api/health` gives `403 Forbidden ... unable to read htaccess`, or the
`db` logs show `ls: cannot open directory '/docker-entrypoint-initdb.d/': Permission denied`, the project folder is not
readable by the container users (folders in `rwxrwx---`). Set `DOCKER_UID=$(id -u)` and `DOCKER_GID=$(id -g)` in `.env`, then
`docker compose down && sudo rm -rf db/data && docker compose up -d --build`.
Other common problems: `port is already allocated` (another container uses 8080: `docker ps`, then stop it);
`Connection refused` right after start (MySQL is still initializing: wait about 40 seconds);
an event you created is not in the catalog (it is still a *draft*: click **Publish**).

## API (module 1)

Protected routes expect the token returned by login: `Authorization: Bearer <token>`.

| Method | Route | Access |
|---|---|---|
| POST | `/api/users` | Public. Registers a participant, returns `token` + `user` |
| POST | `/api/login` | Public. Returns `token` + `user` |
| GET | `/api/me` | Logged-in user |
| GET | `/api/users` | Admin |
| GET | `/api/users/{id}` | Admin, or the user themselves |
| PUT | `/api/users/{id}` | Admin, or the user themselves (`first_name`, `last_name`, `email`). Changing `role` is admin-only. `409` if the email is taken |
| DELETE | `/api/users/{id}` | Admin |

A development admin is seeded by `db/init/006_m1_dev_admin.sql`: `admin@eduevent.local` / `Admin123!`.

Tests: `docker compose exec backend php tests/UserApiTest.php`

## Git workflow

- `main` is protected: all changes go through pull requests reviewed by at least one person.
- Branch naming: `feature/<module>-<topic>` (e.g. `feature/m1-login`).
- Clear commit messages, one topic per commit (the commit history is part of the deliverables).
- The backlog and tasks are tracked with GitHub Issues / Projects.

## Security (module 1)

- Passwords are hashed with `password_hash()` / `password_verify()`.
- SQL queries only go through PDO with prepared statements.
- Login returns a signed token (HS256, 8 hours) and the user's role is re-read from the database on every request.
- Role-based access control (admin, organizer, participant) is enforced on the backend for every protected route.
- Never commit `.env`.

## Module 2 – Event management

Endpoints, status rules, test commands and the development login (`EVENTS_AUTH_MODE=mock`)
are described in [`docs/module-2-events.md`](docs/module-2-events.md).

## Module 3 – Event catalog

Search, filters and the public catalog are described in [`docs/module-3-catalog.md`](docs/module-3-catalog.md).

## Module 4 – Registration and waiting list

| Method | Route | Access |
|---|---|---|
| POST | `/api/events/{id}/registrations` | Logged-in user. `201` confirmed or waitlisted (with position) |
| DELETE | `/api/registrations/{id}` | Owner of the registration only. Promotes the first waitlisted person |
| GET | `/api/events/{id}/registrations/me` | Logged-in user. `404` if not registered |
| GET | `/api/users/me/registrations` | Logged-in user |
| GET | `/api/events/{id}/seats` | Public. Free seats and waiting-list size |
| GET | `/api/events/{id}/waiting-list` | Organizer of the event / admin |

Frontend pages: registration panel on the event page, **My registrations** (`/my-registrations`) and
**Waiting list** (`/organizer/events/:id/waiting-list`). Details, status life cycle and tests are in
[`docs/module-4-registrations.md`](docs/module-4-registrations.md).
