<?php
/**
 * تنظیمات امنیتی سیستم
 * این فایل خارج از دسترس عموم قرار دارد
 */

// بررسی دسترسی مستقیم
if (!defined('SECURE_ACCESS')) {
    http_response_code(403);
    die('دسترسی مجاز نیست');
}

// تنظیمات پایگاه داده JSON
define('DB_PATH', __DIR__ . '/../database/');
define('DATABASE_PATH', __DIR__ . '/../database/');
define('UPLOADS_PATH', __DIR__ . '/../uploads/');
define('LOGS_PATH', __DIR__ . '/logs/');
define('CACHE_PATH', __DIR__ . '/cache/');

// تنظیمات امنیتی
define('JWT_SECRET', 'FDA-System-2024-Super-Secret-Key-Change-In-Production-' . hash('sha256', __DIR__));
define('JWT_EXPIRE', 3600 * 24 * 7); // 7 روز
define('SESSION_TIMEOUT', 3600 * 2); // 2 ساعت

// تنظیمات فایل آپلود
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

// تنظیمات API
define('API_VERSION', 'v1');
define('API_BASE_URL', '/api/');

// تنظیمات اطلاع‌رسانی
define('SMS_API_KEY', 'your-sms-api-key');
define('EMAIL_SMTP_HOST', 'smtp.gmail.com');
define('EMAIL_SMTP_PORT', 587);
define('EMAIL_USERNAME', 'your-email@domain.com');
define('EMAIL_PASSWORD', 'your-email-password');

// تنظیمات محیط
define('ENVIRONMENT', 'development');
define('DEBUG_MODE', true);

// تنظیمات خطا
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// تنظیمات امنیتی اضافی
define('CSRF_TOKEN_EXPIRY', 3600);
define('RATE_LIMIT_REQUESTS', 100);
define('RATE_LIMIT_WINDOW', 3600);

// تنظیمات رمزنگاری
define('ENCRYPTION_KEY', hash('sha256', JWT_SECRET . 'encryption'));
define('HASH_ALGORITHM', 'sha256');

// تنظیمات کش
define('CACHE_ENABLED', true);
define('CACHE_TTL', 3600);

// تنظیمات لاگ
define('LOG_LEVEL', DEBUG_MODE ? 'debug' : 'error');
define('LOG_MAX_SIZE', 10 * 1024 * 1024); // 10MB

?>