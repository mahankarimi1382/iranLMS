# بسته‌ی تحویل صفحات React برای Google Stitch Redesign

این پوشه تمام Route/Screenهای تعریف‌شده در `frontend/src/App.tsx` را به شکل **۲۱ فایل HTML جدا، مستقل، راست‌چین و قابل بازشدن بدون سرور** آماده می‌کند. هدف این خروجی‌ها فقط ارائه‌ی مرجع دقیق ساختار، داده‌ها، فیلدها و عملیات فعلی به Google Stitch است؛ این پوشه جایگزین اپ React یا API واقعی Moodle نیست.

## فایل‌هایی که باید به Stitch بدهید

فقط فایل‌های داخل پوشه‌ی زیر را، **یکی‌یکی**، در گزینه‌ی Redesign استفاده کنید:

```text
frontend/stitch-handoff/screens/
```

هر HTML موارد زیر را داخل خودش دارد:

- HTML کامل با `lang="fa"` و `dir="rtl"`؛
- تمام CSS لازم به صورت inline؛
- داده‌ی نمونه‌ی منطبق با evidence واقعی repository؛
- مشخصات Route، Component و Role در meta/data attribute و comment ابتدای فایل؛
- رفتار نمایشی ساده برای کنترل‌های موجود؛
- بدون CDN، فونت، تصویر یا فایل وابسته‌ی خارجی؛
- نمایش Responsive در Desktop، Tablet و Mobile.

فایل `index.html` فقط برای مرور همه‌ی خروجی‌ها است و نباید به‌عنوان یکی از Screenهای محصول به Stitch داده شود.

## دانلود یک‌جای HTMLها از GitHub

آرشیو زیر فقط پوشه `screens/` و هر ۲۱ فایل HTML مستقل را در خود دارد:

```text
frontend/stitch-handoff/iran-lms-stitch-html-exports.zip
```

در GitHub فایل ZIP را باز کنید و گزینه **Download raw file** را بزنید. بعد از Extract، فایل‌ها در پوشه `screens/` قرار می‌گیرند. فایل ZIP با `unzip -t` بررسی شده و سالم است.

## فهرست کامل خروجی‌ها

| # | فایل | Route React | Component | زمینه نقش |
|---:|---|---|---|---|
| 1 | `01-login.html` | `/login` | `LoginPage` | عمومی |
| 2 | `02-home.html` | `/app` | `HomePage` | نمونه‌ی admin |
| 3 | `03-student-dashboard.html` | `/app/student` | `StudentDashboard` | فراگیر |
| 4 | `04-student-courses.html` | `/app/student/courses` | `StudentCourses` | فراگیر |
| 5 | `05-student-course-detail.html` | `/app/student/courses/:courseId` | `StudentCourseView` | فراگیر |
| 6 | `06-student-progress.html` | `/app/student/progress` | `StudentProgress` | فراگیر |
| 7 | `07-student-certificates.html` | `/app/student/certificates` | `StudentCertificates` | فراگیر |
| 8 | `08-teacher-dashboard.html` | `/app/teacher` | `TeacherDashboard` | مدرس |
| 9 | `09-teacher-courses.html` | `/app/teacher/courses` | `TeacherCourses` | مدرس |
| 10 | `10-teacher-learners.html` | `/app/teacher/learners` | `TeacherLearners` | مدرس |
| 11 | `11-teacher-reports.html` | `/app/teacher/reports` | `TeacherReports` | مدرس |
| 12 | `12-organization-dashboard.html` | `/app/organization` | `OrganizationDashboard` | مدیر سازمان |
| 13 | `13-organization-learners.html` | `/app/organization/learners` | `OrganizationLearners` | مدیر سازمان |
| 14 | `14-organization-courses.html` | `/app/organization/courses` | `OrganizationCourses` | مدیر سازمان |
| 15 | `15-organization-reports.html` | `/app/organization/reports` | `OrganizationReports` | مدیر سازمان |
| 16 | `16-admin-dashboard.html` | `/app/admin` | `AdminDashboard` | ادمین |
| 17 | `17-admin-organizations.html` | `/app/admin/organizations` | `AdminOrganizations` | ادمین |
| 18 | `18-admin-users.html` | `/app/admin/users` | `AdminUsers` | ادمین |
| 19 | `19-admin-courses.html` | `/app/admin/courses` | `AdminCourses` | ادمین |
| 20 | `20-admin-reports.html` | `/app/admin/reports` | `AdminReports` | ادمین |
| 21 | `21-unauthorized.html` | `/app/unauthorized` | `UnauthorizedPage` | عمومی/محافظت‌شده |

