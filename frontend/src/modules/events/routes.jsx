import EventsDashboard from './pages/EventsDashboard.jsx';
import EventForm from './pages/EventForm.jsx';
import CategoriesPage from './pages/CategoriesPage.jsx';
import { EVENTS_PATHS } from './paths.js';
import './events.css';

/**
 * Module 2 pages, ready to be mounted in the shared App.jsx.
 * organizerRoutes need the organizer or admin role, adminRoutes the admin role
 * (wrap them in Module 1's <ProtectedRoute allowedRoles={...}> – see README.md).
 */
export const organizerRoutes = [
  { path: EVENTS_PATHS.dashboard, element: <EventsDashboard /> },
  { path: EVENTS_PATHS.create, element: <EventForm /> },
  { path: EVENTS_PATHS.edit(), element: <EventForm /> },
];

export const adminRoutes = [
  { path: EVENTS_PATHS.categories, element: <CategoriesPage /> },
];
