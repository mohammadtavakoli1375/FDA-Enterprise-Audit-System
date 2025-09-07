# راهنمای دیپلوی سایت روی Netlify

## مراحل دیپلوی

### 1. آماده‌سازی پروژه

✅ **Build موفقیت‌آمیز**: پروژه آماده دیپلوی است

```bash
cd frontend
npm run build
```

### 2. فایل‌های تنظیمات

✅ **netlify.toml**: تنظیمات دیپلوی ایجاد شد
✅ **_redirects**: فایل redirect برای SPA ایجاد شد

### 3. دیپلوی روی Netlify

#### روش 1: Drag & Drop (ساده‌ترین)

1. به [netlify.com](https://netlify.com) بروید
2. ثبت‌نام کنید یا وارد شوید
3. روی "Sites" کلیک کنید
4. پوشه `public/app` را drag & drop کنید
5. منتظر بمانید تا دیپلوی کامل شود

#### روش 2: Git Integration (پیشنهادی)

1. پروژه را روی GitHub/GitLab آپلود کنید
2. در Netlify روی "New site from Git" کلیک کنید
3. مخزن خود را انتخاب کنید
4. تنظیمات build:
   - **Build command**: `cd frontend && npm run build`
   - **Publish directory**: `public/app`
5. روی "Deploy site" کلیک کنید

#### روش 3: Netlify CLI

```bash
# نصب Netlify CLI
npm install -g netlify-cli

# ورود به حساب
netlify login

# دیپلوی
netlify deploy --prod --dir=public/app
```

### 4. تنظیمات پس از دیپلوی

#### Environment Variables

در پنل Netlify، بخش Site settings > Environment variables:

```
VITE_API_URL=https://your-backend-url.com
VITE_APP_NAME=سیستم مدیریت داروخانه‌ها
```

#### Custom Domain (اختیاری)

1. در Site settings > Domain management
2. Add custom domain
3. تنظیم DNS records

### 5. Backend API

⚠️ **نکته مهم**: این دیپلوی فقط frontend است. برای backend نیاز به:

- سرور PHP (مثل Heroku، DigitalOcean)
- یا تبدیل به Serverless Functions
- یا استفاده از Backend as a Service

#### گزینه‌های Backend:

1. **Heroku** (رایگان محدود)
2. **DigitalOcean App Platform**
3. **Railway**
4. **Vercel** (برای Serverless)
5. **Netlify Functions** (برای API های کوچک)

### 6. تست دیپلوی

پس از دیپلوی موفق:

✅ صفحه اصلی بارگذاری می‌شود
✅ Routing کار می‌کند
✅ PWA نصب می‌شود
❌ API calls کار نمی‌کند (نیاز به backend)

### 7. مشکلات رایج و راه‌حل

#### Build Errors
```bash
# پاک کردن cache
rm -rf node_modules package-lock.json
npm install
npm run build
```

#### 404 Errors
- بررسی فایل `_redirects`
- بررسی تنظیمات `netlify.toml`

#### API Errors
- تنظیم CORS در backend
- به‌روزرسانی URL های API
- تنظیم Environment Variables

### 8. بهینه‌سازی

#### Performance
- ✅ Code splitting فعال است
- ✅ Asset optimization فعال است
- ✅ PWA caching فعال است

#### SEO
- تنظیم meta tags
- اضافه کردن sitemap.xml
- تنظیم robots.txt

### 9. مانیتورینگ

#### Netlify Analytics
- فعال‌سازی در Site settings
- مشاهده آمار بازدید
- بررسی خطاها

#### Performance Monitoring
- Google PageSpeed Insights
- GTmetrix
- Lighthouse

---

## خلاصه فایل‌های مهم

```
FDA/
├── netlify.toml          # تنظیمات Netlify
├── public/app/           # فایل‌های build شده
│   ├── _redirects        # تنظیمات redirect
│   ├── index.html        # صفحه اصلی
│   └── assets/           # فایل‌های استاتیک
└── frontend/
    ├── package.json      # وابستگی‌ها
    └── vite.config.ts    # تنظیمات build
```

## وضعیت فعلی

✅ **آماده دیپلوی**: تمام فایل‌ها آماده است
✅ **Build موفق**: بدون خطا
✅ **PWA فعال**: قابلیت نصب روی موبایل
✅ **Responsive**: سازگار با همه دستگاه‌ها

🚀 **آماده برای دیپلوی روی Netlify!**