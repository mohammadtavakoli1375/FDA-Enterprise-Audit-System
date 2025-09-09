<?php
declare(strict_types=1);

// Performance profiling
require_once __DIR__ . '/../../backend/utils/Perf.php';
use Utils\Perf;
Perf::mark('start');

require_once __DIR__ . '/../../backend/config.php';

header('Content-Type: application/json; charset=utf-8');

// Set security headers
$isProduction = (APP_ENV === 'production');
SecurityHeaders::setAll($isProduction);
SecurityHeaders::handlePreflight();
SecurityHeaders::validateOrigin($isProduction);
require_once __DIR__ . '/../../backend/config/jwt.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../../backend/utils/RateLimiter.php';
require_once __DIR__ . '/../../backend/utils/SecurityHeaders.php';
require_once __DIR__ . '/../../backend/middleware/InputValidator.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;

try {
    // Rate limiting for login attempts
    $clientIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rateLimitKey = RateLimiter::getLoginKey($clientIP);
    RateLimiter::enforce($rateLimitKey, 10, 900, 'Too many login attempts. Please try again later.');
    
    // Validate input
    InputValidator::middleware('auth.login');
    $json = InputValidator::getValidatedInput();
    
    Perf::mark('parse_end');

    $login = isset($json['login']) ? trim((string)$json['login']) :
             (isset($json['email']) ? trim((string)$json['email']) :
             (isset($json['username']) ? trim((string)$json['username']) : ''));

    $password = isset($json['password']) ? (string)$json['password'] : '';

    if ($login === '' || strlen($password) < 6) {
        http_response_code(422);
        echo json_encode(['ok'=>false,'error'=>'VALIDATION_FAILED']); exit;
    }

    // تشخیص ایمیل/یوزرنیم و نرمال‌سازی
    $isEmail = str_contains($login, '@');
    if ($isEmail) { $login = strtolower($login); } else { $login = strtolower($login); } // case-insensitive

    $db = new JsonDatabase(DB_PATH); // از config.php
    $user = $db->getUserByLogin($login); // باید هر دو حالت email/username را پوشش دهد
    
    Perf::mark('db_end');

    if (!$user || empty($user['password']) || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['ok'=>false,'error'=>'INVALID_CREDENTIALS']); exit;
    }
    
    Perf::mark('verify_end');

    // تولید Access و Refresh Token با JWT Manager
    $now = time();
    
    // Access Token (1 ساعت)
    $accessPayload = [
        'user_id' => $user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'jti' => bin2hex(random_bytes(16)) // Unique token ID for revocation
    ];
    $accessToken = JWTManager::encode($accessPayload, JWT_TTL);
    
    // Refresh Token (14 روز)
    $refreshPayload = [
        'user_id' => $user['id'],
        'type' => 'refresh',
        'jti' => bin2hex(random_bytes(16))
    ];
    $refreshToken = JWTManager::encode($refreshPayload, JWT_REFRESH_TTL);
    
    Perf::mark('jwt_end');
    
    // تنظیم کوکی‌های HttpOnly با امنیت بالا
    $isProduction = (APP_ENV === 'production');
    $cookieOptions = [
        'expires' => $now + ACCESS_TTL,
        'path' => '/',
        'domain' => $isProduction ? $_ENV['COOKIE_DOMAIN'] ?? '' : '',
        'secure' => $isProduction, // HTTPS در production
        'httponly' => true,
        'samesite' => $isProduction ? 'Strict' : 'Lax' // Strict در production
    ];
    
    setcookie('token', $accessToken, $cookieOptions);
    
    $refreshCookieOptions = $cookieOptions;
    $refreshCookieOptions['expires'] = $now + REFRESH_TTL;
    setcookie('refresh_token', $refreshToken, $refreshCookieOptions);

    echo json_encode([
        'ok' => true,
        'token' => $accessToken, // برای سازگاری با کد فعلی
        'user' => [
            'id' => $user['id'] ?? null,
            'name' => ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''),
            'email' => $user['email'] ?? '',
            'username' => $user['username'] ?? '',
            'role' => $user['role'] ?? 'user'
        ]
    ], JSON_UNESCAPED_UNICODE);
    
    Perf::mark('response_end');
    
    // Performance logging
    $perf = [
        'path' => '/api/auth/login',
        'parse' => Perf::delta('start', 'parse_end'),
        'db' => Perf::delta('parse_end', 'db_end'),
        'verify' => Perf::delta('db_end', 'verify_end'),
        'jwt' => Perf::delta('verify_end', 'jwt_end'),
        'total' => Perf::delta('start', 'response_end'),
        'timestamp' => date('Y-m-d H:i:s')
    ];
    file_put_contents(__DIR__ . '/../../logs/perf.log', json_encode($perf, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND);
} catch (\Throwable $e) {
    error_log('Login error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'SERVER_ERROR']);
}
?>