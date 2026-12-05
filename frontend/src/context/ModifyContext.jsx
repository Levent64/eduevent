import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';
import { useAuth } from './AuthContext';

const ModifyContext = createContext();

export const useModify = () => useContext(ModifyContext);

export const ModifyProvider = ({ children }) => {
  const { user, authRequest, updateCurrentUser } = useAuth();
  const isAdmin = user?.role === 'admin';

  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  // The user list is admin-only on the server.
  const fetchUsers = useCallback(async () => {
    setLoading(true);
    setError('');

    try {
      const data = await authRequest('/users');
      setUsers(Array.isArray(data) ? data : []);
    } catch (err) {
      setError(err.message || 'Failed to load users.');
    } finally {
      setLoading(false);
    }
  }, [authRequest]);

  useEffect(() => {
    if (isAdmin) {
      fetchUsers();
    } else {
      setUsers([]);
      setError('');
    }
  }, [isAdmin, fetchUsers]);

  const updateUser = async (userId, updatedData) => {
    const data = await authRequest(`/users/${userId}`, { method: 'PUT', body: updatedData });

    setUsers((prev) => prev.map((u) => (u.id === userId ? { ...u, ...data.user } : u)));
    if (userId === user?.id) updateCurrentUser(data.user);

    return data.user;
  };

  const updateUserRole = (userId, role) => updateUser(userId, { role });

  const deleteUser = async (userId) => {
    await authRequest(`/users/${userId}`, { method: 'DELETE' });

    setUsers((prev) => prev.filter((u) => u.id !== userId));
  };

  return (
    <ModifyContext.Provider
      value={{
        users,
        loading,
        error,
        fetchUsers,
        updateUser,
        updateUserRole,
        deleteUser,
      }}
    >
      {children}
    </ModifyContext.Provider>
  );
};
