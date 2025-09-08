# راهنمای مهاجرت پایگاه داده

این راهنما مراحل مهاجرت از JSON به PostgreSQL را شرح می‌دهد.

## پیش‌نیازها

### نرم‌افزارهای مورد نیاز
- PostgreSQL 13+
- Redis 6+
- PHP 8.0+
- Docker & Docker Compose (اختیاری)

### متغیرهای محیطی
فایل `.env` را با تنظیمات زیر پیکربندی کنید:

```env
# Database Configuration
DB_HOST=localhost
DB_PORT=5432
DB_NAME=fda_audit
DB_USER=postgres
DB_PASSWORD=your_password

# Redis Configuration
REDIS_HOST=localhost
REDIS_PORT=6379
REDIS_PASSWORD=
REDIS_DB=0

# MinIO Configuration (اختیاری)
MINIO_ENDPOINT=localhost:9000
MINIO_ACCESS_KEY=minioadmin
MINIO_SECRET_KEY=minioadmin
MINIO_BUCKET=fda-audit
```

## راه‌اندازی با Docker

### 1. اجرای سرویس‌ها
```bash
docker-compose up -d
```

### 2. بررسی وضعیت سرویس‌ها
```bash
docker-compose ps
```

### 3. مشاهده لاگ‌ها
```bash
docker-compose logs -f postgres
docker-compose logs -f redis
```

## راه‌اندازی دستی

### 1. نصب PostgreSQL
```bash
# Ubuntu/Debian
sudo apt update
sudo apt install postgresql postgresql-contrib

# CentOS/RHEL
sudo yum install postgresql-server postgresql-contrib

# Windows
# دانلود از https://www.postgresql.org/download/windows/
```

### 2. ایجاد پایگاه داده
```sql
CREATE DATABASE fda_audit;
CREATE USER fda_user WITH PASSWORD 'your_password';
GRANT ALL PRIVILEGES ON DATABASE fda_audit TO fda_user;
```

### 3. نصب Redis
```bash
# Ubuntu/Debian
sudo apt install redis-server

# CentOS/RHEL
sudo yum install redis

# Windows
# دانلود از https://redis.io/download
```

## مهاجرت داده‌ها

### 1. تست اتصالات
```bash
php scripts/test-migration.php
```

### 2. اجرای مهاجرت کامل
```bash
php scripts/setup-database.php
```

### 3. اجرای مهاجرت با گزینه‌ها
```bash
# مشاهده گزینه‌ها
php scripts/setup-database.php --help

# اجرای تست (بدون تغییر)
php scripts/setup-database.php --dry-run

# بدون پشتیبان‌گیری
php scripts/setup-database.php --skip-backup

# فقط مهاجرت داده‌ها
php scripts/setup-database.php --skip-migration
```

### 4. بازگردانی در صورت خطا
```bash
# بازگردانی به آخرین پشتیبان
php scripts/setup-database.php --rollback

# بازگردانی به پشتیبان خاص
php scripts/setup-database.php --rollback 2025-01-15_14-30-25
```

## ساختار پایگاه داده

### جداول اصلی
- `users` - اطلاعات کاربران
- `pharmacies` - اطلاعات داروخانه‌ها
- `inspections` - بازرسی‌ها
- `complaints` - شکایات
- `violations` - تخلفات
- `alerts` - هشدارها

### جداول کمکی
- `audit_logs` - لاگ تغییرات
- `migration_log` - لاگ مهاجرت
- `user_sessions` - جلسات کاربری
- `file_uploads` - فایل‌های آپلود شده

### ایندکس‌ها و بهینه‌سازی
- ایندکس‌های B-tree برای جستجوهای سریع
- ایندکس‌های GIN برای جستجوی متنی
- ایندکس‌های ترکیبی برای کوئری‌های پیچیده

## مانیتورینگ و نگهداری

### 1. بررسی عملکرد
```sql
-- بررسی اندازه جداول
SELECT 
    schemaname,
    tablename,
    pg_size_pretty(pg_total_relation_size(schemaname||'.'||tablename)) as size
FROM pg_tables 
WHERE schemaname = 'public'
ORDER BY pg_total_relation_size(schemaname||'.'||tablename) DESC;

-- بررسی کوئری‌های کند
SELECT query, mean_time, calls 
FROM pg_stat_statements 
ORDER BY mean_time DESC 
LIMIT 10;
```

### 2. پشتیبان‌گیری خودکار
```bash
# اضافه کردن به crontab
0 2 * * * /usr/bin/pg_dump -h localhost -U fda_user fda_audit > /backup/fda_audit_$(date +\%Y\%m\%d).sql
```

### 3. بهینه‌سازی
```sql
-- آنالیز جداول
ANALYZE;

-- بازسازی ایندکس‌ها
REINDEX DATABASE fda_audit;

-- پاکسازی فضای اضافی
VACUUM FULL;
```

## عیب‌یابی

### مشکلات رایج

#### 1. خطای اتصال به PostgreSQL
```
FATAL: password authentication failed for user "fda_user"
```
**راه‌حل:** بررسی تنظیمات `pg_hba.conf` و رمز عبور

#### 2. خطای اتصال به Redis
```
Connection refused [tcp://127.0.0.1:6379]
```
**راه‌حل:** بررسی وضعیت سرویس Redis
```bash
sudo systemctl status redis
sudo systemctl start redis
```

#### 3. خطای حافظه در مهاجرت
```
Fatal error: Allowed memory size exhausted
```
**راه‌حل:** افزایش `memory_limit` در PHP یا کاهش `batch_size`

#### 4. خطای مجوزها
```
ERROR: permission denied for table users
```
**راه‌حل:** اعطای مجوزهای لازم
```sql
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO fda_user;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO fda_user;
```

### لاگ‌ها
- لاگ‌های PostgreSQL: `/var/log/postgresql/`
- لاگ‌های Redis: `/var/log/redis/`
- لاگ‌های مهاجرت: `database/logs/`

## تست و اعتبارسنجی

### 1. تست عملکرد
```bash
# تست کامل
php scripts/test-migration.php

# تست عملیات CRUD
php -r "require 'backend/utils/db.php'; Database::init(); echo 'OK';"
```

### 2. تست بار
```bash
# نصب Apache Bench
sudo apt install apache2-utils

# تست API
ab -n 1000 -c 10 http://localhost/api/users/
```

### 3. مقایسه عملکرد
```php
// مقایسه سرعت JSON vs PostgreSQL
$start = microtime(true);
// عملیات پایگاه داده
$end = microtime(true);
echo "Time: " . ($end - $start) . " seconds\n";
```

## امنیت

### 1. تنظیمات PostgreSQL
```sql
-- محدودیت اتصالات
ALTER SYSTEM SET max_connections = 100;

-- فعال‌سازی SSL
ALTER SYSTEM SET ssl = on;

-- لاگ اتصالات
ALTER SYSTEM SET log_connections = on;
```

### 2. تنظیمات Redis
```
# redis.conf
requirepass your_redis_password
bind 127.0.0.1
port 6379
```

### 3. فایروال
```bash
# اجازه دسترسی فقط از localhost
sudo ufw allow from 127.0.0.1 to any port 5432
sudo ufw allow from 127.0.0.1 to any port 6379
```

## پشتیبانی

در صورت بروز مشکل:
1. بررسی لاگ‌های سیستم
2. اجرای تست‌های تشخیصی
3. مراجعه به مستندات PostgreSQL و Redis
4. تماس با تیم پشتیبانی

---

**نکته مهم:** قبل از اجرای مهاجرت در محیط تولید، حتماً در محیط تست آزمایش کنید.