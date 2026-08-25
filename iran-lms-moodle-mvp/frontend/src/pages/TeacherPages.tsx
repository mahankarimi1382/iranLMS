import { useState } from 'react';
import { exportTeacherCourseReportCsv, getTeacherCourseReport } from '../api/moodleClient';
import { useAuth } from '../auth/AuthContext';
import { EmptyState, ErrorState, LoadingState, PageHeader, ProgressBar, StatCard, StatusBadge, downloadCsv } from '../components/ui';
import { useAsyncData } from '../hooks/useAsyncData';
import type { TeacherCourseReport } from '../types/reports';

function useTeacherCourse() {
  const { token, access } = useAuth();
  const course = access?.teacherCourses?.[0];
  const courseid = course?.id ?? 0;
  const report = useAsyncData<TeacherCourseReport>(
    () => getTeacherCourseReport(token ?? '', courseid),
    [token, courseid],
  );
  return { report, course };
}

export function TeacherDashboard() {
  const { report, course } = useTeacherCourse();
  if (report.loading) return <LoadingState />;
  if (report.error || !report.data) return <ErrorState error={report.error} onRetry={report.retry} />;

  const { summary, learners } = report.data;
  return (
    <section>
      <PageHeader title="Dashboard مدرس" subtitle={course?.fullname ?? report.data.course.fullname} />
      <div className="stats-grid">
        <StatCard label="فراگیران" value={summary.learnerCount} />
        <StatCard label="تکمیل دوره" value={summary.completionCount} />
        <StatCard label="گواهی صادرشده" value={summary.certificateIssuedCount} />
        <StatCard label="میانگین پیشرفت" value={`${Math.round(summary.averageProgressPercent ?? 0)}٪`} />
      </div>

      <div className="panel">
        <h2>فراگیران دوره</h2>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>فراگیر</th>
                <th>وضعیت ثبت‌نام</th>
                <th>پیشرفت</th>
                <th>تکمیل</th>
                <th>گواهی</th>
              </tr>
            </thead>
            <tbody>
              {learners.map((row) => (
                <tr key={row.user.id}>
                  <td>{row.user.fullname}</td>
                  <td>
                    <StatusBadge ok={row.enrollment.enrolled} yes={row.enrollment.status} no="غیرفعال" />
                  </td>
                  <td>
                    <ProgressBar value={row.progress.progressPercent} />
                  </td>
                  <td>
                    <StatusBadge ok={row.progress.courseComplete} yes="تکمیل" no="در جریان" />
                  </td>
                  <td>
                    <StatusBadge ok={row.certificate.issued} yes="صادر شد" no="—" />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </section>
  );
}

export function TeacherCourses() {
  const { access } = useAuth();
  const courses = access?.teacherCourses ?? [];
  return (
    <section>
      <PageHeader title="دوره‌های من" subtitle="دوره‌هایی که به عنوان مدرس به آن‌ها دسترسی دارید." />
      {courses.length === 0 ? (
        <EmptyState message="دوره‌ای برای نمایش وجود ندارد." />
      ) : (
        <div className="grid-2">
          {courses.map((course) => (
            <div className="card" key={course.id}>
              <h2>{course.fullname}</h2>
              <p className="muted">{course.shortname}</p>
              <p>
                شناسه دوره: <code>{course.id}</code>
              </p>
            </div>
          ))}
        </div>
      )}
    </section>
  );
}

export function TeacherLearners() {
  const { report } = useTeacherCourse();
  if (report.loading) return <LoadingState />;
  if (report.error || !report.data) return <ErrorState error={report.error} onRetry={report.retry} />;

  return (
    <section>
      <PageHeader title="فراگیران دوره" subtitle={report.data.course.fullname} />
      <div className="table-wrap">
        <table>
          <thead>
            <tr>
              <th>نام کاربری</th>
              <th>نام کامل</th>
              <th>ایمیل</th>
              <th>پیشرفت</th>
              <th>گواهی</th>
            </tr>
          </thead>
          <tbody>
            {report.data.learners.map((row) => (
              <tr key={row.user.id}>
                <td>{row.user.username}</td>
                <td>{row.user.fullname}</td>
                <td>{row.user.email ?? '—'}</td>
                <td>
                  <ProgressBar value={row.progress.progressPercent} />
                </td>
                <td>
                  <StatusBadge ok={row.certificate.issued} yes="صادر شد" no="—" />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}

export function TeacherReports() {
  const { token } = useAuth();
  const { report, course } = useTeacherCourse();
  const [exporting, setExporting] = useState(false);

  async function onExport() {
    if (!course) return;
    setExporting(true);
    try {
      const csv = await exportTeacherCourseReportCsv(token ?? '', course.id);
      downloadCsv(csv.filename, csv.content);
    } finally {
      setExporting(false);
    }
  }

  if (report.loading) return <LoadingState />;
  if (report.error || !report.data) return <ErrorState error={report.error} onRetry={report.retry} />;

  const { summary, learners } = report.data;
  return (
    <section>
      <PageHeader title="گزارش‌های دوره" subtitle={report.data.course.fullname} />
      <div className="stats-grid">
        <StatCard label="فراگیران" value={summary.learnerCount} />
        <StatCard label="تکمیل" value={summary.completionCount} />
        <StatCard label="گواهی" value={summary.certificateIssuedCount} />
        <StatCard label="میانگین پیشرفت" value={`${Math.round(summary.averageProgressPercent ?? 0)}٪`} />
      </div>

      <div className="actions">
        <button onClick={onExport} disabled={exporting}>
          {exporting ? 'در حال دریافت...' : 'خروجی CSV'}
        </button>
      </div>

      <div className="panel">
        <h2>جزئیات فراگیران</h2>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>فراگیر</th>
                <th>پیشرفت</th>
                <th>تکمیل دوره</th>
                <th>گواهی</th>
              </tr>
            </thead>
            <tbody>
              {learners.map((row) => (
                <tr key={row.user.id}>
                  <td>{row.user.fullname}</td>
                  <td>
                    <ProgressBar value={row.progress.progressPercent} />
                  </td>
                  <td>
                    <StatusBadge ok={row.progress.courseComplete} yes="تکمیل" no="در جریان" />
                  </td>
                  <td>
                    <StatusBadge ok={row.certificate.issued} yes="صادر شد" no="—" />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </section>
  );
}
