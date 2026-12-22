import React, { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react';
import { AppState, Platform } from 'react-native';
import { api, getAuthToken, setAuthToken } from '../services/api';
import type { MetaBootstrap, NotificationItem, User } from '../types';
import { registerForPushNotificationsAsync } from '../utils/pushNotifications';

interface AuthContextValue {
  user: User | null;
  meta: MetaBootstrap | null;
  serverReachable: boolean;
  unreadNotifications: number;
  liveNotification: NotificationItem | null;
  dismissLiveNotification: () => void;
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
  refreshMeta: () => Promise<boolean>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [meta, setMeta] = useState<MetaBootstrap | null>(null);
  const [serverReachable, setServerReachable] = useState(true);
  const [unreadNotifications, setUnreadNotifications] = useState(0);
  const [liveNotification, setLiveNotification] = useState<NotificationItem | null>(null);
  const [loading, setLoading] = useState(true);
  const prevUnreadRef = useRef<number | null>(null);
  const registeredPushTokenRef = useRef<string | null>(null);

  const refreshMeta = useCallback(async (): Promise<boolean> => {
    try {
      const res = await api.getMeta();
      setMeta(res);
      setServerReachable(true);
      return true;
    } catch {
      setServerReachable(false);
      return false;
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
      const nextUnread = res.unread_notifications;
      const prevUnread = prevUnreadRef.current;
      setUnreadNotifications(nextUnread);
      prevUnreadRef.current = nextUnread;

      if (prevUnread !== null && nextUnread > prevUnread) {
        api.getNotifications().then((notifRes) => {
          const newest = notifRes.data.find((n) => !n.is_read) ?? notifRes.data[0];
          if (newest) {
            setLiveNotification(newest);
          }
        }).catch(() => {});
      }
    } catch {
      await setAuthToken(null);
      setUser(null);
      setUnreadNotifications(0);
      prevUnreadRef.current = null;
    }
  }, []);

  useEffect(() => {
    (async () => {
      setLoading(true);
      await Promise.all([refreshMeta(), refreshUser()]);
      setLoading(false);
    })();
  }, [refreshMeta, refreshUser]);

  // Register Expo Push Token when authenticated on a real device / standalone build
  useEffect(() => {
    if (!user) return;
    let active = true;
    registerForPushNotificationsAsync().then((expoToken) => {
      if (!active || !expoToken) return;
      registeredPushTokenRef.current = expoToken;
      api.registerPushToken({
        expo_push_token: expoToken,
        platform: Platform.OS,
        device_name: `JJJ-${Platform.OS}`,
      }).catch(() => {});
    });
    return () => {
      active = false;
    };
  }, [user?.id]);

  // Foreground notification polling & AppState resume sync
  useEffect(() => {
    if (!user) return;
    const interval = setInterval(() => {
      refreshUser();
    }, 25000);

    const sub = AppState.addEventListener('change', (state) => {
      if (state === 'active') {
        refreshUser();
      }
    });

    return () => {
      clearInterval(interval);
      sub.remove();
    };
  }, [user, refreshUser]);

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
      if (registeredPushTokenRef.current) {
        await api.unregisterPushToken(registeredPushTokenRef.current);
      }
      await api.logout();
    } catch {
      // Ignore network errors during logout
    }
    registeredPushTokenRef.current = null;
    await setAuthToken(null);
    setUser(null);
    setUnreadNotifications(0);
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        meta,
        serverReachable,
        unreadNotifications,
        liveNotification,
        dismissLiveNotification: () => setLiveNotification(null),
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
