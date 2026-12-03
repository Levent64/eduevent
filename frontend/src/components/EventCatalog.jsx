import React, { useState, useEffect, useCallback, useRef } from 'react';
import EventSearch from './EventSearch';
import EventFilters from './EventFilters';
import EventCard from './EventCard';
import {
  fetchEvents,
  fetchCategories,
  fetchOrganizers,
  fetchLocations,
  ApiError,
} from '../api';

const DEFAULT_FILTERS = {
  q: '',
  category_id: '',
  organizer_id: '',
  location: '',
  available: '',
  date_from: '',
  date_to: '',
  sort: 'upcoming',
};

export default function EventCatalog() {
  const [filters, setFilters] = useState(DEFAULT_FILTERS);
  const [events, setEvents] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Metadata dropdown options
  const [categories, setCategories] = useState([]);
  const [organizers, setOrganizers] = useState([]);
  const [locations, setLocations] = useState([]);

  // Track active request to cancel previous pending requests
  const abortControllerRef = useRef(null);

  // Load filter options once on mount
  useEffect(() => {
    let isMounted = true;
    Promise.all([
      fetchCategories().catch(() => []),
      fetchOrganizers().catch(() => []),
      fetchLocations().catch(() => []),
    ]).then(([cats, orgs, locs]) => {
      if (isMounted) {
        setCategories(cats || []);
        setOrganizers(orgs || []);
        setLocations(locs || []);
      }
    });

    return () => {
      isMounted = false;
    };
  }, []);

  // Fetch events whenever filters change
  const loadEvents = useCallback(async (currentFilters) => {
    // Cancel previous in-flight request
    if (abortControllerRef.current) {
      abortControllerRef.current.abort();
    }
    const controller = new AbortController();
    abortControllerRef.current = controller;

    setLoading(true);
    setError(null);

    try {
      const data = await fetchEvents(currentFilters, controller.signal);
      setEvents(data || []);
      setLoading(false);
    } catch (err) {
      if (err.name === 'AbortError') {
        // Request was replaced by a subsequent filter change; ignore
        return;
      }
      setError(err.message || 'Unable to load events. Please check your connection.');
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadEvents(filters);
  }, [filters, loadEvents]);

  // Handlers for updating individual or multiple filter properties
  const handleFilterChange = (updates) => {
    setFilters((prev) => ({
      ...prev,
      ...updates,
    }));
  };

  const handleSearchChange = (keyword) => {
    handleFilterChange({ q: keyword });
  };

  const handleResetFilters = () => {
    setFilters(DEFAULT_FILTERS);
  };

  const handleRemoveFilter = (key) => {
    if (key === 'date_range') {
      handleFilterChange({ date_from: '', date_to: '' });
    } else {
      handleFilterChange({ [key]: DEFAULT_FILTERS[key] });
    }
  };

  // Count active non-default filters (excluding sort)
  const activeFilters = [];
  if (filters.q) activeFilters.push({ key: 'q', label: `Search: "${filters.q}"` });
  if (filters.category_id) {
    const cat = categories.find((c) => String(c.id) === String(filters.category_id));
    activeFilters.push({
      key: 'category_id',
      label: `Category: ${cat ? cat.name : filters.category_id}`,
    });
  }
  if (filters.organizer_id) {
    const org = organizers.find((o) => String(o.id) === String(filters.organizer_id));
    activeFilters.push({
      key: 'organizer_id',
      label: `Organizer: ${org ? org.name : filters.organizer_id}`,
    });
  }
  if (filters.location) {
    activeFilters.push({ key: 'location', label: `Location: ${filters.location}` });
  }
  if (filters.available !== '' && filters.available !== undefined) {
    activeFilters.push({
      key: 'available',
      label: filters.available === '1' ? 'Seats: Available only' : 'Seats: Full only',
    });
  }
  if (filters.date_from || filters.date_to) {
    let dateLabel = 'Date: ';
    if (filters.date_from && filters.date_to) {
      dateLabel += `${filters.date_from} to ${filters.date_to}`;
    } else if (filters.date_from) {
      dateLabel += `From ${filters.date_from}`;
    } else {
      dateLabel += `Until ${filters.date_to}`;
    }
    activeFilters.push({ key: 'date_range', label: dateLabel });
  }

  return (
    <div className="catalog-container">
      {/* Hero Header */}
      <section className="catalog-hero">
        <h1 className="catalog-title">Explore Academic & Scientific Events</h1>
        <p className="catalog-subtitle">
          Discover conferences, hands-on workshops, research seminars, and hackathons hosted across the university.
        </p>

        {/* Global Keyword Search */}
        <div className="catalog-search-wrapper">
          <EventSearch value={filters.q} onChange={handleSearchChange} />
        </div>
      </section>

      {/* Main Content Layout */}
      <div className="catalog-layout">
        {/* Filters Sidebar */}
        <EventFilters
          filters={filters}
          categories={categories}
          organizers={organizers}
          locations={locations}
          onFilterChange={handleFilterChange}
          onResetFilters={handleResetFilters}
          activeFilterCount={activeFilters.length}
        />

        {/* Catalog Results Grid */}
        <main className="catalog-main" aria-live="polite">
          {/* Results Summary Bar */}
          <div className="results-summary">
            <div className="results-count">
              {!loading && (
                <span>
                  Showing <strong>{events.length}</strong> published {events.length === 1 ? 'event' : 'events'}
                </span>
              )}
              {loading && <span>Refreshing catalog...</span>}
            </div>

            {/* Active Filter Tags */}
            {activeFilters.length > 0 && (
              <div className="active-tags" aria-label="Active filters">
                {activeFilters.map((tag) => (
                  <span key={tag.key} className="filter-tag">
                    {tag.label}
                    <button
                      type="button"
                      className="filter-tag-remove"
                      onClick={() => handleRemoveFilter(tag.key)}
                      aria-label={`Remove filter ${tag.label}`}
                    >
                      ×
                    </button>
                  </span>
                ))}
                <button
                  type="button"
                  className="btn-text-clear"
                  onClick={handleResetFilters}
                >
                  Clear all
                </button>
              </div>
            )}
          </div>

          {/* Loading State */}
          {loading && (
            <div className="loading-grid" aria-label="Loading events">
              {[1, 2, 3, 4, 5, 6].map((i) => (
                <div key={i} className="skeleton-card">
                  <div className="skeleton-line skeleton-header"></div>
                  <div className="skeleton-line skeleton-title"></div>
                  <div className="skeleton-line skeleton-desc"></div>
                  <div className="skeleton-line skeleton-meta"></div>
                </div>
              ))}
            </div>
          )}

          {/* Error State */}
          {!loading && error && (
            <div className="state-card state-error" role="alert">
              <div className="state-icon">⚠️</div>
              <h3 className="state-title">Failed to load events</h3>
              <p className="state-desc">{error}</p>
              <button
                type="button"
                className="btn-primary"
                onClick={() => loadEvents(filters)}
              >
                Try Again
              </button>
            </div>
          )}

          {/* Empty State */}
          {!loading && !error && events.length === 0 && (
            <div className="state-card state-empty">
              <div className="state-icon">🔍</div>
              <h3 className="state-title">No events match your criteria</h3>
              <p className="state-desc">
                Try loosening your filters, broadening your date range, or clearing your search keywords.
              </p>
              {activeFilters.length > 0 && (
                <button
                  type="button"
                  className="btn-primary"
                  onClick={handleResetFilters}
                >
                  Reset all filters
                </button>
              )}
            </div>
          )}

          {/* Events Grid */}
          {!loading && !error && events.length > 0 && (
            <div className="events-grid">
              {events.map((event) => (
                <EventCard key={event.id} event={event} />
              ))}
            </div>
          )}
        </main>
      </div>
    </div>
  );
}
