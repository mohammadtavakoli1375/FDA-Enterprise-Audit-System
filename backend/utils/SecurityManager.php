<?php
/**
 * Advanced Security Manager
 * مدیریت امنیت پیشرفته و کنترل دسترسی
 */

class SecurityManager {
    private $redis;
    private $securityConfig;
    
    public function __construct() {
        $this->redis = getRedisConnection();
        $this->securityConfig = [
            'max_login_attempts' => 5,
            'lockout_duration' => 900, // 15 minutes
            'session_timeout' => 3600, // 1 hour
            'password_min_length' => 8,
            'require_2fa' => false,
            'allowed_file_types' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'],
            'max_file_size' => 50 * 1024 * 1024, // 50MB
            'rate_limit_requests' => 100,
            'rate_limit_window' => 3600 // 1 hour
        ];
    }
    
    /**
     * Set security headers
     */
    public function setSecurityHeaders() {
        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self' ws: wss:; frame-ancestors 'none';");
        
        // X-Frame-Options
        header('X-Frame-Options: DENY');
        
        // X-Content-Type-Options
        header('X-Content-Type-Options: nosniff');
        
        // X-XSS-Protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Permissions Policy
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
        
        // Strict Transport Security (HTTPS only)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }
        
        // Remove server information
        header_remove('X-Powered-By');
        header_remove('Server');
    }
    
    /**
     * Rate limiting
     */
    public function checkRateLimit($identifier, $limit = null, $window = null) {
        $limit = $limit ?? $this->securityConfig['rate_limit_requests'];
        $window = $window ?? $this->securityConfig['rate_limit_window'];
        
        $key = "rate_limit:{$identifier}";
        $current = $this->redis->get($key);
        
        if ($current === false) {
            $this->redis->setex($key, $window, 1);
            return ['allowed' => true, 'remaining' => $limit - 1];
        }
        
        if ($current >= $limit) {
            $ttl = $this->redis->ttl($key);
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_time' => time() + $ttl,
                'retry_after' => $ttl
            ];
        }
        
