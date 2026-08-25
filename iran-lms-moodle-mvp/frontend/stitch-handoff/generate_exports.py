#!/usr/bin/env python3
"""Generate self-contained HTML references for every React route in App.tsx.

The exports intentionally contain no external assets or runtime API calls. They are
visual/semantic handoff files for Google Stitch's Redesign workflow, not a second
application implementation.
"""
from __future__ import annotations

from dataclasses import dataclass
from html import escape
from pathlib import Path
import csv
import zipfile

ROOT = Path(__file__).resolve().parent
SCREENS = ROOT / "screens"

CSS = r"""
:root {
  color-scheme: light;
  direction: rtl;
  font-family: Vazirmatn, IRANSansX, Tahoma, "Segoe UI", Arial, sans-serif;
  --navy: #162033;
  --navy-2: #243b61;
  --blue: #0f4c81;
  --teal: #29a3a3;
  --ink: #172033;
  --muted: #64748b;
  --line: #e2e8f0;
  --surface: #ffffff;
  --canvas: #f3f6fb;
  --success: #027a48;
  --success-bg: #ecfdf3;
  --warning: #b54708;
  --warning-bg: #fff7ed;
  --danger: #9b1c1c;
  --danger-bg: #fff0f0;
  --radius: 20px;
  --shadow: 0 10px 35px rgba(16, 24, 40, .08);
}
* { box-sizing: border-box; }
html { background: var(--canvas); }
body { margin: 0; min-width: 320px; min-height: 100vh; color: var(--ink); background: var(--canvas); }
button, input, select { font: inherit; }
a { color: var(--blue); text-decoration: none; }
button, .button {
  min-height: 42px; border: 0; border-radius: 12px; padding: 9px 16px;
  background: var(--blue); color: white; font-weight: 800; cursor: pointer;
  display: inline-flex; align-items: center; justify-content: center; gap: 7px;
}
button.secondary, .button.secondary { background: white; color: var(--blue); border: 1px solid #b8c9dd; }
button.ghost, .button.ghost { background: transparent; color: var(--blue); border: 1px solid var(--line); }
button:focus-visible, a:focus-visible, input:focus-visible, select:focus-visible {
  outline: 3px solid rgba(41, 163, 163, .32); outline-offset: 2px;
}
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
.app-shell {
  min-height: 100vh; display: grid;
  grid-template-columns: 282px minmax(0, 1fr); grid-template-rows: 74px minmax(0, 1fr);
  grid-template-areas: "header header" "sidebar main";
}
.app-header {
  grid-area: header; background: white; border-bottom: 1px solid var(--line); padding: 0 24px;
  display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 20;
}
.brand { display: flex; align-items: center; gap: 12px; min-width: 0; }
.brand-mark {
  width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center;
  color: white; font-size: 17px; font-weight: 900; background: linear-gradient(135deg, var(--blue), var(--teal));
  box-shadow: 0 7px 16px rgba(15, 76, 129, .22); flex: 0 0 auto;
}
.brand-copy { line-height: 1.35; }
.brand-copy strong { display: block; color: var(--navy); font-size: 15px; }
.brand-copy small { color: #718096; }
.user-box { display: flex; align-items: center; gap: 10px; }
.user-copy { line-height: 1.35; text-align: left; }
.user-copy strong { display: block; font-size: 14px; }
.user-copy small { color: var(--muted); direction: ltr; unicode-bidi: embed; }
.avatar {
  width: 39px; height: 39px; border-radius: 50%; display: grid; place-items: center;
  font-weight: 900; background: #e6fffa; color: #09706b; border: 1px solid #9ae6b4;
}
.badge, .status {
  display: inline-flex; align-items: center; justify-content: center; width: fit-content;
  border-radius: 999px; padding: 4px 10px; font-weight: 900; font-size: 12px; white-space: nowrap;
}
.badge { background: #e6fffa; color: #09706b; border: 1px solid #9ae6b4; direction: ltr; }
.status.ok { background: var(--success-bg); color: var(--success); border: 1px solid #abefc6; }
.status.warn { background: var(--warning-bg); color: var(--warning); border: 1px solid #fed7aa; }
.status.info { background: #eff6ff; color: #1d4e89; border: 1px solid #bfdbfe; }
.sidebar {
  grid-area: sidebar; background: var(--navy); color: white; padding: 18px; overflow-y: auto;
  position: sticky; top: 74px; height: calc(100vh - 74px);
}
.sidebar-title { font-size: 11px; color: #8fa7cc; margin: 3px 12px 10px; font-weight: 800; }
.sidebar nav { display: flex; flex-direction: column; gap: 6px; }
.sidebar a {
  color: #dbe7ff; min-height: 42px; padding: 10px 12px; border-radius: 10px;
  font-weight: 700; display: flex; align-items: center; justify-content: space-between; gap: 10px;
}
.sidebar a::after { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #54709c; flex: 0 0 auto; }
.sidebar a.active, .sidebar a:hover { background: var(--navy-2); color: white; }
.sidebar a.active::after { background: #5eead4; box-shadow: 0 0 0 4px rgba(94,234,212,.12); }
.main-content { grid-area: main; padding: 24px; min-width: 0; overflow: hidden; }
.page-title { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin-bottom: 18px; }
.page-title h1 { margin: 0; color: var(--blue); font-size: clamp(24px, 2vw, 31px); line-height: 1.35; }
.page-title p { margin: 6px 0 0; color: #5d6b82; }
.page-actions { display: flex; gap: 9px; flex-wrap: wrap; flex: 0 0 auto; }
.panel, .card, .stat-card, .state-box {
  background: white; border-radius: var(--radius); padding: 22px; box-shadow: var(--shadow); margin-bottom: 18px;
}
.panel-header { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 16px; }
.panel-header h2, .card h2, .card h3 { margin: 0; color: var(--navy); font-size: 18px; }
.panel-header p { margin: 4px 0 0; color: var(--muted); font-size: 13px; }
.stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }
.stats-grid.six { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.stat-card { margin: 0; border: 1px solid var(--line); box-shadow: 0 8px 20px rgba(16,24,40,.05); min-height: 126px; }
.stat-card span { display: block; color: var(--muted); font-size: 13px; margin-bottom: 9px; }
.stat-card strong { display: block; font-size: 28px; line-height: 1.25; color: var(--blue); }
.stat-card small { display: block; margin-top: 7px; color: #718096; }
.grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
.course-card { position: relative; overflow: hidden; }
.course-card::before { content: ""; position: absolute; inset: 0 0 auto 0; height: 5px; background: linear-gradient(90deg, var(--blue), var(--teal)); }
.course-code, .ltr { direction: ltr; unicode-bidi: embed; display: inline-block; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; }
.meta-list { list-style: none; padding: 0; margin: 16px 0 0; display: grid; gap: 10px; }
.meta-list li { display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px dashed var(--line); padding-bottom: 9px; }
.meta-list li:last-child { border-bottom: 0; padding-bottom: 0; }
.meta-list span { color: var(--muted); }
.table-wrap { overflow-x: auto; background: white; border-radius: 16px; border: 1px solid var(--line); }
table { width: 100%; border-collapse: collapse; min-width: 780px; }
th, td { padding: 13px 15px; text-align: right; border-bottom: 1px solid #edf2f7; vertical-align: middle; }
th { background: #f8fafc; color: #475569; font-size: 12px; white-space: nowrap; }
td { font-size: 14px; }
tr:last-child td { border-bottom: 0; }
.row-title { font-weight: 800; color: var(--navy); }
.row-subtitle { display: block; margin-top: 4px; color: var(--muted); font-size: 12px; }
.progress {
  height: 27px; min-width: 125px; background: #e2e8f0; border-radius: 999px;
  position: relative; overflow: hidden; direction: ltr;
}
.progress span { display: block; height: 100%; background: linear-gradient(90deg, var(--blue), var(--teal)); }
.progress b { position: absolute; inset: 0; display: grid; place-items: center; font-size: 11px; color: #0f172a; }
.actions { display: flex; align-items: center; gap: 9px; flex-wrap: wrap; margin-top: 16px; }
.actions.compact { margin: 0; }
.actions.compact .button, .actions.compact button { min-height: 34px; padding: 6px 11px; font-size: 12px; }
.form-control { display: grid; gap: 6px; min-width: 230px; }
.form-control label { font-size: 13px; font-weight: 800; color: #334155; }
input, select {
  width: 100%; min-height: 44px; border: 1px solid #cbd5e1; border-radius: 11px; background: white;
  color: var(--ink); padding: 9px 12px;
}
.toolbar { display: flex; justify-content: space-between; align-items: end; gap: 14px; flex-wrap: wrap; margin-bottom: 15px; }
.state-box { display: flex; align-items: center; gap: 12px; }
.note { border-right: 4px solid var(--teal); background: #f0fdfa; padding: 13px 15px; border-radius: 11px; color: #285e61; }
.note.warning { border-color: #f59e0b; background: #fffbeb; color: #92400e; }
.certificate { background: linear-gradient(145deg, #fff, #f0fdfa); border: 1px solid #b8e4df; }
.certificate-mark { width: 52px; height: 52px; border-radius: 50%; display: grid; place-items: center; background: #d9f7f3; color: #087d74; font-size: 25px; }
.certificate-body { display: flex; gap: 15px; align-items: flex-start; }
.certificate-body h2 { margin: 0 0 5px; }
.certificate-body p { color: var(--muted); margin: 0; }
.activity-list { list-style: none; padding: 0; margin: 0; }
.activity-list li { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 14px 0; border-bottom: 1px solid var(--line); }
.activity-list li:last-child { border-bottom: 0; }
.activity-main { display: flex; align-items: center; gap: 11px; }
.activity-icon { width: 38px; height: 38px; border-radius: 11px; background: #eff6ff; color: var(--blue); display: grid; place-items: center; font-weight: 900; }
.code-block { direction: ltr; text-align: left; unicode-bidi: embed; background: #0f172a; color: #d1e7ff; border-radius: 12px; padding: 16px; overflow: auto; font: 12px/1.7 ui-monospace, SFMono-Regular, Consolas, monospace; }
.mobile-menu { display: none; width: 42px; height: 42px; padding: 0; font-size: 20px; }
.toast { position: fixed; left: 20px; bottom: 20px; background: var(--navy); color: white; border-radius: 12px; padding: 12px 16px; box-shadow: var(--shadow); z-index: 50; display: none; }
.toast.show { display: block; }
.login-page { min-height: 100vh; display: grid; grid-template-columns: minmax(330px, 470px) minmax(0, 1fr); background: linear-gradient(135deg, #0f4c81, #29a3a3); }
.login-side { padding: clamp(28px, 6vw, 84px); display: flex; flex-direction: column; justify-content: space-between; color: white; }
.login-side .brand-copy strong, .login-side .brand-copy small { color: white; }
.login-message { max-width: 590px; margin: auto 0; }
.login-message h2 { font-size: clamp(28px, 4vw, 48px); line-height: 1.45; margin: 0 0 14px; }
.login-message p { font-size: 17px; line-height: 1.9; color: #e5f5ff; }
.login-form-area { background: rgba(255,255,255,.98); display: grid; place-items: center; padding: 24px; }
.login-card { width: min(420px, 100%); background: white; border-radius: 22px; padding: 32px; box-shadow: 0 20px 70px rgba(0,0,0,.18); }
.login-card h1 { margin: 0; color: var(--blue); font-size: 27px; }
.login-card > p { margin: 8px 0 24px; color: #5d6b82; line-height: 1.7; }
.login-card .form-control { margin-bottom: 15px; }
.login-card button[type=submit] { width: 100%; margin-top: 4px; }
.hint { margin-top: 17px; padding: 12px; border-radius: 10px; background: #f8fafc; color: #718096; font-size: 12px; line-height: 1.8; }
.error-panel { max-width: 650px; margin: 9vh auto; text-align: center; }
.error-code { font-size: 80px; line-height: 1; font-weight: 900; color: #d9e2ef; margin-bottom: 15px; direction: ltr; }
@media (max-width: 1100px) {
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .stats-grid.six { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .login-page { grid-template-columns: minmax(320px, 430px) minmax(0, 1fr); }
}
@media (max-width: 900px) {
  .app-shell { grid-template-columns: 1fr; grid-template-rows: 68px minmax(0, 1fr); grid-template-areas: "header" "main"; }
  .app-header { padding: 0 14px; }
  .sidebar { display: none; position: fixed; inset: 68px 0 0 auto; width: min(310px, 86vw); height: calc(100vh - 68px); z-index: 30; top: 68px; box-shadow: -16px 0 40px rgba(0,0,0,.2); }
  body.nav-open .sidebar { display: block; }
  .mobile-menu { display: inline-grid; place-items: center; }
  .main-content { padding: 15px; }
  .grid-2 { grid-template-columns: 1fr; }
  .login-page { display: block; background: #f3f6fb; padding: 20px; }
  .login-side { min-height: auto; border-radius: 22px 22px 0 0; padding: 28px; background: linear-gradient(135deg, #0f4c81, #29a3a3); }
  .login-message { margin-top: 45px; }
  .login-message h2 { font-size: 27px; }
  .login-side footer { display: none; }
  .login-form-area { border-radius: 0 0 22px 22px; padding: 20px; }
  .login-card { box-shadow: none; padding: 18px 6px 6px; }
}
@media (max-width: 620px) {
  .brand-copy small, .user-copy, .app-header .badge { display: none; }
  .page-title { align-items: flex-start; flex-direction: column; }
  .stats-grid, .stats-grid.six { grid-template-columns: 1fr; }
  .panel, .card, .stat-card { border-radius: 16px; padding: 17px; }
  .toolbar { align-items: stretch; flex-direction: column; }
  .form-control { width: 100%; min-width: 0; }
  .certificate-body { flex-direction: column; }
  .login-page { padding: 0; }
  .login-side, .login-form-area { border-radius: 0; }
}
"""

