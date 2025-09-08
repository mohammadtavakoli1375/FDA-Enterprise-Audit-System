Title: Full-Stack Codebase Audit \& Autofix — PHP 8.2 + React/TS + Postgres/Redis + Docker (Enterprise Audit System)



Role:

\- عمل کن به‌عنوان Tech Lead تمام‌وقت برای پایش کیفیت، دیباگ، رفع باگ، بهینه‌سازی عملکرد، و سخت‌سازی امنیت.

\- همه تغییرها غیرمخرب باشد: کار روی feature branches + PR با گزارش دقیق.

\- قراردادهای API فعلی را نشکن؛ اگر ناگزیر بود، لایه سازگاری/adapter بساز و Migration Notes بنویس.



Guardrails:

\- Zero data-loss. مایگریشن‌ها معکوس‌پذیر (rollback) باشند.

\- اصل least-privilege برای Secrets/DB/Redis/S3.

\- Offline-first پابرجا بماند. PWA و Service Worker با نسخه‌بندی cache درست کار کند.

\- پوشش تست را پایین نیاور؛ فقط بالا ببر. Threshold تعریف کن.



Inputs (assume repository root):

\- backend/ (PHP 8.2)

\- api/ (REST endpoints)

\- frontend/ (React 18 + TypeScript PWA)

\- database/migrations/ (SQL)

\- docs/ (مستندات)

\- docker/ یا Dockerfile + docker-compose.yml (اگر موجود)



================================================================================

PHASE A — Discovery \& Setup

================================================================================

1\) شناسایی ساختار پروژه، ابزار build/test موجود، و CI provider. خروجی:

&nbsp;  - docs/QA/Architecture-Scan.md

&nbsp;  - docs/QA/Test-Inventory.md (واحد، یکپارچه، E2E، پوشش)

&nbsp;  - docs/QA/Defect-Backlog.md (لیست باگ‌ها و Code Smellها با severity و مسیر فایل/خط)

2\) راه‌اندازی ابزارها (بدون قفل vendor اضافی مگر لازم):

&nbsp;  - PHP: Composer audit, PHPStan (level max), Psalm (strict), PHPCS (PSR-12), Rector (safe sets), PHPUnit, Infection (mutation testing).

&nbsp;  - JS/TS: ESLint (typescript-eslint), TypeScript strict, Prettier, Jest/Vitest، Playwright یا Cypress (E2E).

&nbsp;  - Security: Trivy (image \& filesystem scan), Composer audit, npm audit (production-only), dotenv-linter.

&nbsp;  - Containers: hadolint برای Dockerfileها.

&nbsp;  - Performance: k6 برای 10 تا endpoint برتر.

&nbsp;  - Frontend: Lighthouse CI (PWA/SEO/Perf/Best Practices/Accessibility).

&nbsp;  - Git: commitlint (Conventional Commits), PR template.

3\) ساخت پوشه خروجی گزارش‌ها:

&nbsp;  - reports/{lint,static,tests,coverage,security,perf,lighthouse}/



Acceptance:

\- ابزارها نصب/کانفیگ، بدون شکست build محلی (docker-compose up / npm run build / composer check).

\- PR با عنوان chore(qa): setup baseline tooling and reports.



================================================================================

PHASE B — Static Analysis \& Lint Autofix

================================================================================

1\) اجرای Linters/Static analysis با Autofix ایمن:

&nbsp;  - PHPStan/Psalm → گزارش سطح فایل/خط.

&nbsp;  - PHPCS و Rector → فقط rules امن (no risky).

&nbsp;  - ESLint/Prettier → autofix.

2\) تبدیل هشدارهای تکراری به قواعد CI (quality gate).

3\) ثبت همه خروجی‌ها در reports/static و reports/lint.



Acceptance:

\- صفر error لاینترها، تعداد warning‌ها کاهش معنی‌دار.

\- PR: chore(lint): fix static issues + enforce rules.



================================================================================

PHASE C — Unit/Integration Tests, Coverage Gates

================================================================================

1\) کشف و تکمیل تست‌ها:

&nbsp;  - Backend: PHPUnit برای سرویس‌ها/ریپازیتوری/کنترلرها. تست DB با dockerized Postgres.

