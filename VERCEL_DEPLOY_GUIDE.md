# راهنمای کامل دیپلوی روی Vercel

## 🌐 معرفی Vercel

Vercel یکی از بهترین و محبوب‌ترین پلتفرم‌های دیپلوی برای پروژه‌های Frontend است که توسط تیم سازنده Next.js ایجاد شده.

### 🏆 چرا Vercel؟

- ✅ **کاملاً رایگان**: برای پروژه‌های شخصی
- ⚡ **سرعت فوق‌العاده**: CDN جهانی با 40+ مرکز داده
- 🔄 **Git Integration**: دیپلوی خودکار با هر push
- 📊 **Analytics رایگان**: آمار کامل و دقیق
- 🌍 **Custom Domain**: دامنه شخصی رایگان
- 🔒 **HTTPS خودکار**: SSL رایگان
- 🚀 **Edge Functions**: Serverless Functions
- 📱 **Preview Deployments**: نسخه آزمایشی برای هر PR

---

## 📋 پیش‌نیازها

### ✅ چک‌لیست آماده‌سازی:

1. **حساب کاربری**:
   - GitHub، GitLab، یا Bitbucket
   - یا آماده‌سازی فایل‌های local

2. **فایل‌های پروژه**:
   - ✅ `public/app/` (فایل‌های build شده)
   - ✅ `index.html` (صفحه اصلی)
   - ✅ `_redirects` (برای SPA routing)

3. **ابزارهای مورد نیاز**:
   - Node.js (نسخه 16 یا بالاتر)
   - npm یا yarn
   - Git (برای روش Git Integration)

---

## 🚀 روش‌های دیپلوی

### روش 1: Vercel CLI (پیشنهادی برای شروع سریع)

#### مرحله 1: نصب Vercel CLI

```bash
# نصب global
npm install -g vercel

# یا با yarn
yarn global add vercel

# یا با npx (بدون نصب)
npx vercel
```

#### مرحله 2: ورود به حساب

```bash
vercel login
```

گزینه‌های ورود:
- **GitHub**: توصیه می‌شود
- **GitLab**: برای کاربران GitLab
- **Bitbucket**: برای کاربران Bitbucket
- **Email**: ورود با ایمیل

#### مرحله 3: رفتن به پوشه پروژه

```bash
cd d:/FDA/public/app
```

#### مرحله 4: دیپلوی

```bash
# دیپلوی production
vercel --prod

# یا برای اولین بار
vercel
```

#### سوالات تنظیمات:

1. **Set up and deploy "app"?** → `Y`
2. **Which scope do you want to deploy to?** → انتخاب حساب شما
3. **Link to existing project?** → `N` (برای پروژه جدید)
4. **What's your project's name?** → `fda-pharmacy-system`
5. **In which directory is your code located?** → `./` (پیش‌فرض)

#### نتیجه:
```
✅ Production: https://fda-pharmacy-system.vercel.app
```

---

### روش 2: Vercel Dashboard (رابط وب)

#### مرحله 1: ورود به Vercel

