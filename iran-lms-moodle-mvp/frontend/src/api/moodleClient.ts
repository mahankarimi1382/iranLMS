import type { AccessContext, MoodleException, MoodleUser } from '../types/auth';
import type { CsvExport, LearnerReport, MoodleCourseContentSection, OrganizationReport, TeacherCourseReport } from '../types/reports';

const DEFAULT_TIMEOUT_MS = 15000;

export class MoodleApiError extends Error {
  public readonly code: string;
  public readonly exception?: string;
  public readonly details?: unknown;

  constructor(message: string, code = 'MOODLE_API_ERROR', exception?: string, details?: unknown) {
    super(message);
    this.name = 'MoodleApiError';
    this.code = code;
    this.exception = exception;
    this.details = details;
  }
}

export interface TokenResponse {
  token: string;
  privatetoken?: string | null;
}

interface CustomEnvelope {
  success: boolean;
  data: string | null;
  error: string | null;
}

const env = import.meta.env as Record<string, string | undefined>;
export const moodleBaseUrl = (env.VITE_MOODLE_BASE_URL || '/moodle').replace(/\/$/, '');
export const moodleService = env.VITE_MOODLE_SERVICE || 'mvp_api';

function isMoodleException(value: unknown): value is MoodleException {
  return !!value && typeof value === 'object' && ('exception' in value || 'errorcode' in value) && !('success' in value);
}

function throwIfMoodleError(payload: unknown): void {
  if (isMoodleException(payload)) {
    throw new MoodleApiError(payload.message || payload.errorcode || 'Moodle error', payload.errorcode || 'MOODLE_EXCEPTION', payload.exception, payload);
  }
  if (payload && typeof payload === 'object' && 'error' in payload && 'errorcode' in payload) {
    const err = payload as { error?: string; errorcode?: string };
    throw new MoodleApiError(err.error || err.errorcode || 'Moodle error', err.errorcode || 'MOODLE_ERROR', undefined, payload);
  }
}

async function fetchWithTimeout(url: string, init: RequestInit, timeoutMs = DEFAULT_TIMEOUT_MS): Promise<Response> {
  const controller = new AbortController();
  const timer = window.setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(url, { ...init, signal: controller.signal });
  } catch (error) {
    if ((error as Error).name === 'AbortError') {
      throw new MoodleApiError('درخواست به سرور Moodle زمان‌بر شد.', 'NETWORK_TIMEOUT', undefined, error);
    }
    throw new MoodleApiError('ارتباط با سرور Moodle برقرار نشد.', 'NETWORK_ERROR', undefined, error);
  } finally {
    window.clearTimeout(timer);
  }
}

export async function login(username: string, password: string): Promise<TokenResponse> {
  const params = new URLSearchParams({ username, password, service: moodleService });
  const response = await fetchWithTimeout(`${moodleBaseUrl}/login/token.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: params,
  });
  const payload = await response.json();
  throwIfMoodleError(payload);
  if (!payload.token) {
    throw new MoodleApiError(payload.error || 'Login failed', payload.errorcode || 'LOGIN_FAILED', undefined, payload);
  }
  return payload;
}

export async function callMoodle<T = unknown>(token: string, wsfunction: string, params: Record<string, string | number | boolean> = {}): Promise<T> {
  const body = new URLSearchParams({ wstoken: token, moodlewsrestformat: 'json', wsfunction });
  for (const [key, value] of Object.entries(params)) {
    body.append(key, String(value));
  }
  const response = await fetchWithTimeout(`${moodleBaseUrl}/webservice/rest/server.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body,
  });
  const payload = await response.json();
  throwIfMoodleError(payload);
  return payload as T;
}

export async function callCustom<T>(token: string, wsfunction: string, params: Record<string, string | number | boolean> = {}): Promise<T> {
  const payload = await callMoodle<CustomEnvelope>(token, wsfunction, params);
  if (!payload.success) {
    let error: { code?: string; message?: string } | null = null;
    try { error = payload.error ? JSON.parse(payload.error) : null; } catch { error = null; }
    throw new MoodleApiError(error?.message || 'MVP API error', error?.code || 'MVP_API_ERROR', undefined, payload);
  }
  if (!payload.data || payload.data === 'null') {
    return null as T;
  }
  return JSON.parse(payload.data) as T;
}

export async function getCurrentUser(token: string): Promise<MoodleUser> {
  const payload = await callCustom<{ user: MoodleUser }>(token, 'local_mvpapi_get_current_user');
  return payload.user;
}

export async function getAccessContext(token: string): Promise<AccessContext> {
  return callCustom<AccessContext>(token, 'local_mvpapi_get_access_context');
}

export function isUnauthorizedError(error: unknown): boolean {
  return error instanceof MoodleApiError && ['invalidtoken', 'accessexception', 'nopermissions', 'requireloginerror'].includes(error.code);
}

export async function getLearnerReport(token: string, userid = 0): Promise<LearnerReport> {
  return callCustom<LearnerReport>(token, 'local_mvpapi_get_learner_report', { userid });
}

export async function getTeacherCourseReport(token: string, courseid: number): Promise<TeacherCourseReport> {
  return callCustom<TeacherCourseReport>(token, 'local_mvpapi_get_teacher_course_report', { courseid });
}

export async function exportTeacherCourseReportCsv(token: string, courseid: number): Promise<CsvExport> {
  return callCustom<CsvExport>(token, 'local_mvpapi_export_teacher_course_report_csv', { courseid });
}

export async function getOrganizationReport(token: string, organizationidnumber = 'org-demo-mvp'): Promise<OrganizationReport> {
  return callCustom<OrganizationReport>(token, 'local_mvpapi_get_organization_report', { organizationidnumber });
}

export async function getCourseContents(token: string, courseid: number): Promise<MoodleCourseContentSection[]> {
  return callMoodle<MoodleCourseContentSection[]>(token, 'core_course_get_contents', { courseid });
}
