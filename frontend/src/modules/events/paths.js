// URL paths of the Module 2 pages (change here if the team picks other URLs).
export const EVENTS_PATHS = {
  dashboard: '/organizer/events',
  create: '/organizer/events/new',
  edit: (id = ':id') => `/organizer/events/${id}/edit`,
  categories: '/admin/categories',
};
