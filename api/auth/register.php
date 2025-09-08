<?php
require_once '../../backend/config.php';
require_once '../../backend/models/User.php';
require_once '../../backend/utils/JWT.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API ثبت نام کاربر
 */

// فقط درخواست POST مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // محدودیت نرخ درخواست
    AuthMiddleware::rateLimit(5, 300); // 5 درخواست در 5 دقیقه
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // اعتبارسنجی ورودی‌ها
    $rules = [
        'first_name' => ['required' => true, 'type' => 'string', 'max_length' => 50],
        'last_name' => ['required' => true, 'type' => 'string', 'max_length' => 50],
        'username' => ['required' => true, 'type' => 'string', 'min_length' => 3, 'max_length' => 30],
        'email' => ['required' => true, 'type' => 'email', 'max_length' => 100],
        'password' => ['required' => true, 'type' => 'string', 'min_length' => 6],
        'role' => ['required' => true, 'type' => 'string'],
        'phone' => ['type' => 'string', 'max_length' => 15],
        'national_id' => ['type' => 'string', 'max_length' => 10]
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
    $userData = [
        'first_name' => AuthMiddleware::sanitizeInput($input['first_name']),
        'last_name' => AuthMiddleware::sanitizeInput($input['last_name']),
        'username' => AuthMiddleware::sanitizeInput($input['username']),
        'email' => AuthMiddleware::sanitizeInput($input['email']),
        'password' => $input['password'], // پسورد را پاکسازی نمی‌کنیم
        'role' => AuthMiddleware::sanitizeInput($input['role']),
        'phone' => isset($input['phone']) ? AuthMiddleware::sanitizeInput($input['phone']) : null,
        'national_id' => isset($input['national_id']) ? AuthMiddleware::sanitizeInput($input['national_id']) : null
    ];
    
    // بررسی نقش کاربری (فقط شهروند می‌تواند خودش ثبت نام کند)
    if ($userData['role'] !== User::ROLE_CITIZEN) {
        // بررسی دسترسی مدیر برای ایجاد سایر نقش‌ها
        $currentUser = JWT::getCurrentUser();
        if (!$currentUser || $currentUser['role'] !== User::ROLE_ADMIN) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'فقط مدیر می‌تواند کاربران با نقش‌های خاص ایجاد کند'
            ]);
            exit;
        }
    }
    
    // اعتبارسنجی کد ملی (در صورت وجود)
    if (!empty($userData['national_id']) && !validateNationalId($userData['national_id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'کد ملی نامعتبر است'
        ]);
        exit;
    }
    
    // ثبت کاربر
    $userModel = new User();
    $result = $userModel->register($userData);
    
    if ($result['success']) {
        // لاگ ثبت نام موفق
        AuthMiddleware::logSecurityEvent('REGISTER_SUCCESS', [
            'user_id' => $result['user']['id'],
            'username' => $userData['username'],
            'role' => $userData['role']
        ]);
        
        // تولید JWT Token برای کاربر جدید
        $tokenPayload = [
            'user_id' => $result['user']['id'],
            'username' => $result['user']['username'],
            'email' => $result['user']['email'],
            'role' => $result['user']['role'],
            'first_name' => $result['user']['first_name'],
            'last_name' => $result['user']['last_name']
        ];
        
        $token = JWT::generate($tokenPayload);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'ثبت نام موفقیت‌آمیز',
            'token' => $token,
            'user' => $result['user'],
            'expires_in' => JWT_EXPIRE
        ]);
        
    } else {
        // لاگ ثبت نام ناموفق
        AuthMiddleware::logSecurityEvent('REGISTER_FAILED', [
            'username' => $userData['username'],
            'errors' => $result['errors']
        ]);
        
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در ثبت نام',
            'errors' => $result['errors']
        ]);
    }
    
} catch (Exception $e) {
    // لاگ خطا
    AuthMiddleware::logSecurityEvent('REGISTER_ERROR', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور'
    ]);
}

/**
 * اعتبارسنجی کد ملی ایرانی
 */
function validateNationalId($nationalId) {
    if (!preg_match('/^[0-9]{10}$/', $nationalId)) {
        return false;
    }
    
    // بررسی کدهای نامعتبر
    $invalidIds = [
        '0000000000', '1111111111', '2222222222', '3333333333', '4444444444',
        '5555555555', '6666666666', '7777777777', '8888888888', '9999999999'
    ];
    
    if (in_array($nationalId, $invalidIds)) {
        return false;
    }
    
    // محاسبه رقم کنترل
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += intval($nationalId[$i]) * (10 - $i);
    }
    
    $remainder = $sum % 11;
    $checkDigit = intval($nationalId[9]);
    
    if ($remainder < 2) {
        return $checkDigit === $remainder;
    } else {
        return $checkDigit === (11 - $remainder);
    }
}

?>
