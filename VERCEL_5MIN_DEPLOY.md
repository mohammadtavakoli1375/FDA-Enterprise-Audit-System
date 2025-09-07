# راهنمای دیپلوی 5 دقیقه‌ای Vercel - کامل و جزئی

## ⏱️ دیپلوی سریع در 5 دقیقه

### 🎯 هدف: دیپلوی کامل پروژه FDA روی Vercel

---

## 📋 پیش‌نیازها (30 ثانیه)

### ✅ چک‌لیست قبل از شروع:

1. **اتصال اینترنت**: پایدار و سریع
2. **Node.js**: نسخه 16 یا بالاتر
3. **Terminal/PowerShell**: دسترسی به خط فرمان
4. **فایل‌های پروژه**: `public/app` آماده
5. **حساب GitHub**: برای ورود به Vercel

### 🔍 بررسی فایل‌های آماده:
```
d:/FDA/public/app/
├── index.html          ✅ صفحه اصلی
├── _redirects          ✅ تنظیمات SPA
├── assets/             ✅ فایل‌های استاتیک
├── manifest.json       ✅ PWA Manifest
├── sw.js              ✅ Service Worker
└── icons/             ✅ آیکون‌های PWA
```

---

## 🚀 مرحله 1: نصب CLI (1 دقیقه)

### دستور نصب:
```bash
npm install -g vercel
```

### جزئیات نصب:

#### ✅ نصب موفق:
```bash
# خروجی مورد انتظار:
+ vercel@44.6.3
added 1 package in 15.2s
```

#### 🔍 تأیید نصب:
```bash
vercel --version
# خروجی: Vercel CLI 44.6.3
```

#### ❌ مشکلات احتمالی:

**خطای Permission:**
```bash
# Windows (PowerShell as Admin):
Set-ExecutionPolicy -ExecutionPolicy RemoteSigned -Scope CurrentUser
npm install -g vercel

# macOS/Linux:
sudo npm install -g vercel
```

**خطای Network:**
```bash
# استفاده از registry دیگر:
npm install -g vercel --registry https://registry.npmjs.org/
```

**نصب Local (اگر Global کار نکرد):**
```bash
npx vercel@latest
```

---

## 🔐 مرحله 2: ورود به حساب (1 دقیقه)

### دستور ورود:
```bash
vercel login
```

### مراحل ورود:

#### گام 1: انتخاب روش ورود
```
? Log in to Vercel
❯ Continue with GitHub
  Continue with GitLab  
  Continue with Bitbucket
  Continue with Email
  Cancel
```

**توصیه**: `Continue with GitHub` را انتخاب کنید

#### گام 2: تأیید در مرورگر
1. **مرورگر باز می‌شود**: خودکار
2. **ورود به GitHub**: اگر وارد نیستید
3. **تأیید مجوزها**: "Authorize Vercel"
4. **بازگشت به Terminal**: "Success! GitHub authentication complete."

#### گام 3: تأیید ورود
```bash
> Success! GitHub authentication complete.
> Congratulations! You are now logged in.
```

#### ❌ مشکلات احتمالی:

**مرورگر باز نمی‌شود:**
```bash
# کپی لینک و باز کردن دستی:
vercel login --no-browser
# لینک را در مرورگر باز کنید
```

**خطای Authentication:**
```bash
# پاک کردن cache و تلاش مجدد:
vercel logout
vercel login
```

---

## 📁 مرحله 3: انتقال به پوشه (30 ثانیه)

### دستور انتقال:
```bash
cd d:/FDA/public/app
```

### بررسی محتویات:
```bash
# Windows:
dir

# macOS/Linux:
ls -la
```

### خروجی مورد انتظار:
```
Directory: D:\FDA\public\app

Mode                 LastWriteTime         Length Name
----                 -------------         ------ ----
d-----        [Date] [Time]                assets
-a----        [Date] [Time]           1234 _redirects
-a----        [Date] [Time]          12345 index.html
-a----        [Date] [Time]           5678 manifest.json
-a----        [Date] [Time]          98765 sw.js
```

