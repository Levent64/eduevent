import React, { createContext, useState, useContext, useEffect } from 'react';

const AuthContext = createContext();

export const useAuth = () => useContext(AuthContext);

export const AuthProvider = ({ children }) => {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const savedUser = localStorage.getItem('user');
    if (savedUser) {
      setUser(JSON.parse(savedUser));
    }
    setLoading(false);
  }, []);

  const login = async (email, password) => {
    return new Promise((resolve, reject) => {
      setTimeout(() => {
        let loggedUser = null;
        if (email === 'admin@test.com' && password === 'password123') {
          loggedUser = { id: 1, name: 'Admin User', email, role: 'admin' };
        } else if (email === 'user@test.com' && password === 'password123') {
          loggedUser = { id: 2, name: 'Standard User', email, role: 'user' };
        }

        if (loggedUser) {
          setUser(loggedUser);
          localStorage.setItem('user', JSON.stringify(loggedUser));
          resolve(loggedUser);
        } else {
          reject(new Error('Credenziali non valide'));
        }
      }, 1000);
    });
  };

  const register = async (userData) => {
    return new Promise((resolve) => {
      setTimeout(() => {
        const newUser = { id: Date.now(), ...userData, role: 'user' };
        setUser(newUser);
        localStorage.setItem('user', JSON.stringify(newUser));
        resolve(newUser);
      }, 1000);
    });
  };

  const logout = () => {
    localStorage.removeItem('user');
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  );
};
