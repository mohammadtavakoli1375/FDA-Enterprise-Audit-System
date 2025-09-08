<?php

/**
 * کلاس مدیریت جلسات کاربری
 */
class SessionManager {
    
    private static $sessionTimeout = 1800; // 30 دقیقه
    private static $maxSessions = 3; // حداکثر جلسات همزمان
    private static $sessionPath = null;
    
    /**
     * راه‌اندازی مدیریت جلسات
     */
    public static function init() {
        self::$sessionPath = DB_PATH . 'sessions/';
        
        // ایجاد پوشه sessions در صورت عدم وجود
        if (!is_dir(self::$sessionPath)) {
            mkdir(self::$sessionPath, 0755, true);
        }
        
        // تنظیمات امنیتی session
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 0); // در production باید 1 باشد
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Strict');
        
        // شروع session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // پاکسازی جلسات منقضی شده
        self::cleanExpiredSessions();
    }
    
    /**
     * ایجاد جلسه جدید
     */
    public static function createSession($userId, $userAgent, $ipAddress) {
        $sessionId = self::generateSecureSessionId();
        $sessionData = [
            'session_id' => $sessionId,
            'user_id' => $userId,
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
            'created_at' => date('Y-m-d H:i:s'),
            'last_activity' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', time() + self::$sessionTimeout),
            'is_active' => true
        ];
        
        // بررسی تعداد جلسات فعال کاربر
        $activeSessions = self::getUserActiveSessions($userId);
        if (count($activeSessions) >= self::$maxSessions) {
            // حذف قدیمی‌ترین جلسه
            self::removeOldestSession($userId);
        }
        
        // ذخیره جلسه جدید
        $sessionFile = self::$sessionPath . $sessionId . '.json';
        file_put_contents($sessionFile, json_encode($sessionData, JSON_UNESCAPED_UNICODE));
        
        // تنظیم session PHP
        $_SESSION['session_id'] = $sessionId;
        $_SESSION['user_id'] = $userId;
        $_SESSION['created_at'] = time();
        $_SESSION['last_activity'] = time();
        
        return $sessionId;
    }
    
    /**
     * اعتبارسنجی جلسه
     */
    public static function validateSession($sessionId) {
        if (empty($sessionId)) {
            return false;
        }
        
        $sessionFile = self::$sessionPath . $sessionId . '.json';
        if (!file_exists($sessionFile)) {
            return false;
        }
        
        $sessionData = json_decode(file_get_contents($sessionFile), true);
        if (!$sessionData || !$sessionData['is_active']) {
            return false;
        }
        
        // بررسی انقضا
        if (strtotime($sessionData['expires_at']) < time()) {
            self::destroySession($sessionId);
            return false;
        }
        
        // بررسی IP (اختیاری - می‌تواند مشکل ایجاد کند)
        // if ($sessionData['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        //     self::destroySession($sessionId);
        //     return false;
        // }
        
        // بروزرسانی آخرین فعالیت
        self::updateLastActivity($sessionId);
        
        return $sessionData;
    }
    
    /**
     * بروزرسانی آخرین فعالیت
     */
    public static function updateLastActivity($sessionId) {
        $sessionFile = self::$sessionPath . $sessionId . '.json';
        if (!file_exists($sessionFile)) {
            return false;
        }
        
        $sessionData = json_decode(file_get_contents($sessionFile), true);
        $sessionData['last_activity'] = date('Y-m-d H:i:s');
        $sessionData['expires_at'] = date('Y-m-d H:i:s', time() + self::$sessionTimeout);
        
        file_put_contents($sessionFile, json_encode($sessionData, JSON_UNESCAPED_UNICODE));
        
        // بروزرسانی session PHP
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * نابودی جلسه
     */
    public static function destroySession($sessionId) {
        $sessionFile = self::$sessionPath . $sessionId . '.json';
        if (file_exists($sessionFile)) {
            unlink($sessionFile);
        }
        
        // پاک کردن session PHP
        if (isset($_SESSION['session_id']) && $_SESSION['session_id'] === $sessionId) {
            session_unset();
            session_destroy();
        }
        
        return true;
    }
    
    /**
     * نابودی همه جلسات کاربر
     */
    public static function destroyAllUserSessions($userId) {
        $sessions = self::getUserActiveSessions($userId);
        foreach ($sessions as $session) {
            self::destroySession($session['session_id']);
        }
        return true;
    }
    
    /**
     * دریافت جلسات فعال کاربر
     */
    public static function getUserActiveSessions($userId) {
        $sessions = [];
        $files = glob(self::$sessionPath . '*.json');
        
        foreach ($files as $file) {
            $sessionData = json_decode(file_get_contents($file), true);
            if ($sessionData && 
                $sessionData['user_id'] === $userId && 
                $sessionData['is_active'] &&
                strtotime($sessionData['expires_at']) > time()) {
                $sessions[] = $sessionData;
            }
        }
        
        // مرتب‌سازی بر اساس آخرین فعالیت
        usort($sessions, function($a, $b) {
            return strtotime($b['last_activity']) - strtotime($a['last_activity']);
        });
        
        return $sessions;
    }
    
    /**
     * حذف قدیمی‌ترین جلسه کاربر
     */
    private static function removeOldestSession($userId) {
        $sessions = self::getUserActiveSessions($userId);
        if (!empty($sessions)) {
            $oldestSession = end($sessions);
            self::destroySession($oldestSession['session_id']);
        }
    }
    
    /**
     * پاکسازی جلسات منقضی شده
     */
    public static function cleanExpiredSessions() {
        $files = glob(self::$sessionPath . '*.json');
        $cleaned = 0;
        
        foreach ($files as $file) {
            $sessionData = json_decode(file_get_contents($file), true);
            if ($sessionData && strtotime($sessionData['expires_at']) < time()) {
                unlink($file);
                $cleaned++;
            }
        }
        
        return $cleaned;
    }
    
    /**
     * تولید شناسه جلسه امن
     */
    private static function generateSecureSessionId() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * دریافت اطلاعات جلسه فعلی
     */
    public static function getCurrentSession() {
        if (!isset($_SESSION['session_id'])) {
            return null;
        }
        
        return self::validateSession($_SESSION['session_id']);
    }
    
    /**
     * بررسی فعال بودن جلسه
     */
    public static function isSessionActive() {
        return self::getCurrentSession() !== null;
    }
    
    /**
     * تنظیم timeout جلسه
     */
    public static function setSessionTimeout($seconds) {
        self::$sessionTimeout = $seconds;
    }
    
    /**
     * تنظیم حداکثر جلسات همزمان
     */
    public static function setMaxSessions($count) {
        self::$maxSessions = $count;
    }
    
    /**
     * دریافت آمار جلسات
     */
    public static function getSessionStats() {
        $files = glob(self::$sessionPath . '*.json');
        $totalSessions = count($files);
        $activeSessions = 0;
        $expiredSessions = 0;
        
        foreach ($files as $file) {
            $sessionData = json_decode(file_get_contents($file), true);
            if ($sessionData) {
                if (strtotime($sessionData['expires_at']) > time()) {
                    $activeSessions++;
                } else {
                    $expiredSessions++;
                }
            }
        }
        
        return [
            'total' => $totalSessions,
            'active' => $activeSessions,
            'expired' => $expiredSessions
        ];
    }
}