#### ❌ مشکلات احتمالی:

**پوشه وجود ندارد:**
```bash
# بررسی مسیر:
cd d:/FDA
dir
# اگر public/app وجود ندارد، ابتدا build کنید:
cd frontend
npm run build
```

**فایل‌های ناقص:**
```bash
# اگر فایل‌ها ناقص هستند:
cd ../frontend
npm run build
cd ../public/app
```

---

## 🚀 مرحله 4: دیپلوی (2 دقیقه)

### دستور دیپلوی:
```bash
vercel --prod
```

### مراحل تعاملی:

#### سوال 1: تأیید پروژه
```
? Set up and deploy "D:\FDA\public\app"? (Y/n)
```
**پاسخ**: `Y` یا `Enter`

#### سوال 2: انتخاب Scope
```
? Which scope do you want to deploy to?
❯ [your-username]
  [team-name] (if any)
```
**پاسخ**: حساب شخصی خود را انتخاب کنید

#### سوال 3: لینک به پروژه موجود
```
? Link to existing project? (y/N)
```
**پاسخ**: `N` (برای پروژه جدید)

#### سوال 4: نام پروژه
```
? What's your project's name? (app)
```
**پاسخ**: `fda-pharmacy-system`

#### سوال 5: مسیر کد
```
? In which directory is your code located? (./)
```
**پاسخ**: `Enter` (پیش‌فرض)

### فرآیند دیپلوی:

#### مرحله 1: آپلود فایل‌ها
```
🔍  Inspect: https://vercel.com/[username]/fda-pharmacy-system/[deployment-id]
✅  Production: https://fda-pharmacy-system.vercel.app [2s]
```

#### مرحله 2: بهینه‌سازی
```
📦  Optimizing...
🔗  Linking files...
⚡  Serverless Functions...
🌍  CDN Distribution...
```

#### مرحله 3: تکمیل
```
✅  Production: https://fda-pharmacy-system.vercel.app
📋  Deployed to production. Run `vercel --prod` to overwrite later.
💡  To change the domain or build command, go to https://vercel.com/[username]/fda-pharmacy-system/settings
```

### ❌ مشکلات احتمالی:

**خطای Build:**
```bash
# اگر خطای build داشتید:
Error: Build failed

# راه‌حل: بررسی فایل‌ها
ls -la
# مطمئن شوید index.html وجود دارد
```

**خطای Permission:**
```bash
# اگر خطای دسترسی داشتید:
Error: Insufficient permissions

# راه‌حل: ورود مجدد
vercel logout
vercel login
vercel --prod
```

**خطای Network:**
```bash
# اگر خطای شبکه داشتید:
Error: Network timeout

# راه‌حل: تلاش مجدد
vercel --prod --force
```

---

## 🎉 مرحله 5: تأیید نهایی (30 ثانیه)

### بررسی دیپلوی:

#### 1. باز کردن URL:
```
https://fda-pharmacy-system.vercel.app
```

#### 2. تست عملکرد:
- ✅ **صفحه اصلی**: بارگذاری می‌شود
- ✅ **Routing**: `/login`, `/dashboard` کار می‌کند
- ✅ **PWA**: قابل نصب است
- ✅ **HTTPS**: SSL فعال است

#### 3. بررسی Console:
```bash
# مشاهده لاگ‌ها:
vercel logs

# مشاهده deployments:
vercel ls
```

---

## ✅ چک‌لیست نهایی - تفصیلی

### 🔐 1. حساب Vercel ایجاد شد

#### بررسی:
```bash
vercel whoami
# خروجی: [your-username]
```

#### جزئیات حساب:
- **نوع حساب**: Personal (رایگان)
- **محدودیت‌ها**: 100GB bandwidth/ماه
- **پروژه‌ها**: نامحدود
- **Custom Domain**: رایگان

### 🛠️ 2. CLI نصب و تنظیم شد

#### بررسی نسخه:
```bash
vercel --version
# خروجی: Vercel CLI 44.6.3
```

