import React from 'react';
import { Link } from 'react-router-dom';

export const Unauthorized = () => (
  <div className="min-h-[calc(100vh-4rem)] flex items-center justify-center bg-gray-50 px-4">
    <div className="text-center max-w-md bg-white p-8 rounded-2xl shadow-lg border border-gray-100">
      <div className="w-16 h-16 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
        🚫
      </div>
      <h2 className="text-2xl font-bold text-gray-900 mb-2">Accesso Negato</h2>
      <p className="text-gray-600 text-sm mb-6">
        Non disponi dei permessi necessari per visualizzare questa pagina.
      </p>
      <Link
        to="/profile"
        className="inline-block bg-gray-900 hover:bg-gray-800 text-white font-medium px-5 py-2.5 rounded-lg transition-colors text-sm"
      >
        Torna al Profilo
      </Link>
    </div>
  </div>
);

export default Unauthorized;
