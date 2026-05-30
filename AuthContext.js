import React, { createContext, useContext, useState, useEffect } from 'react';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { authAPI } from '../api/config';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user,    setUser]    = useState(null);
  const [loading, setLoading] = useState(true);

  // Check stored session on app start
  useEffect(() => {
    (async () => {
      try {
        const stored = await AsyncStorage.getItem('user');
        if (stored) setUser(JSON.parse(stored));
      } catch {}
      setLoading(false);
    })();
  }, []);

  const login = async (email, password) => {
    const { ok, data } = await authAPI.login(email, password);
    if (ok && data.user) {
      await AsyncStorage.setItem('user',  JSON.stringify(data.user));
      await AsyncStorage.setItem('token', data.token || '');
      setUser(data.user);
      return { success: true, user: data.user };
    }
    return { success: false, error: data.error || 'Login failed.' };
  };

  const register = async (name, email, password) => {
    const { ok, data } = await authAPI.register(name, email, password);
    if (ok && data.user) {
      await AsyncStorage.setItem('user',  JSON.stringify(data.user));
      await AsyncStorage.setItem('token', data.token || '');
      setUser(data.user);
      return { success: true, user: data.user };
    }
    return { success: false, error: data.error || 'Registration failed.' };
  };

  const logout = async () => {
    await AsyncStorage.multiRemove(['user', 'token']);
    setUser(null);
  };

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => useContext(AuthContext);