#### تنظیمات CLI:
```bash
# مشاهده تنظیمات:
vercel env ls
vercel teams ls
vercel domains ls
```

### 🚀 3. پروژه با موفقیت deploy شد

#### بررسی وضعیت:
```bash
vercel ls
# خروجی:
# fda-pharmacy-system  Ready  https://fda-pharmacy-system.vercel.app
```

#### جزئیات دیپلوی:
- **URL اصلی**: https://fda-pharmacy-system.vercel.app
- **وضعیت**: Ready ✅
- **آخرین دیپلوی**: [زمان فعلی]
- **Build Time**: ~30 ثانیه
- **File Count**: ~50 فایل
- **Bundle Size**: ~2MB

#### تست عملکرد:
```bash
# تست سرعت:
curl -w "@curl-format.txt" -o /dev/null -s https://fda-pharmacy-system.vercel.app

# یا استفاده از browser dev tools:
# Network tab > Reload > Check load time
```

### 🌐 4. Custom Domain تنظیم شد (اختیاری)

#### اگر دامنه شخصی دارید:

##### مرحله 1: افزودن دامنه
```bash
vercel domains add yourdomain.com
```

##### مرحله 2: تنظیم DNS
```
# A Record:
Type: A
Name: @
Value: 76.76.19.61

# CNAME Record:
Type: CNAME
Name: www
Value: cname.vercel-dns.com
```

##### مرحله 3: تأیید
```bash
vercel domains ls
# باید دامنه شما در لیست باشد
```

#### اگر دامنه ندارید:
- **URL پیش‌فرض**: https://fda-pharmacy-system.vercel.app
- **کاملاً کافی**: برای استفاده شخصی
- **قابل تغییر**: در آینده

### ⚙️ 5. Environment Variables اضافه شد

#### متغیرهای ضروری:

##### افزودن از CLI:
```bash
# API URL (اگر backend دارید):
vercel env add VITE_API_URL production
# مقدار: https://your-backend-api.com

# App Name:
vercel env add VITE_APP_NAME production  
# مقدار: سیستم مدیریت داروخانه‌ها

# Environment:
vercel env add VITE_ENV production
# مقدار: production
```

##### افزودن از Dashboard:
1. **ورود به**: https://vercel.com/dashboard
2. **انتخاب پروژه**: fda-pharmacy-system
3. **Settings** → **Environment Variables**
4. **Add New**:

```
Name: VITE_API_URL
Value: https://your-backend-api.com
Environments: ✅ Production ✅ Preview ✅ Development
```

##### بررسی متغیرها:
```bash
vercel env ls
# لیست تمام متغیرهای تنظیم شده
```

#### ⚠️ نکته مهم:
اگر backend ندارید، فعلاً نیازی به تنظیم API URL نیست.

### 📊 6. Analytics فعال شد

#### فعال‌سازی Analytics:

##### روش 1: از CLI
```bash
vercel analytics enable
```

##### روش 2: از Dashboard
1. **پروژه** → **Analytics**
2. **Enable Analytics**
3. **Confirm**

#### مشاهده آمار:
- **Real-time**: بازدیدکنندگان آنلاین
- **Page Views**: تعداد بازدید صفحات
- **Unique Visitors**: بازدیدکنندگان منحصربه‌فرد
- **Top Pages**: محبوب‌ترین صفحات
- **Referrers**: منابع ترافیک
- **Countries**: کشورهای بازدیدکنندگان
- **Devices**: نوع دستگاه‌ها

#### دسترسی به آمار:
```bash
# مشاهده آمار از CLI:
vercel analytics

# یا از وب:
# https://vercel.com/[username]/fda-pharmacy-system/analytics
```

### ⚡ 7. Performance بهینه‌سازی شد

#### بهینه‌سازی‌های خودکار Vercel:

##### 1. CDN Global:
- **40+ مرکز داده**: در سراسر جهان
- **Edge Caching**: کش هوشمند
- **Auto Compression**: فشرده‌سازی خودکار

##### 2. Image Optimization:
```javascript
// اگر تصاویر دارید، بهینه‌سازی خودکار:
// WebP conversion
// Lazy loading  
// Responsive images
```

