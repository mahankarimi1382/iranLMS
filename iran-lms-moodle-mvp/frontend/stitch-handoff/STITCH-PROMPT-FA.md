# پرامپت آماده برای Google Stitch — Redesign

برای هر فایل HTML داخل `screens/`، متن زیر را کپی کنید. فقط سه مقدار داخل `[ ]` را از `SCREEN-MANIFEST.csv` جایگزین کنید. همین Prompt را برای همه‌ی Screenها تکرار کنید تا سیستم طراحی یکپارچه بماند.

## Master Prompt فارسی

```text
این فایل HTML مرجع Screen شماره [SCREEN NUMBER] از محصول Iran LMS MVP است.
Route: [ROUTE]
React Component: [COMPONENT]

با گزینه Redesign فقط UI/UX و لایه Presentation همین Screen را بازطراحی کن. HTML ورودی، منبع حقیقت برای محتوا، فیلدها، جدول‌ها، وضعیت‌ها، عملیات و حدود قابلیت است.

هدف بصری:
یک سامانه مدیریت یادگیری سازمانی فارسی، حرفه‌ای، مدرن، آرام، قابل‌اعتماد و آموزش‌محور برای بازار ایران طراحی کن. ظاهر باید شبیه یک محصول SaaS آموزشی بالغ باشد، نه پنل Bootstrap خام، نه وب‌سایت بازاریابی و نه داشبورد بانکی. از سلسله‌مراتب واضح، فضای سفید کنترل‌شده، کارت‌های منظم، جدول‌های خوانا، progressهای دقیق و نشانه‌های بصری آموزشی ظریف استفاده کن.

قواعد قطعی و غیرقابل‌تغییر:
1) هیچ فیلد، ستون، مقدار معنایی، دکمه، لینک، عملیات، وضعیت، Role یا navigation موجود را حذف نکن.
2) هیچ قابلیت جدید، فیلد جدید، نمودار ساختگی، آمار ساختگی، CRUD، فیلتر، جست‌وجو یا اکشن بدون پشتوانه به صفحه اضافه نکن.
3) این Screen را با Screen یا Route دیگری ادغام نکن و آن را به Landing Page تبدیل نکن.
4) Route، نام Component و مرز نقش را ثابت نگه دار. امنیت و Role Guard فقط در backend/API تعیین می‌شود.
5) متن‌های فارسی را بازنویسی معنایی نکن. رشته‌های فنی مثل username، email، shortname، idnumber، کد گواهی، CSV filename و درصدها را دقیق حفظ کن.
6) ترتیب بصری می‌تواند بهتر شود، اما ارتباط label با value و ارتباط action با entity باید واضح بماند.
7) HTML ورودی mock نمایشی است؛ endpoint، authentication، token logic یا business logic جدید تولید نکن.
8) در Admin Users فرم ساخت/ویرایش/حذف کاربر اضافه نکن؛ رابط فعلی summary-level است.

RTL و بومی‌سازی:
- کل رابط RTL و زبان صفحه fa باشد.
- ستون کناری در Desktop سمت راست قرار گیرد.
- متن فارسی راست‌چین باشد.
- username، email، course shortname، organization idnumber، certificate code و filename درون RTL به صورت LTR ایزوله شوند.
- از فونت Vazirmatn به عنوان انتخاب اول و fallback مناسب فارسی استفاده کن.
- اعداد، درصدها و تاریخ‌ها خوانا باشند و alignment جدول‌ها در RTL به‌هم نریزد.

سیستم طراحی:
- سبک روشن، مینیمال، آموزشی و سازمانی.
- رنگ اصلی سرمه‌ای/آبی عمیق برای اعتماد و ساختار؛ Accent فیروزه‌ای یا سبزآبی برای پیشرفت و یادگیری؛ سبز برای موفق؛ کهربایی برای هشدار؛ قرمز فقط برای خطا.
- کنتراست متن و کنترل‌ها حداقل WCAG AA باشد.
- Grid مبتنی بر 8px، radius متوسط 12 تا 18px، border ظریف و shadow بسیار کنترل‌شده.
- از Glassmorphism شدید، Neon، gradientهای شلوغ، 3D، سایه سنگین، کارت‌های بیش‌ازحد گرد و تزئینات کودکانه پرهیز کن.
- Visual hierarchy عنوان صفحه، subtitle، KPI، محتوای اصلی و action را روشن کند.
- آیکن‌ها در صورت استفاده ساده، هم‌سبک و همراه label متنی باشند؛ آیکن نباید جای label را بگیرد.

Responsive:
- طرح کامل برای Desktop 1440px، Tablet 768px و Mobile 390px ارائه کن.
- navigation در Mobile به drawer قابل‌دسترسی تبدیل شود.
- جدول‌ها در Mobile نباید داده یا ستون از دست بدهند؛ از horizontal scroll کنترل‌شده یا الگوی کارت ردیفی با label صریح استفاده کن.
- CTAها و inputها حداقل touch target حدود 44px داشته باشند.
- محتوا در zoom 200% قابل استفاده بماند.

Accessibility و stateها:
- HTML semantic، heading order درست، label واقعی inputها، focus-visible واضح و keyboard navigation کامل.
- فقط رنگ برای انتقال status کافی نباشد؛ متن/آیکن هم حفظ شود.
- برای اجزای داده‌محور variantهای Loading، Empty، Error + Retry و Disabled/Loading action را در Design System در نظر بگیر، بدون اینکه حالت Normal این Screen را با آن‌ها جایگزین کنی.
- progress دارای label و مقدار متنی باشد.

سازگاری بین Screenها:
این Screen عضوی از یک مجموعه 21 صفحه‌ای است. Header، Sidebar، User/Role block، buttonها، inputها، selectها، tableها، status badgeها، stat cardها، progress barها و spacing باید به صورت reusable design tokens/components تعریف شوند تا در تمام خروجی‌ها یکسان بمانند. Active nav item و محتوای هر Role باید واضح باشد.

خروجی مورد انتظار:
- یک Redesign کامل و high-fidelity از همین Screen؛
- حفظ 100٪ content/action contract فایل ورودی؛
- نسخه‌های Desktop، Tablet و Mobile؛
- component hierarchy قابل تبدیل مستقیم به React + TypeScript؛
- اگر code تولید می‌کنی، presentation را از data/business logic جدا نگه دار و از تغییر API contract خودداری کن.

قبل از نهایی‌کردن، یک بار تمام labelها، valueها، ستون‌های جدول، actionها و navigation فایل ورودی را با طرح خروجی تطبیق بده و مطمئن شو هیچ موردی کم یا اضافه نشده است.
```

