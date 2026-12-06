// Module 4 – calls to the registration endpoints (see docs/module-4-registrations.md).
// Reuses Module 2's fetch wrapper: same base URL (VITE_API_URL) and same Module 1 token.
import { apiRequest, ApiError, describeError } from '../../events/api/client.js';

export { ApiError, describeError };

/** Public: { capacity, confirmed, free_seats, waitlist_size } */
export const getSeats = (eventId) => apiRequest('GET', `/events/${eventId}/seats`);

/** Participant: my active registration for an event, or null when there is none (404). */
export async function getMyRegistration(eventId) {
  try {
    return await apiRequest('GET', `/events/${eventId}/registrations/me`);
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) return null;
    throw error;
  }
}

/** Participant: register (201 "confirmed" if a seat is free, otherwise "waitlisted"). */
export const register = (eventId) => apiRequest('POST', `/events/${eventId}/registrations`);

/** Owner of the registration: cancel it (a freed seat goes to the first person waiting). */
export const cancelRegistration = (registrationId) => apiRequest('DELETE', `/registrations/${registrationId}`);

/** Participant: all my confirmed and waitlisted registrations. */
export const listMyRegistrations = () => apiRequest('GET', '/users/me/registrations');

/** Organizer of the event or admin: the waiting list in promotion order. */
export const getWaitingList = (eventId) => apiRequest('GET', `/events/${eventId}/waiting-list`);