##### 3. Bundle Optimization:
- **Tree Shaking**: حذف کد غیرضروری
- **Code Splitting**: تقسیم‌بندی هوشمند
- **Minification**: کوچک‌سازی فایل‌ها

#### بررسی Performance:

##### 1. Lighthouse Score:
```bash
# نصب lighthouse:
npm install -g lighthouse

# تست performance:
lighthouse https://fda-pharmacy-system.vercel.app --output html
```

##### 2. Vercel Analytics:
- **Core Web Vitals**: خودکار
- **Load Times**: زمان بارگذاری
- **Bundle Size**: اندازه فایل‌ها

##### 3. Manual Testing:
```bash
# تست سرعت:
time curl https://fda-pharmacy-system.vercel.app

# تست از مکان‌های مختلف:
# https://www.webpagetest.org/
```

#### نتایج مورد انتظار:
- **First Contentful Paint**: < 1.5s
- **Largest Contentful Paint**: < 2.5s  
- **Cumulative Layout Shift**: < 0.1
- **Time to Interactive**: < 3.5s

---

## 🔧 تنظیمات پیشرفته (اختیاری)

### 1. فایل vercel.json

#### ایجاد تنظیمات پیشرفته:
```json
{
  "version": 2,
  "name": "fda-pharmacy-system",
  "builds": [
    {
      "src": "**/*",
      "use": "@vercel/static"
    }
  ],
  "routes": [
    {
      "src": "/(.*)",
      "dest": "/index.html"
    }
  ],
  "headers": [
    {
      "source": "/assets/(.*)",
      "headers": [
        {
          "key": "Cache-Control",
          "value": "public, max-age=31536000, immutable"
        }
      ]
    },
    {
      "source": "/(.*)",
      "headers": [
        {
          "key": "X-Frame-Options",
          "value": "DENY"
        },
        {
          "key": "X-Content-Type-Options",
          "value": "nosniff"
        },
        {
          "key": "Referrer-Policy",
          "value": "strict-origin-when-cross-origin"
        }
      ]
    }
  ]
}
```

### 2. Redirects پیشرفته

#### فایل _redirects:
```
# SPA Routing
/*    /index.html   200

# API Redirects (اگر نیاز باشد)
/api/*  https://your-backend-api.com/api/:splat  200

# Old URLs
/old-page  /new-page  301

# Force HTTPS
http://fda-pharmacy-system.vercel.app/*  https://fda-pharmacy-system.vercel.app/:splat  301!
```

### 3. Security Headers

#### تنظیمات امنیتی:
```json
{
  "headers": [
    {
      "source": "/(.*)",
      "headers": [
        {
          "key": "Strict-Transport-Security",
          "value": "max-age=31536000; includeSubDomains"
        },
        {
          "key": "Content-Security-Policy",
          "value": "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' https:;"
        }
      ]
    }
  ]
}
```

---

## 📱 تست نهایی کامل

### 1. تست Desktop

#### Chrome DevTools:
1. **F12** → **Network**
2. **Reload** صفحه
3. بررسی:
   - **Load Time**: < 3 ثانیه
   - **Status Codes**: همه 200
   - **HTTPS**: قفل سبز

#### Lighthouse Audit:
1. **F12** → **Lighthouse**
2. **Generate Report**
3. هدف:
   - **Performance**: > 90
   - **Accessibility**: > 90
   - **Best Practices**: > 90
   - **SEO**: > 80

### 2. تست Mobile

#### Responsive Design:
1. **F12** → **Device Toolbar**
2. تست روی:
   - **iPhone**: Safari simulation
   - **Android**: Chrome simulation
   - **Tablet**: iPad simulation

#### PWA Testing:
1. **Chrome Mobile**
2. **Menu** → **Add to Home Screen**
3. **Install** → تست عملکرد آفلاین

### 3. تست Cross-Browser

#### مرورگرهای مختلف:
- ✅ **Chrome**: عملکرد کامل
- ✅ **Firefox**: سازگاری
- ✅ **Safari**: iOS compatibility
- ✅ **Edge**: Windows compatibility

