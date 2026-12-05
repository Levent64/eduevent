import { apiRequest } from './client.js';

// Module 2 event endpoints (see docs/module-2-events.md)

export function listMyEvents({ status = '', scope = 'mine' } = {}) {
  const params = new URLSearchParams();
  if (status) params.set('status', status);
  if (scope === 'all') params.set('scope', 'all');
  const query = params.toString();
  return apiRequest('GET', `/organizer/events${query ? `?${query}` : ''}`);
}

export const getEvent = (id) => apiRequest('GET', `/organizer/events/${id}`);
export const createEvent = (data) => apiRequest('POST', '/events', data);
export const updateEvent = (id, data) => apiRequest('PUT', `/events/${id}`, data);
export const deleteEvent = (id) => apiRequest('DELETE', `/events/${id}`);

/** action: 'publish' | 'cancel' | 'archive' */
export const changeEventStatus = (id, action) => apiRequest('POST', `/events/${id}/${action}`);
