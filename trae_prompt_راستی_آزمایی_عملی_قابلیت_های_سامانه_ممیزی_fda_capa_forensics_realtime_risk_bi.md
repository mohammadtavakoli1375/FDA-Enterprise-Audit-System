## 🎯 هدف
بررسی **عملی و خودکار** اینکه قابلیت‌های زیر در سامانه ممیزی FDA پیاده‌سازی و عملیاتی هستند یا خیر، همراه با لاگ‌ها، اسکرین‌شات/Export داده، و گزارش نهایی قابل ارائه:
- CAPA Workflow (اقدامات اصلاحی/پیشگیرانه)
- Evidence Forensics (امضای دیجیتال، واترمارک، QR Code و زنجیره شواهد)
- Real-time Notification (SSE/Push/Queue)
- Risk Scoring Engine (امتیاز ریسک) و Analytics
- BI Dashboard (KPI، نمودارها، گزارش‌ها)
- امنیت (MFA، RBAC، JWT/Session، Audit Trail)
- PWA/Offline/Push، و تست‌های QA (PHPUnit/Vitest)

> خروجی باید **گزارش Markdown + JSON Summary** باشد و در `reports/verification/` ذخیره شود.

---

## 🧩 فرضیات و مسیرها
- ریشه پروژه: `d:\FDA\`  (در صورت تفاوت، مسیر را کشف کن)
- Frontend: React 18 + TS + Vite + Tailwind، PWA فعال
- Backend: PHP 8.2+، APIهای REST در `d:\FDA\api\` و core در `d:\FDA\backend\`
- DB: PostgreSQL (در صورت نبود، حالت JSON DB فعال)
- Cache/Queue: Redis
- Credentialهای تست (در صورت وجود):
  - admin / admin123
  - inspector / password
  - pharmacy / secret
  - citizen / secret

> اگر هرکدام موجود نبودند، اکاؤنـت تست موقت بساز و در گزارش ثبت کن.

---

## 🛠️ آماده‌سازی محیط (خودکار)
1) **تشخیص سیستم‌عامل و شل** (PowerShell / Bash) و انتخاب دستور مناسب.
2) **بررسی نسخه‌ها**:
   - `php -v`, `composer -V`
   - `node -v`, `npm -v` یا `pnpm -v`
   - `psql --version`, `redis-cli --version`
3) اگر PostgreSQL/Redis محلی نیست:
   - با Docker بالا بیاور (`docker compose up -d`) با پورت‌های استاندارد (5432, 6379).
   - در صورت نبود docker-compose، نسخه lightweight با docker run.
4) **کانفیگ‌های حساس** را کشف/تنظیم کن:
   - `backend/config/database.php` و `backend/utils/db.php`
   - متغیرها: `DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, REDIS_URL`
   - اگر Postgres در دسترس نیست، **fallback به JSON DB** و ثبت دلیل.
5) **Dependency نصب**:
   - Backend: `composer install --no-interaction`
   - Frontend: `npm ci` یا `pnpm i --frozen-lockfile`
6) **ساخت/اجرای سرویس‌ها**:
   - Backend: `php -S 127.0.0.1:8000 -t d:\FDA\` (یا اسکریپت موجود)
   - Frontend Dev: `npm run dev` روی 3000 یا Build + Serve (`npm run build && npx serve dist`)

> اگر پورت‌ها اشغال‌اند، خودکار پورت جایگزین انتخاب و در گزارش منعکس کن.

---

## 🔎 Health Checks و Inventory
- بررسی در دسترس بودن:
  - `GET /api/health` (اگر نیست، نزدیک‌ترین endpoint سلامت را کشف کن)
  - `GET /manifest.json` و `GET /service-worker.js` (PWA)
- لیست مسیرهای关键 (با اسکن دایرکتوری `api/`) و جدول «Endpoint → Method → Auth → شرح» بساز.
- **JWT/MFA/RBAC**: کشف مسیرهای `auth/login`, `auth/refresh`, `security/mfa/*`, نقش‌ها و مجوزها.

---

## ✅ تست سناریوهای CAPA (End-to-End)
1) با نقش **inspector** وارد شو (JWT دریافت کن).
2) سناریو:
   - `POST /api/inspections` ایجاد گزارش بازرسی (نمونه داده استاندارد + پیوست عکس).
   - `POST /api/capa` ایجاد CAPA متصل به همان بازرسی (فیلدهای: root_cause, corrective_action, due_date, assignee, severity).
   - `GET /api/capa/:id` بررسی وضعیت.
   - `PATCH /api/capa/:id` به‌روزرسانی پیشرفت و ضمیمه شواهد.
   - **Escalation/Reminder**: با دستکاری due_date/cron، یک Reminder و یک Escalation تحریک کن و شواهد اعلان را ثبت کن.
3) خروجی لازم:
   - JSON log هر مرحله + وضعیت نهایی CAPA (Open → In Progress → Verified → Closed)
   - ثبت در گزارش Markdown با time-series و مدت زمان‌ها.

---

## 🔐 Evidence Forensics
1) آپلود فایل نمونه (تصویر/ PDF) به `POST /api/files`.
2) انتظار:
   - تولید `hash` (SHA-256 یا بالاتر)، امضای دیجیتال/Meta.
   - واترمارک قابل مشاهده/نامرئی (اگر فعال است)، ثبت QR Code/TraceId.
3) اعتبارسنجی:
   - `GET /api/files/:id/verify` با hash → باید «VALID» بازگرداند.
   - دانلود فایل و بررسی وجود واترمارک/QR (در حد برنامه‌محور؛ اگر نامرئی است، از متادیتا یا API verify استفاده کن).
4) **Chain of Custody**:
   - رویدادهای «ایجاد، مشاهده، دانلود، پیوست به CAPA» باید در Audit Trail ثبت شوند (`GET /api/security/audit?entity=file&id=...`).

---

## 📲 Real-time Notification (SSE/Queue)
1) اتصال به SSE: `GET /api/notifications/sse` با توکن معتبر.
2) در یک تب/پردازه دیگر، یک رویداد ایجاد کن (مثلاً `POST /api/capa` یا `POST /api/notifications/send`).
3) **انتظار:** پیام `event:` در کانال SSE دریافت شود (با timestamp و payload).
4) اگر Push/SMS/Email تنظیم است، یک پیام تست به مقصد sandbox ارسال کن و نتیجه/Log را ثبت کن.
5) بررسی Queue/Redis: وجود کلید/کانال مرتبط (pub/sub) و مصرف پیام‌ها.

---

## 📊 Risk Scoring Engine
1) داده تست بساز:
   - چند داروخانه با سابقه تخلف متفاوت + وزن‌دهی شدت/تکرار.
2) اجرای موتور:
   - `POST /api/analytics/risk/recompute` یا نزدیک‌ترین API (در صورت نبود، اسکریپت CLI).
3) **ارزیابی خروجی:**
   - `GET /api/analytics/risk/top?limit=10` و صحت منطقی ترتیب.
   - تطبیق وزن‌ها: تغییر یک تخلف شدید باید امتیاز ریسک را معنی‌دار تغییر دهد.

---

## 📈 BI Dashboard و گزارش‌ها
1) مسیرهای داشبورد (Frontend): `/dashboard`, `/analytics`, `/bi` را واکشی کن (headless browser یا fetch HTML) و اطمینان از وجود عناصر کلیدی (KPI Cards, Charts).
2) APIهای زیر را بررسی کن (نام‌های مماثل را کشف کن):
   - `GET /api/analytics/kpi?range=last_30d`
   - `GET /api/analytics/inspections/trends`
   - `GET /api/analytics/capa/completion`
3) **Export**: اگر `CSV/PDF` برای گزارش موجود است، یک خروجی نمونه تولید و در `reports/verification/exports/` ذخیره کن.

---

## 🛡️ امنیت (MFA, RBAC, JWT, Audit)
1) **JWT/Auth**: لاگین، Refresh، انقضای توکن، و عدم پذیرش توکن منقضی.
2) **MFA**: فعال‌سازی برای کاربر تست، دریافت secret/QR (بدون نمایش اطلاعات حساس در خروجی)، تأیید OTP یک‌بار مصرف.
3) **RBAC**: 2–3 نقش بساز/فعال کن و دسترسی به endpointهای حساس را آزمایش کن (دسترسی محدود باید 403 برگرداند).
4) **Headers**: بررسی CSP/HSTS/NoSniff/… روی پاسخ‌ها.
5) **Audit Trail**: واکشی لاگ‌های امنیتی برای عملیات کلیدی (login, role_change, file_verify, capa_close).

---

## 📦 PWA/Offline/Push
1) وجود و محتوای `manifest.json` و `service-worker.js` را بررسی کن.
2) **Offline**: با شبیه‌سازی حالت آفلاین، رندر صفحه اصلی و کش دارایی‌ها را تست کن.
3) **Push**: اگر کلید VAPID/Push فعال است، پیام تستی به کلاینت ثبت‌شده ارسال و receipt را ذخیره کن.

---

## 🧪 QA/CI
1) Backend: اجرای `vendor/bin/phpunit` و ذخیره گزارش JUnit/Coverage.
2) Frontend: اجرای `npm run test` (Vitest) و ذخیره گزارش.
3) Static Analysis: `phpstan`, `psalm`, `eslint`, `prettier --check`, `phpcs`, `rector --dry-run`.
4) نتایج را در `reports/verification/qa/` ذخیره کن.

---

## 🧯 مسیرهای رفع خطای خودکار (Self-heal)
- اگر `JWT_EXPIRE` یا مقادیر ضروری تعریف نشده، مقدار امن پیش‌فرض بگذار و Pull Request محلی بساز.
- اگر Postgres در دسترس نیست: سوییچ به JSON DB و هشدار «Degraded Mode» درج کن.
- اگر مسیرهای API متفاوت‌اند: auto-discovery انجام بده و نقشه endpoint واقعی تولید کن.
- اگر CORS/CSRF مانع تست شد: پروفایل تست محلی با whitelist `http://localhost:*` فعال کن.
- اگر `manifest.json` یا SW خطای auth (401) دارد: مسیر Static را اصلاح کن و تست مجدد.

> هر تغییری باید به‌صورت patch commit با پیام استاندارد Conventional Commits ثبت شود و Diff در گزارش بیاید.

---

## 📑 خروجی نهایی (حتماً تولید کن)
- `reports/verification/summary.json` شامل وضعیت هر قابلیت با فیلدهای:
  ```json
  {
    "timestamp": "ISO",
    "capabilities": {
      "CAPA": {"status": "pass|fail|partial", "evidence": ["..."], "notes": "..."},
      "Forensics": {"status": "..."},
      "Realtime": {"status": "..."},
      "RiskEngine": {"status": "..."},
      "BI": {"status": "..."},
      "Security": {"status": "..."},
      "PWA_Offline_Push": {"status": "..."},
      "QA_CI": {"status": "..."}
    },
    "env": {"php": "..", "node": "..", "db": "postgres|json", "redis": "on|off"},
    "ports": {"frontend": 3000, "backend": 8000},
    "artifacts": ["reports/verification/exports/*.csv", "reports/verification/qa/*.xml"],
    "patches": [
      {"path": "...", "change": "short description", "needs_review": true}
    ]
  }
  ```
- `reports/verification/REPORT.md` با این سرفصل‌ها:
  - مقدمه و دامنه تست
  - معماری و نسخه‌ها
  - نتایج هر قابلیت (گذر/عدم‌گذر + شواهد)
  - ریسک‌ها و پیشنهادهای بهبود
  - ضمیمه: لاگ‌ها/دستورها/خروجی API نمونه

---

## 🧭 دستور اجرای کل فرآیند (یک‌کلیک)
- اگر اسکریپت orchestration موجود نیست، یک Runner موقت بساز:
  - Node.js (ts-node) یا PHP CLI که همه مراحل بالا را sequential اجرا کند.
  - امکان `--headless` و `--artifacts-dir reports/verification` داشته باشد.
  - در پایان Exit Code ≠ 0 اگر هر قابلیت «fail» شد.

### پیشنهاد نام اسکریپت
- `tools/verify-capabilities.ts` (یا `scripts/verify_capabilities.php`)

### اجرای نمونه
```bash
# Windows PowerShell نمونه
cd d:\FDA\
# Backend/Frontend up (در صورت نیاز)
# سپس راستی‌آزمایی کامل
node tools/verify-capabilities.js --headless --artifacts-dir reports/verification
```

---

## ✅ معیار پذیرش (Acceptance Criteria)
- برای هر قابلیت حداقل **یک شواهد ماشینی** (log/API response/file export) تولید و ضمیمه شود.
- در summary.json هیچ فیلد «unknown» باقی نماند؛ هرچیز کشف‌نشده «fail» یا «partial» با توضیح.
- هیچ تغییر امنیتی بدون ثبت patch و گزارش انجام نشود.

---

## 🗣️ نکات گزارش‌دهی
- همه URLها با پورت و پروتکل دقیق ثبت شوند.
- اعتبارسنجی زمان‌ها با timestamp استاندارد.
- از قرار دادن اسرار (secrets) در خروجی خودداری کن؛ ماسک کن.
- اگر هر قابلیت در حالت Degraded اجرا شد (مثلاً بدون Postgres)، واضح علامت‌گذاری شود.

---

### پایان پرامپت
لطفاً همه مراحل را **خودکار** اجرا کن، در صورت خطا مسیر **Self-heal** را به‌کار ببر، و در نهایت **summary.json** و **REPORT.md** را تحویل بده. در صورت نیاز به دسترسی اضافی یا credential تازه، ابتدا درخواست حداقلی (scoped) بده و ادامه بده.

