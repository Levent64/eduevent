import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';
import { apiRequest } from '../services/apiClient';

const AuthContext = createContext();
const STORAGE_KEY = 'eduevent_session';

export const useAuth = () => useContext(AuthContext);

const loadSession = () => {
  try {
    const session = JSON.parse(localStorage.getItem(STORAGE_KEY));
    return session?.token && session?.user ? session : null;
  } catch {
    return null;
  }
};

const saveSession = (session) => {
  if (session) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
  } else {
    localStorage.removeItem(STORAGE_KEY);
  }
};

export const AuthProvider = ({ children }) => {
  const [session, setSession] = useState(loadSession);
  const [loading, setLoading] = useState(() => loadSession() !== null);

  const token = session?.token ?? null;
  const user = session?.user ?? null;

  const startSession = (data) => {
    const next = { token: data.token, user: data.user };
    saveSession(next);
    setSession(next);
    return next.user;
  };

  const logout = useCallback(() => {
    saveSession(null);
    setSession(null);
  }, []);

  const authRequest = useCallback(
    async (path, options = {}) => {
      try {
        return await apiRequest(path, { ...options, token });
      } catch (err) {
        if (err.status === 401) logout();
        throw err;
      }
    },
    [token, logout]
  );

  useEffect(() => {
    const stored = loadSession();
    if (!stored) return;

    apiRequest('/me', { token: stored.token })
      .then((freshUser) => {
        const next = { token: stored.token, user: freshUser };
        saveSession(next);
        setSession(next);
      })
      .catch((err) => {
        if (err.status === 401) logout();
      })
      .finally(() => setLoading(false));
  }, [logout]);

  const login = async (email, password) => {
    const data = await apiRequest('/login', { method: 'POST', body: { email, password } });
    return startSession(data);
  };

  const register = async (userData) => {
    const data = await apiRequest('/users', { method: 'POST', body: userData });
    return startSession(data);
  };

  const updateCurrentUser = (updatedFields) => {
    setSession((prev) => {
      if (!prev) return null;
      const next = { ...prev, user: { ...prev.user, ...updatedFields } };
      saveSession(next);
      return next;
    });
  };

  return (
    <AuthContext.Provider
      value={{ user, token, loading, login, register, logout, updateCurrentUser, authRequest }}
    >
      {children}
    </AuthContext.Provider>
  );
};
