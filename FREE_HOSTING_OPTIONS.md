# پلتفرم‌های رایگان برای دیپلوی سایت

## 🆓 بهترین گزینه‌های رایگان

### 1. 🌐 Vercel (پیشنهاد اول)

#### مزایا:
- ✅ **رایگان کامل**: بدون محدودیت زمانی
- ✅ **سرعت بالا**: CDN جهانی
- ✅ **Git Integration**: دیپلوی خودکار
- ✅ **Custom Domain**: دامنه شخصی رایگان
- ✅ **HTTPS**: SSL رایگان
- ✅ **Analytics**: آمار رایگان

#### محدودیت‌ها:
- 🔸 **Bandwidth**: 100GB/ماه
- 🔸 **Build Time**: 6000 دقیقه/ماه
- 🔸 **Functions**: 12 Serverless Functions

#### نحوه دیپلوی:
```bash
# نصب Vercel CLI
npm i -g vercel

# دیپلوی
cd public/app
vercel --prod
```

#### یا از وب‌سایت:
1. [vercel.com](https://vercel.com)
2. Import Git Repository
3. تنظیمات:
   - **Framework**: Other
   - **Root Directory**: `public/app`
   - **Build Command**: (خالی)
   - **Output Directory**: `.`

---

### 2. 🚀 GitHub Pages

#### مزایا:
- ✅ **کاملاً رایگان**: بدون محدودیت
- ✅ **Git Integration**: مستقیم از GitHub
- ✅ **Custom Domain**: پشتیبانی کامل
- ✅ **HTTPS**: SSL خودکار
- ✅ **CDN**: سرعت جهانی

#### محدودیت‌ها:
- 🔸 **Repository Size**: 1GB
- 🔸 **Bandwidth**: 100GB/ماه
- 🔸 **Static Only**: فقط فایل‌های استاتیک

#### نحوه دیپلوی:
1. **آپلود به GitHub**: پوشه `public/app`
2. **Settings > Pages**
3. **Source**: Deploy from a branch
4. **Branch**: main
5. **Folder**: / (root)

#### GitHub Actions (خودکار):
```yaml
# .github/workflows/deploy.yml
name: Deploy to GitHub Pages

on:
  push:
    branches: [ main ]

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
      run: cd frontend && npm install
    - name: Build
      run: cd frontend && npm run build
    - name: Deploy
      uses: peaceiris/actions-gh-pages@v3
      with:
        github_token: ${{ secrets.GITHUB_TOKEN }}
        publish_dir: ./public/app
```

---

### 3. 🔥 Firebase Hosting

#### مزایا:
- ✅ **Google Infrastructure**: قدرتمند
- ✅ **CDN Global**: سرعت بالا
- ✅ **Custom Domain**: رایگان
- ✅ **Analytics**: آمار پیشرفته
- ✅ **Integration**: با سایر سرویس‌های Google

#### محدودیت‌ها:
- 🔸 **Storage**: 1GB
- 🔸 **Transfer**: 10GB/ماه
- 🔸 **Sites**: 1 سایت رایگان

#### نحوه دیپلوی:
```bash
# نصب Firebase CLI
npm install -g firebase-tools

# ورود
firebase login

# راه‌اندازی
firebase init hosting

# دیپلوی
firebase deploy
```

#### تنظیمات firebase.json:
```json
{
  "hosting": {
    "public": "public/app",
    "ignore": [
      "firebase.json",
      "**/.*",
      "**/node_modules/**"
    ],
    "rewrites": [{
      "source": "**",
      "destination": "/index.html"
    }]
  }
}
```

---

### 4. 📦 Surge.sh

#### مزایا:
- ✅ **فوق‌العاده ساده**: یک دستور
- ✅ **سریع**: دیپلوی در ثانیه‌ها
- ✅ **Custom Domain**: رایگان
- ✅ **HTTPS**: SSL رایگان
- ✅ **CLI Friendly**: مناسب developers

#### محدودیت‌ها:
- 🔸 **Storage**: نامحدود
- 🔸 **Bandwidth**: نامحدود
- 🔸 **Projects**: نامحدود

#### نحوه دیپلوی:
```bash
# نصب Surge
npm install -g surge

# دیپلوی
cd public/app
surge

# یا با دامنه دلخواه
surge . my-fda-app.surge.sh
```

---

### 5. 🌊 Render

#### مزایا:
- ✅ **رایگان کامل**: Static Sites
- ✅ **Git Integration**: خودکار
- ✅ **Custom Domain**: رایگان
- ✅ **HTTPS**: SSL خودکار
- ✅ **Preview Deploys**: نسخه‌های آزمایشی

#### محدودیت‌ها:
- 🔸 **Bandwidth**: 100GB/ماه
- 🔸 **Build Minutes**: 500 دقیقه/ماه

#### نحوه دیپلوی:
1. [render.com](https://render.com)
2. **New Static Site**
3. **Connect Repository**
4. تنظیمات:
   - **Build Command**: `cd frontend && npm run build`
   - **Publish Directory**: `public/app`

---

### 6. 🎯 Railway

#### مزایا:
- ✅ **Modern Platform**: رابط زیبا
- ✅ **Git Integration**: دیپلوی خودکار
- ✅ **Custom Domain**: رایگان
- ✅ **Environment Variables**: مدیریت آسان

#### محدودیت‌ها:
- 🔸 **Usage**: $5 اعتبار ماهانه
- 🔸 **Sleep**: بعد از مدتی غیرفعال

#### نحوه دیپلوی:
1. [railway.app](https://railway.app)
2. **Deploy from GitHub**
3. **Select Repository**
4. تنظیمات خودکار

---

### 7. 🌐 Cloudflare Pages

#### مزایا:
- ✅ **CDN قدرتمند**: سریع‌ترین
- ✅ **Unlimited**: بدون محدودیت
- ✅ **Custom Domain**: رایگان
- ✅ **Analytics**: آمار پیشرفته
- ✅ **Security**: امنیت بالا

#### محدودیت‌ها:
- 🔸 **Build Time**: 20 دقیقه/build
- 🔸 **File Size**: 25MB/فایل

#### نحوه دیپلوی:
1. [pages.cloudflare.com](https://pages.cloudflare.com)
2. **Connect Git**
3. تنظیمات:
   - **Build Command**: `cd frontend && npm run build`
   - **Build Output**: `public/app`

---

### 8. 🔷 GitLab Pages

#### مزایا:
- ✅ **رایگان کامل**: بدون محدودیت
- ✅ **CI/CD**: پیپ‌لاین قدرتمند
- ✅ **Custom Domain**: رایگان
- ✅ **Private Repos**: پشتیبانی کامل

#### محدودیت‌ها:
- 🔸 **Storage**: 10GB
- 🔸 **CI Minutes**: 400 دقیقه/ماه

#### نحوه دیپلوی:
```yaml
# .gitlab-ci.yml
pages:
  stage: deploy
  script:
    - cd frontend
    - npm install
    - npm run build
    - cp -r ../public/app ../public
  artifacts:
    paths:
      - public
  only:
    - main
```

---

## 🏆 مقایسه و انتخاب بهترین

### برای مبتدیان:
1. **Surge.sh** - ساده‌ترین
2. **Vercel** - قدرتمندترین
3. **GitHub Pages** - محبوب‌ترین

### برای حرفه‌ای‌ها:
1. **Cloudflare Pages** - سریع‌ترین
2. **Vercel** - کامل‌ترین
3. **Firebase** - مقیاس‌پذیرترین

### برای پروژه‌های شخصی:
1. **GitHub Pages** - رایگان کامل
2. **Surge.sh** - فوری
3. **GitLab Pages** - خصوصی

---

## 📋 جدول مقایسه

| پلتفرم | رایگان | سرعت | آسانی | Custom Domain | HTTPS |
|---------|--------|-------|-------|---------------|-------|
| **Vercel** | ✅ | 🔥🔥🔥 | 🔥🔥🔥 | ✅ | ✅ |
| **GitHub Pages** | ✅ | 🔥🔥 | 🔥🔥 | ✅ | ✅ |
| **Firebase** | ✅ | 🔥🔥🔥 | 🔥🔥 | ✅ | ✅ |
| **Surge.sh** | ✅ | 🔥🔥 | 🔥🔥🔥 | ✅ | ✅ |
| **Render** | ✅ | 🔥🔥 | 🔥🔥 | ✅ | ✅ |
| **Railway** | 🔸 | 🔥🔥 | 🔥🔥🔥 | ✅ | ✅ |
| **Cloudflare** | ✅ | 🔥🔥🔥 | 🔥 | ✅ | ✅ |
| **GitLab Pages** | ✅ | 🔥🔥 | 🔥 | ✅ | ✅ |

---

## 🚀 توصیه نهایی

### برای پروژه FDA:

#### گزینه 1: **Vercel** (بهترین)
- 🎯 **مناسب**: پروژه‌های React/SPA
- ⚡ **سرعت**: فوق‌العاده
- 🔧 **راحتی**: دیپلوی یک کلیکه
- 📊 **Analytics**: آمار رایگان

#### گزینه 2: **Surge.sh** (ساده‌ترین)
- 🚀 **سریع**: دیپلوی در 30 ثانیه
- 💡 **آسان**: فقط یک دستور
- 🆓 **رایگان**: بدون محدودیت

#### گزینه 3: **GitHub Pages** (محبوب)
- 📚 **مستندات**: کامل
- 🔄 **CI/CD**: خودکار
- 🌍 **جامعه**: بزرگ

---

## 📝 مراحل دیپلوی سریع

### Vercel (پیشنهادی):
```bash
npm i -g vercel
cd public/app
vercel --prod
```

### Surge.sh (ساده‌ترین):
```bash
npm i -g surge
cd public/app
surge
```

### GitHub Pages (محبوب‌ترین):
1. آپلود `public/app` به GitHub
2. Settings > Pages
3. انتخاب branch

---

**🎉 همه گزینه‌ها آماده استفاده هستند!**

فایل‌های شما (`public/app`) با تمام این پلتفرم‌ها سازگار است.