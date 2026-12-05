// Module 2 – small fetch wrapper for the PHP API.
//
// VITE_API_URL  base URL of the API, including /api (default http://localhost:8080/api) –
//               same convention as Module 1 (services/apiClient.js) and Module 3 (api.js).
// Authentication: Module 1's token ("Authorization: Bearer <token>"), read from the session
// that AuthContext stores in localStorage.

const BASE_URL = (import.meta.env?.VITE_API_URL ?? 'http://localhost:8080/api').replace(/\/$/, '');
const SESSION_KEY = 'eduevent_session'; // same key as context/AuthContext.jsx

function authHeader() {
  try {
    const token = JSON.parse(localStorage.getItem(SESSION_KEY))?.token;
    return token ? { Authorization: `Bearer ${token}` } : {};
  } catch {
    return {};
  }
}

export class ApiError extends Error {
  constructor(status, message, fieldErrors = {}) {
    super(message);
    this.status = status;
    this.fieldErrors = fieldErrors; // {field: message} for 422 responses
  }
}

export async function apiRequest(method, path, body) {
  let response;
  try {
    response = await fetch(`${BASE_URL}${path}`, {
      method,
      headers: {
        ...authHeader(),
        ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}),
      },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError(0, 'The server cannot be reached. Is the backend running?');
  }

  if (response.status === 204) {
    return null;
  }

  let data = null;
  try {
    data = await response.json();
  } catch {
    // non-JSON response (e.g. a PHP fatal error page)
  }

  if (!response.ok) {
    throw new ApiError(response.status, data?.error ?? `Request failed (${response.status}).`, data?.errors ?? {});
  }
  return data;
}

/** Human-readable message for the common status codes. */
export function describeError(error) {
  if (!(error instanceof ApiError)) return 'Unexpected error.';
  switch (error.status) {
    case 401: return 'Please log in first.';
    case 403: return error.message || 'You are not allowed to do this.';
    default: return error.message;
  }
}
