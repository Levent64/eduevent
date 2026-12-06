// URL paths of the Module 4 pages.
export const REGISTRATIONS_PATHS = {
  mine: '/my-registrations',
  waitingList: (id = ':id') => `/organizer/events/${id}/waiting-list`,
};