نسخه‌ی ماشینی همین فهرست در `SCREEN-MANIFEST.csv` قرار دارد.

## ترتیب پیشنهادی کار در Stitch

1. ابتدا `01-login.html` را Redesign کنید و جهت بصری کلی را تثبیت کنید.
2. سپس یک صفحه‌ی اصلی از هر پنل را به ترتیب زیر بدهید:
   - `03-student-dashboard.html`
   - `08-teacher-dashboard.html`
   - `12-organization-dashboard.html`
   - `16-admin-dashboard.html`
3. بعد صفحه‌های فهرست/جدول و جزئیات را یکی‌یکی Redesign کنید.
4. برای یک پرامپت کاملاً مستقل که همه‌ی ۲۱ صفحه، تمام پنل‌ها، Design System، Responsive، Accessibility و قرارداد فیلد/عملیات را یک‌جا پوشش می‌دهد، از `STITCH-MASTER-PROMPT-ALL-SCREENS-FA.txt` استفاده کنید.
5. اگر نسخه کوتاه‌تر با افزونه مخصوص هر نقش می‌خواهید، `STITCH-PROMPT-FA.md` را استفاده کنید.
6. خروجی هر Screen را جدا نگه دارید؛ از Stitch نخواهید چند Route را در یک صفحه ادغام کند.
7. قبل از انتقال طرح به React، `SCREEN-CONTRACT-FA.md` را با خروجی Stitch تطبیق دهید تا هیچ فیلد یا عملیات فعلی حذف نشده باشد.

## نکته‌ی مهم درباره‌ی وضعیت Source فعلی

چهار ماژولی که `App.tsx` آن‌ها را import می‌کند در checkout فعلی repository وجود ندارند:

```text
src/pages/LearnerPages.tsx
src/pages/TeacherPages.tsx
src/pages/OrganizationPages.tsx
src/pages/AdminPages.tsx
```

بنابراین markup آن ۱۷ صفحه را نمی‌شد به‌صورت لفظ‌به‌لفظ از JSX استخراج کرد. برای جلوگیری از حدس‌زدن قابلیت جدید، آن خروجی‌ها با منابع موجود زیر بازسازی شده‌اند:

- Route و نام Component از `src/App.tsx`؛
- Shell و navigation نقش‌ها از `src/components/AppShell.tsx`؛
- اجزای UI و قرارداد حالت‌ها از `src/components/ui.tsx`؛
- متدهای واقعی API از `src/api/moodleClient.ts`؛
- تمام فیلدها از `src/types/auth.ts` و `src/types/reports.ts`؛
- داده‌ی واقعی نمونه از `artifacts/frontend-interfaces/` و `artifacts/reporting/`؛
- توضیحات و Routeهای تأییدشده در `CHECKPOINT-3.2-EVIDENCE.md` و `API-CONTRACT.md`؛
- ظاهر پایه از `src/styles.css`.

صفحه‌های Login، Home و Unauthorized مستقیماً بر پایه‌ی سورس موجود ساخته شده‌اند. در صفحه‌ی Admin Users نیز عمداً فرم افزودن/ویرایش/حذف ساخته نشده، چون API و رابط فعلی فقط summary-level است.

## مرز این تحویل

- هیچ فایل فعلی React، Moodle یا API تغییر نکرده است.
- این HTMLها به endpoint واقعی متصل نیستند و credential دریافت/ذخیره نمی‌کنند.
- داده‌ها mock نمایشی هستند، ولی نام فیلدها و عملیات از قرارداد فعلی گرفته شده‌اند.
- Redesign باید فقط presentation، hierarchy، spacing، typography، color و responsive behavior را بهتر کند؛ نه domain behavior را.

## ساخت دوباره خروجی‌ها

اگر generator تغییر کرد:

```bash
cd frontend/stitch-handoff
python3 generate_exports.py
```

این دستور ۲۱ HTML را بازتولید می‌کند. برای تست صحت بسته:

```bash
python3 validate_exports.py
```