JS = r"""
(() => {
  const menu = document.querySelector('[data-mobile-menu]');
  if (menu) menu.addEventListener('click', () => document.body.classList.toggle('nav-open'));
  document.querySelectorAll('[data-demo-action]').forEach((element) => {
    element.addEventListener('click', (event) => {
      if (element.getAttribute('href') === '#') event.preventDefault();
      const toast = document.querySelector('.toast');
      if (!toast) return;
      toast.textContent = element.getAttribute('data-demo-action') || 'این کنترل در React به API واقعی متصل می‌شود.';
      toast.classList.add('show');
      window.setTimeout(() => toast.classList.remove('show'), 2600);
    });
  });
  const csvButton = document.querySelector('[data-download-csv]');
  if (csvButton) csvButton.addEventListener('click', () => {
    const content = 'userid,username,fullname,enrolled,progress_percent,course_complete,certificate_issued,certificate_code\n4,learner1,"فراگیر نمونه",1,100,1,1,NzJk7SleUf\n';
    const blob = new Blob(['\ufeff' + content], {type: 'text/csv;charset=utf-8'});
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');
    anchor.href = url; anchor.download = 'teacher-course-report-MVP-DEMO-101.csv'; anchor.click();
    URL.revokeObjectURL(url);
  });
})();
"""

