<?php
require_once '../../backend/config.php';
require_once '../../backend/utils/JWT.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API خروج کاربر
 */

// فقط درخواست POST مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // احراز هویت کاربر
    $user = AuthMiddleware::authenticate();
    
    // لاگ خروج
    AuthMiddleware::logSecurityEvent('LOGOUT', [
        'user_id' => $user['user_id'],
        'username' => $user['username']
    ]);
    
    // در JWT، خروج معمولاً در سمت کلاینت انجام می‌شود
    // اما می‌توانیم توکن را در لیست سیاه قرار دهیم
    $token = JWT::getTokenFromHeader();
    if ($token) {
        addTokenToBlacklist($token);
    }
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'خروج موفقیت‌آمیز'
    ]);
    
} catch (Exception $e) {
    // لاگ خطا
    AuthMiddleware::logSecurityEvent('LOGOUT_ERROR', [
        'error' => $e->getMessage()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور'
    ]);
}

/**
 * اضافه کردن توکن به لیست سیاه
 */
function addTokenToBlacklist($token) {
    $blacklistFile = __DIR__ . '/../../backend/cache/token_blacklist.json';
    $blacklistDir = dirname($blacklistFile);
    
    if (!is_dir($blacklistDir)) {
        mkdir($blacklistDir, 0755, true);
    }
    
    $blacklist = [];
    if (file_exists($blacklistFile)) {
        $data = json_decode(file_get_contents($blacklistFile), true);
        if ($data) {
            $blacklist = $data;
        }
    }
    
    // اضافه کردن توکن با زمان انقضا
    $payload = JWT::validate($token);
    if ($payload && isset($payload['exp'])) {
        $blacklist[$token] = $payload['exp'];
        
        // حذف توکن‌های منقضی شده
        $now = time();
        $blacklist = array_filter($blacklist, function($expiry) use ($now) {
            return $expiry > $now;
        });
        
        file_put_contents($blacklistFile, json_encode($blacklist));
    }
}

?>
