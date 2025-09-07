<?php
/**
 * تنظیمات اصلی سیستم
 * این فایل فقط شامل تنظیمات عمومی است
 */

// تعریف دسترسی امن
define('SECURE_ACCESS', true);

// بارگذاری متغیرهای محیطی از .env
function loadEnv($path) {
    if (!file_exists($path)) {
        return;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// بارگذاری .env
loadEnv(__DIR__ . '/../.env');

// Initialize Error Handler
require_once __DIR__ . '/utils/ErrorHandler.php';
ErrorHandler::init();

// بارگذاری تنظیمات امنیتی
if (file_exists(__DIR__ . '/config.secure.php')) {
    require_once __DIR__ . '/config.secure.php';
} else {
    // تنظیمات پیش‌فرض با استفاده از متغیرهای محیطی
    define('DB_PATH', __DIR__ . '/../database/');
    define('DATABASE_PATH', __DIR__ . '/../database/');
    define('UPLOADS_PATH', __DIR__ . '/../uploads/');
    define('LOGS_PATH', __DIR__ . '/logs/');
    define('CACHE_PATH', __DIR__ . '/cache/');
    define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? 'default-secret-key-change-in-production');
    define('JWT_EXPIRE', (int)($_ENV['JWT_EXPIRATION'] ?? 3600 * 24 * 7));
    define('SESSION_TIMEOUT', (int)($_ENV['SESSION_TIMEOUT'] ?? 3600 * 2));
    define('MAX_FILE_SIZE', (int)($_ENV['MAX_FILE_SIZE'] ?? 5 * 1024 * 1024));
    define('ALLOWED_EXTENSIONS', explode(',', $_ENV['ALLOWED_EXTENSIONS'] ?? 'jpg,jpeg,png,pdf,doc,docx'));
    define('API_VERSION', $_ENV['API_VERSION'] ?? 'v1');
    define('API_BASE_URL', '/api/');
    define('ENVIRONMENT', $_ENV['ENVIRONMENT'] ?? 'development');
    define('DEBUG_MODE', filter_var($_ENV['DEBUG_MODE'] ?? 'true', FILTER_VALIDATE_BOOLEAN));
}

// تنظیمات عمومی
define('TIMEZONE', 'Asia/Tehran');
define('LANGUAGE', 'fa');

// تنظیم منطقه زمانی
date_default_timezone_set(TIMEZONE);

// تنظیمات خطا
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// تنظیمات CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// پاسخ به درخواست‌های OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

?>