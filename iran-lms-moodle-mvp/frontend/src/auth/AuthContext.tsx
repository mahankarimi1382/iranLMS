import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { getAccessContext, isUnauthorizedError, login as moodleLogin, MoodleApiError } from '../api/moodleClient';
import type { AccessContext, AppRole, SessionState } from '../types/auth';

const STORAGE_KEY = 'iran-lms-mvp-session';

type AuthStatus = 'loading' | 'anonymous' | 'authenticated';

interface AuthContextValue {
  status: AuthStatus;
  token: string | null;
  access: AccessContext | null;
  login: (username: string, password: string) => Promise<string>;
  logout: () => void;
  refresh: () => Promise<void>;
  canAccessRole: (role: AppRole) => boolean;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

function readSession(): SessionState | null {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    return raw ? JSON.parse(raw) as SessionState : null;
  } catch {
    return null;
  }
}

function writeSession(session: SessionState): void {
  localStorage.setItem(STORAGE_KEY, JSON.stringify(session));
}

function clearSession(): void {
  localStorage.removeItem(STORAGE_KEY);
}

export function canRoleAccess(access: AccessContext | null, role: AppRole): boolean {
  if (!access) return false;
  if (access.roles.isAdmin) return true;
  if (role === 'student') return access.roles.isLearner || access.roles.isTeacher || access.roles.isOrganizationManager;
  if (role === 'teacher') return access.roles.isTeacher;
  if (role === 'organization') return access.roles.isOrganizationManager;
  if (role === 'admin') return access.roles.isAdmin;
  return false;
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [status, setStatus] = useState<AuthStatus>('loading');
  const [token, setToken] = useState<string | null>(null);
  const [access, setAccess] = useState<AccessContext | null>(null);

  const logout = useCallback(() => {
    clearSession();
    setToken(null);
    setAccess(null);
    setStatus('anonymous');
  }, []);

  const refresh = useCallback(async () => {
    const stored = readSession();
    if (!stored?.token) {
      setStatus('anonymous');
      return;
    }
    try {
      const nextAccess = await getAccessContext(stored.token);
      const nextSession = { token: stored.token, user: nextAccess.user, access: nextAccess };
      writeSession(nextSession);
      setToken(stored.token);
      setAccess(nextAccess);
      setStatus('authenticated');
    } catch (error) {
      if (isUnauthorizedError(error)) {
        logout();
        return;
      }
      console.error(error);
      logout();
    }
  }, [logout]);

  useEffect(() => { void refresh(); }, [refresh]);

  const login = useCallback(async (username: string, password: string): Promise<string> => {
    try {
      const tokenResponse = await moodleLogin(username, password);
      const nextAccess = await getAccessContext(tokenResponse.token);
      const session = { token: tokenResponse.token, user: nextAccess.user, access: nextAccess };
      writeSession(session);
      setToken(tokenResponse.token);
      setAccess(nextAccess);
      setStatus('authenticated');
      return nextAccess.defaultRoute;
    } catch (error) {
      if (error instanceof MoodleApiError) throw error;
      throw new MoodleApiError('Login failed', 'LOGIN_FAILED', undefined, error);
    }
  }, []);

  const value = useMemo<AuthContextValue>(() => ({
    status,
    token,
    access,
    login,
    logout,
    refresh,
    canAccessRole: (role) => canRoleAccess(access, role),
  }), [status, token, access, login, logout, refresh]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const value = useContext(AuthContext);
  if (!value) throw new Error('useAuth must be used inside AuthProvider');
  return value;
}
