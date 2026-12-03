import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';

const ModifyContext = createContext();
const API_URL = 'http://localhost:8000';

export const useModify = () => useContext(ModifyContext);

export const ModifyProvider = ({ children }) => {
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const fetchUsers = useCallback(async () => {
    setLoading(true);
    setError('');

    try {
      const response = await fetch(`${API_URL}/users`);
      const data = await response.json();

      if (!response.ok) {
        throw new Error(data.message || 'Failed to load users.');
      }

      setUsers(Array.isArray(data) ? data : []);
    } catch (err) {
      setError(err.message || 'Unable to connect to the server.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchUsers();
  }, [fetchUsers]);

  const updateUserRole = async (userId, role) => {
    const response = await fetch(`${API_URL}/users/${userId}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ role }),
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to update user role.');
    }

    setUsers((prev) =>
      prev.map((u) => (u.id === userId ? { ...u, ...(data.user || { role }) } : u))
    );

    return data.user;
  };

  const deleteUser = async (userId) => {
    const response = await fetch(`${API_URL}/users/${userId}`, {
      method: 'DELETE',
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to delete user.');
    }

    setUsers((prev) => prev.filter((u) => u.id !== userId));
  };

  return (
    <ModifyContext.Provider
      value={{
        users,
        loading,
        error,
        fetchUsers,
        updateUserRole,
        deleteUser,
      }}
    >
      {children}
    </ModifyContext.Provider>
  );
};
