<?php
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../models/User.php';

/**
 * Middleware احراز هویت
 */
class AuthMiddleware {
    
    /**
     * بررسی احراز هویت
     */
    public static function authenticate() {
        $user = JWT::getCurrentUser();
        
        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'احراز هویت مورد نیاز است',
                'error_code' => 'AUTHENTICATION_REQUIRED'
            ]);
            exit;
        }
        
        return $user;
    }
    
    /**
     * بررسی دسترسی بر اساس نقش
     */
    public static function authorize($requiredRoles) {
        $user = self::authenticate();
        
        if (!JWT::hasRole($requiredRoles)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'دسترسی مجاز نیست',
                'error_code' => 'ACCESS_DENIED'
            ]);
            exit;
        }
        
        return $user;
    }
    
    /**
     * بررسی دسترسی مدیر
     */
    public static function requireAdmin() {
        return self::authorize('admin');
    }
    
    /**
     * بررسی دسترسی بازرس
     */
    public static function requireInspector() {
        return self::authorize(['admin', 'inspector']);
    }
    
    /**
     * بررسی دسترسی اپراتور داروخانه
     */
    public static function requirePharmacyOperator() {
        return self::authorize(['admin', 'pharmacy_operator']);
    }
    
    /**
     * بررسی دسترسی کاربر عادی
     */
    public static function requireUser() {
        return self::authenticate();
    }
    
    /**
     * بررسی وضعیت فعال کاربر
     */
    public static function checkUserStatus($userId) {
        $userModel = new User();
        $user = $userModel->getUser($userId);
        
        if (!$user || $user['status'] !== User::STATUS_ACTIVE) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'حساب کاربری غیرفعال است',
                'error_code' => 'ACCOUNT_INACTIVE'
            ]);
            exit;
        }
        
        return $user;
    }
    
    /**
     * بررسی محدودیت نرخ درخواست (Rate Limiting)
     */
    public static function rateLimit($maxRequests = 100, $timeWindow = 3600) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $cacheFile = __DIR__ . '/../cache/rate_limit_' . md5($ip) . '.json';
        
        $now = time();
        $requests = [];
        
        // خواندن درخواست‌های قبلی
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true);
            if ($data && isset($data['requests'])) {
                $requests = $data['requests'];
            }
        }
        
        // حذف درخواست‌های قدیمی
        $requests = array_filter($requests, function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        });
        
        // بررسی محدودیت
        if (count($requests) >= $maxRequests) {
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'message' => 'تعداد درخواست‌ها بیش از حد مجاز است',
                'error_code' => 'RATE_LIMIT_EXCEEDED',
                'retry_after' => $timeWindow
            ]);
            exit;
        }
        
        // اضافه کردن درخواست جدید
        $requests[] = $now;
        
        // ذخیره در کش
        $cacheDir = dirname($cacheFile);
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        file_put_contents($cacheFile, json_encode(['requests' => $requests]));
    }
    
    /**
     * بررسی CSRF Token
     */
    public static function validateCSRF() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            
            if (!$token || !self::isValidCSRFToken($token)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'توکن امنیتی نامعتبر است',
                    'error_code' => 'INVALID_CSRF_TOKEN'
                ]);
                exit;
            }
        }
    }
    
    /**
     * تولید CSRF Token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        
        return $token;
    }
    
    /**
     * بررسی اعتبار CSRF Token
     */
    private static function isValidCSRFToken($token) {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * لاگ فعالیت‌های امنیتی
     */
    public static function logSecurityEvent($event, $details = []) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'event' => $event,
            'details' => $details
        ];
        
        $logFile = __DIR__ . '/../logs/security_' . date('Y-m-d') . '.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logData) . "\n", FILE_APPEND | LOCK_EX);
    }
    
    /**
     * اعتبارسنجی ورودی‌ها
     */
    public static function validateInput($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $data[$field] ?? null;
            
            // بررسی الزامی بودن
            if (isset($rule['required']) && $rule['required'] && empty($value)) {
                $errors[$field] = $rule['message'] ?? "فیلد {$field} الزامی است";
                continue;
            }
            
            // بررسی نوع داده
            if (!empty($value) && isset($rule['type'])) {
                switch ($rule['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = 'فرمت ایمیل نامعتبر است';
                        }
                        break;
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $errors[$field] = 'مقدار باید عددی باشد';
                        }
                        break;
                    case 'string':
                        if (!is_string($value)) {
                            $errors[$field] = 'مقدار باید متنی باشد';
                        }
                        break;
                }
            }
            
            // بررسی حداقل طول
            if (!empty($value) && isset($rule['min_length']) && strlen($value) < $rule['min_length']) {
                $errors[$field] = "حداقل طول مجاز {$rule['min_length']} کاراکتر است";
            }
            
            // بررسی حداکثر طول
            if (!empty($value) && isset($rule['max_length']) && strlen($value) > $rule['max_length']) {
                $errors[$field] = "حداکثر طول مجاز {$rule['max_length']} کاراکتر است";
            }
        }
        
        return $errors;
    }
    
    /**
     * پاکسازی ورودی‌ها
     */
    public static function sanitizeInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitizeInput'], $data);
        }
        
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }
}

/**
 * کلاس Auth برای سازگاری با کدهای قدیمی
 */
class Auth {
    public function authenticate() {
        return AuthMiddleware::authenticate();
    }
    
    public static function requireRole($role) {
        $user = AuthMiddleware::authenticate();
        
        if ($user['role'] !== $role) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'دسترسی مجاز نیست - نقش مورد نیاز: ' . $role,
                'error_code' => 'INSUFFICIENT_ROLE'
            ]);
            exit;
        }
        
        return $user;
    }
    
    public static function requirePermission($permission) {
        $user = AuthMiddleware::authenticate();
        
        // بررسی دسترسی بر اساس نقش
        $rolePermissions = [
            'admin' => ['*'], // ادمین به همه چیز دسترسی دارد
            'inspector' => ['inspect', 'view_pharmacies', 'create_violations'],
            'user' => ['view_profile', 'submit_complaints']
        ];
        
        $userRole = $user['role'];
        $permissions = $rolePermissions[$userRole] ?? [];
        
        if (!in_array('*', $permissions) && !in_array($permission, $permissions)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'دسترسی مجاز نیست - مجوز مورد نیاز: ' . $permission,
                'error_code' => 'INSUFFICIENT_PERMISSION'
            ]);
            exit;
        }
        
        return $user;
    }
}

?>