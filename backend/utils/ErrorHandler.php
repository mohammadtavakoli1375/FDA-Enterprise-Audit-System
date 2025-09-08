<?php
/**
 * کلاس مدیریت خطاها و لاگ‌گذاری
 */
class ErrorHandler {
    private static $logPath;
    private static $environment;
    private static $errorReportingEmail;
    
    public static function init() {
        // استفاده از مسیر مطلق
        $baseDir = dirname(__DIR__); // D:\FDA\backend
        self::$logPath = $baseDir . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        self::$environment = $_ENV['ENVIRONMENT'] ?? 'development';
        self::$errorReportingEmail = $_ENV['ERROR_REPORTING_EMAIL'] ?? null;
        
        // ایجاد پوشه لاگ
        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }
        
        // تنظیم error handler
        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleFatalError']);
        
        // تنظیمات PHP برای production
        if (self::$environment === 'production') {
            ini_set('display_errors', 0);
            ini_set('display_startup_errors', 0);
            ini_set('log_errors', 1);
            ini_set('error_log', self::$logPath . 'php_errors.log');
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
        } else {
            ini_set('display_errors', 1);
            ini_set('display_startup_errors', 1);
            error_reporting(E_ALL);
        }
    }
    
    /**
     * مدیریت خطاهای PHP
     */
    public static function handleError($severity, $message, $file, $line) {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        
        $errorData = [
            'type' => 'PHP_ERROR',
            'severity' => self::getSeverityName($severity),
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'timestamp' => date('Y-m-d H:i:s'),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
            'ip_address' => self::getClientIP()
        ];
        
        self::logError($errorData);
        
        // ارسال ایمیل برای خطاهای مهم در production
        if (self::$environment === 'production' && in_array($severity, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::sendErrorEmail($errorData);
        }
        
        return true;
    }
    
    /**
     * مدیریت استثناها
     */
    public static function handleException($exception) {
        $errorData = [
            'type' => 'EXCEPTION',
            'class' => get_class($exception),
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'timestamp' => date('Y-m-d H:i:s'),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'CLI',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
            'ip_address' => self::getClientIP()
        ];
        
        self::logError($errorData);
        
        // ارسال ایمیل در production
        if (self::$environment === 'production') {
            self::sendErrorEmail($errorData);
        }
        
        // نمایش خطای مناسب
        if (self::$environment === 'production') {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'خطای داخلی سرور رخ داده است'
            ]);
        } else {
            echo "Uncaught Exception: " . $exception->getMessage() . "\n";
            echo "File: " . $exception->getFile() . " Line: " . $exception->getLine() . "\n";
            echo "Trace: " . $exception->getTraceAsString() . "\n";
        }
    }
    
    /**
     * مدیریت خطاهای fatal
     */
    public static function handleFatalError() {
        $error = error_get_last();
        
        if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            $errorData = [
                'type' => 'FATAL_ERROR',
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line'],
                'timestamp' => date('Y-m-d H:i:s'),
                'request_uri' => $_SERVER['REQUEST_URI'] ?? 'CLI',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
                'ip_address' => self::getClientIP()
            ];
            
            self::logError($errorData);
            
            if (self::$environment === 'production') {
                self::sendErrorEmail($errorData);
            }
        }
    }
    
    /**
     * لاگ کردن خطا
     */
    public static function logError($errorData) {
        $logFile = self::$logPath . 'errors_' . date('Y-m-d') . '.log';
        $logEntry = json_encode($errorData) . "\n";
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // پاک‌سازی لاگ‌های قدیمی
        self::cleanOldLogs();
    }
    
    /**
     * ارسال ایمیل خطا
     */
    private static function sendErrorEmail($errorData) {
        if (!self::$errorReportingEmail) {
            return;
        }
        
        $subject = '[FDA System] خطای سیستم - ' . $errorData['type'];
        $message = "خطای زیر در سیستم رخ داده است:\n\n";
        $message .= "نوع: " . $errorData['type'] . "\n";
        $message .= "پیام: " . $errorData['message'] . "\n";
        $message .= "فایل: " . $errorData['file'] . "\n";
        $message .= "خط: " . $errorData['line'] . "\n";
        $message .= "زمان: " . $errorData['timestamp'] . "\n";
        $message .= "IP: " . $errorData['ip_address'] . "\n";
        $message .= "URI: " . $errorData['request_uri'] . "\n";
        
        if (isset($errorData['trace'])) {
            $message .= "\nTrace:\n" . $errorData['trace'] . "\n";
        }
        
        $headers = "From: noreply@fda-system.ir\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        mail(self::$errorReportingEmail, $subject, $message, $headers);
    }
    
    /**
     * پاک‌سازی لاگ‌های قدیمی
     */
    private static function cleanOldLogs() {
        $maxFiles = (int)($_ENV['LOG_MAX_FILES'] ?? 30);
        $logFiles = glob(self::$logPath . 'errors_*.log');
        
        if (count($logFiles) > $maxFiles) {
            // مرتب‌سازی بر اساس تاریخ
            usort($logFiles, function($a, $b) {
                return filemtime($a) - filemtime($b);
            });
            
            // حذف فایل‌های قدیمی
            $filesToDelete = array_slice($logFiles, 0, count($logFiles) - $maxFiles);
            foreach ($filesToDelete as $file) {
                unlink($file);
            }
        }
    }
    
    /**
     * لاگ درخواست‌های API
     */
    public static function logApiRequest(string $method, string $endpoint, array $data = []): void {
        $logDir = self::ensureLogDir();
        $file = $logDir . 'api_' . date('Y-m-d') . '.log';
        $timestamp = '[' . date('H:i:s') . ']';
        $ip = self::getClientIP();
        $logMessage = $timestamp . " {$method} {$endpoint} from {$ip}" . PHP_EOL;
        if (!empty($data)) {
            $logMessage .= '  Data: ' . json_encode($data, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }
        file_put_contents($file, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * اطمینان از وجود دایرکتوری لاگ‌ها
     */
    private static function ensureLogDir(): string {
        if (!isset(self::$logPath)) {
            $baseDir = dirname(__DIR__);
            self::$logPath = $baseDir . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR;
        }
        
        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }
        return self::$logPath;
    }
    
    /**
     * دریافت IP کلاینت
     */
    private static function getClientIP() {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * دریافت نام severity
     */
    private static function getSeverityName($severity) {
        $severities = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING',
            E_PARSE => 'PARSE',
            E_NOTICE => 'NOTICE',
            E_CORE_ERROR => 'CORE_ERROR',
            E_CORE_WARNING => 'CORE_WARNING',
            E_COMPILE_ERROR => 'COMPILE_ERROR',
            E_COMPILE_WARNING => 'COMPILE_WARNING',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
            E_STRICT => 'STRICT',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER_DEPRECATED'
        ];
        
        return $severities[$severity] ?? 'UNKNOWN';
    }
}

?>