@dataclass(frozen=True)
class Screen:
    order: int
    file: str
    route: str
    component: str
    role: str
    title: str
    description: str
    content: str
    active: str = ""
    shell: bool = True


def status(ok: bool, yes: str = "کامل", no: str = "ناقص") -> str:
    return f'<span class="status {"ok" if ok else "warn"}">{escape(yes if ok else no)}</span>'


def progress(value: int) -> str:
    return f'<div class="progress" aria-label="پیشرفت {value} درصد"><span style="width:{value}%"></span><b>{value}٪</b></div>'


def stat(label: str, value: str, hint: str = "") -> str:
    return f'<article class="stat-card"><span>{escape(label)}</span><strong>{value}</strong>{f"<small>{escape(hint)}</small>" if hint else ""}</article>'


def page_header(title: str, subtitle: str, actions: str = "") -> str:
    return f'''<header class="page-title"><div><h1>{escape(title)}</h1><p>{escape(subtitle)}</p></div>{f'<div class="page-actions">{actions}</div>' if actions else ''}</header>'''


def panel(title: str, body: str, subtitle: str = "", action: str = "") -> str:
    heading = f'<div><h2>{escape(title)}</h2>{f"<p>{escape(subtitle)}</p>" if subtitle else ""}</div>'
    return f'<section class="panel"><div class="panel-header">{heading}{action}</div>{body}</section>'


def table(headers: list[str], rows: list[list[str]], min_width: int = 780) -> str:
    heads = ''.join(f'<th scope="col">{escape(h)}</th>' for h in headers)
    body = ''.join('<tr>' + ''.join(f'<td>{cell}</td>' for cell in row) + '</tr>' for row in rows)
    return f'<div class="table-wrap"><table style="min-width:{min_width}px"><thead><tr>{heads}</tr></thead><tbody>{body}</tbody></table></div>'


def course_selector() -> str:
    return '''<div class="form-control"><label for="course">انتخاب دوره</label><select id="course"><option>دوره نمونه MVP — MVP-DEMO-101</option></select></div>'''


ROLE_META = {
    "student": ("فراگیر نمونه", "learner1", "student", "ف ن"),
    "teacher": ("مدرس نمونه", "teacher1", "organization", "م ن"),
    "organization": ("مدرس نمونه", "teacher1", "organization", "م ن"),
    "admin": ("مدیر کاربر", "admin", "admin", "م ک"),
}

