<?php
require_once '../../backend/config.php';
require_once '../../backend/models/User.php';
require_once '../../backend/utils/JWT.php';
require_once '../../backend/middleware/Auth.php';

/**
 * API ورود کاربر
 */

// فقط درخواست POST مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // محدودیت نرخ درخواست
    AuthMiddleware::rateLimit(50, 300); // 50 درخواست در 5 دقیقه
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // اعتبارسنجی ورودی‌ها
    $rules = [
        'username' => ['required' => true, 'type' => 'string'],
        'password' => ['required' => true, 'type' => 'string']
    ];
    
    $errors = AuthMiddleware::validateInput($input, $rules);
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'داده‌های ورودی نامعتبر',
            'errors' => $errors
        ]);
        exit;
    }
    
    // پاکسازی ورودی‌ها
    $username = AuthMiddleware::sanitizeInput($input['username']);
    $password = $input['password']; // پسورد را پاکسازی نمی‌کنیم
    
    // تلاش برای ورود
    $userModel = new User();
    $result = $userModel->login($username, $password);
    
    if ($result['success']) {
        // تولید JWT Token
        $tokenPayload = [
            'user_id' => $result['user']['id'],
            'username' => $result['user']['username'],
            'email' => $result['user']['email'],
            'role' => $result['user']['role'],
            'first_name' => $result['user']['first_name'],
            'last_name' => $result['user']['last_name']
        ];
        
        $token = JWT::generate($tokenPayload);
        
        // لاگ ورود موفق
        AuthMiddleware::logSecurityEvent('LOGIN_SUCCESS', [
            'user_id' => $result['user']['id'],
            'username' => $username
        ]);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'ورود موفقیت‌آمیز',
            'token' => $token,
            'user' => $result['user'],
            'expires_in' => JWT_EXPIRE
        ]);
        
    } else {
        // لاگ ورود ناموفق
        AuthMiddleware::logSecurityEvent('LOGIN_FAILED', [
            'username' => $username,
            'reason' => $result['message']
        ]);
        
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    
} catch (Exception $e) {
    // لاگ خطا
    AuthMiddleware::logSecurityEvent('LOGIN_ERROR', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور'
    ]);
}

?>