1. به [vercel.com](https://vercel.com) بروید
2. روی **"Sign Up"** کلیک کنید
3. **"Continue with GitHub"** را انتخاب کنید
4. مجوزهای لازم را بدهید

#### مرحله 2: ایجاد پروژه جدید

1. روی **"New Project"** کلیک کنید
2. **"Browse All Templates"** → **"Other"**
3. یا **"Import Git Repository"** (اگر پروژه در Git است)

#### مرحله 3: آپلود فایل‌ها (برای پروژه local)

1. **"Deploy from a folder"** را انتخاب کنید
2. پوشه `public/app` را drag & drop کنید
3. **Project Name**: `fda-pharmacy-system`
4. روی **"Deploy"** کلیک کنید

#### مرحله 4: تنظیمات (اختیاری)

- **Custom Domain**: افزودن دامنه شخصی
- **Environment Variables**: متغیرهای محیطی
- **Build Settings**: تنظیمات build

---

### روش 3: Git Integration (بهترین برای پروژه‌های تیمی)

#### مرحله 1: آپلود پروژه به GitHub

```bash
# در پوشه اصلی پروژه
cd d:/FDA

# راه‌اندازی Git (اگر نشده)
git init
git add .
git commit -m "Initial commit"

# اتصال به GitHub
git remote add origin https://github.com/username/fda-pharmacy-system.git
git push -u origin main
```

#### مرحله 2: اتصال به Vercel

1. در Vercel Dashboard روی **"New Project"**
2. **"Import Git Repository"**
3. مخزن `fda-pharmacy-system` را انتخاب کنید
4. **"Import"** کلیک کنید

#### مرحله 3: تنظیمات Build

```
Framework Preset: Other
Root Directory: ./
Build Command: cd frontend && npm run build
Output Directory: public/app
Install Command: cd frontend && npm install
```

#### مرحله 4: Deploy

روی **"Deploy"** کلیک کنید و منتظر بمانید.

---

## ⚙️ تنظیمات پیشرفته

### 1. Environment Variables

#### در CLI:
```bash
vercel env add VITE_API_URL
# مقدار: https://your-backend-api.com

vercel env add VITE_APP_NAME
# مقدار: سیستم مدیریت داروخانه‌ها
```

#### در Dashboard:
1. **Project Settings** → **Environment Variables**
2. **Add New**:
   - **Name**: `VITE_API_URL`
   - **Value**: `https://your-backend-api.com`
   - **Environments**: Production, Preview, Development

### 2. Custom Domain

#### مراحل افزودن دامنه:

1. **Project Settings** → **Domains**
2. **Add Domain**: `yourdomain.com`
3. تنظیم DNS Records:

```
Type: CNAME
Name: www
Value: cname.vercel-dns.com

Type: A
Name: @
Value: 76.76.19.61
```

### 3. Redirects و Rewrites

#### فایل vercel.json:

```json
{
  "rewrites": [
    {
      "source": "/(.*)",
      "destination": "/index.html"
    }
  ],
  "headers": [
    {
      "source": "/api/(.*)",
      "headers": [
        {
          "key": "Access-Control-Allow-Origin",
          "value": "*"
        }
      ]
    }
  ],
  "functions": {
    "app/api/**/*.php": {
      "runtime": "vercel-php@0.6.0"
    }
  }
}
```

### 4. Performance Optimization

#### تنظیمات Cache:

```json
{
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
      "source": "/(.*\\.(js|css))",
      "headers": [
        {
          "key": "Cache-Control",
          "value": "public, max-age=31536000, immutable"
        }
      ]
    }
  ]
}
```

---

## 📊 مانیتورینگ و Analytics

### 1. Vercel Analytics

#### فعال‌سازی:
1. **Project Settings** → **Analytics**
2. **Enable Analytics**
3. مشاهده آمار:
   - Page Views
   - Unique Visitors
   - Top Pages
   - Referrers
   - Countries

### 2. Real-time Logs

```bash
# مشاهده لاگ‌های real-time
vercel logs

# لاگ‌های function خاص
vercel logs --follow
```

### 3. Performance Monitoring

- **Core Web Vitals**: خودکار
- **Lighthouse Scores**: هر deploy
- **Bundle Analysis**: اندازه فایل‌ها

---

## 🔧 مدیریت Deployments

### 1. مشاهده Deployments

```bash
# لیست deployments
vercel ls

# جزئیات deployment خاص
vercel inspect <deployment-url>
```

### 2. Rollback

```bash
# برگشت به deployment قبلی
vercel --prod <previous-deployment-url>
```

### 3. Preview Deployments

- هر **branch** یک preview deployment دارد
- هر **Pull Request** یک preview deployment دارد
- URL format: `https://project-git-branch-username.vercel.app`

---

## 🚨 عیب‌یابی مشکلات رایج

### 1. Build Errors

#### خطای "Command not found":
```bash
# راه‌حل: تنظیم Build Command صحیح
Build Command: cd frontend && npm ci && npm run build
```

#### خطای "Module not found":
```bash
# راه‌حل: بررسی dependencies
npm install
npm run build
```

### 2. Routing Issues

#### 404 برای routes:

**راه‌حل 1**: فایل `_redirects`
```
/*    /index.html   200
```

**راه‌حل 2**: فایل `vercel.json`
```json
{
  "rewrites": [
    { "source": "/(.*)", "destination": "/index.html" }
  ]
}
```

### 3. API Issues

#### CORS Errors:
```javascript
// در کد frontend
const API_URL = process.env.NODE_ENV === 'production' 
  ? 'https://your-backend.com/api'
  : 'http://localhost:8000/api'
```

### 4. Performance Issues

#### Bundle Size زیاد:
```bash
# تحلیل bundle
npm run build -- --analyze

# بهینه‌سازی
# 1. Code splitting
# 2. Tree shaking
# 3. Image optimization
```

---

## 💰 محدودیت‌های رایگان

### Plan رایگان شامل:

- ✅ **Bandwidth**: 100GB/ماه
- ✅ **Build Execution**: 6,000 دقیقه/ماه
- ✅ **Serverless Functions**: 12 function
- ✅ **Function Duration**: 10 ثانیه
- ✅ **Function Memory**: 1024MB
- ✅ **Deployments**: نامحدود
- ✅ **Custom Domains**: نامحدود
- ✅ **SSL Certificates**: رایگان
- ✅ **Analytics**: محدود

### اگر محدودیت‌ها تمام شد:

1. **Upgrade به Pro**: $20/ماه
2. **بهینه‌سازی**: کاهش مصرف
3. **Alternative**: استفاده از CDN خارجی

---

## 🎯 بهترین practices

### 1. Structure پروژه

```
fda-pharmacy-system/
├── vercel.json          # تنظیمات Vercel
├── public/app/          # فایل‌های build
│   ├── index.html
│   ├── _redirects
│   └── assets/
├── frontend/            # کد منبع
└── README.md
```

### 2. Environment Management

```bash
# Development
VITE_API_URL=http://localhost:8000
VITE_ENV=development

# Production
VITE_API_URL=https://api.yourdomain.com
VITE_ENV=production
```

### 3. Security Headers

```json
{
  "headers": [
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

---

## 📱 PWA Support

### تنظیمات PWA در Vercel:

```json
{
  "headers": [
    {
      "source": "/manifest.json",
      "headers": [
        {
          "key": "Content-Type",
          "value": "application/manifest+json"
        }
      ]
    },
    {
      "source": "/sw.js",
      "headers": [
        {
          "key": "Cache-Control",
          "value": "no-cache"
        }
      ]
    }
  ]
}
```

---

## 🔄 CI/CD Workflow

### GitHub Actions + Vercel:

```yaml
# .github/workflows/deploy.yml
name: Deploy to Vercel

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      
      - name: Setup Node.js
        uses: actions/setup-node@v3
        with:
          node-version: '18'
          
      - name: Install dependencies
        run: cd frontend && npm ci
        
      - name: Build
        run: cd frontend && npm run build
        
      - name: Deploy to Vercel
        uses: amondnet/vercel-action@v25
        with:
          vercel-token: ${{ secrets.VERCEL_TOKEN }}
          vercel-org-id: ${{ secrets.ORG_ID }}
          vercel-project-id: ${{ secrets.PROJECT_ID }}
          vercel-args: '--prod'
```

---

## 📞 پشتیبانی و منابع

### 📚 مستندات:
- [Vercel Docs](https://vercel.com/docs)
- [Deployment Guide](https://vercel.com/docs/concepts/deployments/overview)
- [CLI Reference](https://vercel.com/docs/cli)

### 💬 کمک و پشتیبانی:
- [Discord Community](https://vercel.com/discord)
- [GitHub Discussions](https://github.com/vercel/vercel/discussions)
- [Twitter Support](https://twitter.com/vercel)

### 🎓 آموزش‌های تکمیلی:
- [Vercel YouTube](https://www.youtube.com/c/VercelHQ)
- [Next.js Learn](https://nextjs.org/learn)
- [Vercel Examples](https://github.com/vercel/examples)

---

## ✅ خلاصه مراحل دیپلوی

### روش سریع (5 دقیقه):

```bash
# 1. نصب CLI
npm install -g vercel

# 2. ورود
vercel login

# 3. رفتن به پوشه
cd d:/FDA/public/app

# 4. دیپلوی
vercel --prod

# 5. آماده! 🎉
# URL: https://your-project.vercel.app
```

### چک‌لیست نهایی:

- ✅ حساب Vercel ایجاد شد
- ✅ CLI نصب شد
- ✅ پروژه deploy شد
- ✅ Custom domain تنظیم شد (اختیاری)
- ✅ Environment variables تنظیم شد
- ✅ Analytics فعال شد
- ✅ Performance بررسی شد

---

**🚀 پروژه شما آماده است و روی Vercel در دسترس جهانیان!**

**URL نهایی**: `https://fda-pharmacy-system.vercel.app`

**مزایای دریافتی**:
- ⚡ سرعت بارگذاری فوق‌العاده
- 🌍 دسترسی جهانی
- 🔒 HTTPS خودکار
- 📊 آمار کامل
- 🔄 دیپلوی خودکار
- 💰 کاملاً رایگان