NAV = {
    "student": [
        ("home", "خانه", "/app"), ("student-dashboard", "Dashboard فراگیر", "/app/student"),
        ("student-courses", "My Courses", "/app/student/courses"), ("student-progress", "Progress", "/app/student/progress"),
        ("student-certificates", "Certificates", "/app/student/certificates"),
    ],
    "teacher": [
        ("home", "خانه", "/app"), ("teacher-dashboard", "Dashboard مدرس", "/app/teacher"),
        ("teacher-courses", "My Courses", "/app/teacher/courses"), ("teacher-learners", "Learners", "/app/teacher/learners"),
        ("teacher-reports", "Reports", "/app/teacher/reports"), ("organization-dashboard", "Dashboard سازمان", "/app/organization"),
        ("organization-learners", "Learners سازمان", "/app/organization/learners"), ("organization-courses", "Courses سازمان", "/app/organization/courses"),
        ("organization-reports", "Reports سازمان", "/app/organization/reports"),
    ],
    "organization": [
        ("home", "خانه", "/app"), ("teacher-dashboard", "Dashboard مدرس", "/app/teacher"),
        ("teacher-courses", "My Courses", "/app/teacher/courses"), ("teacher-learners", "Learners", "/app/teacher/learners"),
        ("teacher-reports", "Reports", "/app/teacher/reports"), ("organization-dashboard", "Dashboard سازمان", "/app/organization"),
        ("organization-learners", "Learners سازمان", "/app/organization/learners"), ("organization-courses", "Courses سازمان", "/app/organization/courses"),
        ("organization-reports", "Reports سازمان", "/app/organization/reports"),
    ],
    "admin": [
        ("home", "خانه", "/app"), ("teacher-dashboard", "Dashboard مدرس", "/app/teacher"),
        ("teacher-courses", "My Courses", "/app/teacher/courses"), ("teacher-learners", "Learners", "/app/teacher/learners"),
        ("teacher-reports", "Reports", "/app/teacher/reports"), ("organization-dashboard", "Dashboard سازمان", "/app/organization"),
        ("organization-learners", "Learners سازمان", "/app/organization/learners"), ("organization-courses", "Courses سازمان", "/app/organization/courses"),
        ("organization-reports", "Reports سازمان", "/app/organization/reports"), ("admin-dashboard", "Dashboard ادمین", "/app/admin"),
        ("admin-organizations", "Organizations", "/app/admin/organizations"), ("admin-users", "Users", "/app/admin/users"),
        ("admin-courses", "Courses", "/app/admin/courses"), ("admin-reports", "Reports", "/app/admin/reports"),
    ],
}


def navigation(role: str, active: str) -> str:
    links = []
    for key, label, route in NAV[role]:
        current = key == active
        class_name = "active" if current else ""
        current_attr = 'aria-current="page"' if current else ""
        links.append(f'<a href="#" class="{class_name}" {current_attr} data-demo-action="مسیر واقعی React: {route}"><span>{escape(label)}</span></a>')
    return ''.join(links)


def shell_html(screen: Screen) -> str:
    name, username, primary, initials = ROLE_META[screen.role]
    return f'''<div class="app-shell">
<header class="app-header">
  <div class="brand">
    <button class="mobile-menu" data-mobile-menu aria-label="باز کردن منو">☰</button>
    <div class="brand-mark" aria-hidden="true">LMS</div>
    <div class="brand-copy"><strong>Iran LMS MVP</strong><small>زیرساخت احراز هویت React</small></div>
  </div>
  <div class="user-box">
    <div class="user-copy"><strong>{name}</strong><small>{username}</small></div>
    <div class="avatar" aria-hidden="true">{initials}</div>
    <span class="badge">{primary}</span>
    <button class="secondary" data-demo-action="عملکرد موجود: پاک‌کردن نشست و انتقال به /login">خروج</button>
  </div>
</header>
<aside class="sidebar"><div class="sidebar-title">منوی دسترسی بر اساس نقش Moodle</div><nav aria-label="منوی اصلی">{navigation(screen.role, screen.active)}</nav></aside>
<main class="main-content" id="main-content">{screen.content}</main>
</div>'''


def document(screen: Screen) -> str:
    body = shell_html(screen) if screen.shell else screen.content
    return f'''<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="stitch-screen-id" content="{escape(screen.file)}">
  <meta name="stitch-source-route" content="{escape(screen.route)}">
  <title>{escape(screen.title)} | Iran LMS MVP</title>
  <style>{CSS}</style>
</head>
<body data-screen="{escape(screen.file)}" data-route="{escape(screen.route)}" data-component="{escape(screen.component)}" data-role="{escape(screen.role)}">
<!--
  GOOGLE STITCH REDESIGN HANDOFF
  React route: {screen.route}
  React component: {screen.component}
  Required role/context: {screen.role}
  State represented: normal / populated with repository evidence data
  This is a standalone visual reference. Preserve every visible field, action and state contract.
-->
<a class="sr-only" href="#main-content">رفتن به محتوای اصلی</a>
{body}
<div class="toast" role="status" aria-live="polite"></div>
<script>{JS}</script>
</body>
</html>
'''

# Shared evidence-backed fragments.
LEARNER_STATS = ''.join([
    stat("تعداد دوره‌ها", "۱", "دوره ثبت‌نام‌شده"), stat("فعالیت‌های تکمیل‌شده", "۱", "از مجموع ۱ فعالیت"),
    stat("فعالیت‌های باقی‌مانده", "۰", "همه فعالیت‌ها انجام شده"), stat("گواهی‌های صادرشده", "۱", "قابل استعلام"),
])
TEACHER_STATS = ''.join([
    stat("تعداد فراگیران", "۱", "ثبت‌نام فعال"), stat("دوره‌های تکمیل‌شده", "۱", "توسط فراگیران"),
    stat("میانگین پیشرفت", "۱۰۰٪", "در دوره انتخاب‌شده"), stat("گواهی صادرشده", "۱", "گواهی معتبر"),
])
ORG_STATS = ''.join([
    stat("فراگیران", "۱"), stat("مدرسان", "۱"), stat("دوره‌ها", "۱"),
    stat("ثبت‌نام‌ها", "۱"), stat("تکمیل دوره", "۱"), stat("میانگین پیشرفت", "۱۰۰٪"),
])

COURSE_ROW = [
    '<span class="row-title">دوره نمونه MVP</span><span class="row-subtitle course-code">MVP-DEMO-101</span>',
    status(True, "فعال", "غیرفعال"), progress(100), "۱ از ۱", status(True, "تکمیل شده", "در حال یادگیری"),
    '<div class="actions compact"><a class="button secondary" href="#" data-demo-action="مسیر واقعی React: /app/student/courses/2">مشاهده دوره</a></div>',
]

TEACHER_LEARNER_ROW = [
    '<span class="row-title">فراگیر نمونه</span><span class="row-subtitle ltr">learner1</span>',
    '<span class="ltr">learner1@example.test</span>', status(True, "active", "inactive"), progress(100),
    "۱ از ۱", status(True, "تکمیل", "ناقص"), status(True, "صادر شده", "صادر نشده"),
    '<span class="course-code">NzJk7SleUf</span>',
]

