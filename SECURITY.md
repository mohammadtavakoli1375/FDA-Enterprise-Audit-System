# 🔒 راهنمای امنیتی سیستم مدیریت داروخانه‌ها

## ⚠️ هشدارهای مهم امنیتی

### 🚨 **فوری - قبل از استقرار در محیط تولید**

#### 1. تغییر کلیدهای امنیتی
```php
// در فایل backend/config.secure.php
define('JWT_SECRET', 'کلید-فوق-امن-خود-را-اینجا-قرار-دهید');
```

#### 2. غیرفعال کردن حالت Debug
```php
// در فایل backend/config.secure.php
define('ENVIRONMENT', 'production');
define('DEBUG_MODE', false);
```

#### 3. تغییر رمزهای پیش‌فرض
- **مدیر کل**: `admin` / `password` ← **حتماً تغییر دهید**
- **بازرس**: `inspector1` / `password` ← **حتماً تغییر دهید**
- **اپراتور**: `pharmacy1` / `password` ← **حتماً تغییر دهید**

## 🛡️ تنظیمات امنیتی پیشرفته

### 📁 **محافظت از فایل‌های حساس**

فایل‌های زیر **نباید** در دسترس عموم باشند:
- `backend/config.secure.php` ✅ محافظت شده
- `database/*.json` ⚠️ نیاز به محافظت اضافی
- `backend/logs/*.log` ✅ محافظت شده
- `.env` ✅ محافظت شده

### 🔐 **تنظیمات Apache (.htaccess)**

اطمینان حاصل کنید که فایل `.htaccess` شامل این قوانین است:

```apache
# محدودیت دسترسی به فایل‌های حساس
<FilesMatch "\.(json|log|txt|md|env)$">
    Order Allow,Deny
    Deny from all
</FilesMatch>

# محدودیت دسترسی به پوشه‌های حساس
RewriteRule ^(backend|database|logs)/ - [F,L]
```

### 🌐 **تنظیمات Nginx**

برای سرور Nginx:

```nginx
# محافظت از فایل‌های حساس
location ~* \.(json|log|txt|md|env)$ {
    deny all;
    return 403;
}

# محافظت از پوشه‌های حساس
location ~ ^/(backend|database|logs)/ {
    deny all;
    return 403;
}
```

## 🔑 **مدیریت کلیدهای رمزنگاری**

### تولید کلید JWT امن:
```bash
# روش 1: استفاده از OpenSSL
openssl rand -base64 64

# روش 2: استفاده از PHP
php -r "echo base64_encode(random_bytes(64));"
```

### تولید کلید رمزنگاری:
```bash
openssl rand -hex 32
```

## 🔍 **بررسی امنیت**

### ✅ **چک‌لیست امنیتی**

- [ ] کلید JWT تغییر کرده است
- [ ] حالت DEBUG غیرفعال است
- [ ] رمزهای پیش‌فرض تغییر کرده‌اند
- [ ] فایل‌های حساس محافظت شده‌اند
- [ ] HTTPS فعال است
- [ ] فایروال پیکربندی شده است
- [ ] پشتیبان‌گیری منظم انجام می‌شود
- [ ] لاگ‌های امنیتی بررسی می‌شوند

### 🧪 **تست امنیت**

برای تست امنیت فایل‌ها:

```bash
# تست دسترسی به فایل‌های حساس
curl -I http://your-domain.com/backend/config.php
curl -I http://your-domain.com/database/users.json
curl -I http://your-domain.com/.env

# باید پاسخ 403 یا 404 دریافت کنید
```

## 🚨 **گزارش مشکلات امنیتی**

### مشکلات شناخته شده:

1. **سرور PHP داخلی**: در محیط development، سرور PHP داخلی ممکن است فایل‌های حساس را سرو کند
   - **راه‌حل**: استفاده از Apache/Nginx در محیط تولید

2. **فایل‌های JSON**: پایگاه داده JSON در پوشه عمومی قرار دارد
   - **راه‌حل**: انتقال پوشه database خارج از document root

## 🔧 **بهبود امنیت**

### 1. انتقال پایگاه داده
```bash
# انتقال پوشه database خارج از public
mv database ../database_secure
```

### 2. تنظیم مجوزهای فایل
```bash
# تنظیم مجوزهای امن
chmod 600 backend/config.secure.php
chmod 700 backend/logs/
chmod 600 database/*.json
```

### 3. فعال‌سازی HTTPS
```apache
# اجبار استفاده از HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

## 📊 **مانیتورینگ امنیت**

### لاگ‌های مهم:
- `backend/logs/security_*.log` - لاگ‌های امنیتی
- `backend/logs/api_*.log` - لاگ‌های API
- `backend/logs/error_*.log` - لاگ‌های خطا

### نشانه‌های حمله:
- درخواست‌های مشکوک به فایل‌های حساس
- تلاش‌های ورود ناموفق متعدد
- درخواست‌های SQL Injection
- درخواست‌های XSS

## 📞 **تماس در مواقع اضطراری**

در صورت مشاهده فعالیت مشکوک:
1. فوراً سیستم را آفلاین کنید
2. لاگ‌ها را بررسی کنید
3. با تیم امنیت تماس بگیرید
4. پشتیبان‌گیری اضطراری انجام دهید

---

**⚠️ توجه: این راهنما باید به‌طور مرتب به‌روزرسانی شود و تمام اعضای تیم باید آن را مطالعه کنند.**

**📅 آخرین به‌روزرسانی**: 2024-08-16  
**🔒 سطح امنیت**: بحرانی  
**👥 مخاطبان**: تیم توسعه، مدیران سیستم، تیم امنیت