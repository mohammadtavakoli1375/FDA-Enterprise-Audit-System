# 🏥 سیستم مدیریت و بازرسی داروخانه‌ها (FDA System)

[![Build Status](https://github.com/fda-system/fda/workflows/CI/badge.svg)](https://github.com/fda-system/fda/actions)
[![Security Rating](https://sonarcloud.io/api/project_badges/measure?project=fda-system&metric=security_rating)](https://sonarcloud.io/dashboard?id=fda-system)
[![Coverage](https://sonarcloud.io/api/project_badges/measure?project=fda-system&metric=coverage)](https://sonarcloud.io/dashboard?id=fda-system)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

## 🎯 نمای کلی

سیستم جامع، مدرن و امن برای مدیریت، بازرسی و نظارت بر داروخانه‌های کشور با استفاده از آخرین تکنولوژی‌های وب و هوش مصنوعی.

### ✨ ویژگی‌های کلیدی

#### 🏢 **مدیریت داروخانه‌ها**
- ثبت و مدیریت اطلاعات کامل داروخانه‌ها
- پیگیری مجوزها و تاریخ انقضا
- مدیریت موجودی و قیمت‌گذاری
- نقشه‌برداری جغرافیایی

#### 🔍 **سیستم بازرسی هوشمند**
- چک‌لیست‌های دیجیتال قابل تنظیم
- ثبت تصاویر و مدارک
- امتیازدهی خودکار
- گزارش‌گیری فوری

#### 📋 **مدیریت شکایات**
- سیستم تیکتینگ پیشرفته
- پیگیری وضعیت شکایات
- دسته‌بندی و اولویت‌بندی
- اطلاع‌رسانی خودکار

#### 🤖 **هوش مصنوعی و تحلیل داده**
- تشخیص الگوهای مشکوک (Anomaly Detection)
- پیش‌بینی ریسک‌های احتمالی
- تحلیل روندها و آمار
- هشدارهای هوشمند

#### 📱 **اپلیکیشن موبایل PWA**
- اپ بازرس موبایل
- قابلیت کار آفلاین
- همگام‌سازی خودکار
- Push Notifications

#### 🔐 **امنیت پیشرفته**
- احراز هویت دو مرحله‌ای (MFA)
- مدیریت جلسات امن با JWT + Cookie
- سیاست رمز عبور قوی
- لاگ‌گیری کامل فعالیت‌ها
- Rate Limiting و CSRF Protection
- Cookie Security: HttpOnly + Secure + SameSite

#### ⚡ **عملکرد و مقیاس‌پذیری**
- معماری مایکروسرویس
- کش‌گیری هوشمند
- بهینه‌سازی پایگاه داده
- Load Balancing

## ویژگی‌های کلیدی

### 🏥 مدیریت جامع داروخانه‌ها
- ثبت و مدیریت اطلاعات کامل داروخانه‌ها
- سیستم مجوزها و تاریخ انقضا
- نقشه و موقعیت جغرافیایی
- مدیریت ساعات کاری و خدمات
- رتبه‌بندی و امتیازدهی

### 🔍 سیستم بازرسی دیجیتال
- چک‌لیست‌های استاندارد و قابل تنظیم
- ثبت تخلفات و عدم انطباق‌ها
- آپلود تصاویر و مدارک
- امضای دیجیتال بازرس و نماینده داروخانه
- محاسبه امتیاز خودکار
- گزارش‌گیری تفصیلی

### ⚠️ سیستم مدیریت تخلفات
- ثبت و طبقه‌بندی تخلفات
- تعیین شدت و اولویت
- پیگیری و حل تخلفات
- تاریخچه اقدامات انجام شده
- هشدارهای خودکار برای تخلفات منقضی شده

### 🚨 سیستم هشدارهای هوشمند
- هشدارهای خودکار برای تخلفات منقضی شده
- یادآوری بازرسی‌های سررسید
- اطلاع‌رسانی انقضای مجوزها
- هشدار شکایات فوری
- ارسال از طریق ایمیل، پیامک و اعلان‌های سیستمی

### 📝 مدیریت شکایات مردمی
- فرم ثبت شکایت آنلاین (عمومی/ناشناس)
- سیستم کد پیگیری
- مدیریت وضعیت و اولویت‌بندی
- پاسخ‌گویی و پیگیری
- آمار و گزارش‌گیری

### 📊 گزارش‌گیری و آمار پیشرفته
- داشبورد مدیریتی جامع
- گزارش‌های تحلیلی تخلفات
- آمار عملکرد داروخانه‌ها
- روندهای زمانی
- صادرات داده‌ها (JSON, CSV)

### 📱 Progressive Web App
- قابلیت نصب روی موبایل و دسکتاپ
- عملکرد آفلاین کامل
- همگام‌سازی خودکار
- اعلان‌های Push
- Service Worker پیشرفته

### 🔒 امنیت پیشرفته
- احراز هویت JWT با Refresh Token
- رمزنگاری AES-256 داده‌ها
- محافظت در برابر حملات (XSS, SQL Injection, CSRF)
- Rate Limiting هوشمند
- لاگ رویدادهای امنیتی
- Hash کردن رمزهای عبور با Argon2ID

### ⚡ بهینه‌سازی عملکرد
- کش چندسطحی
- فشرده‌سازی Gzip
- بهینه‌سازی تصاویر
- Minification فایل‌ها
- Lazy Loading
- Code Splitting

## تکنولوژی‌های استفاده شده

### Backend
- **PHP 8.2+** - زبان برنامه‌نویسی سرور
- **JSON Database** - پایگاه داده بدون SQL
- **JWT** - احراز هویت با Refresh Token
- **RESTful API** - معماری API
- **Middleware** - لایه‌های امنیتی و اعتبارسنجی

### Frontend
- **React 18** - کتابخانه UI با Concurrent Features
- **TypeScript** - زبان برنامه‌نویسی با Type Safety
- **Tailwind CSS** - فریمورک CSS با RTL Support
- **Vite** - ابزار build سریع
- **PWA** - Progressive Web App با Service Worker
- **Zustand** - State Management
- **React Query** - Data Fetching و Caching
- **Framer Motion** - انیمیشن‌ها
- **React Hook Form** - مدیریت فرم‌ها

### ابزارها و کتابخانه‌ها
- **Radix UI** - کامپوننت‌های Accessible
- **Lucide React** - آیکون‌ها
- **Date-fns** - مدیریت تاریخ
- **Recharts** - نمودارها
- **Axios** - HTTP Client
- **React Hot Toast** - اعلان‌ها

## نقش‌های کاربری

### 👨‍💼 مدیر کل (Admin)
- دسترسی کامل به تمام بخش‌ها
- مدیریت کاربران و نقش‌ها
- مشاهده تمام گزارش‌ها و آمار
- مدیریت تخلفات و هشدارها
- تنظیمات سیستم
- صادرات داده‌ها

### 🔍 بازرس (Inspector)
- انجام بازرسی‌ها
- ثبت و مدیریت تخلفات
- مدیریت شکایات
- مشاهده داروخانه‌های تحت نظارت
- دریافت هشدارها
- تولید گزارش‌ها

### 💊 اپراتور داروخانه (Pharmacy Operator)
- مشاهده اطلاعات داروخانه خود
- پاسخ به بازرسی‌ها
- مشاهده تخلفات و اقدامات لازم
- ثبت شکایت
- مدیریت مدارک

### 👥 شهروند (Citizen)
- ثبت شکایت عمومی
- پیگیری شکایت با کد رهگیری
- جستجوی داروخانه‌های نزدیک
- مشاهده اطلاعات عمومی داروخانه‌ها

## نصب و راه‌اندازی

### پیش‌نیازها
- PHP 8.2 یا بالاتر
- Apache/Nginx
- Node.js 18+ (برای frontend)
- اکستنشن‌های PHP: json, openssl, mbstring, gd, curl, zip

### مراحل نصب

1. **کلون کردن پروژه**
```bash
git clone https://github.com/your-repo/fda-pharmacy-system.git
cd fda-pharmacy-system
```

2. **تنظیم Backend**
```bash
# کپی کردن فایل تنظیمات
cp .env.example .env

# ویرایش تنظیمات
nano .env

# تنظیم مجوزهای فایل‌ها
chmod -R 755 .
chmod -R 777 database/ uploads/ logs/ cache/ backups/
```

3. **تنظیم Frontend**
```bash
cd frontend
npm install
cp .env.example .env
# ویرایش تنظیمات frontend
nano .env
npm run build
```

4. **تولید نسخه Production**
```bash
# بازگشت به پوشه اصلی
cd ..

# اجرای اسکریپت build
php build.php
```

5. **تنظیم وب سرور**

**Apache:**
```apache
<VirtualHost *:443>
    ServerName fda-system.ir
    DocumentRoot /path/to/fda-pharmacy-system
    
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    
    <Directory /path/to/fda-pharmacy-system>
        AllowOverride All
        Require all granted
    </Directory>
    
    # Security Headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</VirtualHost>
```

**Nginx:**
```nginx
server {
    listen 443 ssl http2;
    server_name fda-system.ir;
    root /path/to/fda-pharmacy-system;
    index index.php index.html;
    
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    
    # Security Headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header X-XSS-Protection "1; mode=block";
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains";
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Cache static files
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|woff2)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

6. **تست سیستم**
```bash
# دسترسی به سیستم
https://fda-system.ir

# ورود با حساب مدیر پیش‌فرض
Username: admin
Password: password
```

## ساختار پروژه

```
fda-pharmacy-system/
├── api/                    # API endpoints
│   ├── auth/              # احراز هویت
│   ├── pharmacies/        # داروخانه‌ها
│   ├── inspections/       # بازرسی‌ها
│   ├── complaints/        # شکایات
│   ├── violations/        # تخلفات
│   ├── alerts/            # هشدارها
│   └── reports/           # گزارش‌ها
├── backend/               # منطق سرور
│   ├── models/           # مدل‌های داده
│   ├── middleware/       # میان‌افزارها
│   └── utils/            # ابزارهای کمکی
├── database/             # فایل‌های JSON
├── frontend/             # اپلیکیشن React
│   ├── src/
│   │   ├── components/   # کامپوننت‌ها
│   │   ├── pages/        # صفحات
│   │   ├── services/     # سرویس‌های API
│   │   ├── store/        # State Management
│   │   ├── types/        # TypeScript Types
│   │   └── utils/        # ابزارهای کمکی
│   ├── public/           # فایل‌های عمومی
│   └── package.json      # Dependencies
├── public/               # فایل‌های عمومی
├── uploads/              # فایل‌های آپلود شده
├── logs/                 # فایل‌های لاگ
├── cache/                # فایل‌های کش
├── backups/              # پشتیبان‌ها
├── build.php             # اسکریپت تولید Production
├── .env.example          # نمونه تنظیمات
└── .htaccess             # تنظیمات Apache
```

## API Documentation

### احراز هویت
- `POST /api/auth/login` - ورود کاربر
- `POST /api/auth/register` - ثبت نام
- `POST /api/auth/refresh` - تجدید توکن
- `POST /api/auth/logout` - خروج
- `GET /api/auth/profile` - پروفایل کاربر
- `PUT /api/auth/profile` - ویرایش پروفایل

### داروخانه‌ها
- `GET /api/pharmacies` - لیست داروخانه‌ها
- `POST /api/pharmacies` - ایجاد داروخانه
- `PUT /api/pharmacies/{id}` - ویرایش داروخانه
- `DELETE /api/pharmacies/{id}` - حذف داروخانه
- `GET /api/pharmacies/nearby` - داروخانه‌های نزدیک
- `PUT /api/pharmacies/{id}/status` - تغییر وضعیت

### بازرسی‌ها
- `GET /api/inspections` - لیست بازرسی‌ها
- `POST /api/inspections` - ایجاد بازرسی
- `PUT /api/inspections/{id}` - ویرایش بازرسی
- `POST /api/inspections/{id}/start` - شروع بازرسی
- `POST /api/inspections/{id}/complete` - تکمیل بازرسی
- `POST /api/inspections/{id}/cancel` - لغو بازرسی

### شکایات
- `GET /api/complaints` - لیست شکایات
- `POST /api/complaints` - ثبت شکایت
- `PUT /api/complaints/{id}` - ویرایش شکایت
- `GET /api/complaints/track` - پیگیری شکایت
- `PUT /api/complaints/{id}/assign` - تخصیص شکایت
- `POST /api/complaints/{id}/response` - پاسخ به شکایت

### تخلفات
- `GET /api/violations` - لیست تخلفات
- `POST /api/violations` - ثبت تخلف
- `PUT /api/violations/{id}` - ویرایش تخلف
- `PUT /api/violations/{id}/status` - تغییر وضعیت
- `POST /api/violations/{id}/action` - اضافه کردن اقدام
- `GET /api/violations/overdue` - تخلفات منقضی شده
- `GET /api/violations/reports` - گزارش‌های تخلفات

### هشدارها
- `GET /api/alerts` - لیست هشدارها
- `POST /api/alerts` - ایجاد هشدار
- `PUT /api/alerts/{id}/acknowledge` - تأیید هشدار
- `PUT /api/alerts/{id}/resolve` - حل هشدار
- `PUT /api/alerts/{id}/dismiss` - رد هشدار
- `GET /api/alerts/active` - هشدارهای فعال
- `GET /api/alerts/critical` - هشدارهای بحرانی

### گزارش‌ها
- `GET /api/reports/dashboard` - داشبورد مدیریتی
- `GET /api/violations/reports/summary` - خلاصه تخلفات
- `GET /api/violations/reports/detailed` - گزارش تفصیلی
- `GET /api/violations/reports/trends` - روندهای تخلفات
- `GET /api/violations/reports/export` - صادرات داده‌ها

## امنیت

### تنظیمات امنیتی
- رمزنگاری AES-256 داده‌های حساس
- Hash کردن رمزهای عبور با Argon2ID
- محافظت در برابر SQL Injection
- محافظت در برابر XSS
- محافظت در برابر CSRF
- Rate Limiting هوشمند
- Secure Headers (HSTS, CSP, X-Frame-Options)
- لاگ رویدادهای امنیتی

### بهترین شیوه‌ها
- استفاده از HTTPS در production
- تغییر رمز JWT پیش‌فرض
- غیرفعال کردن debug mode
- پشتیبان‌گیری منظم
- نظارت بر لاگ‌های امنیتی
- به‌روزرسانی منظم سیستم
- استفاده از فایروال

## عملکرد و بهینه‌سازی

### کش
- کش فایل‌محور برای API responses
- کش تصاویر و فایل‌های استاتیک
- کش کوئری‌های پایگاه داده
- پاکسازی خودکار کش منقضی شده

### فشرده‌سازی
- Gzip compression برای تمام فایل‌ها
- تصاویر بهینه‌سازی شده
- فایل‌های CSS/JS minified
- فشرده‌سازی JSON database

### پایگاه داده
- ایندکس‌گذاری JSON برای جستجوی سریع
- بهینه‌سازی کوئری‌ها
- پاکسازی خودکار داده‌های قدیمی
- پشتیبان‌گیری خودکار

### Frontend
- Code Splitting و Lazy Loading
- Tree Shaking برای حذف کد غیرضروری
- Service Worker برای کش آفلاین
- Image Optimization
- Bundle Analysis

## پشتیبانی RTL

- فونت فارسی Vazirmatn
- Layout کامل RTL
- تاریخ شمسی با date-fns-jalali
- اعداد فارسی
- Utility classes مخصوص RTL
- انیمیشن‌های سازگار با RTL

## PWA Features

### قابلیت‌های آفلاین
- کش کردن خودکار داده‌ها
- همگام‌سازی پس از اتصال مجدد
- نمایش وضعیت آنلاین/آفلاین
- ذخیره فرم‌ها در حالت آفلاین

### اعلان‌ها
- Push Notifications
- اعلان‌های سیستمی
- یادآوری‌ها
- هشدارهای فوری

### نصب اپلیکیشن
- قابلیت نصب روی موبایل
- قابلیت نصب روی دسکتاپ
- آیکون‌های مخصوص
- Splash Screen

## تولید نسخه Production

### اسکریپت Build خودکار
```bash
php build.php
```

این اسکریپت موارد زیر را انجام می‌دهد:
- بررسی پیش‌نیازها
- کپی و بهینه‌سازی فایل‌ها
- تولید تنظیمات production
- ایجاد پشتیبان
- اجرای تست‌های اساسی
- تولید مستندات
- ایجاد بسته deployment

### مستندات تولید شده
- `API_DOCUMENTATION.md` - مستندات API
- `DEPLOYMENT_GUIDE.md` - راهنمای استقرار
- `SECURITY_CHECKLIST.md` - چک‌لیست امنیتی
- `MAINTENANCE_GUIDE.md` - راهنمای نگهداری

## مانیتورینگ و نگهداری

### لاگ‌ها
- لاگ‌های امنیتی
- لاگ‌های خطا
- لاگ‌های عملکرد
- لاگ‌های API

### پشتیبان‌گیری
- پشتیبان خودکار روزانه
- پشتیبان دستی
- بازیابی سریع
- تست پشتیبان‌ها

### آمار عملکرد
- زمان پاسخ API
- استفاده از حافظه
- استفاده از CPU
- ترافیک شبکه

## مشارکت

1. Fork کنید
2. Branch جدید ایجاد کنید (`git checkout -b feature/amazing-feature`)
3. تغییرات را commit کنید (`git commit -m 'Add amazing feature'`)
4. Push کنید (`git push origin feature/amazing-feature`)
5. Pull Request ایجاد کنید

### راهنمای مشارکت
- کد را با استانداردهای PSR-12 بنویسید
- تست‌های مناسب اضافه کنید
- مستندات را به‌روزرسانی کنید
- از TypeScript در frontend استفاده کنید
- کامیت‌های واضح و مفصل بنویسید

## لایسنس

MIT License - جزئیات در فایل [LICENSE](LICENSE)

## 🔐 Authentication & Security

### Cookie-Based Authentication

سیستم از ترکیب JWT و Cookie برای احراز هویت استفاده می‌کند:

#### Development Environment:
```php
$cookieOptions = [
    'httponly' => true,     // جلوگیری از دسترسی JavaScript
    'secure' => false,      // HTTP در development
    'samesite' => 'Lax',    // CSRF protection سطح متوسط
    'path' => '/',
    'domain' => ''
];
```

#### Production Environment:
```php
$cookieOptions = [
    'httponly' => true,     // جلوگیری از دسترسی JavaScript
    'secure' => true,       // HTTPS اجباری
    'samesite' => 'Strict', // CSRF protection سطح بالا
    'path' => '/',
    'domain' => 'fda.gov.ir'
];
```

### Bearer Token Alternative

برای API clients که نمی‌توانند از Cookie استفاده کنند:

```javascript
// Frontend API calls
axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;

// یا در header درخواست
fetch('/api/endpoint', {
    headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json'
    }
});
```

### Security Headers

تمام endpoints دارای security headers زیر هستند:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Content-Security-Policy: ...`
- `Strict-Transport-Security: ...` (فقط HTTPS)

### Rate Limiting

- **Login attempts:** 10 درخواست در 15 دقیقه
- **API requests:** 100 درخواست در ساعت
- **Password reset:** 5 درخواست در 5 دقیقه

### CSRF Protection

تمام state-changing requests (POST, PUT, DELETE) نیاز به CSRF token دارند:

```javascript
// دریافت CSRF token
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

// ارسال در header
fetch('/api/endpoint', {
    method: 'POST',
    headers: {
        'X-CSRF-Token': csrfToken,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify(data)
});
```

## پشتیبانی

- 📧 Email: support@fda-system.ir
- 📞 تلفن: 021-12345678
- 🌐 وبسایت: https://fda-system.ir
- 📚 مستندات: https://docs.fda-system.ir
- 🐛 گزارش باگ: https://github.com/your-repo/fda-pharmacy-system/issues

## تشکر ویژه

- تیم توسعه React
- جامعه PHP
- مشارکت‌کنندگان پروژه
- کاربران و تست‌کنندگان

---

**توسعه داده شده با ❤️ برای بهبود سلامت جامعه**

**نسخه:** 1.0.0  
**آخرین به‌روزرسانی:** 2024-08-16  
**وضعیت:** Production Ready ✅