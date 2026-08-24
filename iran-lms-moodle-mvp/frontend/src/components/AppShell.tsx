import { NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';

export function AppShell() {
  const { access, logout } = useAuth();
  const navigate = useNavigate();
  const roles = access?.roles;

  const doLogout = () => {
    logout();
    navigate('/login', { replace: true });
  };

  return (
    <div className="app-shell">
      <header className="app-header">
        <div>
          <strong>Iran LMS MVP</strong>
          <span className="muted"> زیرساخت احراز هویت React</span>
        </div>
        <div className="user-box">
          <span>{access?.user.fullname}</span>
          <span className="badge">{access?.primaryRole}</span>
          <button onClick={doLogout}>خروج</button>
        </div>
      </header>
      <aside className="sidebar">
        <NavLink to="/app">خانه</NavLink>
        {roles?.isLearner && <><NavLink to="/app/student">Dashboard فراگیر</NavLink><NavLink to="/app/student/courses">My Courses</NavLink><NavLink to="/app/student/progress">Progress</NavLink><NavLink to="/app/student/certificates">Certificates</NavLink></>}
        {roles?.isTeacher && <><NavLink to="/app/teacher">Dashboard مدرس</NavLink><NavLink to="/app/teacher/courses">My Courses</NavLink><NavLink to="/app/teacher/learners">Learners</NavLink><NavLink to="/app/teacher/reports">Reports</NavLink></>}
        {roles?.isOrganizationManager && <><NavLink to="/app/organization">Dashboard سازمان</NavLink><NavLink to="/app/organization/learners">Learners</NavLink><NavLink to="/app/organization/courses">Courses</NavLink><NavLink to="/app/organization/reports">Reports</NavLink></>}
        {roles?.isAdmin && <><NavLink to="/app/admin">Dashboard ادمین</NavLink><NavLink to="/app/admin/organizations">Organizations</NavLink><NavLink to="/app/admin/users">Users</NavLink><NavLink to="/app/admin/courses">Courses</NavLink><NavLink to="/app/admin/reports">Reports</NavLink></>}
      </aside>
      <main className="main-content">
        <Outlet />
      </main>
    </div>
  );
}
