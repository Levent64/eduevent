import React from 'react';
import { Navigate, Outlet } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

const ProtectedRoute = ({ allowedRoles }) => {
  const { user, loading } = useAuth();

  // Attende il ripristino dello stato iniziale
  if (loading) {
    return <div>Caricamento...</div>;
  }

  // Blocco utenti non autenticati
  if (!user) {
    return <Navigate to="/login" replace />;
  }

  // Blocco utenti senza ruoli autorizzati
  if (allowedRoles && !allowedRoles.includes(user.role)) {
    return <Navigate to="/unauthorized" replace />;
  }

  return <Outlet />;
};

export default ProtectedRoute;