ORG_COURSE_ROW = [
    '<span class="row-title">دوره نمونه MVP</span><span class="row-subtitle course-code">MVP-DEMO-101</span>',
    "۱", "۱", "۱", progress(100), "۱",
]
COHORT_ROWS = [
    ['<span class="row-title">MVP Demo Learners - شعبه مرکزی</span>', '<span class="course-code">org-demo-learners</span>', "۱", "فراگیران"],
    ['<span class="row-title">MVP Demo Managers - شعبه مرکزی</span>', '<span class="course-code">org-demo-managers</span>', "۱", "مدیران سازمان"],
]

screens: list[Screen] = []

def add(**kwargs) -> None:
    screens.append(Screen(**kwargs))

# 01 Login.
login_content = '''<div class="login-page">
<section class="login-side" aria-label="معرفی سامانه">
  <div class="brand"><div class="brand-mark">LMS</div><div class="brand-copy"><strong>Iran LMS MVP</strong><small>سامانه آموزش سازمانی</small></div></div>
  <div class="login-message"><h2>یادگیری سازمانی، ساده و قابل‌اندازه‌گیری</h2><p>مدیریت دوره‌ها، پیگیری پیشرفت فراگیران و صدور گواهی در یک محیط فارسی و راست‌چین.</p></div>
  <footer>نسخه MVP متصل به Moodle Web Services</footer>
</section>
<main class="login-form-area" id="main-content">
  <form class="login-card" onsubmit="event.preventDefault(); document.querySelector('.toast').textContent='در نسخه React، احراز هویت واقعی با Moodle انجام می‌شود.'; document.querySelector('.toast').classList.add('show');">
    <h1>ورود به LMS سازمانی</h1><p>احراز هویت واقعی با Moodle Web Services انجام می‌شود.</p>
    <div class="form-control"><label for="username">نام کاربری</label><input id="username" name="username" autocomplete="username" required placeholder="نام کاربری خود را وارد کنید"></div>
    <div class="form-control"><label for="password">رمز عبور</label><input id="password" name="password" type="password" autocomplete="current-password" required placeholder="رمز عبور خود را وارد کنید"></div>
    <button type="submit">ورود</button>
    <div class="hint">کاربران تست: <span class="ltr">admin / teacher1 / learner1</span></div>
  </form>
</main></div>'''
add(order=1, file="01-login", route="/login", component="LoginPage", role="student", title="ورود به LMS سازمانی", description="ورود با نام کاربری و رمز عبور Moodle", content=login_content, shell=False)

# 02 Home (exact placeholder information, represented under admin context).
home_content = page_header("خانه", "پوسته اصلی و وضعیت دسترسی کاربر") + panel("App Shell آماده است", '''
<ul class="meta-list"><li><span>کاربر</span><strong>مدیر کاربر</strong></li><li><span>Role اصلی</span><span class="badge">admin</span></li></ul>
<pre class="code-block">{
  "isAdmin": true,
  "isOrganizationManager": true,
  "isTeacher": true,
  "isLearner": false
}</pre>''')
add(order=2, file="02-home", route="/app", component="HomePage", role="admin", title="خانه", description="App Shell و نقش‌های کاربر", content=home_content, active="home")

# Learner screens.
student_dashboard = page_header("Dashboard فراگیر", "خلاصه وضعیت یادگیری فراگیر نمونه") + f'<section class="stats-grid">{LEARNER_STATS}</section>' + panel(
    "آخرین دوره من",
    f'''<article class="card course-card"><div class="panel-header"><div><h2>دوره نمونه MVP</h2><p class="course-code">MVP-DEMO-101</p></div>{status(True, "ثبت‌نام فعال", "غیرفعال")}</div>
    {progress(100)}<ul class="meta-list"><li><span>پیشرفت</span><strong>۱۰۰٪</strong></li><li><span>وضعیت پایان دوره</span>{status(True, "تکمیل شده", "ناقص")}</li><li><span>گواهی</span>{status(True, "صادر شده", "در انتظار")}</li></ul>
    <div class="actions"><a class="button" href="#" data-demo-action="مسیر واقعی React: /app/student/courses/2">ادامه / مشاهده دوره</a></div></article>''',
    "اطلاعات واقعی گزارش فراگیر از Moodle"
)
add(order=3, file="03-student-dashboard", route="/app/student", component="StudentDashboard", role="student", title="Dashboard فراگیر", description="خلاصه دوره، پیشرفت و گواهی", content=student_dashboard, active="student-dashboard")

student_courses = page_header("My Courses", "دوره‌های ثبت‌نام‌شده فراگیر") + panel("دوره‌های من", table(
    ["نام و کد دوره", "ثبت‌نام", "پیشرفت", "فعالیت‌ها", "وضعیت دوره", "عملیات"], [COURSE_ROW], 900
), "۱ دوره یافت شد")
add(order=4, file="04-student-courses", route="/app/student/courses", component="StudentCourses", role="student", title="My Courses", description="فهرست دوره‌های فراگیر", content=student_courses, active="student-courses")

student_course_detail = page_header(
    "دوره نمونه MVP", "MVP-DEMO-101 — جزئیات دوره و فعالیت‌ها",
    '<a class="button secondary" href="#" data-demo-action="مسیر واقعی React: /app/student/courses">بازگشت به دوره‌ها</a>'
) + f'<section class="stats-grid">{stat("کل فعالیت‌ها", "۱")}{stat("تکمیل‌شده", "۱")}{stat("باقی‌مانده", "۰")}{stat("پیشرفت دوره", "۱۰۰٪")}</section>' + panel(
    "محتوای دوره", '''<ul class="activity-list"><li><div class="activity-main"><div class="activity-icon">P</div><div><strong>Golden Path: معرفی ساختار سازمانی</strong><span class="row-subtitle">نوع فعالیت: page · شناسه فعالیت: ۳</span></div></div><div class="actions compact"><span class="status ok">تکمیل شده</span><a class="button secondary" href="#" data-demo-action="عملکرد موجود: بازکردن URL فعالیت Moodle">باز کردن فعالیت</a></div></li></ul>''',
    "بخش عمومی — فعالیت‌های قابل مشاهده فراگیر"
) + '''<section class="panel certificate"><div class="certificate-body"><div class="certificate-mark">✓</div><div><h2>گواهی پایان دوره نمونه MVP</h2><p>این گواهی صادر شده و با کد زیر قابل استعلام است.</p><ul class="meta-list"><li><span>کد گواهی</span><strong class="course-code">NzJk7SleUf</strong></li><li><span>وضعیت</span><span class="status ok">صادر شده</span></li></ul><div class="actions"><a class="button" href="#" data-demo-action="عملکرد موجود: بازکردن verifyUrl گواهی Moodle">استعلام گواهی</a></div></div></div></section>'''
add(order=5, file="05-student-course-detail", route="/app/student/courses/:courseId", component="StudentCourseView", role="student", title="جزئیات دوره فراگیر", description="محتوا، فعالیت، پیشرفت و گواهی دوره", content=student_course_detail, active="student-courses")

