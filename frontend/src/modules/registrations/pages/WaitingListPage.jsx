import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { EVENTS_PATHS } from '../../events/paths.js';
import { describeError, getSeats, getWaitingList } from '../api/registrationsApi.js';
import { describeSeats } from '../labels.js';
import '../registrations.css';

/** Waiting list of one event, for its organizer or an admin (FR5): FIFO order = promotion order. */
export default function WaitingListPage() {
  const { id } = useParams();
  const [queue, setQueue] = useState(null);
  const [seats, setSeats] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    Promise.all([getWaitingList(id), getSeats(id)])
      .then(([q, s]) => {
        if (active) { setQueue(q); setSeats(s); }
      })
      .catch((e) => active && setError(describeError(e)));
    return () => { active = false; };
  }, [id]);

  return (
    <div className="m4-page">
      <p><Link to={EVENTS_PATHS.dashboard}>← My events</Link></p>
      <h1>Waiting list · event #{id}</h1>
      {seats && <p className="m4-muted">{describeSeats(seats)} · {seats.confirmed} confirmed</p>}
      {error && <p className="m4-alert m4-alert--error" role="alert">{error}</p>}
      {queue === null && !error && <p className="m4-muted">Loading…</p>}
      {queue && queue.length === 0 && <p className="m4-empty">Nobody is waiting for this event.</p>}
      {queue && queue.length > 0 && (
        <div className="m4-table-wrap">
          <table className="m4-table">
            <thead><tr><th>Position</th><th>Participant (user id)</th><th>Registered at</th></tr></thead>
            <tbody>
              {queue.map((r) => (
                <tr key={r.id}>
                  <td><span className="m4-badge m4-badge--waitlisted">#{r.position}</span></td>
                  <td>User {r.user_id}</td>
                  <td>{r.created_at?.slice(0, 16)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
