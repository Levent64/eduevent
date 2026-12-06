import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../../../context/AuthContext';
import { REGISTRATIONS_PATHS } from '../paths.js';
import {
  cancelRegistration, describeError, getMyRegistration, getSeats, register,
} from '../api/registrationsApi.js';
import { describeRegistration, describeSeats, registerButtonLabel } from '../labels.js';
import '../registrations.css';

/**
 * Registration box of the event details page (FR1-FR5):
 * free seats, the visitor's own registration, and the Register / Cancel buttons.
 * Props: eventId, started (the event already began: registering is closed).
 */
export default function RegistrationPanel({ eventId, started = false }) {
  const { user } = useAuth();
  const isParticipant = user?.role === 'participant';
  const canSeeQueue = user?.role === 'organizer' || user?.role === 'admin';

  const [seats, setSeats] = useState(null);
  const [mine, setMine] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const load = useCallback(async () => {
    try {
      setSeats(await getSeats(eventId));
      setMine(isParticipant ? await getMyRegistration(eventId) : null);
    } catch (e) {
      setError(describeError(e));
    }
  }, [eventId, isParticipant]);

  useEffect(() => {
    load();
  }, [load]);

  async function run(action, success) {
    setBusy(true);
    setError('');
    setNotice('');
    try {
      const result = await action();
      setNotice(success(result));
      await load();
    } catch (e) {
      setError(describeError(e));
      await load();
    } finally {
      setBusy(false);
    }
  }

  const handleRegister = () => run(
    () => register(eventId),
    (r) => (r.status === 'confirmed' ? 'Done: your seat is confirmed.' : `You joined the waiting list (position ${r.position}).`),
  );
  const handleCancel = () => run(() => cancelRegistration(mine.id), () => 'Your registration was cancelled.');

  return (
    <div className="details-card m4-panel">
      <h3 className="sidebar-card-title">Registration</h3>

      {seats && (
        <p className="m4-seats" data-testid="seats">
          <strong>{describeSeats(seats)}</strong>
          <span className="m4-muted"> · {seats.confirmed} confirmed</span>
        </p>
      )}

      {error && <p className="m4-alert m4-alert--error" role="alert">{error}</p>}
      {notice && <p className="m4-alert m4-alert--success" role="status">{notice}</p>}

      {!user && (
        <p className="m4-muted">
          <Link to="/login">Log in</Link> or <Link to="/register">create an account</Link> to register for this event.
        </p>
      )}

      {isParticipant && (
        <>
          <p className="m4-status" data-testid="my-status">{describeRegistration(mine)}</p>
          {mine ? (
            <button type="button" className="m4-button m4-button--danger" disabled={busy} onClick={handleCancel}>
              Cancel my registration
            </button>
          ) : (
            <button type="button" className="m4-button m4-button--primary" disabled={busy || started} onClick={handleRegister}>
              {registerButtonLabel(seats)}
            </button>
          )}
          {started && !mine && <p className="m4-muted">Registration is closed: this event has already started.</p>}
          <p className="m4-muted"><Link to={REGISTRATIONS_PATHS.mine}>See all my registrations</Link></p>
        </>
      )}

      {user && !isParticipant && (
        <p className="m4-muted">Only participants register for events.</p>
      )}

      {canSeeQueue && (
        <p>
          <Link className="m4-button" to={REGISTRATIONS_PATHS.waitingList(eventId)}>
            View the waiting list
          </Link>
        </p>
      )}
    </div>
  );
}
