<?php
require_once __DIR__ . '/../config.php';

/**
 * کلاس امنیت و محافظت
 */
class Security {
    
    /**
     * رمزنگاری داده‌ها
     */
    public static function encrypt($data, $key = null) {
        if ($key === null) {
            $key = JWT_SECRET;
        }
        
        $method = 'AES-256-CBC';
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($method));
        $encrypted = openssl_encrypt($data, $method, $key, 0, $iv);
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * رمزگشایی داده‌ها
     */
    public static function decrypt($encryptedData, $key = null) {
        if ($key === null) {
            $key = JWT_SECRET;
        }
        
        $method = 'AES-256-CBC';
        $data = base64_decode($encryptedData);
        $ivLength = openssl_cipher_iv_length($method);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        return openssl_decrypt($encrypted, $method, $key, 0, $iv);
    }
    
    /**
     * تولید hash امن
     */
    public static function hash($data, $salt = null) {
        if ($salt === null) {
            $salt = bin2hex(random_bytes(16));
        }
        
        return [
            'hash' => hash('sha256', $data . $salt),
            'salt' => $salt
        ];
    }
    
    /**
     * تأیید hash
     */
    public static function verifyHash($data, $hash, $salt) {
        $computedHash = hash('sha256', $data . $salt);
        return hash_equals($hash, $computedHash);
    }
    
    /**
     * تولید رمز عبور امن
     */
    public static function generateSecurePassword($length = 12) {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        $password = '';
        
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        
        return $password;
    }
    
