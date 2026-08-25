# قرارداد حفظ Screenها در Redesign

این سند Checklist نهایی است. خروجی Google Stitch نباید هیچ مورد زیر را حذف، ادغام، تغییرمعنا یا به قابلیت دیگری تبدیل کند. تغییر چیدمان و ظاهر آزاد است، اما data/action contract ثابت می‌ماند.

## قرارداد مشترک App Shell

تمام صفحه‌های محافظت‌شده باید این موارد را نگه دارند:

- نام محصول: `Iran LMS MVP`؛
- نام کامل کاربر؛
- Role اصلی کاربر (`student`، `organization` یا `admin`)؛
- دکمه خروج؛
- navigation متناسب با role flags؛
- Active state آیتم صفحه‌ی جاری؛
- RTL کامل و LTR موضعی برای username، email، shortname، idnumber و certificate code؛
- حالت‌های Loading، Error با Retry و Empty برای صفحه‌های داده‌محور؛
- Focus، Hover، Disabled و Mobile navigation.

### Navigation فراگیر

`خانه`، `Dashboard فراگیر`، `My Courses`، `Progress`، `Certificates`.

### Navigation مدرس/مدیر سازمان

چون کاربر نمونه هم `isTeacher` و هم `isOrganizationManager` است، هر دو مجموعه باید باقی بمانند:

- `خانه`؛
- `Dashboard مدرس`، `My Courses`، `Learners`، `Reports`؛
- `Dashboard سازمان`، `Learners سازمان`، `Courses سازمان`، `Reports سازمان`.

### Navigation ادمین

ادمین در AccessContext فعلی هم‌زمان به منوهای مدرس، سازمان و ادمین دسترسی دارد. علاوه بر موارد بالا، این موارد باید دیده شوند:

`Dashboard ادمین`، `Organizations`، `Users`، `Courses`، `Reports`.

## 01 — Login

**فیلدها:** نام کاربری، رمز عبور.  
**متن‌ها:** عنوان ورود، توضیح Moodle Web Services، hint کاربران تست.  
**عملیات:** Submit ورود؛ حالت loading/disabled؛ نمایش پیام خطای ورود.  
**نباید افزوده شود:** ثبت‌نام عمومی، ورود شبکه اجتماعی، فراموشی رمز غیرمتصل.

## 02 — Home

**داده‌ها:** نام کاربر، Role اصلی، role flags شامل `isAdmin`، `isOrganizationManager`، `isTeacher` و `isLearner`.  
**هدف:** وضعیت App Shell؛ این صفحه Dashboard یک نقش نیست.

## 03 — Student Dashboard

**داده‌ها:** تعداد دوره، فعالیت تکمیل‌شده/باقی‌مانده، تعداد گواهی، fullname و shortname دوره، enrolled، progressPercent، courseComplete، certificate issued.  
**عملیات:** ادامه/مشاهده دوره.

## 04 — Student Courses

**ستون‌ها:** نام و کد دوره، ثبت‌نام، پیشرفت، فعالیت‌های تکمیل‌شده از کل، وضعیت تکمیل دوره، عملیات.  
**عملیات:** مشاهده جزئیات دوره.

## 05 — Student Course Detail

**داده‌ها:** fullname، shortname، totalActivities، completedActivities، remainingActivities، progressPercent، فهرست activity شامل name، modname، cmid و completion، مشخصات certificate شامل name، issued و code.  
**عملیات:** بازگشت به دوره‌ها، بازکردن URL فعالیت Moodle، بازکردن verifyUrl گواهی.

## 06 — Student Progress

**ستون‌ها:** دوره، completed/total activities، remaining activities، progressPercent، courseComplete، timecompleted.

## 07 — Student Certificates

**ستون‌ها:** نام گواهی، دوره، issued status، issue code، issue time، عملیات.  
**عملیات:** استعلام از verifyUrl.

## 08 — Teacher Dashboard

**شاخص‌ها:** learnerCount، completionCount، averageProgressPercent، certificateIssuedCount.  
**جدول:** فراگیر، enrollment status، progressPercent، courseComplete، certificate issued.

