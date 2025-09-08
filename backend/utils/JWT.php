<?php
/**
 * کلاس مدیریت JWT Token
 */
class JWT {
    private static $secret;
    private static $expire;
    
    public function __construct() {
        self::$secret = JWT_SECRET;
        self::$expire = JWT_EXPIRE;
    }
    
    /**
     * تولید JWT Token
     */
    public static function generate($payload) {
        return self::encode($payload);
    }
    
    /**
     * Encode JWT Token
     */
    public static function encode($payload) {
        self::init();
        
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        
        $payload['iat'] = time();
        $payload['exp'] = time() + self::$expire;
        $payload = json_encode($payload);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, self::$secret, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    /**
     * Decode JWT Token
     */
    public static function decode($token) {
        return self::validate($token);
    }
    
    private static function init() {
        if (self::$secret === null) {
            self::$secret = defined('JWT_SECRET') ? JWT_SECRET : 'default-secret-key';
            self::$expire = defined('JWT_EXPIRE') ? JWT_EXPIRE : 3600;
        }
    }
    
    /**
     * اعتبارسنجی JWT Token
     */
    public static function validate($token) {
        self::init();
        
        if (empty($token)) {
            return null;
        }
        
        // بررسی blacklist
        if (self::isTokenBlacklisted($token)) {
            return null;
        }
        
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            return null;
        }
        
        list($h, $p, $s) = $parts;
        
        // بررسی امضا HMAC
        $signature = hash_hmac('sha256', "$h.$p", self::$secret, true);
        $expected = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        
        if (!hash_equals($expected, $s)) {
            return null;
        }
        
        // دیکد کردن payload
        $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
        
        if (!is_array($payload)) {
            return null;
        }
        
        // بررسی انقضا
        if (!isset($payload['exp']) || time() >= intval($payload['exp'])) {
            return null;
        }
        
        return $payload;
    }
    
    /**
     * استخراج Token از Header
     */
    public static function getTokenFromHeader() {
        // Try getallheaders() first
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (isset($headers['Authorization'])) {
                $authHeader = $headers['Authorization'];
                if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                    return $matches[1];
                }
            }
        }
        
        // Fallback to $_SERVER
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
            if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                return $matches[1];
            }
        }
        
        // Another fallback
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
            if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }
    
    /**
     * دریافت اطلاعات کاربر از Token
     */
    public static function getCurrentUser() {
        $token = self::getTokenFromHeader();
        
        if (!$token) {
            return null;
        }
        
        $payload = self::validate($token);
        
        if (!$payload) {
            return null;
        }
        
        return $payload;
    }
    
    /**
     * بررسی دسترسی کاربر
     */
    public static function hasRole($requiredRole) {
        $user = self::getCurrentUser();
        
        if (!$user || !isset($user['role'])) {
            return false;
        }
        
        // مدیر کل به همه چیز دسترسی دارد
        if ($user['role'] === 'admin') {
            return true;
        }
        
        // بررسی نقش مورد نیاز
        if (is_array($requiredRole)) {
            return in_array($user['role'], $requiredRole);
        }
        
        return $user['role'] === $requiredRole;
    }
    
    /**
     * تجدید Token
     */
    public static function refresh($token) {
        $payload = self::validate($token);
        
        if (!$payload) {
            return false;
        }
        
        // حذف اطلاعات قدیمی زمان
        unset($payload['iat'], $payload['exp']);
        
        return self::generate($payload);
    }
    
    /**
     * بررسی وجود توکن در blacklist
     */
    private static function isTokenBlacklisted($token) {
        $blacklistFile = __DIR__ . '/../cache/token_blacklist.json';
        
        if (!file_exists($blacklistFile)) {
            return false;
        }
        
        $blacklist = json_decode(file_get_contents($blacklistFile), true);
        
        if (!$blacklist) {
            return false;
        }
        
        // بررسی وجود توکن در blacklist
        if (isset($blacklist[$token])) {
            // بررسی انقضای blacklist entry
            if ($blacklist[$token] > time()) {
                return true;
            } else {
                // حذف entry منقضی شده
                unset($blacklist[$token]);
                file_put_contents($blacklistFile, json_encode($blacklist));
            }
        }
        
        return false;
    }
}

?>