    /**
     * بررسی قدرت رمز عبور
     */
    public static function checkPasswordStrength($password) {
        $score = 0;
        $feedback = [];
        
        // طول رمز عبور
        if (strlen($password) >= 8) {
            $score += 1;
        } else {
            $feedback[] = 'رمز عبور باید حداقل 8 کاراکتر باشد';
        }
        
        // حروف کوچک
        if (preg_match('/[a-z]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'رمز عبور باید شامل حروف کوچک باشد';
        }
        
        // حروف بزرگ
        if (preg_match('/[A-Z]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'رمز عبور باید شامل حروف بزرگ باشد';
        }
        
        // اعداد
        if (preg_match('/[0-9]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'رمز عبور باید شامل اعداد باشد';
        }
        
        // کاراکترهای خاص
        if (preg_match('/[^a-zA-Z0-9]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'رمز عبور باید شامل کاراکترهای خاص باشد';
        }
        
        // تعیین سطح قدرت
        $strength = 'ضعیف';
        if ($score >= 4) {
            $strength = 'قوی';
        } elseif ($score >= 3) {
            $strength = 'متوسط';
        }
        
        return [
            'score' => $score,
            'strength' => $strength,
            'feedback' => $feedback
        ];
    }
    
    /**
     * پاکسازی ورودی از کدهای مخرب
     */
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        
        // حذف تگ‌های HTML
        $input = strip_tags($input);
        
        // تبدیل کاراکترهای خاص
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        
        // حذف فضاهای اضافی
        $input = trim($input);
        
        return $input;
    }
    
    /**
     * تشخیص حملات XSS
     */
    public static function detectXSS($input) {
        $xssPatterns = [
            '/<script[^>]*>.*?<\/script>/is',
            '/<iframe[^>]*>.*?<\/iframe>/is',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<\s*\w+\s+[^>]*\s*on\w+\s*=/i'
        ];
        
        foreach ($xssPatterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * تشخیص حملات SQL Injection
     */
    public static function detectSQLInjection($input) {
        $sqlPatterns = [
            '/\b(union|select|insert|update|delete|drop|create|alter|exec|execute)\b/i',
            '/\b(or|and)\s+\d+\s*=\s*\d+/i',
            '/[\'\";]\s*(or|and|union)/i',
            '/--\s*$/m',
            '/\/\*.*?\*\//s'
        ];
        
        foreach ($sqlPatterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * اعتبارسنجی IP
     */
    public static function validateIP($ip) {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
    
    /**
     * دریافت IP واقعی کاربر
     */
    public static function getRealIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                
                if (self::validateIP($ip) && !self::isPrivateIP($ip)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * بررسی IP خصوصی
     */
    public static function isPrivateIP($ip) {
        return !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    
    /**
     * تولید نشست امن
     */
    public static function generateSecureSession() {
        // تنظیمات امن session
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        // تولید ID جدید
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        session_regenerate_id(true);
        
        return session_id();
    }
    
    /**
     * تولید توکن CSRF
     */
    public static function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
        
        return $token;
    }
    
    /**
     * تأیید توکن CSRF
     */
    public static function verifyCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            return false;
        }
        
        // بررسی انقضا
        if (time() - $_SESSION['csrf_token_time'] > CSRF_TOKEN_EXPIRY) {
            unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * محدودیت نرخ درخواست (Rate Limiting)
     */
    public static function checkRateLimit($identifier, $maxRequests = 100, $timeWindow = 3600) {
        $cacheFile = CACHE_PATH . 'rate_limit_' . md5($identifier) . '.json';
        
        $data = [];
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true) ?: [];
        }
        
        $currentTime = time();
        $windowStart = $currentTime - $timeWindow;
        
        // حذف درخواست‌های قدیمی
        $data = array_filter($data, function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        // بررسی محدودیت
        if (count($data) >= $maxRequests) {
            return false;
        }
        
        // اضافه کردن درخواست جدید
        $data[] = $currentTime;
        
        // ذخیره در کش
        if (!is_dir(dirname($cacheFile))) {
            mkdir(dirname($cacheFile), 0755, true);
        }
        
        file_put_contents($cacheFile, json_encode($data));
        
        return true;
    }
    
    /**
     * لاگ رویدادهای امنیتی
     */
    public static function logSecurityEvent($event, $details = []) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'ip' => self::getRealIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'details' => $details
        ];
        
        $logFile = __DIR__ . '/../logs/security_' . date('Y-m-d') . '.log';
        
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logData, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
        
        // ارسال هشدار در صورت رویداد بحرانی
        $criticalEvents = ['SQL_INJECTION_ATTEMPT', 'XSS_ATTEMPT', 'BRUTE_FORCE_ATTACK', 'UNAUTHORIZED_ACCESS'];
        
        if (in_array($event, $criticalEvents)) {
            self::sendSecurityAlert($event, $logData);
        }
    }
    
    /**
     * ارسال هشدار امنیتی
     */
    private static function sendSecurityAlert($event, $data) {
        // ارسال ایمیل هشدار به مدیران
        $subject = "هشدار امنیتی: {$event}";
        $message = "رویداد امنیتی شناسایی شد:\n\n";
        $message .= "نوع رویداد: {$event}\n";
        $message .= "زمان: {$data['timestamp']}\n";
        $message .= "IP: {$data['ip']}\n";
        $message .= "User Agent: {$data['user_agent']}\n";
        $message .= "جزئیات: " . json_encode($data['details'], JSON_UNESCAPED_UNICODE) . "\n";
        
        // ارسال ایمیل (پیاده‌سازی بر اساس تنظیمات SMTP)
        // mail($adminEmail, $subject, $message);
    }
    
    /**
     * بررسی سلامت فایل‌ها
     */
    public static function checkFileIntegrity($filePath, $expectedHash = null) {
        if (!file_exists($filePath)) {
            return false;
        }
        
        $currentHash = hash_file('sha256', $filePath);
        
        if ($expectedHash !== null) {
            return hash_equals($expectedHash, $currentHash);
        }
        
        return $currentHash;
    }
    
    /**
     * پاکسازی فایل‌های موقت
     */
    public static function cleanupTempFiles($directory, $maxAge = 3600) {
        if (!is_dir($directory)) {
            return;
        }
        
        $files = glob($directory . '/*');
        $currentTime = time();
        
        foreach ($files as $file) {
            if (is_file($file) && ($currentTime - filemtime($file)) > $maxAge) {
                unlink($file);
            }
        }
    }
    
    /**
     * تولید کد تأیید
     */
    public static function generateVerificationCode($length = 6) {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= random_int(0, 9);
        }
        return $code;
    }
    
    /**
     * رمزنگاری رمز عبور
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536, // 64 MB
            'time_cost' => 4,       // 4 iterations
            'threads' => 3,         // 3 threads
        ]);
    }
    
    /**
     * تأیید رمز عبور
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * ثبت رویداد امنیتی
     */
    public static function logEvent($eventType, $data = []) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event_type' => $eventType,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'data' => $data
        ];
        
        $logFile = __DIR__ . '/../logs/security_' . date('Y-m-d') . '.log';
        
        // Create logs directory if it doesn't exist
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        // Write log entry
        $logLine = json_encode($logEntry, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
        
        return true;
    }
}

?>