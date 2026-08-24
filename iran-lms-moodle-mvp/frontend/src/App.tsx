import { Navigate, Route, Routes } from 'react-router-dom';
import { LoginPage } from './pages/LoginPage';
import { HomePage, UnauthorizedPage } from './pages/Placeholders';
import { ProtectedRoute } from './routes/ProtectedRoute';
import { AppShell } from './components/AppShell';
import { StudentCertificates, StudentCourseView, StudentCourses, StudentDashboard, StudentProgress } from './pages/LearnerPages';
import { TeacherCourses, TeacherDashboard, TeacherLearners, TeacherReports } from './pages/TeacherPages';
import { OrganizationCourses, OrganizationDashboard, OrganizationLearners, OrganizationReports } from './pages/OrganizationPages';
import { AdminCourses, AdminDashboard, AdminOrganizations, AdminReports, AdminUsers } from './pages/AdminPages';

export function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route element={<ProtectedRoute />}>
        <Route path="/app" element={<AppShell />}>
          <Route index element={<HomePage />} />
          <Route element={<ProtectedRoute role="student" />}>
            <Route path="student" element={<StudentDashboard />} />
            <Route path="student/courses" element={<StudentCourses />} />
            <Route path="student/courses/:courseId" element={<StudentCourseView />} />
            <Route path="student/progress" element={<StudentProgress />} />
            <Route path="student/certificates" element={<StudentCertificates />} />
          </Route>
          <Route element={<ProtectedRoute role="teacher" />}>
            <Route path="teacher" element={<TeacherDashboard />} />
            <Route path="teacher/courses" element={<TeacherCourses />} />
            <Route path="teacher/learners" element={<TeacherLearners />} />
            <Route path="teacher/reports" element={<TeacherReports />} />
          </Route>
          <Route element={<ProtectedRoute role="organization" />}>
            <Route path="organization" element={<OrganizationDashboard />} />
            <Route path="organization/learners" element={<OrganizationLearners />} />
            <Route path="organization/courses" element={<OrganizationCourses />} />
            <Route path="organization/reports" element={<OrganizationReports />} />
          </Route>
          <Route element={<ProtectedRoute role="admin" />}>
            <Route path="admin" element={<AdminDashboard />} />
            <Route path="admin/organizations" element={<AdminOrganizations />} />
            <Route path="admin/users" element={<AdminUsers />} />
            <Route path="admin/courses" element={<AdminCourses />} />
            <Route path="admin/reports" element={<AdminReports />} />
          </Route>
          <Route path="unauthorized" element={<UnauthorizedPage />} />
        </Route>
      </Route>
      <Route path="/" element={<Navigate to="/app" replace />} />
      <Route path="*" element={<Navigate to="/app" replace />} />
    </Routes>
  );
}
