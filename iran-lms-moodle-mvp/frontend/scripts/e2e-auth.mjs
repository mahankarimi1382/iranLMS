import fs from 'node:fs';
import path from 'node:path';

const baseUrl = process.env.MOODLE_BASE_URL || 'http://127.0.0.1:8080';
const service = process.env.MOODLE_SERVICE || 'mvp_api';
const outDir = path.resolve('../artifacts/frontend-auth');
fs.mkdirSync(path.join(outDir, 'responses'), { recursive: true });

const users = [
  { label: 'admin', username: 'admin', password: 'Admin123!ChangeMe', expectedRole: 'admin', expectedRoute: '/app/admin' },
  { label: 'teacher', username: 'teacher1', password: 'Teacher123!ChangeMe', expectedRole: 'organization', expectedRoute: '/app/organization' },
  { label: 'learner', username: 'learner1', password: 'Learner123!ChangeMe', expectedRole: 'student', expectedRoute: '/app/student' },
];

class TestError extends Error {}

async function postForm(url, params) {
  const response = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams(params),
  });
  return response.json();
}

function failIfMoodleError(payload) {
  if (payload?.exception || payload?.errorcode || (payload?.error && payload.error !== 'null')) {
    throw new TestError(payload.message || payload.error || payload.errorcode || 'Moodle error');
  }
}

async function token(username, password) {
  const payload = await postForm(`${baseUrl}/login/token.php`, { username, password, service });
  if (!payload.token) throw new TestError(`No token for ${username}: ${JSON.stringify(payload)}`);
  return payload.token;
}

async function call(wstoken, wsfunction, params = {}) {
  const payload = await postForm(`${baseUrl}/webservice/rest/server.php`, { wstoken, wsfunction, moodlewsrestformat: 'json', ...params });
  return payload;
}

function parseCustom(payload) {
  failIfMoodleError(payload);
  if (payload.success !== true) throw new TestError(`Custom API failure: ${JSON.stringify(payload)}`);
  return JSON.parse(payload.data);
}

function canAccess(access, role) {
  if (access.roles.isAdmin) return true;
  if (role === 'student') return access.roles.isLearner || access.roles.isTeacher || access.roles.isOrganizationManager;
  if (role === 'teacher') return access.roles.isTeacher;
  if (role === 'organization') return access.roles.isOrganizationManager;
  if (role === 'admin') return access.roles.isAdmin;
  return false;
}

const rows = ['test,expected,ok,details'];
function record(test, expected, ok, details) {
  rows.push(`${test},${expected},${ok ? 'yes' : 'no'},${JSON.stringify(details).replaceAll(',', ';')}`);
  if (!ok) throw new TestError(`${test} failed: ${JSON.stringify(details)}`);
}

for (const user of users) {
  const t = await token(user.username, user.password);
  record(`${user.label}_token`, 'token', !!t, 'token received');
  const accessPayload = await call(t, 'local_mvpapi_get_access_context');
  fs.writeFileSync(path.join(outDir, 'responses', `${user.label}-access-context.json`), JSON.stringify(accessPayload, null, 2));
  const access = parseCustom(accessPayload);
  record(`${user.label}_current_user`, user.username, access.user.username === user.username, access.user.username);
  record(`${user.label}_role`, user.expectedRole, access.primaryRole === user.expectedRole, access.primaryRole);
  record(`${user.label}_redirect`, user.expectedRoute, access.defaultRoute === user.expectedRoute, access.defaultRoute);
  if (user.label === 'learner') {
    record('learner_cannot_teacher_route', 'blocked', !canAccess(access, 'teacher'), access.roles);
    record('learner_cannot_org_route', 'blocked', !canAccess(access, 'organization'), access.roles);
    record('learner_cannot_admin_route', 'blocked', !canAccess(access, 'admin'), access.roles);
  }
  if (user.label === 'teacher') {
    record('teacher_is_orgmanager', 'true', access.roles.isOrganizationManager === true, access.roles);
    record('teacher_cannot_admin_route', 'blocked', !canAccess(access, 'admin'), access.roles);
  }
  if (user.label === 'admin') {
    record('admin_can_admin_route', 'allowed', canAccess(access, 'admin'), access.roles);
  }
}

const badLogin = await postForm(`${baseUrl}/login/token.php`, { username: 'learner1', password: 'wrong-password', service });
fs.writeFileSync(path.join(outDir, 'responses', 'bad-login.json'), JSON.stringify(badLogin, null, 2));
record('bad_password', 'error', !!badLogin.errorcode || !!badLogin.error, badLogin);

const invalid = await call('invalid-token', 'local_mvpapi_get_access_context');
fs.writeFileSync(path.join(outDir, 'responses', 'invalid-token.json'), JSON.stringify(invalid, null, 2));
record('invalid_token', 'error', invalid.errorcode === 'invalidtoken', invalid);

const learnerToken = await token('learner1', 'Learner123!ChangeMe');
const learnerTeacherApi = await call(learnerToken, 'local_mvpapi_get_teacher_course_report', { courseid: 2 });
fs.writeFileSync(path.join(outDir, 'responses', 'learner-teacher-api-denied.json'), JSON.stringify(learnerTeacherApi, null, 2));
record('learner_teacher_api_denied', 'nopermissions', learnerTeacherApi.errorcode === 'nopermissions', learnerTeacherApi);

const learnerOrgApi = await call(learnerToken, 'local_mvpapi_get_organization_report', { organizationidnumber: 'org-demo-mvp' });
fs.writeFileSync(path.join(outDir, 'responses', 'learner-org-api-denied.json'), JSON.stringify(learnerOrgApi, null, 2));
record('learner_org_api_denied', 'nopermissions', learnerOrgApi.errorcode === 'nopermissions', learnerOrgApi);

const teacherToken = await token('teacher1', 'Teacher123!ChangeMe');
const teacherAdminApi = await call(teacherToken, 'local_mvpapi_admin_get_organization_summary');
fs.writeFileSync(path.join(outDir, 'responses', 'teacher-admin-api-denied.json'), JSON.stringify(teacherAdminApi, null, 2));
record('teacher_admin_api_denied', 'nopermissions', teacherAdminApi.errorcode === 'nopermissions', teacherAdminApi);

fs.writeFileSync(path.join(outDir, 'frontend-auth-test-results.csv'), rows.join('\n') + '\n');
console.log(rows.join('\n'));
