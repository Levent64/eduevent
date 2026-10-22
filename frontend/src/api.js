/**
 * Centralized API client for EduEvent
 * Handles request construction, cancellation, and consistent error reporting.
 */

const API_BASE = (typeof import.meta !== 'undefined' && import.meta.env && import.meta.env.VITE_API_URL) || (
  typeof window !== 'undefined' && window.location && window.location.port === '5173'
    ? 'http://localhost:8080/api'
    : '/api'
);

/**
 * Custom API Error carrying HTTP status code and server message.
 */
export class ApiError extends Error {
  constructor(message, status, data = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.data = data;
  }
}

async function request(endpoint, options = {}) {
  const url = `${API_BASE}${endpoint}`;
  try {
    const res = await fetch(url, {
      headers: {
        'Accept': 'application/json',
        ...(options.headers || {}),
      },
      ...options,
    });

    let data;
    const contentType = res.headers.get('content-type');
    if (contentType && contentType.includes('application/json')) {
      data = await res.json();
    } else {
      data = await res.text();
    }

    if (!res.ok) {
      const message = (data && typeof data === 'object' && data.error)
        ? data.error
        : `Request failed with status ${res.status}`;
      throw new ApiError(message, res.status, data);
    }

    return data;
  } catch (err) {
    if (err.name === 'AbortError') {
      throw err; // Let caller recognize intentional cancellation
    }
    if (err instanceof ApiError) {
      throw err;
    }
    throw new ApiError(err.message || 'Network error occurred while connecting to API server', 0);
  }
}

/**
 * Fetch published events with search, filtering, and sorting parameters.
 * @param {Record<string, string|number>} params
 * @param {AbortSignal} [signal]
 */
export async function fetchEvents(params = {}, signal = null) {
  const searchParams = new URLSearchParams();

  for (const [key, val] of Object.entries(params)) {
    if (val !== undefined && val !== null && String(val).trim() !== '') {
      searchParams.append(key, String(val).trim());
    }
  }

  const query = searchParams.toString();
  const endpoint = query ? `/events?${query}` : '/events';
  return request(endpoint, { signal });
}

/**
 * Fetch single event details by ID.
 * @param {number|string} id
 */
export async function fetchEvent(id) {
  return request(`/events/${id}`);
}

/**
 * Fetch all available categories.
 */
export async function fetchCategories() {
  return request('/categories');
}

/**
 * Fetch all organizers with published events.
 */
export async function fetchOrganizers() {
  return request('/organizers');
}

/**
 * Fetch all distinct venues from published events.
 */
export async function fetchLocations() {
  return request('/locations');
}
