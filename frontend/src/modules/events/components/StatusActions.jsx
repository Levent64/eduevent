import { Link } from 'react-router-dom';
import { EVENTS_PATHS } from '../paths.js';
import { REGISTRATIONS_PATHS } from '../../registrations/paths.js';

const ACTION_FOR_STATUS = {
  published: { action: 'publish', label: 'Publish' },
  cancelled: { action: 'cancel', label: 'Cancel', confirm: 'Cancel this event? It disappears from the catalogue and cannot be edited any more.' },
  archived: { action: 'archive', label: 'Archive', confirm: 'Archive this event? It disappears from the catalogue and cannot be edited any more.' },
};

/**
 * Buttons for one event. Which buttons appear comes from the API
 * (allowed_transitions, editable, deletable), so the UI never offers an
 * action the backend would refuse.
 */
export default function StatusActions({ event, busy, onStatusChange, onDelete }) {
  return (
    <div className="m2-actions">
      {event.status === 'published' && (
        <Link className="m2-button m2-button--small" to={REGISTRATIONS_PATHS.waitingList(event.id)}>Waiting list</Link>
      )}
      {event.editable && (
        <Link className="m2-button m2-button--small" to={EVENTS_PATHS.edit(event.id)}>Edit</Link>
      )}
      {event.allowed_transitions.map((target) => {
        const def = ACTION_FOR_STATUS[target];
        if (!def) return null;
        return (
          <button
            key={target}
            type="button"
            className={`m2-button m2-button--small m2-button--${def.action}`}
            disabled={busy}
            onClick={() => {
              if (!def.confirm || window.confirm(def.confirm)) onStatusChange(event, def.action);
            }}
          >
            {def.label}
          </button>
        );
      })}
      {event.deletable && (
        <button
          type="button"
          className="m2-button m2-button--small m2-button--danger"
          disabled={busy}
          onClick={() => {
            if (window.confirm(`Delete the draft "${event.title}"? This cannot be undone.`)) onDelete(event);
          }}
        >
          Delete
        </button>
      )}
    </div>
  );
}
