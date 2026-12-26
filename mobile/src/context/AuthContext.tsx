import React, { createContext, useContext, useEffect, useState } from 'react';
import { Platform } from 'react-native';
import * as SecureStore from 'expo-secure-store';
import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';
import { api, TOKEN_KEY } from '../api/client';

export interface StaffUser {
  id: number;
  name: string;
  email: string;
  mobile: string;
  roles: { slug: string; name: string }[];
  permissions: string[];
}

interface AuthContextValue {
  user: StaffUser | null;
  loading: boolean;
  login: (identifier: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue>({
  user: null,
  loading: true,
  login: async () => {},
  logout: async () => {},
});

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<StaffUser | null>(null);
  const [loading, setLoading] = useState(true);
  const [deviceToken, setDeviceToken] = useState<string | null>(null);

  useEffect(() => {
    (async () => {
      try {
        const token = await SecureStore.getItemAsync(TOKEN_KEY);
        if (token) {
          const { data } = await api.get('/auth/me');
          setUser(data.data);
          registerPushToken();
        }
      } catch {
        await SecureStore.deleteItemAsync(TOKEN_KEY);
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  const registerPushToken = async () => {
    try {
      if (!Device.isDevice) return;
      const { status } = await Notifications.requestPermissionsAsync();
      if (status !== 'granted') return;
      const pushToken = (await Notifications.getDevicePushTokenAsync()).data;
      setDeviceToken(pushToken);
      await api.post('/device-tokens', {
        token: pushToken,
        platform: Platform.OS === 'ios' ? 'IOS' : 'ANDROID',
        device_name: Device.modelName || 'Mobile',
      });
    } catch {
      // Push registration is best-effort on emulators without Google Play Services
    }
  };

  const login = async (identifier: string, password: string) => {
    const { data } = await api.post('/auth/login', {
      identifier,
      password,
      app: 'admin',
      device_name: Device.modelName || 'SANVEEN Mobile',
    });
    await SecureStore.setItemAsync(TOKEN_KEY, data.data.token);
    setUser(data.data.user);
    await registerPushToken();
  };

  const logout = async () => {
    try {
      await api.post('/auth/logout', { device_token: deviceToken });
    } catch {
      // ignore network errors on logout
    }
    await SecureStore.deleteItemAsync(TOKEN_KEY);
    setUser(null);
  };

  return <AuthContext.Provider value={{ user, loading, login, logout }}>{children}</AuthContext.Provider>;
};

export const useAuth = () => useContext(AuthContext);
