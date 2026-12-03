import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import EventTable from '../components/EventTable.jsx';
import { changeEventStatus, deleteEvent, listMyEvents } from '../api/eventsApi.js';
import { describeError } from '../api/client.js';
import { EVENTS_PATHS } from '../paths.js';

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'draft', label: 'Draft' },
  { value: 'published', label: 'Published' },
  { value: 'cancelled', label: 'Cancelled' },
  { value: 'archived', label: 'Archived' },
];

/** "My events" (FR-E5): the organizer's events with their status and actions. */
export default function EventsDashboard() {
  const [events, setEvents] = useState([]);
  const [status, setStatus] = useState('');
  const [scope, setScope] = useState('mine'); // 'all' works only for administrators
  const [loading, setLoading] = useState(true);
  const [busyId, setBusyId] = useState(null);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setEvents(await listMyEvents({ status, scope }));
    } catch (e) {
      setError(describeError(e));
      setEvents([]);
    } finally {
      setLoading(false);
    }
  }, [status, scope]);

  useEffect(() => {
    load();
  }, [load]);

  async function handleStatusChange(event, action) {
    setBusyId(event.id);
    setError('');
    setNotice('');
    try {
      const updated = await changeEventStatus(event.id, action);
      setNotice(`“${updated.title}” is now ${updated.status}.`);
      await load();
    } catch (e) {
      const fields = Object.values(e.fieldErrors ?? {});
      setError([describeError(e), ...fields].join(' '));
    } finally {
      setBusyId(null);
    }
  }

  async function handleDelete(event) {
    setBusyId(event.id);
    setError('');
    setNotice('');
    try {
      await deleteEvent(event.id);
      setNotice(`“${event.title}” was deleted.`);
      await load();
    } catch (e) {
      setError(describeError(e));
    } finally {
      setBusyId(null);
    }
  }

  return (
    <div className="m2-page">
      <div className="m2-page__header">
        <h1>My events</h1>
        <Link className="m2-button m2-button--primary" to={EVENTS_PATHS.create}>New event</Link>
      </div>

      <div className="m2-toolbar">
        <div className="m2-filters" role="group" aria-label="Filter by status">
          {STATUS_FILTERS.map((f) => (
            <button
              key={f.value || 'all'}
              type="button"
              className={`m2-chip ${status === f.value ? 'm2-chip--active' : ''}`}
              onClick={() => setStatus(f.value)}
            >
              {f.label}
            </button>
          ))}
        </div>
        <label className="m2-checkbox">
          <input
            type="checkbox"
            checked={scope === 'all'}
            onChange={(e) => setScope(e.target.checked ? 'all' : 'mine')}
          />
          All organizers (admin)
        </label>
      </div>

      {notice && <p className="m2-alert m2-alert--success">{notice}</p>}
      {error && <p className="m2-alert m2-alert--error">{error}</p>}

      {loading ? (
        <p className="m2-muted">Loading…</p>
      ) : (
        <EventTable
          events={events}
          showOrganizer={scope === 'all'}
          busyId={busyId}
          onStatusChange={handleStatusChange}
          onDelete={handleDelete}
        />
      )}
    </div>
  );
}
