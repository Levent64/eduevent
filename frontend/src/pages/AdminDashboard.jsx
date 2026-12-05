import React, { useState } from 'react';
import { useAuth } from '../context/AuthContext';
import { useModify } from '../context/ModifyContext';
import { fullName } from '../services/apiClient';

const VALID_ROLES = [
  { value: 'participant', label: 'Participant' },
  { value: 'organizer', label: 'Organizer' },
  { value: 'admin', label: 'Admin' },
];

export const AdminDashboard = () => {
  const { user: currentUser } = useAuth();
  const { users, loading, error, fetchUsers, updateUserRole, deleteUser } = useModify();
  const [busyUserId, setBusyUserId] = useState(null);
  const [actionError, setActionError] = useState('');
  const [statusMessage, setStatusMessage] = useState('');

  const handleRoleChange = async (userId, newRole) => {
    setBusyUserId(userId);
    setActionError('');
    setStatusMessage('');

    try {
      await updateUserRole(userId, newRole);
      setStatusMessage('Role updated with success.');
    } catch (err) {
      setActionError(err.message || 'Error during the user update.');
    } finally {
      setBusyUserId(null);
    }
  };

  const handleDeleteUser = async (targetUser) => {
    const confirmed = window.confirm(
      `Are you sure you want to delete user "${fullName(targetUser)}" (${targetUser.email})?`
    );
    if (!confirmed) return;

    setBusyUserId(targetUser.id);
    setActionError('');
    setStatusMessage('');

    try {
      await deleteUser(targetUser.id);
      setStatusMessage(`User "${fullName(targetUser)}" deleted.`);
    } catch (err) {
      setActionError(err.message || 'Error during the user delete.');
    } finally {
      setBusyUserId(null);
    }
  };

  const displayError = actionError || error;

  return (
    <div className="max-w-5xl mx-auto py-10 px-4">
      <div className="bg-white p-8 rounded-2xl shadow-md border border-gray-100 space-y-6">
        <div className="flex items-center justify-between flex-wrap gap-4">
          <div className="flex items-center space-x-3">
            <span className="p-3 bg-purple-100 text-purple-600 rounded-xl">⚡</span>
            <div>
              <h2 className="text-2xl font-bold text-gray-900">Admin Dashboard</h2>
              <p className="text-sm text-gray-500">Authorized Only</p>
            </div>
          </div>
          <button
            type="button"
            onClick={fetchUsers}
            disabled={loading}
            className="px-4 py-2 text-sm font-medium text-purple-700 bg-purple-50 hover:bg-purple-100 rounded-xl border border-purple-200 transition disabled:opacity-50"
          >
            {loading ? 'Updating...' : 'Refresh List'}
          </button>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div className="p-4 bg-purple-50 rounded-xl border border-purple-100">
            <p className="text-sm text-purple-600 font-medium">Users Amount</p>
            <p className="text-2xl font-bold text-purple-900 mt-1">
              {loading ? '...' : users.length}
            </p>
          </div>
          <div className="p-4 bg-indigo-50 rounded-xl border border-indigo-100">
            <p className="text-sm text-indigo-600 font-medium">Current Role</p>
            <p className="text-2xl font-bold text-indigo-900 mt-1 capitalize">
              {currentUser?.role || 'Admin'}
            </p>
          </div>
        </div>

        {displayError && (
          <div className="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
            {displayError}
          </div>
        )}

        {statusMessage && (
          <div className="p-4 rounded-xl bg-green-50 border border-green-200 text-sm text-green-700">
            {statusMessage}
          </div>
        )}

        <div className="overflow-x-auto border border-gray-200 rounded-xl">
          <table className="min-w-full divide-y divide-gray-200 text-left text-sm">
            <thead className="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
              <tr>
                <th className="px-6 py-3">Name</th>
                <th className="px-6 py-3">Email</th>
                <th className="px-6 py-3">Role</th>
                <th className="px-6 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100 bg-white">
              {loading ? (
                <tr>
                  <td colSpan="4" className="px-6 py-8 text-center text-gray-500">
                    Users loading...
                  </td>
                </tr>
              ) : users.length === 0 ? (
                <tr>
                  <td colSpan="4" className="px-6 py-8 text-center text-gray-500">
                    No user was found.
                  </td>
                </tr>
              ) : (
                users.map((u) => {
                  const isSelf = currentUser?.id === u.id;
                  const isBusy = busyUserId === u.id;

                  return (
                    <tr key={u.id} className="hover:bg-gray-50 transition">
                      <td className="px-6 py-4 font-medium text-gray-900">
                        {fullName(u)}
                        {isSelf && (
                          <span className="ml-2 text-xs px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">
                            You
                          </span>
                        )}
                      </td>
                      <td className="px-6 py-4 text-gray-600">{u.email}</td>
                      <td className="px-6 py-4">
                        <select
                          value={u.role}
                          disabled={isBusy}
                          onChange={(e) => handleRoleChange(u.id, e.target.value)}
                          className="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm text-gray-800 focus:border-purple-500 focus:outline-none disabled:opacity-50"
                        >
                          {VALID_ROLES.map((roleOption) => (
                            <option key={roleOption.value} value={roleOption.value}>
                              {roleOption.label}
                            </option>
                          ))}
                        </select>
                      </td>
                      <td className="px-6 py-4 text-right">
                        <button
                          type="button"
                          disabled={isSelf || isBusy}
                          onClick={() => handleDeleteUser(u)}
                          title={isSelf ? 'You cannot delete your own account' : 'Delete user'}
                          className="px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg border border-red-200 transition disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                          {isBusy ? 'Please wait...' : 'Delete'}
                        </button>
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
};

export default AdminDashboard;