student_progress = page_header("Progress", "گزارش پیشرفت دوره‌های فراگیر") + f'<section class="stats-grid">{stat("میانگین پیشرفت", "۱۰۰٪")}{stat("فعالیت کامل", "۱")}{stat("فعالیت باقی‌مانده", "۰")}{stat("دوره کامل", "۱")}</section>' + panel(
    "پیشرفت دوره‌ها", table(["دوره", "فعالیت‌های کامل", "باقی‌مانده", "درصد پیشرفت", "تکمیل دوره", "زمان تکمیل"], [[
        '<span class="row-title">دوره نمونه MVP</span><span class="row-subtitle course-code">MVP-DEMO-101</span>', "۱ از ۱", "۰", progress(100), status(True, "کامل", "ناقص"), '<span class="ltr">2026/08/24</span>'
    ]], 880), "وضعیت فعالیت و تکمیل دوره از گزارش Moodle")
add(order=6, file="06-student-progress", route="/app/student/progress", component="StudentProgress", role="student", title="Progress", description="پیشرفت فعالیت‌ها و دوره‌ها", content=student_progress, active="student-progress")

student_certs = page_header("Certificates", "گواهی‌های صادرشده برای فراگیر") + f'<section class="stats-grid">{stat("گواهی موجود", "۱")}{stat("گواهی صادرشده", "۱")}{stat("در انتظار صدور", "۰")}{stat("دوره تکمیل‌شده", "۱")}</section>' + panel(
    "گواهی‌های من", table(["عنوان گواهی", "دوره", "وضعیت", "کد استعلام", "تاریخ صدور", "عملیات"], [[
        '<span class="row-title">گواهی پایان دوره نمونه MVP</span>', "دوره نمونه MVP", status(True, "صادر شده", "در انتظار"), '<span class="course-code">NzJk7SleUf</span>', '<span class="ltr">2026/08/24</span>', '<div class="actions compact"><a class="button" href="#" data-demo-action="عملکرد موجود: بازکردن verifyUrl گواهی Moodle">استعلام گواهی</a></div>'
    ]], 900), "اطلاعات صدور و لینک واقعی استعلام در React")
add(order=7, file="07-student-certificates", route="/app/student/certificates", component="StudentCertificates", role="student", title="Certificates", description="گواهی‌های فراگیر", content=student_certs, active="student-certificates")

# Teacher screens.
teacher_dashboard = page_header("Dashboard مدرس", "نمای کلی دوره نمونه MVP") + f'<section class="stats-grid">{TEACHER_STATS}</section>' + panel(
    "وضعیت فراگیران", table(["فراگیر", "ثبت‌نام", "پیشرفت", "تکمیل دوره", "گواهی"], [[TEACHER_LEARNER_ROW[0], TEACHER_LEARNER_ROW[2], TEACHER_LEARNER_ROW[3], TEACHER_LEARNER_ROW[5], TEACHER_LEARNER_ROW[6]]], 760),
    "MVP-DEMO-101 — ۱ فراگیر"
)
add(order=8, file="08-teacher-dashboard", route="/app/teacher", component="TeacherDashboard", role="teacher", title="Dashboard مدرس", description="خلاصه دوره و فراگیران", content=teacher_dashboard, active="teacher-dashboard")

teacher_courses = page_header("My Courses", "دوره‌هایی که مدرس به آن‌ها دسترسی دارد") + panel(
    "دوره‌های تدریس", table(["نام دوره", "کد کوتاه", "شناسه", "تعداد فراگیر", "میانگین پیشرفت", "عملیات"], [[
        '<span class="row-title">دوره نمونه MVP</span>', '<span class="course-code">MVP-DEMO-101</span>', "۲", "۱", progress(100), '<div class="actions compact"><a class="button secondary" href="#" data-demo-action="مسیر واقعی React: /app/teacher/learners">مشاهده فراگیران</a></div>'
    ]], 850), "فهرست teacherCourses از AccessContext")
add(order=9, file="09-teacher-courses", route="/app/teacher/courses", component="TeacherCourses", role="teacher", title="My Courses مدرس", description="فهرست دوره‌های تدریس", content=teacher_courses, active="teacher-courses")

teacher_learners = page_header("Learners", "وضعیت فراگیران دوره انتخاب‌شده") + panel(
    "فراگیران دوره", f'<div class="toolbar">{course_selector()}<span class="status info">۱ فراگیر</span></div>' + table(
        ["فراگیر", "ایمیل", "ثبت‌نام", "پیشرفت", "فعالیت‌ها", "تکمیل دوره", "گواهی", "کد گواهی"], [TEACHER_LEARNER_ROW], 1180
    ), "اطلاعات نقش، پیشرفت و گواهی از گزارش مدرس")
add(order=10, file="10-teacher-learners", route="/app/teacher/learners", component="TeacherLearners", role="teacher", title="Learners مدرس", description="فهرست و پیشرفت فراگیران", content=teacher_learners, active="teacher-learners")

teacher_reports = page_header("Reports", "گزارش دوره و خروجی CSV", '<button data-download-csv>دانلود CSV</button>') + f'<section class="stats-grid">{TEACHER_STATS}</section>' + panel(
    "گزارش فراگیران", f'<div class="toolbar">{course_selector()}<div class="note">خروجی CSV همین فیلدهای گزارش را دریافت می‌کند.</div></div>' + table(
        ["فراگیر", "نام کاربری", "ثبت‌نام", "پیشرفت", "تکمیل دوره", "گواهی", "کد گواهی"], [[
            TEACHER_LEARNER_ROW[0], '<span class="ltr">learner1</span>', TEACHER_LEARNER_ROW[2], TEACHER_LEARNER_ROW[3], TEACHER_LEARNER_ROW[5], TEACHER_LEARNER_ROW[6], TEACHER_LEARNER_ROW[7]
        ]], 1050
    ), "teacher-course-report-MVP-DEMO-101.csv")
