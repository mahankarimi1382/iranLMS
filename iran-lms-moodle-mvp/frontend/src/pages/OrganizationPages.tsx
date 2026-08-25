import { getOrganizationReport } from '../api/moodleClient';
import { useAuth } from '../auth/AuthContext';
import { EmptyState, ErrorState, LoadingState, PageHeader, ProgressBar, StatCard } from '../components/ui';
import { useAsyncData } from '../hooks/useAsyncData';
import type { OrganizationReport } from '../types/reports';

function useOrganizationReport() {
  const { token, access } = useAuth();
  const orgIdnumber = access?.organization?.idnumber ?? 'org-demo-mvp';
  return useAsyncData<OrganizationReport>(
    () => getOrganizationReport(token ?? '', orgIdnumber),
    [token, orgIdnumber],
  );
}

export function OrganizationDashboard() {
  const { data, error, loading, retry } = useOrganizationReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  const { summary } = data;
  return (
    <section>
      <PageHeader title="Dashboard سازمان" subtitle={data.organization.name} />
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

export function OrganizationLearners() {
  const { data, error, loading, retry } = useOrganizationReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="فراگیران سازمان" subtitle={data.organization.name} />
      <div className="panel">
        <h2>گروه‌ها (Cohorts)</h2>
        {data.cohorts.length === 0 ? (
          <EmptyState message="گروهی وجود ندارد." />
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
      </div>
    </section>
  );
}

export function OrganizationCourses() {
  const { data, error, loading, retry } = useOrganizationReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="دوره‌های سازمان" subtitle={data.organization.name} />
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

export function OrganizationReports() {
  const { data, error, loading, retry } = useOrganizationReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  const { summary } = data;
  return (
    <section>
      <PageHeader title="گزارش سازمان" subtitle={data.organization.name} />
      <div className="stats-grid">
        <StatCard label="فراگیران" value={summary.learnerCount} />
        <StatCard label="مدرسان" value={summary.teacherCount} />
        <StatCard label="دوره‌ها" value={summary.courseCount} />
        <StatCard label="ثبت‌نام‌ها" value={summary.enrollmentCount} />
        <StatCard label="تکمیل" value={summary.completionCount} />
        <StatCard label="گواهی" value={summary.certificateIssuedCount} />
        <StatCard label="میانگین پیشرفت" value={`${Math.round(summary.averageProgressPercent ?? 0)}٪`} />
      </div>

      <div className="panel">
        <h2>گروه‌ها</h2>
        <ul>
          {data.cohorts.map((cohort) => (
            <li key={cohort.id}>
              {cohort.name} — {cohort.memberCount} عضو
            </li>
          ))}
        </ul>
      </div>
    </section>
  );
}
