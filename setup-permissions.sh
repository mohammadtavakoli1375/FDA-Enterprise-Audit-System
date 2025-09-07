#!/bin/bash

# Script برای تنظیم سطح دسترسی فایل‌های سیستم
# برای استفاده در Linux/Unix servers

echo "Setting up file permissions for FDA System..."

# تنظیم مالکیت فایل‌ها
chown -R www-data:www-data /path/to/fda/

# تنظیم دسترسی پوشه‌ها
find /path/to/fda/ -type d -exec chmod 755 {} \;

# تنظیم دسترسی فایل‌ها
find /path/to/fda/ -type f -exec chmod 644 {} \;

# دسترسی خاص برای پوشه‌های حساس
chmod 750 /path/to/fda/database/
chmod 750 /path/to/fda/logs/
chmod 750 /path/to/fda/cache/
chmod 750 /path/to/fda/backups/
chmod 750 /path/to/fda/uploads/

# دسترسی فایل‌های JSON database
chmod 640 /path/to/fda/database/*.json

# دسترسی فایل‌های لاگ
chmod 640 /path/to/fda/logs/*.log

# دسترسی فایل‌های cache
chmod 640 /path/to/fda/cache/*.json

# محافظت از فایل‌های حساس
chmod 600 /path/to/fda/.env
chmod 600 /path/to/fda/.env.production
chmod 600 /path/to/fda/backend/config.secure.php

# دسترسی اجرایی برای اسکریپت‌ها
chmod 755 /path/to/fda/build.php

# محدود کردن دسترسی به backend
chmod 750 /path/to/fda/backend/
chmod 640 /path/to/fda/backend/**/*.php

echo "File permissions set successfully!"
echo "Make sure to:"
echo "1. Replace /path/to/fda/ with actual path"
echo "2. Adjust www-data user based on your server"
echo "3. Test file operations after applying permissions"