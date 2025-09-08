<?php
require_once '../../backend/config.php';
require_once '../../backend/utils/JWT.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API تجدید JWT Token
 */

// فقط درخواست POST مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // محدودیت نرخ درخواست
    AuthMiddleware::rateLimit(20, 300); // 20 درخواست در 5 دقیقه
    
    // دریافت توکن فعلی
    $currentToken = JWT::getTokenFromHeader();
    
    if (!$currentToken) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'توکن مورد نیاز است'
        ]);
        exit;
    }
    
    // تجدید توکن
    $newToken = JWT::refresh($currentToken);
    
    if ($newToken) {
        $payload = JWT::validate($newToken);
        
        // لاگ تجدید توکن
        AuthMiddleware::logSecurityEvent('TOKEN_REFRESH', [
            'user_id' => $payload['user_id'],
            'username' => $payload['username']
        ]);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'توکن تجدید شد',
            'token' => $newToken,
            'expires_in' => JWT_EXPIRE
        ]);
        
    } else {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'توکن نامعتبر یا منقضی شده'
        ]);
    }
    
} catch (Exception $e) {
    // لاگ خطا
    AuthMiddleware::logSecurityEvent('TOKEN_REFRESH_ERROR', [
        'error' => $e->getMessage()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور'
    ]);
}

?>
