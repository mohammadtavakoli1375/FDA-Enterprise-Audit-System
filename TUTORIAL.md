# 📚 آموزش استفاده از سیستم مدیریت و بازرسی داروخانه‌ها

## 🚀 شروع کار

### دسترسی به سیستم
1. **آدرس سایت**: `http://localhost:8000`
2. **مرورگرهای پشتیبانی شده**: Chrome, Firefox, Safari, Edge
3. **دستگاه‌های پشتیبانی شده**: دسکتاپ، تبلت، موبایل

### اطلاعات ورود پیش‌فرض

#### 👨‍💼 مدیر کل (Admin)
- **نام کاربری**: `admin`
- **رمز عبور**: `password`
- **دسترسی**: کامل به تمام بخش‌ها

#### 🔍 بازرس (Inspector)
- **نام کاربری**: `inspector1`
- **رمز عبور**: `password`
- **دسترسی**: بازرسی، تخلفات، شکایات

#### 💊 اپراتور داروخانه (Pharmacy Operator)
- **نام کاربری**: `pharmacy1`
- **رمز عبور**: `password`
- **دسترسی**: اطلاعات داروخانه خود

---

## 🏠 صفحه اصلی

### ویژگی‌های صفحه اصلی:
- **اطلاعات API**: نمایش تمام endpoint های موجود
- **وضعیت سیستم**: نمایش وضعیت فعال بودن سرور
- **لینک‌های مفید**: دسترسی سریع به بخش‌های مختلف

### نحوه استفاده:
1. وارد آدرس `http://localhost:8000` شوید
2. اطلاعات API و endpoint ها را مشاهده کنید
3. برای ورود به پنل مدیریت از `/api/auth/login` استفاده کنید

---

## 🔐 سیستم احراز هویت

### ورود به سیستم
1. **آدرس ورود**: `POST /api/auth/login`
2. **پارامترهای مورد نیاز**:
   ```json
   {
     "username": "admin",
     "password": "password"
   }
   ```
3. **پاسخ موفق**:
   ```json
   {
     "success": true,
     "token": "JWT_TOKEN",
     "refresh_token": "REFRESH_TOKEN",
     "user": {
       "id": "admin_001",
       "username": "admin",
       "role": "admin",
       "first_name": "مدیر",
       "last_name": "سیستم"
     }
   }
   ```

### تجدید توکن
- **آدرس**: `POST /api/auth/refresh`
- **هدر مورد نیاز**: `Authorization: Bearer REFRESH_TOKEN`

### خروج از سیستم
- **آدرس**: `POST /api/auth/logout`
- **هدر مورد نیاز**: `Authorization: Bearer JWT_TOKEN`

---

## 🏥 مدیریت داروخانه‌ها

### مشاهده لیست داروخانه‌ها
- **آدرس**: `GET /api/pharmacies`
- **پارامترهای اختیاری**:
  - `page`: شماره صفحه (پیش‌فرض: 1)
  - `limit`: تعداد نتایج در هر صفحه (پیش‌فرض: 20)
  - `city`: فیلتر بر اساس شهر
  - `status`: فیلتر بر اساس وضعیت

### ایجاد داروخانه جدید
- **آدرس**: `POST /api/pharmacies`
- **دسترسی**: فقط مدیر
- **داده‌های مورد نیاز**:
  ```json
  {
    "name": "نام داروخانه",
    "license_number": "کد مجوز",
    "owner_name": "نام مالک",
    "manager_name": "نام مدیر فنی",
    "address": "آدرس کامل",
    "city": "شهر",
    "phone": "شماره تلفن",
    "email": "ایمیل",
    "type": "نوع داروخانه",
    "latitude": 35.6892,
    "longitude": 51.3890
  }
  ```

### ویرایش داروخانه
- **آدرس**: `PUT /api/pharmacies/{id}`
- **دسترسی**: مدیر یا اپراتور همان داروخانه

### جستجوی داروخانه‌های نزدیک
- **آدرس**: `GET /api/pharmacies/nearby`
- **پارامترها**:
  - `lat`: عرض جغرافیایی
  - `lng`: طول جغرافیایی
  - `radius`: شعاع جستجو (کیلومتر)

---

## 🔍 سیستم بازرسی

### مشاهده لیست بازرسی‌ها
- **آدرس**: `GET /api/inspections`
- **فیلترهای موجود**:
  - `pharmacy_id`: شناسه داروخانه
  - `inspector_id`: شناسه بازرس
  - `status`: وضعیت بازرسی
  - `type`: نوع بازرسی

### ایجاد بازرسی جدید
- **آدرس**: `POST /api/inspections`
- **دسترسی**: مدیر یا بازرس
- **داده‌های مورد نیاز**:
  ```json
  {
    "pharmacy_id": "pharmacy_001",
    "type": "routine",
    "scheduled_date": "2024-08-20",
    "scheduled_time": "10:00",
    "checklist_items": [
      {
        "category": "hygiene",
        "item": "نظافت محیط",
        "required": true
      }
    ]
  }
  ```