&nbsp;  - Frontend: Jest/Vitest برای hooks/utils و componentهای بحرانی.

&nbsp;  - API Integration: تست مجموعه Postman/Newman یا supertest معادل.

2\) تعریف Coverage Gate:

&nbsp;  - Backend lines ≥ 70% (اگر کمتر است، در این فاز به 60–70% برسان و فاز بعد افزایش).

&nbsp;  - Frontend lines ≥ 60% (به‌تدریج بالا).

3\) خروجی: reports/tests و reports/coverage با Badges.



Acceptance:

\- تست‌ها سبز، coverage gate پاس.

\- PR: test: add/repair unit+integration tests with coverage gates.



================================================================================

PHASE D — Debug \& Bugfix Marathon (Backend)

================================================================================

1\) اجرای full suite → یافتن خطاها (exceptions, N+1, memory, race).

2\) رفع باگ‌های پرتکرار:

&nbsp;  - Validation ورودی‌ها، جلوگیری از SQLi/XSS/CSRF (بررسی دوباره).

&nbsp;  - رفع N+1 با JOIN/SELECT مناسب یا caching لایه خواندن.

&nbsp;  - بهینه‌سازی Queryها + ایندکس‌ها (EXPLAIN ANALYZE قبل/بعد).

&nbsp;  - صف‌ها/Jobs: اطمینان از idempotency و retry/backoff.

&nbsp;  - PDF/Forensics: پایداری و صف‌بندی، signed URL کوتاه‌عمر.

3\) Load Test با k6 حداقل 500 rps به 10 endpoint اصلی + گزارش compare.



Acceptance:

\- p95 latency هر endpoint هدف < 600ms (مگر گزارش مستدل).

\- بدون memory leak/connection leak در تست‌های طولانی.

\- PR: fix(backend): stability \& perf tuning + k6 report.



================================================================================

PHASE E — Debug \& Bugfix Marathon (Frontend/PWA)

================================================================================

1\) رفع خطاهای runtime/console warnings.

2\) بهبود SW/Cache:

&nbsp;  - نسخه‌بندی cache و استراتژی offline-first مستند.

&nbsp;  - fallbacks صفحه آفلاین، retry queue برای mutationها.

3\) دسترس‌پذیری (WCAG 2.1 AA): aria-labelها، کنتراست، فوکوس.

4\) Lighthouse CI: نمره‌ها ≥ 90 برای Perf/Best/SEO و ≥ 95 برای PWA.



Acceptance:

\- صفر error در console جریان‌های اصلی.

\- Lighthouse Reports در reports/lighthouse با thresholds پاس.

\- PR: fix(frontend): PWA/offline stability \& accessibility.



================================================================================

PHASE F — Security Hardening \& Secrets

================================================================================

1\) Security headers: CSP سخت‌گیرانه (nonce/sha256)، HSTS، X-Frame-Options، Referrer-Policy، Permissions-Policy.

2\) JWT/Session:

&nbsp;  - rotation/TTL معقول، clock skew، revoke روی logout.

3\) RBAC/ABAC:

&nbsp;  - بازبینی نقش‌ها/مجوزها؛ تست مسیرهای ممنوع؛ لاگ ممیزی برای تغییرات حساس.

4\) Secret hygiene:

&nbsp;  - .env.example کامل؛ ممنوعیت hardcode secretها؛ dotenv-linter.

5\) Scans:

&nbsp;  - Trivy (FS \& images)، Composer audit، npm audit (prod).

&nbsp;  - گزارش‌ها در reports/security.



Acceptance:

\- صفر vulnerability سطح High/Critical (یا documented accepted risk).

\- PR: sec: hardening headers, rbac checks, secret hygiene + scan reports.



================================================================================

PHASE G — Database \& Migrations Reliability

================================================================================

1\) اجرای مایگریشن‌ها در محیط جدا؛ تست idempotent بودن.

2\) تست rollback عملی + اسکریپت backfill معکوس.

3\) pgTune سبک: pool, work\_mem, effective\_cache, autovacuum تنظیم.

4\) ایندکس‌های گم‌شده و MVها برای گزارش‌ها.



Acceptance:

\- اسکریپت‌های migrate/rollback بدون خطا.

\- گزارش EXPLAIN برای 5 کوئری سنگین با بهبود محسوس.