## 09 — Teacher Courses

**داده‌ها:** course id، fullname، shortname، learner count و average progress.  
**عملیات:** رفتن به فراگیران دوره.

## 10 — Teacher Learners

**کنترل:** انتخاب دوره از `teacherCourses`.  
**ستون‌ها:** fullname/username، email، enrollment status، progressPercent، completed/total activities، courseComplete، certificate issued، certificate code.

## 11 — Teacher Reports

**کنترل‌ها:** انتخاب دوره، دانلود CSV.  
**شاخص‌ها:** چهار شاخص گزارش مدرس.  
**ستون‌ها:** userid/username/fullname در مفهوم ردیف فراگیر، enrolled، progress percent، course complete، certificate issued و certificate code.  
**نام فایل نمونه:** `teacher-course-report-MVP-DEMO-101.csv`.

## 12 — Organization Dashboard

**هویت سازمان:** id، name، idnumber.  
**شاخص‌ها:** learnerCount، teacherCount، courseCount، enrollmentCount، completionCount، certificateIssuedCount، averageProgressPercent.  
**جدول دوره:** fullname/shortname، learnerCount، teacherCount، completionCount، averageProgressPercent، certificateIssuedCount.

## 13 — Organization Learners

**شاخص‌ها:** learnerCount، enrollmentCount، completionCount، averageProgressPercent.  
**جدول Cohort:** name، idnumber، memberCount.  
**محدودیت:** API فعلی لیست فردی تمام کاربران سازمان را ارائه نمی‌دهد؛ Stitch نباید ردیف کاربران ساختگی یا CRUD کاربر بسازد.

## 14 — Organization Courses

**ستون‌ها:** fullname/shortname، learnerCount، teacherCount، completionCount، averageProgressPercent، certificateIssuedCount.

## 15 — Organization Reports

**شاخص‌ها:** تمام summary سازمان.  
**جداول:** course breakdown و cohort breakdown با تمام فیلدهای موجود.

## 16 — Admin Dashboard

**داده‌ها:** مشخصات سازمان، هفت summary metric، تعداد cohortها و خلاصه عملکرد.  
**محدودیت:** داده فعلی گزارش یک سازمان نمونه است؛ داشبورد چندسازمانی جدید اختراع نشود.

## 17 — Admin Organizations

**مشخصات:** organization id، name، idnumber.  
**شاخص‌ها:** learners، teachers، enrollments، courses و cohortها.  
**جدول Cohort:** name، idnumber و memberCount.

## 18 — Admin Users

**داده‌ها:** learnerCount، teacherCount، enrollmentCount و cohort breakdown.  
**محدودیت قطعی:** این صفحه در MVP فعلی summary-level است. دکمه یا فرم Create/Edit/Delete/Assign Role به طرح اضافه نشود.

## 19 — Admin Courses

**ستون‌ها:** fullname/shortname، learnerCount، teacherCount، completionCount، averageProgressPercent، certificateIssuedCount.

## 20 — Admin Reports

**داده‌ها:** همه summary metrics.  
**جداول:** course breakdown و cohort breakdown.

## 21 — Unauthorized

**داده/متن:** دسترسی غیرمجاز، توضیح نداشتن اجازه مشاهده.  
**عملیات:** بازگشت به `/app`.  
**کد نمایشی:** 403 مجاز است، ولی این Screen نباید به Login تبدیل شود.

## حالت‌های داده که باید در Design System تعریف شوند

این حالت‌ها component-level هستند و لازم نیست Screen مستقل جدید ساخته شوند، اما در تحویل نهایی Stitch باید به‌عنوان variant مشخص باشند:

1. Loading با label «در حال دریافت داده...»؛
2. Error شامل message/code و دکمه «تلاش دوباره»؛
3. Empty با پیام مرتبط با صفحه؛
4. Progress با مقدار ۰ تا ۱۰۰؛
5. Status مثبت و هشدار؛
6. Button loading/disabled؛
7. Table در Mobile بدون حذف ستون یا داده؛
8. Session/role guard که در دسترسی نامعتبر به Unauthorized می‌رود.
