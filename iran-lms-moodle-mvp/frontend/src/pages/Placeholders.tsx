import { useAuth } from '../auth/AuthContext';

export function HomePage() {
  const { access } = useAuth();
  return (
    <section className="panel">
      <h1>App Shell آماده است</h1>
      <p>کاربر: {access?.user.fullname}</p>
      <p>Role اصلی: <strong>{access?.primaryRole}</strong></p>
      <pre>{JSON.stringify(access?.roles, null, 2)}</pre>
    </section>
  );
}

export function PlaceholderPage({ title, description }: { title: string; description: string }) {
  return (
    <section className="panel">
      <h1>{title}</h1>
      <p>{description}</p>
      <p className="muted">این صفحه در Checkpoint 3.1 فقط placeholder است؛ Dashboard کامل در Checkpoint 3.2 ساخته می‌شود.</p>
    </section>
  );
}

export function UnauthorizedPage() {
  return <section className="panel"><h1>دسترسی غیرمجاز</h1><p>شما اجازه مشاهده این بخش را ندارید.</p></section>;
}
