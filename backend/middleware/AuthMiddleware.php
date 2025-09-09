<?php
require_once __DIR__ . '/../utils/JWT.php';
require_once __DIR__ . '/../models/JsonDatabase.php';
require_once __DIR__ . '/../config.php';

// تعریف ثوابت JWT در صورت عدم وجود
if (!defined('JWT_SECRET')) {
    define('JWT_SECRET', 'fda-secret-key-2025');
}
if (!defined('JWT_EXPIRE')) {
    define('JWT_EXPIRE', 24 * 60 * 60); // 24 ساعت
}

class AuthMiddleware {
    
    /**
     * استخراج JWT از Header و بازگردان کاربر
     */
    public static function getCurrentUser() {
        try {
            // استخراج Authorization header
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
            
            if (!$authHeader) {
                self::logAuthDebug('No Authorization header found');
                return null;
            }
            
            // استخراج Bearer token
            if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
                self::logAuthDebug('Invalid Authorization header format: ' . $authHeader);
                return null;
            }
            
            $token = $matches[1];
            
            // Decode JWT token
            $payload = JWT::decode($token);
            if (!$payload) {
                self::logAuthDebug('Invalid JWT token: ' . $token);
                return null;
            }
            
            // بررسی انقضای توکن
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                self::logAuthDebug('JWT token expired for user: ' . ($payload['user_id'] ?? 'unknown'));
                return null;
            }
            
            // بازیابی اطلاعات کاربر از دیتابیس
            $db = new JsonDatabase();
            $user = $db->read('users', $payload['user_id']);
            
            if (!$user) {
                self::logAuthDebug('User not found in database: ' . $payload['user_id']);
                return null;
            }
            
            self::logAuthDebug('User authenticated successfully: ' . $user['username']);
            return $user;
            
        } catch (Exception $e) {
            self::logAuthDebug('Auth error: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * احراز هویت و بازگردان کاربر یا خطا
     */
    public static function authenticate() {
        $user = self::getCurrentUser();
        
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
    public static function requireRole($role) {
        $user = self::authenticate();
        
        if ($user['role'] !== $role) {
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
     * لاگ debug برای Auth
     */
    private static function logAuthDebug($message) {
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $logFile = $logDir . '/auth_debug.log';
        $timestamp = date('Y-m-d H:i:s');
        file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
    }
    
    /**
     * تولید JWT برای کاربر
     */
    public static function generateToken($user) {
        $payload = [
            'user_id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + (24 * 60 * 60) // 24 ساعت
        ];
        
        return JWT::encode($payload);
    }
    
    /**
     * اعتبارسنجی JWT token و بازگردان کاربر
     * برای استفاده در SSE و سایر endpoints
     */
    public static function validateToken($token) {
        try {
            // حذف Bearer prefix در صورت وجود
            if (strpos($token, 'Bearer ') === 0) {
                $token = substr($token, 7);
            }
            
            // رمزگشایی JWT
            $payload = JWT::decode($token);
            
            if (!$payload || !isset($payload['user_id'])) {
                throw new Exception('Invalid token payload');
            }
            
            // بررسی انقضا
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                throw new Exception('Token expired');
            }
            
            // بازگردان اطلاعات کاربر از payload
            return [
                'id' => $payload['user_id'],
                'username' => $payload['username'] ?? '',
                'role' => $payload['role'] ?? 'citizen'
            ];
            
        } catch (Exception $e) {
            self::logAuthDebug('Token validation failed: ' . $e->getMessage());
            throw new Exception('Invalid or expired token');
        }
    }
}