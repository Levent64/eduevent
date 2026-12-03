import React from 'react';
import { Routes, Route, Link, NavLink } from 'react-router-dom';
import EventCatalog from './components/EventCatalog';
import EventDetails from './components/EventDetails';

export default function App() {
  return (
    <div className="app-shell">
      {/* Top Application Header */}
      <header className="app-navbar" role="banner">
        <div className="navbar-container">
          <Link to="/" className="navbar-brand">
            <span className="brand-logo" aria-hidden="true">🎓</span>
            <div className="brand-text">
              <span className="brand-title">EduEvent</span>
              <span className="brand-badge">Academic Events</span>
            </div>
          </Link>

          <nav className="navbar-nav" aria-label="Main Navigation">
            <NavLink
              to="/events"
              className={({ isActive }) =>
                isActive ? 'nav-item nav-item-active' : 'nav-item'
              }
            >
              Catalog
            </NavLink>
            <span
              className="nav-item nav-item-disabled"
              title="Event Management will be enabled in Module 2"
            >
              Manage Events <small className="badge-module">M2</small>
            </span>
            <span
              className="nav-item nav-item-disabled"
              title="User Authentication will be enabled in Module 1"
            >
              Sign In <small className="badge-module">M1</small>
            </span>
          </nav>
        </div>
      </header>

      {/* Main Content Area */}
      <div className="app-content">
        <Routes>
          <Route path="/" element={<EventCatalog />} />
          <Route path="/events" element={<EventCatalog />} />
          <Route path="/events/:id" element={<EventDetails />} />
          <Route
            path="*"
            element={
              <div className="not-found-container">
                <div className="state-card state-error">
                  <div className="state-icon">404</div>
                  <h2>Page Not Found</h2>
                  <p>The requested page does not exist.</p>
                  <Link to="/events" className="btn-primary">
                    Return to Catalog
                  </Link>
                </div>
              </div>
            }
          />
        </Routes>
      </div>

      {/* Footer */}
      <footer className="app-footer" role="contentinfo">
        <div className="footer-container">
          <p className="footer-copy">
            © 2026/2027 EduEvent — Academic, Educational & Scientific Event Management Platform.
          </p>
          <p className="footer-sub">
            Software Engineering Laboratory • Module 3: Catalog, Search & Filtering
          </p>
        </div>
      </footer>
    </div>
  );
}
