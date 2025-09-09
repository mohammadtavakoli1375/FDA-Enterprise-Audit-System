<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ($_ENV['CORS_ORIGIN_DEV'] ?? 'http://localhost:3000'));
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Credentials: true');
header('Vary: Origin');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

try {
    // دریافت refresh token از کوکی
    $refreshToken = $_COOKIE['refresh_token'] ?? null;
    
    if (!$refreshToken) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'REFRESH_TOKEN_MISSING']);
        exit;
    }
    
    // تنظیم leeway برای clock skew
    \Firebase\JWT\JWT::$leeway = 120;
    
    try {
        // رمزگشایی refresh token
        $payload = JWT::decode($refreshToken, new Key(JWT_SECRET, 'HS256'));
        
        // بررسی نوع توکن
        if (!isset($payload->type) || $payload->type !== 'refresh') {
            throw new Exception('Invalid token type');
        }
        
        // بررسی انقضا
        if (isset($payload->exp) && $payload->exp < time()) {
            throw new Exception('Refresh token expired');
        }
        
        // دریافت اطلاعات کاربر از دیتابیس
        $db = new JsonDatabase(DB_PATH);
        $user = $db->getUserById($payload->user_id);
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
        // تولید access token جدید
        $now = time();
        $accessPayload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'iat' => $now,
            'exp' => $now + ACCESS_TTL
        ];
        $newAccessToken = JWT::encode($accessPayload, JWT_SECRET, 'HS256');
        
        // تنظیم کوکی access token جدید
        $cookieOptions = [
            'expires' => $now + ACCESS_TTL,
            'path' => '/',
            'domain' => '',
            'secure' => false, // در dev false، در prod true
            'httponly' => true,
            'samesite' => 'Lax'
        ];
        
        setcookie('token', $newAccessToken, $cookieOptions);
        
        echo json_encode([
            'ok' => true,
            'token' => $newAccessToken
        ]);
        
    } catch (Exception $e) {
        // refresh token نامعتبر یا منقضی شده
        http_response_code(401);
        
        // پاک کردن کوکی‌های نامعتبر
        setcookie('token', '', ['expires' => time() - 3600, 'path' => '/']);
        setcookie('refresh_token', '', ['expires' => time() - 3600, 'path' => '/']);
        
        echo json_encode([
            'ok' => false,
            'error' => 'REFRESH_FAILED',
            'detail' => $e->getMessage()
        ]);
    }
    
} catch (Exception $e) {
    error_log('Refresh error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'SERVER_ERROR']);
}
?>
?>
