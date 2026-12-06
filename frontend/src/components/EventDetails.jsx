import React, { useState, useEffect } from 'react';
import { useParams, Link, useNavigate } from 'react-router-dom';
import { fetchEvent, ApiError } from '../api';
import { RegistrationPanel } from '../modules/registrations';

function formatFullDate(dateString) {
  if (!dateString) return '';
  const date = new Date(dateString);
  return date.toLocaleString(undefined, {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function calculateDuration(startsAt, endsAt) {
  if (!startsAt || !endsAt) return null;
  const start = new Date(startsAt);
  const end = new Date(endsAt);
  const diffHours = (end - start) / (1000 * 60 * 60);
  if (diffHours <= 0) return null;
  if (diffHours < 24) {
    const hours = Math.floor(diffHours);
    const minutes = Math.round((diffHours - hours) * 60);
    return minutes > 0 ? `${hours} hrs ${minutes} mins` : `${hours} hrs`;
  }
  const days = Math.round(diffHours / 24);
  return `${days} ${days === 1 ? 'day' : 'days'}`;
}

export default function EventDetails() {
  const { id } = useParams();
  const navigate = useNavigate();

  const [event, setEvent] = useState(null);
  const [loading, setLoading] = useState(true);
  const [errorStatus, setErrorStatus] = useState(null);
  const [errorMessage, setErrorMessage] = useState('');

  useEffect(() => {
    let isMounted = true;
    setLoading(true);
    setErrorStatus(null);
    setErrorMessage('');

    fetchEvent(id)
      .then((data) => {
        if (isMounted) {
          setEvent(data);
          setLoading(false);
        }
      })
      .catch((err) => {
        if (isMounted) {
          setErrorStatus(err.status || 500);
          setErrorMessage(err.message || 'Failed to load event details.');
          setLoading(false);
        }
      });

    return () => {
      isMounted = false;
    };
  }, [id]);

  if (loading) {
    return (
      <div className="details-container">
        <div className="skeleton-details">
          <div className="skeleton-line skeleton-header"></div>
          <div className="skeleton-line skeleton-title"></div>
          <div className="skeleton-line skeleton-desc"></div>
          <div className="skeleton-line skeleton-desc"></div>
        </div>
      </div>
    );
  }

  if (errorStatus) {
    let title = 'Error';
    let icon = '⚠️';
    let advice = 'Please check the URL or return to the events catalog.';

    if (errorStatus === 400) {
      title = 'Invalid Event Request';
      icon = '❓';
      advice = 'The requested event ID is invalid or malformed.';
    } else if (errorStatus === 404) {
      title = 'Event Not Found';
      icon = '🔍';
      advice = 'The event you are looking for does not exist or may have been removed.';
    } else if (errorStatus === 403) {
      title = 'Access Restricted';
      icon = '🔒';
      advice = 'This event is currently in draft or archived status and is not available in the public catalog.';
    }

    return (
      <div className="details-container">
        <div className="state-card state-error" role="alert">
          <div className="state-icon">{icon}</div>
          <h2 className="state-title">{title}</h2>
          <p className="state-desc">{errorMessage || advice}</p>
          <div className="state-actions">
            <Link to="/events" className="btn-primary">
              ← Return to Event Catalog
            </Link>
          </div>
        </div>
      </div>
    );
  }

  if (!event) return null;

  const duration = calculateDuration(event.starts_at, event.ends_at);
  const hasSeats = event.has_available_seats ?? (event.capacity > 0);
  const availableSeats = event.available_seats ?? event.capacity;

  return (
    <article className="details-container">
      {/* Breadcrumb / Back Link */}
      <nav className="details-nav" aria-label="Breadcrumb">
        <button
          type="button"
          className="btn-back"
          onClick={() => navigate(-1)}
          aria-label="Go back to previous page"
        >
          ← Back
        </button>
        <span className="nav-separator">/</span>
        <Link to="/events" className="nav-link">
          Catalog
        </Link>
        <span className="nav-separator">/</span>
        <span className="nav-current">{event.title}</span>
      </nav>

      {/* Main Header Banner */}
      <header className="details-header">
        <div className="details-badges">
          <span className="badge badge-cat-default">{event.category}</span>
          <span className="badge badge-status-published">
            ● {event.status ? event.status.charAt(0).toUpperCase() + event.status.slice(1) : 'Published'}
          </span>
          <span className={`badge ${hasSeats ? 'badge-seats-available' : 'badge-seats-full'}`}>
            {hasSeats ? `${availableSeats} seats capacity` : 'Event Full'}
          </span>
        </div>

        <h1 className="details-title">{event.title}</h1>
      </header>

      {/* Main Details Grid */}
      <div className="details-content-grid">
        {/* Left Column: Description & Presenter */}
        <section className="details-main-section">
          <div className="details-card">
            <h2 className="section-title">About This Event</h2>
            <div className="event-description">
              {event.description ? (
                event.description
                  .split('\n')
                  .filter((p) => p.trim())
                  .map((paragraph, idx) => <p key={idx}>{paragraph}</p>)
              ) : (
                <p className="text-muted">No description provided for this event.</p>
              )}
            </div>
          </div>

          {event.presenter && (
            <div className="details-card">
              <h2 className="section-title">Presenter / Keynote Speaker</h2>
              <div className="presenter-box">
                <span className="presenter-icon" aria-hidden="true">🎤</span>
                <div>
                  <h3 className="presenter-name">{event.presenter}</h3>
                  <p className="presenter-sub">Featured Speaker</p>
                </div>
              </div>
            </div>
          )}
        </section>

        {/* Right Column: Event Facts, Schedule, Location, Organizer */}
        <aside className="details-sidebar" aria-label="Event specifics">
          {/* Registration and waiting list (Module 4) */}
          <RegistrationPanel
            eventId={event.id}
            started={Boolean(event.starts_at) && new Date(event.starts_at.replace(' ', 'T')) <= new Date()}
          />

          {/* Schedule Card */}
          <div className="details-card">
            <h3 className="sidebar-card-title">Schedule</h3>
            <div className="fact-item">
              <span className="fact-icon" aria-hidden="true">📅</span>
              <div>
                <span className="fact-label">Starts</span>
                <span className="fact-value">{formatFullDate(event.starts_at)}</span>
              </div>
            </div>

            <div className="fact-item">
              <span className="fact-icon" aria-hidden="true">🏁</span>
              <div>
                <span className="fact-label">Ends</span>
                <span className="fact-value">{formatFullDate(event.ends_at)}</span>
              </div>
            </div>

            {duration && (
              <div className="fact-item">
                <span className="fact-icon" aria-hidden="true">⏱️</span>
                <div>
                  <span className="fact-label">Duration</span>
                  <span className="fact-value">{duration}</span>
                </div>
              </div>
            )}
          </div>

          {/* Location Card */}
          <div className="details-card">
            <h3 className="sidebar-card-title">Location & Venue</h3>
            <div className="fact-item">
              <span className="fact-icon" aria-hidden="true">📍</span>
              <div>
                <span className="fact-label">Venue</span>
                <span className="fact-value">{event.venue}</span>
              </div>
            </div>
          </div>

          {/* Organizer Card */}
          <div className="details-card">
            <h3 className="sidebar-card-title">Organizer</h3>
            <div className="fact-item">
              <span className="fact-icon" aria-hidden="true">👤</span>
              <div>
                <span className="fact-label">Coordinator</span>
                <span className="fact-value">{event.organizer || 'Academic Department'}</span>
              </div>
            </div>
            {event.organizer_email && (
              <div className="fact-item">
                <span className="fact-icon" aria-hidden="true">✉️</span>
                <div>
                  <span className="fact-label">Contact</span>
                  <a href={`mailto:${event.organizer_email}`} className="fact-link">
                    {event.organizer_email}
                  </a>
                </div>
              </div>
            )}
          </div>

          {/* Capacity */}
          <div className="details-card">
            <h3 className="sidebar-card-title">Attendance & Capacity</h3>
            <div className="capacity-summary">
              <div className="capacity-stat">
                <span className="capacity-number">{event.capacity}</span>
                <span className="capacity-label">Total Hall Capacity</span>
              </div>
            </div>
          </div>

        </aside>
      </div>
    </article>
  );
}
