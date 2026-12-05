import React from 'react';

/**
 * EventFilters Component
 * Allows filtering by category, location, organizer, seat availability, date range, and sorting.
 */
export default function EventFilters({
  filters,
  categories,
  organizers,
  locations,
  onFilterChange,
  onResetFilters,
  activeFilterCount,
}) {
  const handleChange = (key, value) => {
    onFilterChange({ [key]: value });
  };

  return (
    <aside className="filters-card" aria-label="Event filters">
      <div className="filters-header">
        <h2 className="filters-title">
          <span>Filters</span>
          {activeFilterCount > 0 && (
            <span className="filter-badge" aria-label={`${activeFilterCount} active filters`}>
              {activeFilterCount}
            </span>
          )}
        </h2>
        {activeFilterCount > 0 && (
          <button
            type="button"
            className="btn-clear-filters"
            onClick={onResetFilters}
            aria-label="Clear all applied filters"
          >
            Clear all
          </button>
        )}
      </div>

      <div className="filters-grid">
        {/* Category Filter */}
        <div className="filter-group">
          <label htmlFor="filter-category" className="filter-label">
            Category
          </label>
          <select
            id="filter-category"
            className="filter-select"
            value={filters.category_id || ''}
            onChange={(e) => handleChange('category_id', e.target.value)}
          >
            <option value="">All Categories</option>
            {categories.map((cat) => (
              <option key={cat.id} value={cat.id}>
                {cat.name}
              </option>
            ))}
          </select>
        </div>

        {/* Organizer Filter */}
        <div className="filter-group">
          <label htmlFor="filter-organizer" className="filter-label">
            Organizer
          </label>
          <select
            id="filter-organizer"
            className="filter-select"
            value={filters.organizer_id || ''}
            onChange={(e) => handleChange('organizer_id', e.target.value)}
          >
            <option value="">All Organizers</option>
            {organizers.map((org) => (
              <option key={org.id} value={org.id}>
                {org.name}
              </option>
            ))}
          </select>
        </div>

        {/* Location Filter */}
        <div className="filter-group">
          <label htmlFor="filter-location" className="filter-label">
            Location / Venue
          </label>
          <select
            id="filter-location"
            className="filter-select"
            value={filters.location || ''}
            onChange={(e) => handleChange('location', e.target.value)}
          >
            <option value="">All Locations</option>
            {locations.map((loc, idx) => (
              <option key={idx} value={loc}>
                {loc}
              </option>
            ))}
          </select>
        </div>

        {/* Seat Availability Filter */}
        <div className="filter-group">
          <label htmlFor="filter-availability" className="filter-label">
            Seat Availability
          </label>
          <select
            id="filter-availability"
            className="filter-select"
            value={filters.available ?? ''}
            onChange={(e) => handleChange('available', e.target.value)}
          >
            <option value="">All Events</option>
            <option value="1">Available Seats Only</option>
            <option value="0">Sold Out / Full Only</option>
          </select>
        </div>

        {/* Date From Filter */}
        <div className="filter-group">
          <label htmlFor="filter-date-from" className="filter-label">
            Date From
          </label>
          <input
            id="filter-date-from"
            type="date"
            className="filter-input"
            value={filters.date_from || ''}
            onChange={(e) => handleChange('date_from', e.target.value)}
          />
        </div>

        {/* Date To Filter */}
        <div className="filter-group">
          <label htmlFor="filter-date-to" className="filter-label">
            Date To
          </label>
          <input
            id="filter-date-to"
            type="date"
            className="filter-input"
            value={filters.date_to || ''}
            min={filters.date_from || undefined}
            onChange={(e) => handleChange('date_to', e.target.value)}
          />
        </div>

        {/* Sorting */}
        <div className="filter-group filter-group-sort">
          <label htmlFor="filter-sort" className="filter-label">
            Sort By
          </label>
          <select
            id="filter-sort"
            className="filter-select"
            value={filters.sort || 'upcoming'}
            onChange={(e) => handleChange('sort', e.target.value)}
          >
            <option value="upcoming">Upcoming Events First</option>
            <option value="date_asc">Date: Earliest First</option>
            <option value="date_desc">Date: Latest First</option>
            <option value="title_asc">Title: A to Z</option>
            <option value="title_desc">Title: Z to A</option>
          </select>
        </div>
      </div>
    </aside>
  );
}
