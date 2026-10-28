import React from 'react';

export const AdminDashboard = () => (
  <div className="max-w-5xl mx-auto py-10 px-4">
    <div className="bg-white p-8 rounded-2xl shadow-md border border-gray-100 space-y-6">
      <div className="flex items-center space-x-3">
        <span className="p-3 bg-purple-100 text-purple-600 rounded-xl">⚡</span>
        <div>
          <h2 className="text-2xl font-bold text-gray-900">Dashboard Amministratore</h2>
          <p className="text-sm text-gray-500">Area riservata al personale autorizzato</p>
        </div>
      </div>
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div className="p-4 bg-purple-50 rounded-xl border border-purple-100">
          <p className="text-sm text-purple-600 font-medium">Utenti Totali</p>
          <p className="text-2xl font-bold text-purple-900 mt-1">1,248</p>
        </div>
        <div className="p-4 bg-indigo-50 rounded-xl border border-indigo-100">
          <p className="text-sm text-indigo-600 font-medium">Ruolo Corrente</p>
          <p className="text-2xl font-bold text-indigo-900 mt-1">Admin</p>
        </div>
      </div>
    </div>
  </div>
);

export default AdminDashboard;
