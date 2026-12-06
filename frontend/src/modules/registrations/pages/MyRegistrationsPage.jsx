import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { fetchEvent } from '../../../api';
import { cancelRegistration, describeError, listMyRegistrations } from '../api/registrationsApi.js';
import '../registrations.css';

function formatDate(value) {
  return value ? value.slice(0, 16) : '';
}

/** "My registrations" (participant): confirmed seats and waiting-list positions, with a Cancel button. */
export default function MyRegistrationsPage() {
  const [rows, setRows] = useState(null);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [busyId, setBusyId] = useState(null);

  const load = useCallback(async () => {
    try {
      const registrations = await listMyRegistrations();
      // The registration only holds the event id: fetch the titles from the catalogue API.
      const events = await Promise.allSettled(registrations.map((r) => fetchEvent(r.event_id)));
      setRows(registrations.map((r, i) => ({
        registration: r,
        event: events[i].status === 'fulfilled' ? events[i].value : null,
      })));
    } catch (e) {
      setError(describeError(e));
    }
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  async function handleCancel(registration) {
    setBusyId(registration.id);
    setError('');
    setNotice('');
    try {
      await cancelRegistration(registration.id);
      setNotice('Registration cancelled.');
      await load();
    } catch (e) {
      setError(describeError(e));
    } finally {
      setBusyId(null);
    }
  }

  return (
    <div className="m4-page">
      <h1>My registrations</h1>
      {error && <p className="m4-alert m4-alert--error" role="alert">{error}</p>}
      {notice && <p className="m4-alert m4-alert--success" role="status">{notice}</p>}

      {rows === null && !error && <p className="m4-muted">Loading…</p>}

      {rows && rows.length === 0 && (
        <p className="m4-empty">
          You have no registration yet. Browse the <Link to="/events">event catalog</Link> to register.
        </p>
      )}

      {rows && rows.length > 0 && (
        <div className="m4-table-wrap">
          <table className="m4-table">
            <thead>
              <tr><th>Event</th><th>Date</th><th>Venue</th><th>Status</th><th aria-label="Actions" /></tr>
            </thead>
            <tbody>
              {rows.map(({ registration, event }) => (
                <tr key={registration.id}>
                  <td className="m4-table__title">
                    <Link to={`/events/${registration.event_id}`}>{event?.title ?? `Event #${registration.event_id}`}</Link>
                  </td>
                  <td>{formatDate(event?.starts_at)}</td>
                  <td>{event?.venue ?? ''}</td>
                  <td>
                    {registration.status === 'confirmed' && <span className="m4-badge m4-badge--confirmed">Confirmed</span>}
                    {registration.status === 'waitlisted' && (
                      <span className="m4-badge m4-badge--waitlisted">Waiting list · position {registration.position}</span>
                    )}
                  </td>
                  <td>
                    <button
                      type="button"
                      className="m4-button m4-button--danger m4-button--small"
                      disabled={busyId === registration.id}
                      onClick={() => handleCancel(registration)}
                    >
                      Cancel
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