        $this->redis->incr($key);
        return ['allowed' => true, 'remaining' => $limit - ($current + 1)];
    }
    
    /**
     * Check login attempts
     */
    public function checkLoginAttempts($identifier) {
        $key = "login_attempts:{$identifier}";
        $attempts = $this->redis->get($key) ?? 0;
        
        if ($attempts >= $this->securityConfig['max_login_attempts']) {
            $ttl = $this->redis->ttl($key);
            return [
                'locked' => true,
                'attempts' => $attempts,
                'unlock_time' => time() + $ttl,
                'remaining_time' => $ttl
            ];
        }
        
        return [
            'locked' => false,
            'attempts' => $attempts,
            'remaining_attempts' => $this->securityConfig['max_login_attempts'] - $attempts
        ];
    }
    
    /**
     * Record failed login attempt
     */
    public function recordFailedLogin($identifier) {
        $key = "login_attempts:{$identifier}";
        $attempts = $this->redis->incr($key);
        
        if ($attempts === 1) {
            $this->redis->expire($key, $this->securityConfig['lockout_duration']);
        }
        
        // Log security event
        $this->logSecurityEvent('failed_login', [
            'identifier' => $identifier,
            'attempts' => $attempts,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
        
        return $attempts;
    }
    
    /**
     * Clear login attempts on successful login
     */
    public function clearLoginAttempts($identifier) {
        $key = "login_attempts:{$identifier}";
        $this->redis->del($key);
    }
    
    /**
     * Validate password strength
     */
    public function validatePasswordStrength($password) {
        $errors = [];
        
        // Length check
        if (strlen($password) < $this->securityConfig['password_min_length']) {
            $errors[] = "رمز عبور باید حداقل {$this->securityConfig['password_min_length']} کاراکتر باشد";
        }
        
        // Complexity checks
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک حرف بزرگ داشته باشد';
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک حرف کوچک داشته باشد';
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک عدد داشته باشد';
        }
        
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'رمز عبور باید حداقل یک کاراکتر خاص داشته باشد';
        }
        
        // Common password check
        if ($this->isCommonPassword($password)) {
            $errors[] = 'رمز عبور انتخابی بیش از حد ساده است';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'strength' => $this->calculatePasswordStrength($password)
        ];
    }
    
    /**
     * Calculate password strength score
     */
    private function calculatePasswordStrength($password) {
        $score = 0;
        
        // Length bonus
        $score += min(strlen($password) * 2, 20);
        
        // Character variety bonus
        if (preg_match('/[a-z]/', $password)) $score += 5;
        if (preg_match('/[A-Z]/', $password)) $score += 5;
        if (preg_match('/[0-9]/', $password)) $score += 5;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score += 10;
        
        // Pattern penalties
        if (preg_match('/(..).*\1/', $password)) $score -= 10; // Repeated patterns
        if (preg_match('/^[a-zA-Z]+$/', $password)) $score -= 5; // Only letters
        if (preg_match('/^[0-9]+$/', $password)) $score -= 10; // Only numbers
        
        $score = max(0, min(100, $score));
        
        if ($score < 30) return 'weak';
        if ($score < 60) return 'medium';
        if ($score < 80) return 'strong';
        return 'very_strong';
    }
    
    /**
     * Check if password is commonly used
     */
    private function isCommonPassword($password) {
        $commonPasswords = [
            'password', '123456', '123456789', 'qwerty', 'abc123',
            'password123', 'admin', 'letmein', 'welcome', 'monkey',
            '1234567890', 'password1', '123123', 'admin123'
        ];
        
        return in_array(strtolower($password), $commonPasswords);
    }
    
    /**
     * Sanitize input data
     */
    public function sanitizeInput($data, $type = 'string') {
        if (is_array($data)) {
            return array_map(function($item) use ($type) {
                return $this->sanitizeInput($item, $type);
            }, $data);
        }
        
        switch ($type) {
            case 'email':
                return filter_var($data, FILTER_SANITIZE_EMAIL);
                
            case 'url':
                return filter_var($data, FILTER_SANITIZE_URL);
                
            case 'int':
                return filter_var($data, FILTER_SANITIZE_NUMBER_INT);
                
            case 'float':
                return filter_var($data, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
                
            case 'html':
                return htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                
            case 'sql':
                return addslashes($data);
                
            default: // string
                return trim(strip_tags($data));
        }
    }
    
    /**
     * Validate file upload security
     */
    public function validateFileUpload($file) {
        $errors = [];
        
        // Check file size
        if ($file['size'] > $this->securityConfig['max_file_size']) {
            $errors[] = 'حجم فایل بیش از حد مجاز است';
        }
        
        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $this->securityConfig['allowed_file_types'])) {
            $errors[] = 'نوع فایل مجاز نیست';
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimeTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        
        if (!in_array($mimeType, $allowedMimeTypes)) {
            $errors[] = 'نوع MIME فایل مجاز نیست';
        }
        
        // Check for malicious content
        if ($this->containsMaliciousContent($file['tmp_name'])) {
            $errors[] = 'فایل حاوی محتوای مشکوک است';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'mime_type' => $mimeType,
            'extension' => $extension
        ];
    }
    
    /**
     * Check for malicious content in files
     */
    private function containsMaliciousContent($filePath) {
        $content = file_get_contents($filePath, false, null, 0, 8192); // First 8KB
        
        $maliciousPatterns = [
            '/<script[^>]*>.*?<\/script>/is',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onerror=/i',
            '/eval\s*\(/i',
            '/exec\s*\(/i',
            '/system\s*\(/i',
            '/shell_exec\s*\(/i',
            '/passthru\s*\(/i',
            '/base64_decode\s*\(/i'
        ];
        
        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Generate secure token
     */
    public function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken($userId = null) {
        $token = $this->generateSecureToken(16);
        $key = "csrf_token:" . ($userId ?? session_id());
        
        $this->redis->setex($key, 3600, $token); // 1 hour expiry
        
        return $token;
    }
    
    /**
     * Validate CSRF token
     */
    public function validateCSRFToken($token, $userId = null) {
        $key = "csrf_token:" . ($userId ?? session_id());
        $storedToken = $this->redis->get($key);
        
        return $storedToken && hash_equals($storedToken, $token);
    }
    
    /**
     * Encrypt sensitive data
     */
    public function encryptData($data, $key = null) {
        $key = $key ?? $_ENV['ENCRYPTION_KEY'] ?? 'default_key_change_in_production';
        $iv = random_bytes(16);
        
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt sensitive data
     */
    public function decryptData($encryptedData, $key = null) {
        $key = $key ?? $_ENV['ENCRYPTION_KEY'] ?? 'default_key_change_in_production';
        $data = base64_decode($encryptedData);
        
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
    
    /**
     * Log security events
     */
    public function logSecurityEvent($event, $data = []) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'session_id' => session_id(),
            'data' => $data
        ];
        
        // Store in database
        Database::insert('security_logs', [
            'event_type' => $event,
            'ip_address' => $logEntry['ip_address'],
            'user_agent' => $logEntry['user_agent'],
            'session_id' => $logEntry['session_id'],
            'event_data' => json_encode($data),
            'severity' => $this->getEventSeverity($event)
        ]);
        
        // Store in Redis for real-time monitoring
        $this->redis->lpush('security_events', json_encode($logEntry));
        $this->redis->ltrim('security_events', 0, 999); // Keep last 1000 events
        
        // Log to file
        $logFile = __DIR__ . '/../logs/security_' . date('Y-m-d') . '.log';
        error_log(json_encode($logEntry) . "\n", 3, $logFile);
    }
    
    /**
     * Get event severity level
     */
    private function getEventSeverity($event) {
        $severityMap = [
            'failed_login' => 'medium',
            'account_locked' => 'high',
            'suspicious_activity' => 'high',
            'unauthorized_access' => 'critical',
            'data_breach' => 'critical',
            'malicious_file_upload' => 'high',
            'sql_injection_attempt' => 'critical',
            'xss_attempt' => 'high',
            'csrf_token_mismatch' => 'medium',
            'rate_limit_exceeded' => 'medium'
        ];
        
        return $severityMap[$event] ?? 'low';
    }
    
    /**
     * Check for suspicious activity patterns
     */
    public function detectSuspiciousActivity($userId, $activity) {
        $key = "user_activity:{$userId}";
        $activities = $this->redis->lrange($key, 0, -1);
        
        // Add current activity
        $activityData = [
            'action' => $activity,
            'timestamp' => time(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        $this->redis->lpush($key, json_encode($activityData));
        $this->redis->ltrim($key, 0, 99); // Keep last 100 activities
        $this->redis->expire($key, 86400); // 24 hours
        
        // Analyze patterns
        $suspiciousPatterns = $this->analyzeSuspiciousPatterns($activities, $activityData);
        
        if (!empty($suspiciousPatterns)) {
            $this->logSecurityEvent('suspicious_activity', [
                'user_id' => $userId,
                'patterns' => $suspiciousPatterns,
                'activity' => $activity
            ]);
        }
        
        return $suspiciousPatterns;
    }
    
    /**
     * Analyze suspicious patterns
     */
    private function analyzeSuspiciousPatterns($activities, $currentActivity) {
        $patterns = [];
        $recentActivities = array_slice($activities, 0, 10); // Last 10 activities
        
        // Check for rapid successive actions
        $rapidActions = 0;
        $timeWindow = 60; // 1 minute
        $currentTime = $currentActivity['timestamp'];
        
        foreach ($recentActivities as $activity) {
            $activityData = json_decode($activity, true);
            if ($currentTime - $activityData['timestamp'] <= $timeWindow) {
                $rapidActions++;
            }
        }
        
        if ($rapidActions > 20) {
            $patterns[] = 'rapid_successive_actions';
        }
        
        // Check for multiple IP addresses
        $ips = [];
        foreach ($recentActivities as $activity) {
            $activityData = json_decode($activity, true);
            $ips[] = $activityData['ip'];
        }
        $ips[] = $currentActivity['ip'];
        
        if (count(array_unique($ips)) > 3) {
            $patterns[] = 'multiple_ip_addresses';
        }
        
        // Check for unusual time patterns
        $hour = (int)date('H', $currentActivity['timestamp']);
        if ($hour < 6 || $hour > 22) {
            $patterns[] = 'unusual_time_access';
        }
        
        return $patterns;
    }
    
    /**
     * Get security dashboard data
     */
    public function getSecurityDashboard($timeframe = '24h') {
        $timeframeSecs = $this->parseTimeframe($timeframe);
        $since = date('Y-m-d H:i:s', time() - $timeframeSecs);
        
        // Get security events
        $events = Database::query("
            SELECT 
                event_type,
                severity,
                COUNT(*) as count,
                MAX(created_at) as last_occurrence
            FROM security_logs 
            WHERE created_at >= :since
            GROUP BY event_type, severity
            ORDER BY count DESC
        ", ['since' => $since]);
        
        // Get failed login attempts
        $failedLogins = Database::query("
            SELECT 
                ip_address,
                COUNT(*) as attempts,
                MAX(created_at) as last_attempt
            FROM security_logs 
            WHERE event_type = 'failed_login' 
              AND created_at >= :since
            GROUP BY ip_address
            ORDER BY attempts DESC
            LIMIT 10
        ", ['since' => $since]);
        
        // Get active sessions
        $activeSessions = Database::count('user_sessions', [
            'is_active' => true
        ]);
        
        return [
            'events' => $events,
            'failed_logins' => $failedLogins,
            'active_sessions' => $activeSessions,
            'timeframe' => $timeframe,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Parse timeframe string to seconds
     */
    private function parseTimeframe($timeframe) {
        $timeframes = [
            '1h' => 3600,
            '24h' => 86400,
            '7d' => 604800,
            '30d' => 2592000
        ];
        
        return $timeframes[$timeframe] ?? 86400;
    }
}

?>