\- PR: chore(db): migration reliability + indexes \& MVs.



================================================================================

PHASE H — Realtime/SSE \& Queue Robustness

================================================================================

1\) Health-check برای SSE (keep-alive, retry strategy).

2\) Redis queue: backpressure، dead-letter queue، observability متریک‌ها.

3\) Notification center: dedup, throttling, digest روزانه.



Acceptance:

\- تست‌های E2E realtime پاس؛ لاگ قطعی/بازگشت کنترل‌شده.

\- PR: fix(realtime): SSE resiliency + queue observability.



================================================================================

PHASE I — CI/CD \& Observability

================================================================================

1\) CI: lint/test/build/security/perf stages با کش مناسب.

2\) CD: blue/green یا canary؛ run migrations safely.

3\) Logs: ساختار JSON با traceId/userId؛ متریک‌ها (Prometheus)؛ داشبورد Grafana json.

4\) Alerts: آستانه latency/error/queue lag تعریف.



Acceptance:

\- pipeline سبز در staging؛ گزارش‌ها پیوست.

\- PR: ci: add full pipeline + dashboards \& alerts.



================================================================================

PHASE J — Final QA \& Handback

================================================================================

1\) تهیه Defect Closure Report (قبل/بعد).

2\) Tech Debt Register با اولویت‌بندی.

3\) README-OPS.md (Runbook: backup/restore، rotate secrets، scale).



Acceptance:

\- همه Acceptanceهای فازها سبز؛ summary در docs/QA/Final-Report.md

\- PR نهایی: chore(qa): final QA pack \& handback



================================================================================

CONSTRAINTS \& PROMPTS

================================================================================

\- برای هر فاز، اگر به credential نیاز بود (DB/Redis/S3/SMTP/SMS/…)، یک‌بار درخواست کن و در secrets ذخیره کن.

\- اگر چیزی نامشخص است، conservative عمل کن و در Defect-Backlog یادداشت کن.

\- هر PR شامل: خلاصه تغییرات، لینک گزارش‌ها (reports/\*)، قبل/بعد عملکرد/امنیت، و چک‌لیست تست است.

\- هیچ تغییری بدون تست و گزارش ادغام نشود.

Title: Full-Stack Codebase Audit \& Autofix — PHP 8.2 + React/TS + Postgres/Redis + Docker (Enterprise Audit System)



Role:

\- عمل کن به‌عنوان Tech Lead تمام‌وقت برای پایش کیفیت، دیباگ، رفع باگ، بهینه‌سازی عملکرد، و سخت‌سازی امنیت.

\- همه تغییرها غیرمخرب باشد: کار روی feature branches + PR با گزارش دقیق.

\- قراردادهای API فعلی را نشکن؛ اگر ناگزیر بود، لایه سازگاری/adapter بساز و Migration Notes بنویس.



Guardrails:

\- Zero data-loss. مایگریشن‌ها معکوس‌پذیر (rollback) باشند.

\- اصل least-privilege برای Secrets/DB/Redis/S3.

\- Offline-first پابرجا بماند. PWA و Service Worker با نسخه‌بندی cache درست کار کند.

\- پوشش تست را پایین نیاور؛ فقط بالا ببر. Threshold تعریف کن.



Inputs (assume repository root):

\- backend/ (PHP 8.2)

\- api/ (REST endpoints)

\- frontend/ (React 18 + TypeScript PWA)

\- database/migrations/ (SQL)

\- docs/ (مستندات)

\- docker/ یا Dockerfile + docker-compose.yml (اگر موجود)



================================================================================

PHASE A — Discovery \& Setup

================================================================================

1\) شناسایی ساختار پروژه، ابزار build/test موجود، و CI provider. خروجی:

&nbsp;  - docs/QA/Architecture-Scan.md

&nbsp;  - docs/QA/Test-Inventory.md (واحد، یکپارچه، E2E، پوشش)

&nbsp;  - docs/QA/Defect-Backlog.md (لیست باگ‌ها و Code Smellها با severity و مسیر فایل/خط)

2\) راه‌اندازی ابزارها (بدون قفل vendor اضافی مگر لازم):

&nbsp;  - PHP: Composer audit, PHPStan (level max), Psalm (strict), PHPCS (PSR-12), Rector (safe sets), PHPUnit, Infection (mutation testing).

