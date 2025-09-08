<?php

/**
 * کلاس احراز هویت دو مرحله‌ای (MFA)
 */
class MFA {
    
    private static $codeLength = 6;
    private static $codeExpiry = 300; // 5 دقیقه
    private static $maxAttempts = 3;
    private static $mfaPath = null;
    
    /**
     * راه‌اندازی MFA
     */
    public static function init() {
        self::$mfaPath = DB_PATH . 'mfa/';
        
        // ایجاد پوشه mfa در صورت عدم وجود
        if (!is_dir(self::$mfaPath)) {
            mkdir(self::$mfaPath, 0755, true);
        }
    }
    
    /**
     * تولید کد تأیید
     */
    public static function generateCode($userId, $method = 'sms') {
        self::init();
        
        // تولید کد 6 رقمی
        $code = str_pad(random_int(0, 999999), self::$codeLength, '0', STR_PAD_LEFT);
        
        $mfaData = [
            'user_id' => $userId,
            'code' => $code,
            'method' => $method,
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', time() + self::$codeExpiry),
            'attempts' => 0,
            'verified' => false,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        // ذخیره کد
        $mfaFile = self::$mfaPath . $userId . '_' . time() . '.json';
        file_put_contents($mfaFile, json_encode($mfaData, JSON_UNESCAPED_UNICODE));
        
        // ارسال کد
        self::sendCode($userId, $code, $method);
        
        return [
            'success' => true,
            'message' => 'کد تأیید ارسال شد',
            'expires_in' => self::$codeExpiry
        ];
    }
    
    /**
     * تأیید کد
     */
    public static function verifyCode($userId, $inputCode) {
        self::init();
        
        // یافتن آخرین کد فعال
        $mfaData = self::getLatestCode($userId);
        
        if (!$mfaData) {
            return [
                'success' => false,
                'message' => 'کد تأیید یافت نشد یا منقضی شده است'
            ];
        }
        
        // بررسی انقضا
        if (strtotime($mfaData['expires_at']) < time()) {
            self::cleanupExpiredCodes($userId);
            return [
                'success' => false,
                'message' => 'کد تأیید منقضی شده است'
            ];
        }
        
        // بررسی تعداد تلاش‌ها
        if ($mfaData['attempts'] >= self::$maxAttempts) {
            return [
                'success' => false,
                'message' => 'تعداد تلاش‌های مجاز تمام شده است'
            ];
        }
        
        // بررسی کد
        if ($mfaData['code'] !== $inputCode) {
            // افزایش تعداد تلاش‌ها
            $mfaData['attempts']++;
            self::updateMfaData($mfaData);
            
            $remainingAttempts = self::$maxAttempts - $mfaData['attempts'];
            return [
                'success' => false,
                'message' => 'کد تأیید اشتباه است',
                'remaining_attempts' => $remainingAttempts
            ];
        }
        
        // کد صحیح است
        $mfaData['verified'] = true;
        $mfaData['verified_at'] = date('Y-m-d H:i:s');
        self::updateMfaData($mfaData);
        
        return [
            'success' => true,
            'message' => 'کد تأیید با موفقیت تأیید شد'
        ];
    }
    
    /**
     * بررسی وضعیت MFA کاربر
     */
    public static function isUserMfaVerified($userId) {
        $mfaData = self::getLatestCode($userId);
        
        if (!$mfaData) {
            return false;
        }
        
        // بررسی تأیید شدن و عدم انقضا
        return $mfaData['verified'] && 
               strtotime($mfaData['expires_at']) > time();
    }
    
    /**
     * ارسال کد تأیید
     */
    private static function sendCode($userId, $code, $method) {
        // دریافت اطلاعات کاربر
        require_once dirname(__DIR__) . '/models/JsonDatabase.php';
        $db = new JsonDatabase();
        $users = $db->read('users');
        
        $user = null;
        foreach ($users as $u) {
            if ($u['id'] === $userId) {
                $user = $u;
                break;
            }
        }
        
        if (!$user) {
            return false;
        }
        
        switch ($method) {
            case 'sms':
                return self::sendSMS($user['phone'] ?? '', $code);
            case 'email':
                return self::sendEmail($user['email'] ?? '', $code);
            default:
                return false;
        }
    }
    
    /**
     * ارسال SMS
     */
    private static function sendSMS($phone, $code) {
        // در حالت واقعی باید از سرویس SMS استفاده شود
        // اینجا فقط لاگ می‌کنیم
        
        $message = "کد تأیید FDA: {$code}\nاین کد تا 5 دقیقه معتبر است.";
        
        // لاگ ارسال SMS
        $logData = [
            'type' => 'sms',
            'phone' => $phone,
            'code' => $code,
            'message' => $message,
            'sent_at' => date('Y-m-d H:i:s'),
            'status' => 'sent' // در حالت واقعی باید از API بررسی شود
        ];
        
        $logFile = self::$mfaPath . 'sms_log_' . date('Y-m-d') . '.json';
        $logs = [];
        if (file_exists($logFile)) {
            $logs = json_decode(file_get_contents($logFile), true) ?: [];
        }
        $logs[] = $logData;
        file_put_contents($logFile, json_encode($logs, JSON_UNESCAPED_UNICODE));
        
        return true;
    }
    
    /**
     * ارسال ایمیل
     */
    private static function sendEmail($email, $code) {
        // در حالت واقعی باید از سرویس ایمیل استفاده شود
        
        $subject = 'کد تأیید FDA';
        $message = "کد تأیید شما: {$code}\n\nاین کد تا 5 دقیقه معتبر است.\nاگر این درخواست را شما نداده‌اید، لطفاً نادیده بگیرید.";
        
        // لاگ ارسال ایمیل
        $logData = [
            'type' => 'email',
            'email' => $email,
            'code' => $code,
            'subject' => $subject,
            'message' => $message,
            'sent_at' => date('Y-m-d H:i:s'),
            'status' => 'sent'
        ];
        
        $logFile = self::$mfaPath . 'email_log_' . date('Y-m-d') . '.json';
        $logs = [];
        if (file_exists($logFile)) {
            $logs = json_decode(file_get_contents($logFile), true) ?: [];
        }
        $logs[] = $logData;
        file_put_contents($logFile, json_encode($logs, JSON_UNESCAPED_UNICODE));
        
        // استفاده از mail() function (در production باید بهتر باشد)
        return mail($email, $subject, $message);
    }
    
    /**
     * دریافت آخرین کد فعال
     */
    private static function getLatestCode($userId) {
        $files = glob(self::$mfaPath . $userId . '_*.json');
        
        if (empty($files)) {
            return null;
        }
        
        // مرتب‌سازی بر اساس زمان ایجاد
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        $latestFile = $files[0];
        $mfaData = json_decode(file_get_contents($latestFile), true);
        
        if ($mfaData) {
            $mfaData['file_path'] = $latestFile;
        }
        
        return $mfaData;
    }
    
    /**
     * بروزرسانی داده‌های MFA
     */
    private static function updateMfaData($mfaData) {
        if (isset($mfaData['file_path'])) {
            $filePath = $mfaData['file_path'];
            unset($mfaData['file_path']);
            file_put_contents($filePath, json_encode($mfaData, JSON_UNESCAPED_UNICODE));
        }
    }
    
    /**
     * پاکسازی کدهای منقضی شده
     */
    public static function cleanupExpiredCodes($userId = null) {
        $pattern = $userId ? self::$mfaPath . $userId . '_*.json' : self::$mfaPath . '*.json';
        $files = glob($pattern);
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (strpos(basename($file), '_') === false) continue; // فقط فایل‌های MFA
            
            $mfaData = json_decode(file_get_contents($file), true);
            if ($mfaData && strtotime($mfaData['expires_at']) < time()) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * تنظیم طول کد
     */
    public static function setCodeLength($length) {
        self::$codeLength = $length;
    }
    
    /**
     * تنظیم مدت انقضا
     */
    public static function setCodeExpiry($seconds) {
        self::$codeExpiry = $seconds;
    }
    
    /**
     * تنظیم حداکثر تلاش‌ها
     */
    public static function setMaxAttempts($attempts) {
        self::$maxAttempts = $attempts;
    }
    
    /**
     * دریافت آمار MFA
     */
    public static function getMfaStats() {
        $files = glob(self::$mfaPath . '*_*.json');
        $totalCodes = count($files);
        $activeCodes = 0;
        $verifiedCodes = 0;
        $expiredCodes = 0;
        
        foreach ($files as $file) {
            $mfaData = json_decode(file_get_contents($file), true);
            if ($mfaData) {
                if (strtotime($mfaData['expires_at']) > time()) {
                    $activeCodes++;
                    if ($mfaData['verified']) {
                        $verifiedCodes++;
                    }
                } else {
                    $expiredCodes++;
                }
            }
        }
        
        return [
            'total' => $totalCodes,
            'active' => $activeCodes,
            'verified' => $verifiedCodes,
            'expired' => $expiredCodes
        ];
    }
}