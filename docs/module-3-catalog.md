# Module 3: Event Catalog, Search and Filtering

## 1. Overview
Module 3 implements the public-facing event catalog for EduEvent, allowing prospective attendees and academic members to discover, search, filter, and review details of published university events.

---

## 2. Implemented Features

### A. Event Catalog
- **Grid Layout**: Responsive card grid supporting desktop (3 columns), tablet (2 columns), and mobile (1 column) layouts.
- **Summary Cards (`EventCard`)**:
  - Event title and short description snippet.
  - Category badge with distinctive color coding per category.
  - Date and time formatting using localized date strings.
  - Venue / Location information.
  - Coordinator / Organizer name.
  - Seat availability badge (Available seats vs. Sold out).
- **Public Visibility Enforcement**: Only events with `status = 'published'` are exposed. Draft and archived events are strictly excluded from catalog queries on the backend.
- **Robust UI States**:
  - Loading state with animated skeleton cards.
  - Empty state with guidance when no events match the active search/filters.
  - Error state with descriptive error messages and a "Try Again" retry action.
  - Active filter tags allowing one-click removal of individual filters or clearing all at once.

### B. Search Functionality
- **Keyword Search**: Case-insensitive matching across event `title` and `description` using SQL parameterized `LIKE` queries.
- **Whitespace Handling**: Automatically trims leading and trailing whitespace. Empty or whitespace-only inputs are handled gracefully by returning all published events.
- **Debounced Input**: Frontend `EventSearch` component debounces input by 300ms to eliminate redundant API requests during fast typing.
- **SQL Injection Safety**: User inputs are strictly bound using PDO prepared statements with unique named parameters.

### C. Filtering
All filters work individually and in combination without unexpectedly resetting other active filters:
1. **Category**: Filter by category ID (`category_id`) or category name (`category`).
2. **Organizer**: Filter by organizer ID (`organizer_id`) or organizer name (`organizer`).
3. **Location / Venue**: Filter by venue name (`location` or `venue`).
4. **Seat Availability**:
   - `available=1`: Filters events where `capacity > 0`.
   - `available=0`: Filters events where `capacity = 0` (sold out).
5. **Date & Date Range**:
   - `date_from`: Events starting on or after `YYYY-MM-DD 00:00:00`.
   - `date_to`: Events starting on or before `YYYY-MM-DD 23:59:59`.
   - Backend validates date format and enforces `date_from <= date_to` (returns HTTP 400 with an informative error message if inverted).

### D. Sorting
Sort parameter (`sort`) is validated on the backend against a strict allowlist:
- `upcoming` (Default): Upcoming events (`starts_at >= NOW()`) ordered earliest first, followed by past events.
- `date_asc`: Chronological order (`starts_at ASC`).
- `date_desc`: Reverse chronological order (`starts_at DESC`).
- `title_asc`: Alphabetical order by title (`title ASC`).
- `title_desc`: Reverse alphabetical order by title (`title DESC`).

### E. Event Details (`/events/:id`)
- Displays title, full multi-paragraph description, category, status, schedule, venue, keynote presenter, and organizer contact email.
- Displays hall capacity and availability status.
- Differentiates response codes:
  - **HTTP 400 Bad Request**: Malformed or non-numeric event ID.
  - **HTTP 404 Not Found**: Event ID does not exist in the database.
  - **HTTP 403 Forbidden**: Event exists but is in `draft` or `archived` status (inaccessible to unauthenticated public catalog viewers).

---

## 3. API Endpoints

### `GET /api/events`
List published events matching search, filter, and sorting criteria.