add(order=11, file="11-teacher-reports", route="/app/teacher/reports", component="TeacherReports", role="teacher", title="Reports مدرس", description="گزارش دوره و CSV", content=teacher_reports, active="teacher-reports")

# Organization screens.
org_dashboard = page_header("Dashboard سازمان", "سازمان نمونه MVP — org-demo-mvp") + f'<section class="stats-grid six">{ORG_STATS}</section>' + panel(
    "وضعیت دوره‌های سازمان", table(["دوره", "فراگیر", "مدرس", "تکمیل", "میانگین پیشرفت", "گواهی"], [ORG_COURSE_ROW], 850),
    "۱ دوره · ۱ ثبت‌نام · ۱ گواهی صادرشده"
)
add(order=12, file="12-organization-dashboard", route="/app/organization", component="OrganizationDashboard", role="organization", title="Dashboard سازمان", description="خلاصه شاخص‌های سازمان", content=org_dashboard, active="organization-dashboard")

org_learners = page_header("Learners سازمان", "نمای آماری اعضا و گروه‌های سازمان") + f'<section class="stats-grid">{stat("فراگیران", "۱")}{stat("ثبت‌نام‌ها", "۱")}{stat("تکمیل دوره", "۱")}{stat("میانگین پیشرفت", "۱۰۰٪")}</section>' + panel(
    "گروه‌های سازمانی (Cohorts)", table(["نام گروه", "شناسه سازمانی", "تعداد عضو", "نوع گروه"], COHORT_ROWS, 780),
    "API فعلی داده فردی کاربران سازمان را برنمی‌گرداند؛ این صفحه در MVP خلاصه‌محور است."
)
add(order=13, file="13-organization-learners", route="/app/organization/learners", component="OrganizationLearners", role="organization", title="Learners سازمان", description="آمار اعضا و cohortها", content=org_learners, active="organization-learners")

org_courses = page_header("Courses سازمان", "دوره‌های متصل به سازمان نمونه MVP") + panel(
    "فهرست دوره‌ها", table(["دوره", "فراگیر", "مدرس", "تکمیل", "میانگین پیشرفت", "گواهی صادرشده"], [ORG_COURSE_ROW], 900),
    "۱ دوره برای سازمان org-demo-mvp")
add(order=14, file="14-organization-courses", route="/app/organization/courses", component="OrganizationCourses", role="organization", title="Courses سازمان", description="عملکرد دوره‌های سازمان", content=org_courses, active="organization-courses")

org_reports = page_header("Reports سازمان", "گزارش تجمیعی عملکرد سازمان") + f'<section class="stats-grid six">{ORG_STATS}</section>' + panel(
    "گزارش دوره‌ها", table(["دوره", "فراگیر", "مدرس", "تکمیل", "میانگین پیشرفت", "گواهی"], [ORG_COURSE_ROW], 880), "شاخص‌های دوره به تفکیک"
) + panel("گزارش گروه‌ها", table(["نام گروه", "شناسه", "تعداد عضو", "گروه"], COHORT_ROWS, 780), "Cohort breakdown")
add(order=15, file="15-organization-reports", route="/app/organization/reports", component="OrganizationReports", role="organization", title="Reports سازمان", description="گزارش دوره و cohort", content=org_reports, active="organization-reports")

# Admin screens. Current AppShell exposes teacher + organization + admin navigation to admins.
admin_dashboard = page_header("Dashboard ادمین", "نمای کلی سامانه و سازمان نمونه MVP") + f'<section class="stats-grid six">{ORG_STATS}</section>' + panel(
    "سازمان فعال", '''<div class="grid-2"><article class="card course-card"><div class="panel-header"><div><h2>سازمان نمونه MVP</h2><p class="course-code">org-demo-mvp</p></div><span class="status ok">فعال</span></div><ul class="meta-list"><li><span>شناسه سازمان</span><strong>۲</strong></li><li><span>گروه‌ها</span><strong>۲</strong></li><li><span>دوره‌ها</span><strong>۱</strong></li></ul></article><article class="card"><h2>وضعیت عملکرد</h2><ul class="meta-list"><li><span>ثبت‌نام‌ها</span><strong>۱</strong></li><li><span>تکمیل‌ها</span><strong>۱</strong></li><li><span>گواهی صادرشده</span><strong>۱</strong></li></ul></article></div>''',
    "گزارش فعلی برای org-demo-mvp"
)
add(order=16, file="16-admin-dashboard", route="/app/admin", component="AdminDashboard", role="admin", title="Dashboard ادمین", description="خلاصه مدیریتی سامانه", content=admin_dashboard, active="admin-dashboard")

admin_orgs = page_header("Organizations", "سازمان‌ها و ساختار گروه‌های سازمانی") + panel(
    "سازمان نمونه MVP", '''<div class="grid-2"><article class="card"><h2>مشخصات سازمان</h2><ul class="meta-list"><li><span>نام</span><strong>سازمان نمونه MVP</strong></li><li><span>ID</span><strong>۲</strong></li><li><span>idnumber</span><strong class="course-code">org-demo-mvp</strong></li></ul></article><article class="card"><h2>خلاصه عضویت</h2><ul class="meta-list"><li><span>فراگیر</span><strong>۱</strong></li><li><span>مدرس</span><strong>۱</strong></li><li><span>ثبت‌نام</span><strong>۱</strong></li></ul></article></div>''',
    "اطلاعات سازمان از OrganizationReport"
) + panel("Cohorts سازمان", table(["نام گروه", "idnumber", "تعداد عضو", "کاربرد"], COHORT_ROWS, 820), "۲ گروه سازمانی")
add(order=17, file="17-admin-organizations", route="/app/admin/organizations", component="AdminOrganizations", role="admin", title="Organizations", description="مشخصات سازمان و cohortها", content=admin_orgs, active="admin-organizations")

