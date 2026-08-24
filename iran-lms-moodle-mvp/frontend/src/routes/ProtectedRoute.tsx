import { Navigate, Outlet, useLocation } from 'react-router-dom';
import type { AppRole } from '../types/auth';
import { useAuth } from '../auth/AuthContext';

export function ProtectedRoute({ role }: { role?: AppRole }) {
  const { status, access, canAccessRole } = useAuth();
  const location = useLocation();

  if (status === 'loading') {
    return <div className="center-card">در حال بررسی نشست...</div>;
  }

  if (status !== 'authenticated' || !access) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  }

  if (role && !canAccessRole(role)) {
    return <Navigate to={access.defaultRoute || '/app'} replace state={{ denied: location.pathname }} />;
  }

  return <Outlet />;
}