| Parameter | Type | Description | Example |
|---|---|---|---|
| `q` or `search` | string | Keyword search matching title or description | `q=machine+learning` |
| `category_id` | integer | Filter by category ID | `category_id=1` |
| `category` | string | Filter by category name | `category=Workshop` |
| `organizer_id` | integer | Filter by user ID of organizer | `organizer_id=2` |
| `organizer` | string | Filter by organizer full/first/last name | `organizer=Taylor` |
| `location` | string | Filter by venue name substring | `location=Auditorium` |
| `available` | string | Filter seat availability (`1` = has seats, `0` = sold out) | `available=1` |
| `date_from` | string | Filter start date from (`YYYY-MM-DD`) | `date_from=2026-11-01` |
| `date_to` | string | Filter start date until (`YYYY-MM-DD`) | `date_to=2026-12-31` |
| `sort` | string | Sorting order (`upcoming`, `date_asc`, `date_desc`, `title_asc`, `title_desc`) | `sort=date_asc` |

**Example Response (200 OK):**
```json
[
  {
    "id": 1,
    "title": "AI & Machine Learning Symposium 2026",
    "description": "Comprehensive symposium covering state-of-the-art advances in deep learning...",
    "presenter": "Dr. Yoshua Bengio",
    "venue": "Main Auditorium, Campus Central",
    "starts_at": "2026-11-15 09:00:00",
    "ends_at": "2026-11-15 17:00:00",
    "capacity": 250,
    "status": "published",
    "category_id": 1,
    "category": "Conference",
    "organizer_id": 3,
    "organizer": "Elena Taylor",
    "organizer_email": "dr.taylor@eduevent.edu",
    "available_seats": 250,
    "has_available_seats": true
  }
]
```

### `GET /api/events/{id}`
Retrieve full details for a single published event.

- **Status 200 OK**: Event found and published.
- **Status 400 Bad Request**: Malformed ID parameter (`{"error": "Invalid event ID"}`).
- **Status 403 Forbidden**: Event is draft or archived (`{"error": "This event is not publicly accessible"}`).
- **Status 404 Not Found**: Event ID does not exist (`{"error": "Event not found"}`).

### `GET /api/categories`
Returns all categories sorted alphabetically for populating filter dropdowns.

### `GET /api/organizers`
Returns distinct organizers who currently have published events (`id`, `name`, `email`).

### `GET /api/locations`
Returns distinct venue strings from published events.

---

## 4. Database Schema Dependencies
The implementation reuses the existing schema in `db/init/001_schema.sql`:
- **`events`**: `id`, `organizer_id`, `category_id`, `title`, `description`, `presenter`, `venue`, `starts_at`, `ends_at`, `capacity`, `status`.
- **`categories`**: `id`, `name`.
- **`users`**: `id`, `first_name`, `last_name`, `email`.
- **Foreign Keys**: `events.category_id -> categories.id`, `events.organizer_id -> users.id`.
- Queries join `categories` and `users` in a single SQL statement, completely avoiding N+1 queries.

---

## 5. How to Run and Test

### 1. Database & Backend
```bash
# Start containers
docker compose up -d

# Run backend automated test suite (23 assertions)
docker exec eduevent-backend php /var/www/html/tests/EventCatalogTest.php

# PHP syntax verification
docker exec eduevent-backend php -l /var/www/html/public/index.php
docker exec eduevent-backend php -l /var/www/html/src/EventCatalogService.php
```

### 2. Frontend
```bash
cd frontend

# Install dependencies
npm install

# Run frontend tests
npm test

# Build for production
npm run build

# Start local development server
npm run dev
```

---

## 6. Known Limitations & Dependencies on Other Modules
1. **Module 4 (Registrations & Ticket Availability)**:
   - Registration tables (`registrations`, `tickets`) have not yet been implemented in the schema.
   - Consequently, seat availability in Module 3 is currently evaluated based on total event capacity (`capacity > 0`). When Module 4 implements participant registration, `available_seats` can be updated to `capacity - COUNT(registrations.id)` without altering the Module 3 frontend contract.
2. **Module 2 (Event Management CRUD)**:
   - Creation, editing, and publishing transitions of events belong to Module 2. Module 3 consumes events created and published by Module 2.
3. **Module 1 (User Authentication)**:
   - Module 3 functions in public view mode for unauthenticated visitors. When Module 1 is merged, authenticated organizers will see an extended view through their respective dashboard routes.