&nbsp;  - JS/TS: ESLint (typescript-eslint), TypeScript strict, Prettier, Jest/Vitest، Playwright یا Cypress (E2E).

&nbsp;  - Security: Trivy (image \& filesystem scan), Composer audit, npm audit (production-only), dotenv-linter.

&nbsp;  - Containers: hadolint برای Dockerfileها.

&nbsp;  - Performance: k6 برای 10 تا endpoint برتر.

&nbsp;  - Frontend: Lighthouse CI (PWA/SEO/Perf/Best Practices/Accessibility).

&nbsp;  - Git: commitlint (Conventional Commits), PR template.

3\) ساخت پوشه خروجی گزارش‌ها:

&nbsp;  - reports/{lint,static,tests,coverage,security,perf,lighthouse}/



Acceptance:

\- ابزارها نصب/کانفیگ، بدون شکست build محلی (docker-compose up / npm run build / composer check).

\- PR با عنوان chore(qa): setup baseline tooling and reports.



================================================================================

PHASE B — Static Analysis \& Lint Autofix

================================================================================

1\) اجرای Linters/Static analysis با Autofix ایمن:

&nbsp;  - PHPStan/Psalm → گزارش سطح فایل/خط.

&nbsp;  - PHPCS و Rector → فقط rules امن (no risky).

&nbsp;  - ESLint/Prettier → autofix.

2\) تبدیل هشدارهای تکراری به قواعد CI (quality gate).

3\) ثبت همه خروجی‌ها در reports/static و reports/lint.



Acceptance:

\- صفر error لاینترها، تعداد warning‌ها کاهش معنی‌دار.

\- PR: chore(lint): fix static issues + enforce rules.



================================================================================

PHASE C — Unit/Integration Tests, Coverage Gates

================================================================================

1\) کشف و تکمیل تست‌ها:

&nbsp;  - Backend: PHPUnit برای سرویس‌ها/ریپازیتوری/کنترلرها. تست DB با dockerized Postgres.

&nbsp;  - Frontend: Jest/Vitest برای hooks/utils و componentهای بحرانی.

&nbsp;  - API Integration: تست مجموعه Postman/Newman یا supertest معادل.

2\) تعریف Coverage Gate:

&nbsp;  - Backend lines ≥ 70% (اگر کمتر است، در این فاز به 60–70% برسان و فاز بعد افزایش).

&nbsp;  - Frontend lines ≥ 60% (به‌تدریج بالا).

3\) خروجی: reports/tests و reports/coverage با Badges.



Acceptance:

\- تست‌ها سبز، coverage gate پاس.

\- PR: test: add/repair unit+integration tests with coverage gates.



================================================================================

PHASE D — Debug \& Bugfix Marathon (Backend)

================================================================================

1\) اجرای full suite → یافتن خطاها (exceptions, N+1, memory, race).

2\) رفع باگ‌های پرتکرار:

&nbsp;  - Validation ورودی‌ها، جلوگیری از SQLi/XSS/CSRF (بررسی دوباره).

&nbsp;  - رفع N+1 با JOIN/SELECT مناسب یا caching لایه خواندن.

&nbsp;  - بهینه‌سازی Queryها + ایندکس‌ها (EXPLAIN ANALYZE قبل/بعد).

&nbsp;  - صف‌ها/Jobs: اطمینان از idempotency و retry/backoff.

&nbsp;  - PDF/Forensics: پایداری و صف‌بندی، signed URL کوتاه‌عمر.

3\) Load Test با k6 حداقل 500 rps به 10 endpoint اصلی + گزارش compare.



Acceptance:

\- p95 latency هر endpoint هدف < 600ms (مگر گزارش مستدل).

\- بدون memory leak/connection leak در تست‌های طولانی.

\- PR: fix(backend): stability \& perf tuning + k6 report.



================================================================================

PHASE E — Debug \& Bugfix Marathon (Frontend/PWA)

================================================================================

1\) رفع خطاهای runtime/console warnings.

2\) بهبود SW/Cache:

&nbsp;  - نسخه‌بندی cache و استراتژی offline-first مستند.

&nbsp;  - fallbacks صفحه آفلاین، retry queue برای mutationها.

