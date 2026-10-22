import React, { useState, useEffect } from 'react';

/**
 * EventSearch Component
 * Keyword search by event title / description with debounced updates and clear action.
 */
export default function EventSearch({ value, onChange }) {
  const [keyword, setKeyword] = useState(value || '');

  // Keep internal input in sync if parent resets
  useEffect(() => {
    setKeyword(value || '');
  }, [value]);

  // Debounce notification to parent
  useEffect(() => {
    const timer = setTimeout(() => {
      if (keyword !== value) {
        onChange(keyword);
      }
    }, 300);

    return () => clearTimeout(timer);
  }, [keyword, value, onChange]);

  const handleClear = () => {
    setKeyword('');
    onChange('');
  };

  const handleKeyDown = (e) => {
    if (e.key === 'Escape') {
      handleClear();
    }
  };

  return (
    <div className="search-box">
      <label htmlFor="event-search-input" className="visually-hidden">
        Search events by title or keyword
      </label>
      <div className="search-input-wrapper">
        <span className="search-icon" aria-hidden="true">🔍</span>
        <input
          id="event-search-input"
          type="text"
          className="search-input"
          placeholder="Search events by title, keyword, or topic..."
          value={keyword}
          onChange={(e) => setKeyword(e.target.value)}
          onKeyDown={handleKeyDown}
          autoComplete="off"
        />
        {keyword && (
          <button
            type="button"
            className="search-clear-btn"
            onClick={handleClear}
            aria-label="Clear search keyword"
          >
            ×
          </button>
        )}
      </div>
    </div>
  );
}
