<?php
/**
 * FDA Audit System - Main Configuration File
 * Central configuration and bootstrap file
 * 
 * @author FDA Development Team
 * @version 2.0.0
 */

// Prevent direct access
if (!defined('FDA_SYSTEM')) {
    define('FDA_SYSTEM', true);
}

// Error reporting
ini_set('display_errors', $_ENV['APP_DEBUG'] ?? false ? 1 : 0);
ini_set('display_startup_errors', $_ENV['APP_DEBUG'] ?? false ? 1 : 0);
error_reporting($_ENV['APP_DEBUG'] ?? false ? E_ALL : E_ERROR | E_WARNING | E_PARSE);

// Timezone
date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'Asia/Tehran');

// Memory and execution limits
ini_set('memory_limit', $_ENV['PHP_MEMORY_LIMIT'] ?? '256M');
ini_set('max_execution_time', $_ENV['PHP_MAX_EXECUTION_TIME'] ?? '300');
ini_set('max_input_time', $_ENV['PHP_MAX_INPUT_TIME'] ?? '300');

// File upload limits
ini_set('upload_max_filesize', $_ENV['PHP_UPLOAD_MAX_FILESIZE'] ?? '50M');
ini_set('post_max_size', $_ENV['PHP_POST_MAX_SIZE'] ?? '50M');
ini_set('max_file_uploads', $_ENV['PHP_MAX_FILE_UPLOADS'] ?? '20');

// Load environment variables first
if (file_exists(__DIR__ . '/../.env')) {
    $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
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
}

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', ($_ENV['APP_ENV'] ?? 'development') === 'production' ? 1 : 0);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', $_ENV['SESSION_LIFETIME'] ?? 7200);

// Environment variables already loaded above

// Application constants
define('APP_NAME', $_ENV['APP_NAME'] ?? 'FDA Audit System');
define('APP_VERSION', $_ENV['APP_VERSION'] ?? '2.0.0');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');
define('APP_DEBUG', filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN));
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost:3000');
define('API_URL', $_ENV['API_URL'] ?? 'http://localhost:8000');

// Security constants
if (!defined('DB_PATH')) { define('DB_PATH', 'D:/FDA/database/'); }
if (!defined('JWT_SECRET')) { define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? 'your-super-secret-jwt-key-change-this-in-production'); }
if (!defined('JWT_ALGORITHM')) { define('JWT_ALGORITHM', $_ENV['JWT_ALGORITHM'] ?? 'HS256'); }
if (!defined('JWT_EXPIRE')) { define('JWT_EXPIRE', $_ENV['JWT_EXPIRE'] ?? 3600); } // 1 hour
if (!defined('JWT_EXPIRY')) { define('JWT_EXPIRY', $_ENV['JWT_EXPIRY'] ?? 3600); } // 1 hour (legacy)
if (!defined('JWT_REFRESH_EXPIRY')) { define('JWT_REFRESH_EXPIRY', $_ENV['JWT_REFRESH_EXPIRY'] ?? 604800); } // 7 days
if (!defined('ACCESS_TTL')) { define('ACCESS_TTL', $_ENV['ACCESS_TTL'] ?? 900); } // 15 minutes
if (!defined('REFRESH_TTL')) { define('REFRESH_TTL', $_ENV['REFRESH_TTL'] ?? 1209600); } // 14 days

define('ENCRYPTION_KEY', $_ENV['ENCRYPTION_KEY'] ?? 'your-32-character-encryption-key!');
define('HASH_ALGORITHM', $_ENV['HASH_ALGORITHM'] ?? 'sha256');
if (!defined('DEBUG_MODE')) { define('DEBUG_MODE', $_ENV['DEBUG_MODE'] ?? false); }
if (!defined('DEV_RBAC_RELAX')) { define('DEV_RBAC_RELAX', $_ENV['DEV_RBAC_RELAX'] ?? false); }
define('PASSWORD_PEPPER', $_ENV['PASSWORD_PEPPER'] ?? 'your-password-pepper-string');

// Rate limiting
define('RATE_LIMIT_REQUESTS', $_ENV['RATE_LIMIT_REQUESTS'] ?? 100);
define('RATE_LIMIT_WINDOW', $_ENV['RATE_LIMIT_WINDOW'] ?? 3600); // 1 hour
define('RATE_LIMIT_LOGIN_ATTEMPTS', $_ENV['RATE_LIMIT_LOGIN_ATTEMPTS'] ?? 5);
define('RATE_LIMIT_LOGIN_WINDOW', $_ENV['RATE_LIMIT_LOGIN_WINDOW'] ?? 900); // 15 minutes

// File upload configuration
define('UPLOAD_PATH', $_ENV['UPLOAD_PATH'] ?? __DIR__ . '/../uploads');
define('UPLOAD_MAX_SIZE', $_ENV['UPLOAD_MAX_SIZE'] ?? 52428800); // 50MB
define('UPLOAD_ALLOWED_TYPES', $_ENV['UPLOAD_ALLOWED_TYPES'] ?? 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt,csv');

// Database path for JSON files (moved outside public for security)
$dbPath = $_ENV['DB_PATH'] ?? dirname(dirname(__DIR__)) . '/database_secure/';
// Ensure the path uses forward slashes and ends with a slash
$dbPath = str_replace('\\', '/', $dbPath);
if (substr($dbPath, -1) !== '/') {
    $dbPath .= '/';
}
if (!defined('DB_PATH')) {
    define('DB_PATH', $dbPath);
}

// Email configuration
define('MAIL_HOST', $_ENV['MAIL_HOST'] ?? 'localhost');
define('MAIL_PORT', $_ENV['MAIL_PORT'] ?? 587);
define('MAIL_USERNAME', $_ENV['MAIL_USERNAME'] ?? '');
define('MAIL_PASSWORD', $_ENV['MAIL_PASSWORD'] ?? '');
define('MAIL_ENCRYPTION', $_ENV['MAIL_ENCRYPTION'] ?? 'tls');
define('MAIL_FROM_ADDRESS', $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@fda.gov.ir');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'FDA Audit System');

// Load database configuration only if using PostgreSQL
if (($_ENV['DB_TYPE'] ?? 'json') === 'postgresql') {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/utils/db.php';
}

// Initialize Error Handler
require_once __DIR__ . '/utils/ErrorHandler.php';
ErrorHandler::init();

// تنظیمات CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// پاسخ به درخواست‌های OPTIONS
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

?>