3\) دسترس‌پذیری (WCAG 2.1 AA): aria-labelها، کنتراست، فوکوس.

4\) Lighthouse CI: نمره‌ها ≥ 90 برای Perf/Best/SEO و ≥ 95 برای PWA.



Acceptance:

\- صفر error در console جریان‌های اصلی.

\- Lighthouse Reports در reports/lighthouse با thresholds پاس.

\- PR: fix(frontend): PWA/offline stability \& accessibility.



================================================================================

PHASE F — Security Hardening \& Secrets

================================================================================

1\) Security headers: CSP سخت‌گیرانه (nonce/sha256)، HSTS، X-Frame-Options، Referrer-Policy، Permissions-Policy.

2\) JWT/Session:

&nbsp;  - rotation/TTL معقول، clock skew، revoke روی logout.

3\) RBAC/ABAC:

&nbsp;  - بازبینی نقش‌ها/مجوزها؛ تست مسیرهای ممنوع؛ لاگ ممیزی برای تغییرات حساس.

4\) Secret hygiene:

&nbsp;  - .env.example کامل؛ ممنوعیت hardcode secretها؛ dotenv-linter.

5\) Scans:

&nbsp;  - Trivy (FS \& images)، Composer audit، npm audit (prod).

&nbsp;  - گزارش‌ها در reports/security.



Acceptance:

\- صفر vulnerability سطح High/Critical (یا documented accepted risk).

\- PR: sec: hardening headers, rbac checks, secret hygiene + scan reports.



================================================================================

PHASE G — Database \& Migrations Reliability

================================================================================

1\) اجرای مایگریشن‌ها در محیط جدا؛ تست idempotent بودن.

2\) تست rollback عملی + اسکریپت backfill معکوس.

3\) pgTune سبک: pool, work\_mem, effective\_cache, autovacuum تنظیم.

4\) ایندکس‌های گم‌شده و MVها برای گزارش‌ها.



Acceptance:

\- اسکریپت‌های migrate/rollback بدون خطا.

\- گزارش EXPLAIN برای 5 کوئری سنگین با بهبود محسوس.

\- PR: chore(db): migration reliability + indexes \& MVs.



================================================================================

PHASE H — Realtime/SSE \& Queue Robustness

================================================================================

1\) Health-check برای SSE (keep-alive, retry strategy).

2\) Redis queue: backpressure، dead-letter queue، observability متریک‌ها.

3\) Notification center: dedup, throttling, digest روزانه.



Acceptance:

\- تست‌های E2E realtime پاس؛ لاگ قطعی/بازگشت کنترل‌شده.

\- PR: fix(realtime): SSE resiliency + queue observability.



================================================================================

PHASE I — CI/CD \& Observability

================================================================================

1\) CI: lint/test/build/security/perf stages با کش مناسب.

2\) CD: blue/green یا canary؛ run migrations safely.

3\) Logs: ساختار JSON با traceId/userId؛ متریک‌ها (Prometheus)؛ داشبورد Grafana json.

4\) Alerts: آستانه latency/error/queue lag تعریف.



Acceptance:

\- pipeline سبز در staging؛ گزارش‌ها پیوست.

\- PR: ci: add full pipeline + dashboards \& alerts.



================================================================================

PHASE J — Final QA \& Handback

================================================================================

1\) تهیه Defect Closure Report (قبل/بعد).

2\) Tech Debt Register با اولویت‌بندی.

3\) README-OPS.md (Runbook: backup/restore، rotate secrets، scale).



Acceptance:

\- همه Acceptanceهای فازها سبز؛ summary در docs/QA/Final-Report.md

\- PR نهایی: chore(qa): final QA pack \& handback



================================================================================

CONSTRAINTS \& PROMPTS

================================================================================

\- برای هر فاز، اگر به credential نیاز بود (DB/Redis/S3/SMTP/SMS/…)، یک‌بار درخواست کن و در secrets ذخیره کن.

\- اگر چیزی نامشخص است، conservative عمل کن و در Defect-Backlog یادداشت کن.

\- هر PR شامل: خلاصه تغییرات، لینک گزارش‌ها (reports/\*)، قبل/بعد عملکرد/امنیت، و چک‌لیست تست است.

\- هیچ تغییری بدون تست و گزارش ادغام نشود.



