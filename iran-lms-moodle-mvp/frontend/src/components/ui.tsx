import React from 'react';
import { MoodleApiError } from '../api/moodleClient';

export function PageHeader({ title, subtitle }: { title: string; subtitle?: string }) {
  return <div className="page-title"><h1>{title}</h1>{subtitle && <p>{subtitle}</p>}</div>;
}

export function LoadingState({ label = 'در حال دریافت داده...' }: { label?: string }) {
  return <div className="state-box"><span className="spinner" /> {label}</div>;
}

export function ErrorState({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  const message = error instanceof MoodleApiError ? `${error.message} (${error.code})` : 'خطا در دریافت داده.';
  return <div className="state-box error-state"><strong>خطا:</strong> {message}{onRetry && <button onClick={onRetry}>تلاش دوباره</button>}</div>;
}

export function EmptyState({ message }: { message: string }) {
  return <div className="state-box empty-state">{message}</div>;
}

export function StatCard({ label, value, hint }: { label: string; value: React.ReactNode; hint?: string }) {
  return <div className="stat-card"><span>{label}</span><strong>{value}</strong>{hint && <small>{hint}</small>}</div>;
}

export function ProgressBar({ value }: { value?: number | null }) {
  const safe = Math.max(0, Math.min(100, Number(value ?? 0)));
  return <div className="progress"><span style={{ width: `${safe}%` }} /><b>{Math.round(safe)}٪</b></div>;
}

export function StatusBadge({ ok, yes = 'کامل', no = 'ناقص' }: { ok: boolean; yes?: string; no?: string }) {
  return <span className={`status ${ok ? 'ok' : 'warn'}`}>{ok ? yes : no}</span>;
}

export function downloadCsv(filename: string, content: string) {
  const blob = new Blob([content], { type: 'text/csv;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
}