## English reinforcement block (اختیاری ولی پیشنهادی)

اگر Stitch بخشی از محدودیت‌ها را رعایت نکرد، این متن را در انتهای Prompt اضافه کنید:

```text
STRICT REDESIGN CONSTRAINT: Treat the uploaded HTML as the authoritative functional contract. Redesign presentation only. Do not remove, rename, merge, invent, or reinterpret any field, table column, status, navigation item, role boundary, button, link, or action. Do not add unsupported CRUD, search, filtering, charts, analytics, or fake metrics. Keep the screen Persian-first, fully RTL, with isolated LTR technical identifiers. Produce a mature, accessible, responsive enterprise learning experience, not a marketing landing page. Preserve the exact route and screen scope.
```

## افزونه‌ی کوتاه مخصوص هر گروه صفحه

بعد از Master Prompt، فقط یکی از بلوک‌های زیر را متناسب با فایل اضافه کنید.

### Login

```text
در Login تمرکز اصلی روی اعتماد، سادگی و کاهش اصطکاک ورود باشد. فقط username، password و Login action موجود را نگه دار؛ Social Login، Sign-up یا Forgot Password جدید نساز.
```

### فراگیر

```text
برای پنل فراگیر، حس پیشروی و وضوح «قدم بعدی» مهم است. پیشرفت، فعالیت باقی‌مانده، تکمیل دوره و گواهی را برجسته کن، اما هیچ gamification یا داده جدید اضافه نکن.
```

### مدرس

```text
برای پنل مدرس، scanability جدول فراگیران، وضعیت ثبت‌نام، progress، تکمیل و گواهی اولویت دارد. Course selector و CSV export فقط در Screenهایی که در HTML وجود دارند حفظ شوند.
```

### مدیر سازمان

```text
برای پنل سازمان، summary مدیریتی و مقایسه خوانای course/cohort breakdown اولویت دارد. داده فردی کاربر یا نمودار جدید اختراع نکن، چون API فعلی summary-level است.
```

### ادمین

```text
برای پنل ادمین، تراکم اطلاعات باید کنترل‌شده و قابل اسکن باشد. Scope فعلی گزارش یک سازمان نمونه و summary-level است؛ multi-tenant management یا CRUD جدید طراحی نکن.
```

### Unauthorized

```text
Screen دسترسی غیرمجاز را ساده، آرام و واضح نگه دار. علت کلی منع دسترسی و اکشن بازگشت را حفظ کن؛ آن را به Login یا خطای 404 تبدیل نکن.
```

## نمونه‌ی تکمیل‌شده برای اولین صفحه

```text
این فایل HTML مرجع Screen شماره 01 از محصول Iran LMS MVP است.
Route: /login
React Component: LoginPage

[سپس کل Master Prompt بالا]

در Login تمرکز اصلی روی اعتماد، سادگی و کاهش اصطکاک ورود باشد. فقط username، password و Login action موجود را نگه دار؛ Social Login، Sign-up یا Forgot Password جدید نساز.
```
