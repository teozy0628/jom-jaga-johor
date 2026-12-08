import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { Platform } from 'react-native';
import { api, getAuthToken, setAuthToken } from '../services/api';
import type { MetaBootstrap, User } from '../types';

interface AuthContextValue {
  user: User | null;
  meta: MetaBootstrap | null;
  unreadNotifications: number;
  loading: boolean;
  login: (email: string, password: string) => Promise<void>;
  register: (payload: {
    name: string;
    email: string;
    phone?: string;
    password: string;
    password_confirmation: string;
  }) => Promise<void>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
  refreshMeta: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [meta, setMeta] = useState<MetaBootstrap | null>(null);
  const [unreadNotifications, setUnreadNotifications] = useState(0);
  const [loading, setLoading] = useState(true);

  const refreshMeta = useCallback(async () => {
    try {
      const res = await api.getMeta();
      setMeta(res);
    } catch {
      // Allow UI to render and let user update server URL if needed
    }
  }, []);

  const refreshUser = useCallback(async () => {
    const token = await getAuthToken();
    if (!token) {
      setUser(null);
      setUnreadNotifications(0);
      return;
    }
    try {
      const res = await api.me();
      setUser(res.user);
      setUnreadNotifications(res.unread_notifications);
    } catch {
      await setAuthToken(null);
      setUser(null);
      setUnreadNotifications(0);
    }
  }, []);

  useEffect(() => {
    (async () => {
      setLoading(true);
      await Promise.all([refreshMeta(), refreshUser()]);
      setLoading(false);
    })();
  }, [refreshMeta, refreshUser]);

  const login = async (email: string, password: string) => {
    const res = await api.login({
      email,
      password,
      device_name: `JJJ-${Platform.OS}`,
    });
    await setAuthToken(res.token);
    setUser(res.user);
    await refreshUser();
  };

  const register = async (payload: {
    name: string;
    email: string;
    phone?: string;
    password: string;
    password_confirmation: string;
  }) => {
    const res = await api.register({
      ...payload,
      device_name: `JJJ-${Platform.OS}`,
    });
    await setAuthToken(res.token);
    setUser(res.user);
    await refreshUser();
  };

  const logout = async () => {
    try {
      await api.logout();
    } catch {
      // Ignore network errors during logout
    }
    await setAuthToken(null);
    setUser(null);
    setUnreadNotifications(0);
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        meta,
        unreadNotifications,
        loading,
        login,
        register,
        logout,
        refreshUser,
        refreshMeta,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used inside AuthProvider');
  }
  return ctx;
}
