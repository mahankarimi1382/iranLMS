import { getOrganizationReport } from '../api/moodleClient';
import { useAuth } from '../auth/AuthContext';
import { EmptyState, ErrorState, LoadingState, PageHeader, ProgressBar, StatCard } from '../components/ui';
import { useAsyncData } from '../hooks/useAsyncData';
import type { OrganizationReport } from '../types/reports';

function useAdminReport() {
  const { token } = useAuth();
  return useAsyncData<OrganizationReport>(
    () => getOrganizationReport(token ?? '', 'org-demo-mvp'),
    [token],
  );
}

export function AdminDashboard() {
  const { data, error, loading, retry } = useAdminReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  const { summary } = data;
  return (
    <section>
      <PageHeader title="Dashboard ادمین" subtitle={data.organization.name} />
      <div className="stats-grid">
        <StatCard label="فراگیران" value={summary.learnerCount} />
        <StatCard label="مدرسان" value={summary.teacherCount} />
        <StatCard label="دوره‌ها" value={summary.courseCount} />
        <StatCard label="ثبت‌نام‌ها" value={summary.enrollmentCount} />
      </div>
      <div className="stats-grid">
        <StatCard label="تکمیل دوره" value={summary.completionCount} />
        <StatCard label="گواهی صادرشده" value={summary.certificateIssuedCount} />
        <StatCard label="میانگین پیشرفت" value={`${Math.round(summary.averageProgressPercent ?? 0)}٪`} />
      </div>
    </section>
  );
}

export function AdminOrganizations() {
  const { data, error, loading, retry } = useAdminReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="سازمان‌ها" subtitle="سازمان‌های ثبت‌شده در سامانه." />
      <div className="panel">
        <h2>{data.organization.name}</h2>
        <p>
          شناسه: <code>{data.organization.idnumber}</code>
        </p>
        <p>
          تعداد دوره‌ها: <strong>{data.summary.courseCount}</strong>
        </p>
      </div>
    </section>
  );
}

export function AdminUsers() {
  const { data, error, loading, retry } = useAdminReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="کاربران" subtitle="گروه‌های کاربری سازمان." />
      {data.cohorts.length === 0 ? (
        <EmptyState message="گروه کاربری وجود ندارد." />
      ) : (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>نام گروه</th>
                <th>شناسه</th>
                <th>تعداد اعضا</th>
              </tr>
            </thead>
            <tbody>
              {data.cohorts.map((cohort) => (
                <tr key={cohort.id}>
                  <td>{cohort.name}</td>
                  <td>{cohort.idnumber}</td>
                  <td>{cohort.memberCount}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}

export function AdminCourses() {
  const { data, error, loading, retry } = useAdminReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="دوره‌ها" subtitle="دوره‌های سازمان." />
      {data.courses.length === 0 ? (
        <EmptyState message="دوره‌ای وجود ندارد." />
      ) : (
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>دوره</th>
                <th>کد</th>
                <th>فراگیران</th>
                <th>مدرسان</th>
                <th>تکمیل</th>
                <th>گواهی</th>
                <th>پیشرفت</th>
              </tr>
            </thead>
            <tbody>
              {data.courses.map((course) => (
                <tr key={course.courseid}>
                  <td>{course.fullname}</td>
                  <td>{course.shortname}</td>
                  <td>{course.learnerCount}</td>
                  <td>{course.teacherCount}</td>
                  <td>{course.completionCount}</td>
                  <td>{course.certificateIssuedCount}</td>
                  <td>
                    <ProgressBar value={course.averageProgressPercent} />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}

export function AdminReports() {
  const { data, error, loading, retry } = useAdminReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  const { summary } = data;
  return (
    <section>
      <PageHeader title="گزارش‌های ادمین" subtitle={data.organization.name} />
      <div className="stats-grid">
        <StatCard label="فراگیران" value={summary.learnerCount} />
        <StatCard label="مدرسان" value={summary.teacherCount} />
        <StatCard label="دوره‌ها" value={summary.courseCount} />
        <StatCard label="ثبت‌نام‌ها" value={summary.enrollmentCount} />
        <StatCard label="تکمیل" value={summary.completionCount} />
        <StatCard label="گواهی" value={summary.certificateIssuedCount} />
        <StatCard label="میانگین پیشرفت" value={`${Math.round(summary.averageProgressPercent ?? 0)}٪`} />
      </div>
    </section>
  );
}
