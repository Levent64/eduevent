import { apiRequest } from './client.js';

// Module 2 event endpoints (see docs/module-2-events.md)

export function listMyEvents({ status = '', scope = 'mine' } = {}) {
  const params = new URLSearchParams();
  if (status) params.set('status', status);
  if (scope === 'all') params.set('scope', 'all');
  const query = params.toString();
  return apiRequest('GET', `/api/organizer/events${query ? `?${query}` : ''}`);
}

export const getEvent = (id) => apiRequest('GET', `/api/organizer/events/${id}`);
export const createEvent = (data) => apiRequest('POST', '/api/events', data);
export const updateEvent = (id, data) => apiRequest('PUT', `/api/events/${id}`, data);
export const deleteEvent = (id) => apiRequest('DELETE', `/api/events/${id}`);

/** action: 'publish' | 'cancel' | 'archive' */
export const changeEventStatus = (id, action) => apiRequest('POST', `/api/events/${id}/${action}`);
