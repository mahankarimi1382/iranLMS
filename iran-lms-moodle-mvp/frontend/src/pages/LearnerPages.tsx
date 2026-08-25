import { Link, useParams } from 'react-router-dom';
import { getCourseContents, getLearnerReport } from '../api/moodleClient';
import { useAuth } from '../auth/AuthContext';
import { EmptyState, ErrorState, LoadingState, PageHeader, ProgressBar, StatCard, StatusBadge } from '../components/ui';
import { useAsyncData } from '../hooks/useAsyncData';
import type { LearnerReport, MoodleCourseContentSection } from '../types/reports';

function useLearnerReport() {
  const { token } = useAuth();
  return useAsyncData<LearnerReport>(() => getLearnerReport(token ?? ''), [token]);
}

export function StudentDashboard() {
  const { data, error, loading, retry } = useLearnerReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="Dashboard فراگیر" subtitle={`خوش آمدید، ${data.user.fullname}`} />
      <div className="stats-grid">
        <StatCard label="دوره‌های من" value={data.dashboard.courseCount} />
        <StatCard
          label="تکمیل‌شده"
          value={data.courses.filter((c) => c.progress.courseComplete).length}
        />
        <StatCard
          label="گواهی صادرشده"
          value={data.courses.filter((c) => c.certificate.issued).length}
        />
        <StatCard
          label="میانگین پیشرفت"
          value={`${Math.round(
            data.courses.length
              ? data.courses.reduce((sum, c) => sum + (c.progress.progressPercent ?? 0), 0) / data.courses.length
              : 0,
          )}٪`}
        />
      </div>

      <div className="panel">
        <h2>دوره‌های من</h2>
        {data.courses.length === 0 ? (
          <EmptyState message="هنوز در دوره‌ای ثبت‌نام نشده‌اید." />
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>دوره</th>
                  <th>کد</th>
                  <th>پیشرفت</th>
                  <th>وضعیت</th>
                  <th>گواهی</th>
                </tr>
              </thead>
              <tbody>
                {data.courses.map((course) => (
                  <tr key={course.id}>
                    <td>
                      <Link to={`/app/student/courses/${course.id}`}>{course.fullname}</Link>
                    </td>
                    <td>{course.shortname}</td>
                    <td>
                      <ProgressBar value={course.progress.progressPercent} />
                    </td>
                    <td>
                      <StatusBadge ok={course.progress.courseComplete} yes="تکمیل" no="در جریان" />
                    </td>
                    <td>
                      <StatusBadge ok={course.certificate.issued} yes="صادر شد" no="—" />
                    </td>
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

export function StudentCourses() {
  const { data, error, loading, retry } = useLearnerReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="دوره‌های من" subtitle="دوره‌هایی که در آن‌ها ثبت‌نام شده‌اید." />
      <div className="grid-2">
        {data.courses.length === 0 ? (
          <EmptyState message="هنوز در دوره‌ای ثبت‌نام نشده‌اید." />
        ) : (
          data.courses.map((course) => (
            <div className="card" key={course.id}>
              <h2>{course.fullname}</h2>
              <p className="muted">{course.shortname}</p>
              <p>
                پیشرفت: <StatusBadge ok={course.progress.courseComplete} yes="تکمیل" no="در جریان" />
              </p>
              <ProgressBar value={course.progress.progressPercent} />
              <div className="actions">
                <Link to={`/app/student/courses/${course.id}`}>
                  <button>مشاهده دوره</button>
                </Link>
              </div>
            </div>
          ))
        )}
      </div>
    </section>
  );
}

export function StudentCourseView() {
  const { courseId } = useParams<{ courseId: string }>();
  const id = Number(courseId);
  const { token } = useAuth();
  const { data, error, loading, retry } = useAsyncData<LearnerReport>(() => getLearnerReport(token ?? ''), [token]);
  const contents = useAsyncData<MoodleCourseContentSection[]>(
    () => getCourseContents(token ?? '', id),
    [token, id],
  );

  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  const course = data.courses.find((c) => c.id === id);
  if (!course) return <ErrorState error={new Error('دوره یافت نشد.')} />;

  return (
    <section>
      <PageHeader title={course.fullname} subtitle={course.shortname} />
      <div className="stats-grid">
        <StatCard label="فعالیت‌ها" value={course.progress.totalActivities} />
        <StatCard label="تکمیل‌شده" value={course.progress.completedActivities} />
        <StatCard label="پیشرفت" value={<ProgressBar value={course.progress.progressPercent} />} />
        <StatCard
          label="گواهی"
          value={<StatusBadge ok={course.certificate.issued} yes="صادر شد" no="—" />}
        />
      </div>

      {course.certificate.issued && course.certificate.verifyUrl && (
        <div className="panel">
          <h2>گواهی پایان دوره</h2>
          <p>
            گواهی شما صادر شده است. برای مشاهده و دانلود به{' '}
            <a href={course.certificate.verifyUrl} target="_blank" rel="noreferrer">
              صفحه تأیید گواهی
            </a>{' '}
            مراجعه کنید.
          </p>
        </div>
      )}

      <div className="panel">
        <h2>فعالیت‌های دوره</h2>
        {contents.loading ? (
          <LoadingState />
        ) : contents.error ? (
          <ErrorState error={contents.error} onRetry={contents.retry} />
        ) : (
          <ul>
            {(contents.data ?? []).flatMap((section) => section.modules ?? []).map((module) => (
              <li key={module.id} style={{ marginBottom: 10 }}>
                <strong>{module.name}</strong>{' '}
                <span className="muted">({module.modname})</span>{' '}
                <StatusBadge ok={module.completion === 1} yes="تکمیل" no="ناتمام" />
              </li>
            ))}
            {!(contents.data ?? []).some((s) => s.modules?.length) && (
              <EmptyState message="فعالیتی برای نمایش وجود ندارد." />
            )}
          </ul>
        )}
      </div>
    </section>
  );
}

export function StudentProgress() {
  const { data, error, loading, retry } = useLearnerReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  return (
    <section>
      <PageHeader title="پیشرفت من" subtitle="وضعیت تکمیل فعالیت‌ها در هر دوره." />
      {data.courses.map((course) => (
        <div className="panel" key={course.id}>
          <h2>{course.fullname}</h2>
          <ProgressBar value={course.progress.progressPercent} />
          <p className="muted">
            {course.progress.completedActivities} از {course.progress.totalActivities} فعالیت تکمیل شده.
          </p>
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>فعالیت</th>
                  <th>نوع</th>
                  <th>وضعیت</th>
                </tr>
              </thead>
              <tbody>
                {course.activities.map((activity) => (
                  <tr key={activity.cmid}>
                    <td>{activity.name}</td>
                    <td>{activity.modname}</td>
                    <td>
                      <StatusBadge ok={!!activity.complete} yes="تکمیل" no="ناتمام" />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      ))}
      {data.courses.length === 0 && <EmptyState message="دوره‌ای برای نمایش وجود ندارد." />}
    </section>
  );
}

export function StudentCertificates() {
  const { data, error, loading, retry } = useLearnerReport();
  if (loading) return <LoadingState />;
  if (error || !data) return <ErrorState error={error} onRetry={retry} />;

  const issued = data.courses.filter((c) => c.certificate.issued);

  return (
    <section>
      <PageHeader title="گواهی‌های من" subtitle="گواهی‌های پایان دوره صادر شده برای شما." />
      {issued.length === 0 ? (
        <EmptyState message="هنوز گواهی‌ای برای شما صادر نشده است." />
      ) : (
        <div className="grid-2">
          {issued.map((course) => (
            <div className="card" key={course.id}>
              <h2>{course.certificate.certificate?.name ?? course.fullname}</h2>
              <p className="muted">{course.shortname}</p>
              {course.certificate.issue && (
                <p>
                  کد تأیید: <code>{course.certificate.issue.code}</code>
                </p>
              )}
              {course.certificate.verifyUrl && (
                <div className="actions">
                  <a href={course.certificate.verifyUrl} target="_blank" rel="noreferrer">
                    <button>تأیید گواهی</button>
                  </a>
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </section>
  );
}