### شروع بازرسی
- **آدرس**: `POST /api/inspections/{id}/start`
- **دسترسی**: بازرس مسئول

### تکمیل بازرسی
- **آدرس**: `POST /api/inspections/{id}/complete`
- **داده‌های مورد نیاز**:
  ```json
  {
    "checklist_results": [
      {
        "item_id": "item_001",
        "status": "compliant",
        "notes": "توضیحات"
      }
    ],
    "overall_score": 85,
    "result": "satisfactory",
    "inspector_signature": "امضای دیجیتال",
    "pharmacy_representative_signature": "امضای نماینده"
  }
  ```

---

## ⚠️ مدیریت تخلفات

### مشاهده لیست تخلفات
- **آدرس**: `GET /api/violations`
- **فیلترهای موجود**:
  - `pharmacy_id`: شناسه داروخانه
  - `severity`: شدت تخلف (minor, major, critical)
  - `status`: وضعیت (open, in_progress, resolved, closed)
  - `type`: نوع تخلف

### ثبت تخلف جدید
- **آدرس**: `POST /api/violations`
- **دسترسی**: مدیر یا بازرس
- **داده‌های مورد نیاز**:
  ```json
  {
    "pharmacy_id": "pharmacy_001",
    "title": "عنوان تخلف",
    "description": "شرح کامل تخلف",
    "type": "hygiene",
    "severity": "major",
    "inspection_id": "inspection_001"
  }
  ```

### تغییر وضعیت تخلف
- **آدرس**: `PUT /api/violations/{id}/status`
- **داده‌های مورد نیاز**:
  ```json
  {
    "status": "resolved",
    "notes": "توضیحات حل شدن"
  }
  ```

### اضافه کردن اقدام
- **آدرس**: `POST /api/violations/{id}/action`
- **داده‌های مورد نیاز**:
  ```json
  {
    "action": "warning_issued",
    "description": "هشدار کتبی صادر شد"
  }
  ```

---

## 📝 مدیریت شکایات

### ثبت شکایت جدید
- **آدرس**: `POST /api/complaints`
- **دسترسی**: عمومی (بدون نیاز به احراز هویت)
- **داده‌های مورد نیاز**:
  ```json
  {
    "subject": "موضوع شکایت",
    "description": "شرح کامل شکایت",
    "category": "service_quality",
    "pharmacy_id": "pharmacy_001",
    "priority": "medium",
    "complainant_name": "نام شاکی",
    "complainant_phone": "09123456789",
    "complainant_email": "email@example.com",
    "is_anonymous": false
  }
  ```

### پیگیری شکایت
- **آدرس**: `GET /api/complaints/track`
- **پارامتر**: `tracking_code=COMP-2024-001`

### تخصیص شکایت
- **آدرس**: `PUT /api/complaints/{id}/assign`
- **دسترسی**: مدیر
- **داده‌های مورد نیاز**:
  ```json
  {
    "assigned_to": "inspector_001"
  }
  ```

### پاسخ به شکایت
- **آدرس**: `POST /api/complaints/{id}/response`
- **دسترسی**: مدیر یا بازرس مسئول
- **داده‌های مورد نیاز**:
  ```json
  {
    "response": "پاسخ کامل به شکایت",
    "status": "resolved"
  }
  ```

---

## 🚨 سیستم هشدارها

### مشاهده هشدارهای فعال
- **آدرس**: `GET /api/alerts/active`
- **دسترسی**: کاربران احراز هویت شده

### مشاهده هشدارهای بحرانی
- **آدرس**: `GET /api/alerts/critical`
- **دسترسی**: مدیر یا بازرس

### تأیید هشدار
- **آدرس**: `PUT /api/alerts/{id}/acknowledge`
- **داده‌های اختیاری**:
  ```json
  {
    "notes": "توضیحات تأیید"
  }
  ```

### حل هشدار
- **آدرس**: `PUT /api/alerts/{id}/resolve`
- **دسترسی**: مدیر یا بازرس
- **داده‌های مورد نیاز**:
  ```json
  {
    "resolution": "شرح حل مسئله"
  }
  ```

### بررسی هشدارهای خودکار
- **آدرس**: `GET /api/alerts?action=check`
- **دسترسی**: فقط مدیر
- **عملکرد**: بررسی و ایجاد هشدارهای خودکار

---

## 📊 گزارش‌گیری

### داشبورد مدیریتی
- **آدرس**: `GET /api/reports/dashboard`
- **خروجی**: آمار کلی سیستم

### گزارش خلاصه تخلفات
- **آدرس**: `GET /api/violations/reports?action=summary`
- **پارامترهای اختیاری**:
  - `from_date`: تاریخ شروع
  - `to_date`: تاریخ پایان

### گزارش تفصیلی تخلفات
- **آدرس**: `GET /api/violations/reports?action=detailed`
- **فیلترهای موجود**: pharmacy_id, severity, status, type

