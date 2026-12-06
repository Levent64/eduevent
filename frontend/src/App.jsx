import React from 'react';
import { Routes, Route, Link } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import { ModifyProvider } from './context/ModifyContext';
import Navbar from './components/Navbar';
import ProtectedRoute from './components/ProtectedRoute';
import PublicRoute from './components/PublicRoute';

// Module 1 – users and authorization
import Login from './pages/Login';
import Register from './pages/Register';
import Profile from './pages/Profile';
import { AdminDashboard } from './pages/AdminDashboard';
import { Unauthorized } from './pages/Unauthorized';

// Module 2 – event management (pages exported by src/modules/events)
import { organizerRoutes, adminRoutes } from './modules/events';

// Module 4 – registrations and waiting list
import { MyRegistrationsPage, WaitingListPage, REGISTRATIONS_PATHS } from './modules/registrations';

// Module 3 – catalog, search, filtering
import EventCatalog from './components/EventCatalog';
import EventDetails from './components/EventDetails';

const NotFound = () => (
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
);

const App = () => (
  <AuthProvider>
    <ModifyProvider>
      <div className="app-shell min-h-screen">
        <Navbar />
        <main className="app-content">
          <Routes>
            {/* Public: catalog (M3) */}
            <Route path="/" element={<EventCatalog />} />
            <Route path="/events" element={<EventCatalog />} />
            <Route path="/events/:id" element={<EventDetails />} />

            {/* Login / register, only when logged out (M1) */}
            <Route element={<PublicRoute />}>
              <Route path="/login" element={<Login />} />
              <Route path="/register" element={<Register />} />
            </Route>
            <Route path="/unauthorized" element={<Unauthorized />} />

            {/* Any logged-in user (M1) */}
            <Route element={<ProtectedRoute />}>
              <Route path="/profile" element={<Profile />} />
            </Route>

            {/* Participants: their registrations (M4) */}
            <Route element={<ProtectedRoute allowedRoles={['participant']} />}>
              <Route path={REGISTRATIONS_PATHS.mine} element={<MyRegistrationsPage />} />
            </Route>

            {/* Organizers and admins: event management (M2) and waiting lists (M4) */}
            <Route element={<ProtectedRoute allowedRoles={['organizer', 'admin']} />}>
              <Route path={REGISTRATIONS_PATHS.waitingList()} element={<WaitingListPage />} />
              {organizerRoutes.map((r) => (
                <Route key={r.path} path={r.path} element={r.element} />
              ))}
            </Route>

            {/* Admins only: users (M1) and categories (M2) */}
            <Route element={<ProtectedRoute allowedRoles={['admin']} />}>
              <Route path="/admin" element={<AdminDashboard />} />
              {adminRoutes.map((r) => (
                <Route key={r.path} path={r.path} element={r.element} />
              ))}
            </Route>

            <Route path="*" element={<NotFound />} />
          </Routes>
        </main>
      </div>
    </ModifyProvider>
  </AuthProvider>
);

export default App;
