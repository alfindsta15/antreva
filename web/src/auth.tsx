import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { ApiError, api, hasToken, setBusinessId, setToken } from './api';
import type { User } from './types';

const ALLOWED = ['branch_admin', 'business_admin', 'super_admin'];

interface AuthState {
  user: User | null;
  ready: boolean;
  login: (email: string, password: string) => Promise<void>;
  logout: () => void;
}

const Ctx = createContext<AuthState>({ user: null, ready: false, login: async () => {}, logout: () => {} });
export const useAuth = () => useContext(Ctx);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [ready, setReady] = useState(false);

  const logout = useCallback(() => {
    setToken(null);
    setBusinessId(null);
    setUser(null);
  }, []);

  useEffect(() => {
    const onUnauthorized = () => setUser(null);
    window.addEventListener('antreva:unauthorized', onUnauthorized);
    return () => window.removeEventListener('antreva:unauthorized', onUnauthorized);
  }, []);

  useEffect(() => {
    if (!hasToken()) {
      setReady(true);
      return;
    }
    api<User>('/me')
      .then((u) => (ALLOWED.includes(u.role ?? '') ? setUser(u) : logout()))
      .catch(() => logout())
      .finally(() => setReady(true));
  }, [logout]);

  const login = useCallback(async (email: string, password: string) => {
    setToken(null);
    const res = await api<{ token: string; user: User }>('/auth/login', {
      method: 'POST',
      body: { email, password, device_name: 'admin-web' },
    });
    if (!ALLOWED.includes(res.user.role ?? '')) {
      throw new ApiError('Akun ini tidak memiliki akses ke dashboard admin.', 403);
    }
    setToken(res.token);
    setUser(res.user);
  }, []);

  return <Ctx.Provider value={{ user, ready, login, logout }}>{children}</Ctx.Provider>;
}