### گزارش روندهای تخلفات
- **آدرس**: `GET /api/violations/reports?action=trends`
- **خروجی**: تحلیل 12 ماه گذشته

### صادرات داده‌ها
- **آدرس**: `GET /api/violations/reports?action=export&format=csv`
- **فرمت‌های پشتیبانی شده**: json, csv

---

## 📱 Progressive Web App (PWA)

### نصب اپلیکیشن
1. **روی دسکتاپ**:
   - در Chrome: کلیک روی آیکون نصب در نوار آدرس
   - در Firefox: منو → نصب این سایت

2. **روی موبایل**:
   - در Chrome: منو → افزودن به صفحه اصلی
   - در Safari: Share → Add to Home Screen

### ویژگی‌های آفلاین
- **کش خودکار**: داده‌های مهم کش می‌شوند
- **همگام‌سازی**: پس از اتصال مجدد، داده‌ها همگام می‌شوند
- **اعلان‌ها**: دریافت اعلان‌های مهم حتی در حالت آفلاین

### Service Worker
- **آدرس**: `/sw.js`
- **عملکرد**: مدیریت کش، اعلان‌ها، همگام‌سازی

---

## 🔧 تنظیمات پیشرفته

### متغیرهای محیطی
فایل `.env` را ایجاد کرده و تنظیمات زیر را اضافه کنید:

```env
# محیط اجرا
ENVIRONMENT=production
DEBUG_MODE=false

# امنیت
JWT_SECRET=your-super-secret-key
JWT_EXPIRATION=3600

# ایمیل
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=your-password

# پیامک
SMS_API_KEY=your-sms-api-key
SMS_SENDER=10008663
```

### تولید نسخه Production
```bash
php build.php
```

### پشتیبان‌گیری
- **مسیر پشتیبان‌ها**: `./backups/`
- **فرکانس**: روزانه (خودکار)
- **نگهداری**: 30 روز

---

## 🚨 عیب‌یابی

### مشکلات رایج

#### 1. خطای 404 برای فایل‌های استاتیک
**علت**: مسیریابی فایل‌های CSS/JS
**راه‌حل**: بررسی وجود فایل‌ها در پوشه `assets/`

#### 2. خطای احراز هویت
**علت**: توکن منقضی شده
**راه‌حل**: استفاده از refresh token یا ورود مجدد

#### 3. خطای اتصال به پایگاه داده
**علت**: فایل‌های JSON خراب یا غیرقابل دسترس
**راه‌حل**: بررسی مجوزهای پوشه `database/`

### لاگ‌ها
- **مسیر لاگ‌ها**: `./logs/`
- **انواع لاگ**: security, error, api, performance
- **فرمت**: JSON با timestamp

### مانیتورینگ
- **وضعیت سرور**: `GET /api/health`
- **آمار عملکرد**: `GET /api/stats`
- **بررسی امنیت**: بررسی لاگ‌های security

---

## 📞 پشتیبانی

### اطلاعات تماس
- **ایمیل**: support@fda-system.ir
- **تلفن**: 021-12345678
- **ساعات کاری**: شنبه تا چهارشنبه، 8 تا 17

### منابع مفید
- **مستندات API**: `/docs/API_DOCUMENTATION.md`
- **راهنمای استقرار**: `/docs/DEPLOYMENT_GUIDE.md`
- **چک‌لیست امنیتی**: `/docs/SECURITY_CHECKLIST.md`
- **راهنمای نگهداری**: `/docs/MAINTENANCE_GUIDE.md`

### گزارش باگ
- **GitHub Issues**: [لینک مخزن]
- **ایمیل**: bugs@fda-system.ir
- **اطلاعات مورد نیاز**: نسخه سیستم، مرورگر، مراحل تکرار خطا

---

## 🎯 نکات مهم

### امنیت
- ✅ همیشه از HTTPS استفاده کنید
- ✅ رمزهای پیش‌فرض را تغییر دهید
- ✅ به‌روزرسانی‌های امنیتی را نصب کنید
- ✅ از رمزهای قوی استفاده کنید
- ✅ دسترسی‌ها را محدود کنید

### عملکرد
- ⚡ از کش استفاده کنید
- ⚡ فایل‌های بزرگ را فشرده کنید
- ⚡ تصاویر را بهینه‌سازی کنید
- ⚡ پشتیبان‌گیری منظم انجام دهید

### کاربری
- 📱 از PWA برای تجربه بهتر استفاده کنید
- 🌙 از حالت تاریک برای راحتی چشم استفاده کنید
- 🔔 اعلان‌ها را فعال کنید
- 📊 گزارش‌ها را منظم بررسی کنید

---

**🎉 موفق باشید!**

این آموزش شما را با تمام قابلیت‌های سیستم آشنا کرد. برای سوالات بیشتر با تیم پشتیبانی تماس بگیرید.

**نسخه آموزش**: 1.0.0  
**تاریخ به‌روزرسانی**: 2024-08-16  
**وضعیت**: کامل و آماده استفاده ✅