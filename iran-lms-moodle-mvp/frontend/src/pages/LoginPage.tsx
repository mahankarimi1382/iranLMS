import { FormEvent, useState } from 'react';
import { Navigate, useLocation, useNavigate } from 'react-router-dom';
import { MoodleApiError } from '../api/moodleClient';
import { useAuth } from '../auth/AuthContext';

export function LoginPage() {
  const { status, access, login } = useAuth();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const navigate = useNavigate();
  const location = useLocation();

  if (status === 'authenticated' && access) {
    return <Navigate to={access.defaultRoute} replace />;
  }

  async function onSubmit(event: FormEvent) {
    event.preventDefault();
    setLoading(true);
    setError(null);
    try {
      const route = await login(username, password);
      const from = (location.state as { from?: string } | null)?.from;
      navigate(from && from !== '/login' ? from : route, { replace: true });
    } catch (err) {
      if (err instanceof MoodleApiError) {
        setError(`${err.message} (${err.code})`);
      } else {
        setError('ورود ناموفق بود.');
      }
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="login-page">
      <form className="login-card" onSubmit={onSubmit}>
        <h1>ورود به LMS سازمانی</h1>
        <p>احراز هویت واقعی با Moodle Web Services انجام می‌شود.</p>
        <label>نام کاربری<input value={username} onChange={(e) => setUsername(e.target.value)} autoComplete="username" required /></label>
        <label>رمز عبور<input value={password} onChange={(e) => setPassword(e.target.value)} type="password" autoComplete="current-password" required /></label>
        {error && <div className="error" role="alert">{error}</div>}
        <button disabled={loading}>{loading ? 'در حال ورود...' : 'ورود'}</button>
        <div className="hint">کاربران تست: admin / teacher1 / learner1</div>
      </form>
    </div>
  );
}
