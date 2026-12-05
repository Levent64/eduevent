# EduEvent Frontend (React + Vite)

Frontend application for EduEvent, implemented using React 18, Vite, and React Router v6.

## Getting Started

1. Install dependencies and create the local configuration:
   ```bash
   npm install
   cp .env.example .env
   ```
   `VITE_API_URL` in `.env` is the base URL of the backend API (default: `http://localhost:8080/api`).

2. Start the development server:
   ```bash
   npm run dev
   ```
   The application runs on `http://localhost:5173` and communicates with the backend API at `http://localhost:8080/api` (CORS is configured for this origin).

3. Run automated frontend tests:
   ```bash
   npm test
   ```

4. Build for production:
   ```bash
   npm run build
   ```

## Implemented Components (Module 3)

- `src/components/EventCatalog.jsx`: Main catalog view with responsive grid, loading skeletons, error/empty states, and search/filter synchronization.
- `src/components/EventCard.jsx`: Summary card for each event displaying category badge, title, schedule, venue, organizer, and seat availability.
- `src/components/EventSearch.jsx`: Debounced keyword search input with instant clear action.
- `src/components/EventFilters.jsx`: Filter sidebar supporting category, organizer, location, date range, seat availability, sorting, and clear-all actions.
- `src/components/EventDetails.jsx`: Full event view detailing schedule, presenter, location, organizer contact, capacity, and status, with graceful handling of 400, 403, and 404 errors.
- `src/api.js`: Centralized API client with `AbortController` cancellation to prevent race conditions during rapid filter adjustments.
