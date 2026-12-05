import StatusBadge from './StatusBadge.jsx';
import StatusActions from './StatusActions.jsx';

function formatDate(value) {
  // API format: "2027-03-10 10:00:00" -> "2027-03-10 10:00"
  return value ? value.slice(0, 16) : '';
}

export default function EventTable({ events, showOrganizer, busyId, onStatusChange, onDelete }) {
  if (events.length === 0) {
    return <p className="m2-empty">No events yet. Create your first event with “New event”.</p>;
  }

  return (
    <div className="m2-table-wrap">
      <table className="m2-table">
        <thead>
          <tr>
            <th>Title</th>
            <th>Date</th>
            <th>Venue</th>
            <th>Category</th>
            <th>Capacity</th>
            {showOrganizer && <th>Organizer</th>}
            <th>Status</th>
            <th aria-label="Actions" />
          </tr>
        </thead>
        <tbody>
          {events.map((event) => (
            <tr key={event.id}>
              <td className="m2-table__title">{event.title}</td>
              <td>
                {formatDate(event.starts_at)}
                <br />
                <span className="m2-muted">until {formatDate(event.ends_at)}</span>
              </td>
              <td>{event.venue}</td>
              <td>{event.category}</td>
              <td>{event.capacity}</td>
              {showOrganizer && <td>{event.organizer}</td>}
              <td><StatusBadge status={event.status} /></td>
              <td>
                <StatusActions
                  event={event}
                  busy={busyId === event.id}
                  onStatusChange={onStatusChange}
                  onDelete={onDelete}
                />
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
