<?php

/**
 * کلاس مدیریت سیاست رمز عبور
 */
class PasswordPolicy {
    
    // حداقل طول رمز عبور
    const MIN_LENGTH = 8;
    
    // حداکثر طول رمز عبور
    const MAX_LENGTH = 128;
    
    // الگوهای مورد نیاز
    const REQUIRE_UPPERCASE = true;
    const REQUIRE_LOWERCASE = true;
    const REQUIRE_NUMBERS = true;
    const REQUIRE_SPECIAL_CHARS = true;
    
    // کاراکترهای ویژه مجاز
    const ALLOWED_SPECIAL_CHARS = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    
    // رمزهای عبور ضعیف ممنوع
    private static $weakPasswords = [
        'password', 'password123', '123456', '123456789', 'qwerty',
        'abc123', 'password1', 'admin', 'admin123', 'user', 'user123',
        '12345678', 'welcome', 'login', 'pass', 'test', 'guest'
    ];
    
    /**
     * اعتبارسنجی رمز عبور
     */
    public static function validate($password) {
        $errors = [];
        
        // بررسی طول
        if (strlen($password) < self::MIN_LENGTH) {
            $errors[] = 'رمز عبور باید حداقل ' . self::MIN_LENGTH . ' کاراکتر باشد';
        }
        
        if (strlen($password) > self::MAX_LENGTH) {
            $errors[] = 'رمز عبور نباید بیشتر از ' . self::MAX_LENGTH . ' کاراکتر باشد';
        }
        
        // بررسی حروف بزرگ
        if (self::REQUIRE_UPPERCASE && !preg_match('/[A-Z]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک حرف بزرگ انگلیسی داشته باشد';
        }
        
        // بررسی حروف کوچک
        if (self::REQUIRE_LOWERCASE && !preg_match('/[a-z]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک حرف کوچک انگلیسی داشته باشد';
        }
        
        // بررسی اعداد
        if (self::REQUIRE_NUMBERS && !preg_match('/[0-9]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک عدد داشته باشد';
        }
        
        // بررسی کاراکترهای ویژه
        if (self::REQUIRE_SPECIAL_CHARS) {
            $specialChars = preg_quote(self::ALLOWED_SPECIAL_CHARS, '/');
            if (!preg_match('/[' . $specialChars . ']/', $password)) {
                $errors[] = 'رمز عبور باید حداقل یک کاراکتر ویژه داشته باشد (' . self::ALLOWED_SPECIAL_CHARS . ')';
            }
        }
        
        // بررسی رمزهای ضعیف
        if (in_array(strtolower($password), self::$weakPasswords)) {
            $errors[] = 'این رمز عبور بسیار ضعیف است و قابل قبول نیست';
        }
        
        // بررسی الگوهای تکراری
        if (self::hasRepeatingPatterns($password)) {
            $errors[] = 'رمز عبور نباید الگوهای تکراری داشته باشد';
        }
        
        // بررسی توالی کاراکترها
        if (self::hasSequentialChars($password)) {
            $errors[] = 'رمز عبور نباید توالی کاراکترها داشته باشد (مثل 123 یا abc)';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'strength' => self::calculateStrength($password)
        ];
    }
    
    /**
     * محاسبه قدرت رمز عبور
     */
    public static function calculateStrength($password) {
        $score = 0;
        $length = strlen($password);
        
        // امتیاز طول
        if ($length >= 8) $score += 1;
        if ($length >= 12) $score += 1;
        if ($length >= 16) $score += 1;
        
        // امتیاز تنوع کاراکترها
        if (preg_match('/[a-z]/', $password)) $score += 1;
        if (preg_match('/[A-Z]/', $password)) $score += 1;
        if (preg_match('/[0-9]/', $password)) $score += 1;
        if (preg_match('/[^a-zA-Z0-9]/', $password)) $score += 1;
        
        // امتیاز پیچیدگی
        if ($length >= 10 && preg_match_all('/[a-zA-Z0-9]/', $password) >= 6) $score += 1;
        
        // تعیین سطح قدرت
        if ($score <= 2) return 'ضعیف';
        if ($score <= 4) return 'متوسط';
        if ($score <= 6) return 'قوی';
        return 'بسیار قوی';
    }
    
    /**
     * بررسی الگوهای تکراری
     */
    private static function hasRepeatingPatterns($password) {
        // بررسی تکرار کاراکتر (بیش از 3 بار)
        if (preg_match('/(.)\1{3,}/', $password)) {
            return true;
        }
        
        // بررسی الگوهای تکراری کوتاه
        for ($i = 2; $i <= 4; $i++) {
            for ($j = 0; $j <= strlen($password) - $i * 2; $j++) {
                $pattern = substr($password, $j, $i);
                $next = substr($password, $j + $i, $i);
                if ($pattern === $next) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * بررسی توالی کاراکترها
     */
    private static function hasSequentialChars($password) {
        $sequences = [
            '0123456789',
            'abcdefghijklmnopqrstuvwxyz',
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            'qwertyuiop',
            'asdfghjkl',
            'zxcvbnm'
        ];
        
        foreach ($sequences as $sequence) {
            for ($i = 0; $i <= strlen($sequence) - 3; $i++) {
                $subseq = substr($sequence, $i, 3);
                if (strpos($password, $subseq) !== false) {
                    return true;
                }
                // بررسی معکوس
                if (strpos($password, strrev($subseq)) !== false) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * تولید رمز عبور قوی
     */
    public static function generate($length = 12) {
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $special = '!@#$%^&*';
        
        $password = '';
        
        // اطمینان از وجود حداقل یکی از هر نوع
        $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
        $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $special[random_int(0, strlen($special) - 1)];
        
        // تکمیل باقی کاراکترها
        $allChars = $lowercase . $uppercase . $numbers . $special;
        for ($i = 4; $i < $length; $i++) {
            $password .= $allChars[random_int(0, strlen($allChars) - 1)];
        }
        
        // مخلوط کردن کاراکترها
        return str_shuffle($password);
    }
    
    /**
     * بررسی انقضای رمز عبور
     */
    public static function isExpired($lastChanged, $maxAge = 90) {
        $lastChangedTime = strtotime($lastChanged);
        $expiryTime = $lastChangedTime + ($maxAge * 24 * 60 * 60);
        return time() > $expiryTime;
    }
    
    /**
     * دریافت پیام راهنمای رمز عبور
     */
    public static function getRequirements() {
        return [
            'حداقل ' . self::MIN_LENGTH . ' کاراکتر',
            'حداقل یک حرف بزرگ انگلیسی (A-Z)',
            'حداقل یک حرف کوچک انگلیسی (a-z)',
            'حداقل یک عدد (0-9)',
            'حداقل یک کاراکتر ویژه (' . self::ALLOWED_SPECIAL_CHARS . ')',
            'عدم استفاده از رمزهای رایج و ضعیف',
            'عدم استفاده از الگوهای تکراری یا توالی'
        ];
    }
}