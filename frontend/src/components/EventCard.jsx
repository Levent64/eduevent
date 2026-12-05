import React from 'react';
import { Link } from 'react-router-dom';

/**
 * Format date range into friendly readable string.
 */
function formatEventDate(startsAt, endsAt) {
  if (!startsAt) return '';

  const start = new Date(startsAt);
  const end = endsAt ? new Date(endsAt) : null;

  const dateStr = start.toLocaleDateString(undefined, {
    weekday: 'short',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });

  const timeOptions = { hour: '2-digit', minute: '2-digit' };
  const startTime = start.toLocaleTimeString(undefined, timeOptions);
  const endTime = end ? end.toLocaleTimeString(undefined, timeOptions) : null;

  return endTime ? `${dateStr} • ${startTime} – ${endTime}` : `${dateStr} • ${startTime}`;
}

/**
 * Return badge class based on category name.
 */
function getCategoryBadgeClass(category) {
  const norm = String(category || '').toLowerCase();
  if (norm.includes('conference')) return 'badge-cat-conference';
  if (norm.includes('workshop')) return 'badge-cat-workshop';
  if (norm.includes('seminar')) return 'badge-cat-seminar';
  if (norm.includes('hackathon')) return 'badge-cat-hackathon';
  return 'badge-cat-default';
}

export default function EventCard({ event }) {
  const dateFormatted = formatEventDate(event.starts_at, event.ends_at);
  const hasSeats = event.has_available_seats ?? (event.capacity > 0);
  const availableSeats = event.available_seats ?? event.capacity;

  return (
    <article className="event-card" aria-labelledby={`event-title-${event.id}`}>
      <div className="event-card-header">
        <span className={`badge ${getCategoryBadgeClass(event.category)}`}>
          {event.category || 'General'}
        </span>
        <span
          className={`badge ${hasSeats ? 'badge-seats-available' : 'badge-seats-full'}`}
          title={hasSeats ? `${availableSeats} seats capacity` : 'Event is full'}
        >
          {hasSeats ? `${availableSeats} seats` : 'Full'}
        </span>
      </div>

      <div className="event-card-body">
        <h3 id={`event-title-${event.id}`} className="event-card-title">
          <Link to={`/events/${event.id}`} className="event-card-link">
            {event.title}
          </Link>
        </h3>

        {event.description && (
          <p className="event-card-desc">
            {event.description.length > 140
              ? `${event.description.substring(0, 140)}...`
              : event.description}
          </p>
        )}

        <div className="event-card-meta">
          <div className="meta-item">
            <span className="meta-icon" aria-hidden="true">📅</span>
            <span className="meta-text">{dateFormatted}</span>
          </div>

          <div className="meta-item">
            <span className="meta-icon" aria-hidden="true">📍</span>
            <span className="meta-text">{event.venue}</span>
          </div>

          {event.organizer && (
            <div className="meta-item">
              <span className="meta-icon" aria-hidden="true">👤</span>
              <span className="meta-text">{event.organizer}</span>
            </div>
          )}
        </div>
      </div>

      <div className="event-card-footer">
        <Link
          to={`/events/${event.id}`}
          className="btn-details"
          aria-label={`View details for ${event.title}`}
        >
          View Details →
        </Link>
      </div>
    </article>
  );
}
