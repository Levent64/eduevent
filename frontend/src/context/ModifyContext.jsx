import React, { createContext, useState, useContext, useEffect, useCallback } from 'react';

const ModifyContext = createContext();
const API_URL = import.meta.env.VITE_API_URL;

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

  const updateUser = async (userId, updatedData) => {
    const response = await fetch(`${API_URL}/users/${userId}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify(updatedData),
    });

    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Failed to update user.');
    }

    const updatedFields = data.user || updatedData;

    setUsers((prev) =>
      prev.map((u) => (u.id === userId ? { ...u, ...updatedFields } : u))
    );

    return updatedFields;
  };

  const updateUserRole = (userId, role) => updateUser(userId, { role });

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
        updateUser,
        updateUserRole,
        deleteUser,
      }}
    >
      {children}
    </ModifyContext.Provider>
  );
};
