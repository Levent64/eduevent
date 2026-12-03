# EduEvent

A system for managing academic educational and scientific events.
Project for the Software Engineering laboratory 2026/2027.

**Scope: modules 1 to 3** (user management and authorization, event management, event catalog / search / filtering).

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

1. Copy the configuration: `cp .env.example .env`, then change the passwords.
2. Start the backend and the database: `docker compose up -d --build`
3. Check the API: http://localhost:8080/api/health should return `{"status":"ok"}`
4. phpMyAdmin: http://localhost:8081
5. Frontend: see `frontend/README.md`

To recreate the database from scratch: `docker compose down && rm -rf db/data && docker compose up -d`.

## Git workflow

- `main` is protected: all changes go through pull requests reviewed by at least one person.
- Branch naming: `feature/<module>-<topic>` (e.g. `feature/m1-login`).
- Clear commit messages, one topic per commit (the commit history is part of the deliverables).
- The backlog and tasks are tracked with GitHub Issues / Projects.

## Security (module 1)

- Passwords are hashed with `password_hash()` / `password_verify()`.
- SQL queries only go through PDO with prepared statements.
- Role-based access control (admin, organizer, participant) is enforced on the backend for every protected route.
- Never commit `.env`.

## Module 2 – Event management

Endpoints, status rules, test commands and the development login (`EVENTS_AUTH_MODE=mock`)
are described in [`docs/module-2-events.md`](docs/module-2-events.md).