### 4. تست Performance

#### ابزارهای تست:
```bash
# PageSpeed Insights:
# https://pagespeed.web.dev/

# GTmetrix:
# https://gtmetrix.com/

# WebPageTest:
# https://www.webpagetest.org/
```

---

## 🚨 عیب‌یابی مشکلات

### مشکل 1: صفحه 404

#### علت:
- فایل `_redirects` وجود ندارد
- تنظیمات SPA درست نیست

#### راه‌حل:
```bash
# بررسی فایل _redirects:
cat _redirects
# باید شامل: /*    /index.html   200

# اگر وجود ندارد:
echo "/*    /index.html   200" > _redirects
vercel --prod
```

### مشکل 2: فایل‌های CSS/JS لود نمی‌شوند

#### علت:
- مسیرهای نسبی اشتباه
- فایل‌ها در build موجود نیستند

#### راه‌حل:
```bash
# بررسی فایل‌ها:
ls -la assets/

# اگر فایل‌ها وجود ندارند:
cd ../../frontend
npm run build
cd ../public/app
vercel --prod
```

### مشکل 3: API Calls کار نمی‌کنند

#### علت:
- CORS errors
- Environment variables تنظیم نشده

#### راه‌حل:
```bash
# تنظیم API URL:
vercel env add VITE_API_URL production
# مقدار: https://your-backend-api.com

# Redeploy:
vercel --prod
```

### مشکل 4: Performance پایین

#### علت:
- فایل‌های بزرگ
- تصاویر بهینه‌سازی نشده

#### راه‌حل:
```bash
# بررسی اندازه فایل‌ها:
du -sh assets/*

# بهینه‌سازی تصاویر:
# استفاده از WebP format
# کاهش کیفیت تصاویر
# Lazy loading
```

---

## 🎯 خلاصه نهایی

### ✅ موفقیت‌آمیز!

اگر تمام مراحل بالا را طی کرده‌اید:

1. **✅ CLI نصب شد**: `vercel --version`
2. **✅ وارد شدید**: `vercel whoami`  
3. **✅ پروژه deploy شد**: https://fda-pharmacy-system.vercel.app
4. **✅ تست‌ها موفق**: Performance > 90
5. **✅ PWA فعال**: قابل نصب
6. **✅ Analytics فعال**: آمار در دسترس
7. **✅ Security**: HTTPS + Headers

### 🎉 نتیجه:

**پروژه FDA شما حالا در دسترس جهانیان است!**

- **🌍 URL جهانی**: https://fda-pharmacy-system.vercel.app
- **⚡ سرعت بالا**: CDN جهانی
- **🔒 امنیت کامل**: HTTPS + Security Headers
- **📱 PWA آماده**: قابل نصب روی موبایل
- **📊 Analytics فعال**: آمار real-time
- **💰 کاملاً رایگان**: بدون هزینه

### 🚀 مراحل بعدی (اختیاری):

1. **Custom Domain**: اگر دامنه شخصی دارید
2. **Backend Integration**: اتصال به API
3. **Monitoring**: تنظیم alerts
4. **SEO Optimization**: بهینه‌سازی موتورهای جستجو
5. **Performance Monitoring**: پیگیری مداوم

**🎊 تبریک! دیپلوی موفقیت‌آمیز بود! 🎊**

---

## 📞 پشتیبانی و منابع

### 🆘 اگر مشکلی داشتید:

1. **مستندات Vercel**: https://vercel.com/docs
2. **Discord Community**: https://vercel.com/discord  
3. **GitHub Issues**: https://github.com/vercel/vercel/issues
4. **Stack Overflow**: تگ `vercel`

### 📚 منابع یادگیری:

1. **Vercel YouTube**: آموزش‌های ویدیویی
2. **Next.js Learn**: https://nextjs.org/learn
3. **Vercel Examples**: https://github.com/vercel/examples
4. **Blog Posts**: https://vercel.com/blog

**موفق باشید! 🚀**