admin_users = page_header("Users", "خلاصه کاربران در دامنه سازمان") + f'<section class="stats-grid">{stat("فراگیران", "۱")}{stat("مدرسان", "۱")}{stat("ثبت‌نام‌ها", "۱")}{stat("Cohortها", "۲")}</section>' + panel(
    "تقسیم‌بندی کاربران", table(["گروه", "idnumber", "تعداد عضو", "نوع دسترسی"], COHORT_ROWS, 820),
    "صفحه کاربران در API و رابط فعلی summary-level است و عملیات افزودن/ویرایش کاربر ندارد."
) + '<div class="note warning">برای حفظ دقیق دامنه MVP، فرم ساخت کاربر، ویرایش، حذف یا تخصیص نقش به این خروجی اضافه نشده است.</div>'
add(order=18, file="18-admin-users", route="/app/admin/users", component="AdminUsers", role="admin", title="Users", description="خلاصه کاربران و گروه‌ها", content=admin_users, active="admin-users")

admin_courses = page_header("Courses", "دوره‌ها و شاخص‌های عملکرد") + panel(
    "دوره‌های سامانه", table(["دوره", "فراگیر", "مدرس", "تکمیل", "میانگین پیشرفت", "گواهی صادرشده"], [ORG_COURSE_ROW], 920),
    "۱ دوره در سازمان نمونه MVP")
add(order=19, file="19-admin-courses", route="/app/admin/courses", component="AdminCourses", role="admin", title="Courses ادمین", description="عملکرد دوره‌ها", content=admin_courses, active="admin-courses")

admin_reports = page_header("Reports", "گزارش تجمیعی ادمین برای سازمان نمونه MVP") + f'<section class="stats-grid six">{ORG_STATS}</section>' + panel(
    "گزارش دوره‌ها", table(["دوره", "فراگیر", "مدرس", "تکمیل", "میانگین پیشرفت", "گواهی"], [ORG_COURSE_ROW], 880), "course breakdown"
) + panel("گزارش Cohortها", table(["نام گروه", "idnumber", "عضو", "گروه"], COHORT_ROWS, 780), "cohort breakdown")
add(order=20, file="20-admin-reports", route="/app/admin/reports", component="AdminReports", role="admin", title="Reports ادمین", description="گزارش دوره و cohort", content=admin_reports, active="admin-reports")

unauthorized_content = page_header("دسترسی غیرمجاز", "شما اجازه مشاهده این بخش را ندارید.") + '''<section class="panel error-panel"><div class="error-code">403</div><h2>دسترسی به این صفحه مجاز نیست</h2><p>سطح دسترسی حساب کاربری شما با نقش موردنیاز این مسیر هم‌خوانی ندارد.</p><div class="actions" style="justify-content:center"><a class="button" href="#" data-demo-action="مسیر واقعی React: /app">بازگشت به خانه</a></div></section>'''
add(order=21, file="21-unauthorized", route="/app/unauthorized", component="UnauthorizedPage", role="student", title="دسترسی غیرمجاز", description="حالت منع دسترسی", content=unauthorized_content, active="")


def write_index() -> None:
    groups = [("ورود و عمومی", [s for s in screens if s.order in (1,2,21)]), ("پنل فراگیر", [s for s in screens if 3 <= s.order <= 7]), ("پنل مدرس", [s for s in screens if 8 <= s.order <= 11]), ("پنل سازمان", [s for s in screens if 12 <= s.order <= 15]), ("پنل ادمین", [s for s in screens if 16 <= s.order <= 20])]
    cards = ''
    for group_name, items in groups:
        cards += f'<section class="panel"><div class="panel-header"><div><h2>{group_name}</h2><p>{len(items)} خروجی مستقل</p></div></div><div class="grid-2">'
        for s in items:
            cards += f'<article class="card course-card"><h3>{escape(s.title)}</h3><p class="course-code">{escape(s.route)}</p><p>{escape(s.description)}</p><div class="actions"><a class="button" href="screens/{s.file}.html">باز کردن خروجی</a></div></article>'
        cards += '</div></section>'
    html = f'''<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>خروجی صفحات برای Google Stitch</title><style>{CSS}</style></head><body><main class="main-content" style="max-width:1180px;margin:auto">{page_header("بسته تحویل Google Stitch", f"{len(screens)} صفحه مستقل از تمام Routeهای React", '<a class="button secondary" href="README-FA.md">راهنما</a>')}<div class="note" style="margin-bottom:18px">هر فایل داخل پوشه screens کاملاً مستقل است و CSS و JavaScript لازم را درون خودش دارد. برای Redesign، فایل‌ها را یکی‌یکی استفاده کنید.</div>{cards}</main></body></html>'''
    (ROOT / "index.html").write_text(html, encoding="utf-8")


def write_manifest() -> None:
    with (ROOT / "SCREEN-MANIFEST.csv").open("w", encoding="utf-8-sig", newline="") as handle:
        writer = csv.writer(handle)
        writer.writerow(["order", "file", "route", "react_component", "role_context", "title", "description", "source_status"])
        for s in screens:
            writer.writerow([s.order, f"screens/{s.file}.html", s.route, s.component, s.role, s.title, s.description, "App.tsx route + types/API evidence; role page module missing from checkout" if s.component.endswith(("Dashboard", "Courses", "Reports", "Learners", "Certificates", "Progress", "CourseView", "Organizations", "Users")) else "present source"])


def write_download_archive() -> None:
    archive = ROOT / "iran-lms-stitch-html-exports.zip"
    with zipfile.ZipFile(archive, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9) as bundle:
        for html_file in sorted(SCREENS.glob("*.html")):
            bundle.write(html_file, arcname=f"screens/{html_file.name}")


def main() -> None:
    SCREENS.mkdir(parents=True, exist_ok=True)
    for old in SCREENS.glob("*.html"):
        old.unlink()
    for s in screens:
        (SCREENS / f"{s.file}.html").write_text(document(s), encoding="utf-8")
    write_index()
    write_manifest()
    write_download_archive()
    print(f"Generated {len(screens)} standalone HTML screens in {SCREENS}")
    print(f"Generated download archive: {ROOT / 'iran-lms-stitch-html-exports.zip'}")

if __name__ == "__main__":
    main()
