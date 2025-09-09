<?php
/**
 * JSON Logger with PII Masking and Rotation
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

class Logger {
    
    const LEVEL_DEBUG = 'DEBUG';
    const LEVEL_INFO = 'INFO';
    const LEVEL_WARNING = 'WARNING';
    const LEVEL_ERROR = 'ERROR';
    const LEVEL_CRITICAL = 'CRITICAL';
    
    private static $logDir = null;
    private static $maxFileSize = 10485760; // 10MB
    private static $maxFiles = 5;
    
    /**
     * Sensitive fields that should be masked
     */
    private static $sensitiveFields = [
        'password',
        'token',
        'jwt',
        'secret',
        'key',
        'authorization',
        'cookie',
        'session',
        'csrf_token',
        'refresh_token',
        'access_token',
        'api_key',
        'private_key',
        'credit_card',
        'ssn',
        'national_id'
    ];
    
    /**
     * Initialize logger
     */
    public static function init() {
        if (self::$logDir === null) {
            self::$logDir = __DIR__ . '/../logs';
            
            if (!is_dir(self::$logDir)) {
                mkdir(self::$logDir, 0755, true);
            }
        }
    }
    
    /**
     * Log debug message
     */
    public static function debug($message, $context = []) {
        self::log(self::LEVEL_DEBUG, $message, $context);
    }
    
    /**
     * Log info message
     */
    public static function info($message, $context = []) {
        self::log(self::LEVEL_INFO, $message, $context);
    }
    
    /**
     * Log warning message
     */
    public static function warning($message, $context = []) {
        self::log(self::LEVEL_WARNING, $message, $context);
    }
    
    /**
     * Log error message
     */
    public static function error($message, $context = []) {
        self::log(self::LEVEL_ERROR, $message, $context);
    }
    
    /**
     * Log critical message
     */
    public static function critical($message, $context = []) {
        self::log(self::LEVEL_CRITICAL, $message, $context);
    }
    
    /**
     * Main logging method
     */
    public static function log($level, $message, $context = []) {
        self::init();
        
        // Mask sensitive data
        $context = self::maskSensitiveData($context);
        
        // Create log entry
        $logEntry = [
            'timestamp' => date('c'), // ISO 8601 format
            'level' => $level,
            'message' => $message,
            'context' => $context,
            'request_id' => self::getRequestId(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ];
        
        // Determine log file
        $logFile = self::getLogFile($level);
        
        // Write to log file
        self::writeToFile($logFile, $logEntry);
        
        // Also write to main application log
        if ($level !== self::LEVEL_DEBUG) {
            self::writeToFile(self::$logDir . '/app.log', $logEntry);
        }
    }
    
    /**
     * Mask sensitive data in context
     */
    private static function maskSensitiveData($data) {
        if (is_array($data)) {
            $masked = [];
            foreach ($data as $key => $value) {
                $keyLower = strtolower($key);
                $isSensitive = false;
                
                // Check if key contains sensitive field names
                foreach (self::$sensitiveFields as $sensitiveField) {
                    if (strpos($keyLower, $sensitiveField) !== false) {
                        $isSensitive = true;
                        break;
                    }
                }
                
                if ($isSensitive) {
                    $masked[$key] = self::maskValue($value);
                } else {
                    $masked[$key] = is_array($value) ? self::maskSensitiveData($value) : $value;
                }
            }
            return $masked;
        }
        
        return $data;
    }
    
    /**
     * Mask a sensitive value
     */
    private static function maskValue($value) {
        if (is_string($value)) {
            $length = strlen($value);
            if ($length <= 4) {
                return str_repeat('*', $length);
            } else {
                return substr($value, 0, 2) . str_repeat('*', $length - 4) . substr($value, -2);
            }
        }
        
        return '[MASKED]';
    }
    
    /**
     * Get request ID for tracing
     */
    private static function getRequestId() {
        static $requestId = null;
        
        if ($requestId === null) {
            $requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? uniqid('req_', true);
        }
        
        return $requestId;
    }
    
    /**
     * Get log file path based on level
     */
    private static function getLogFile($level) {
        $date = date('Y-m-d');
        
        switch ($level) {
            case self::LEVEL_ERROR:
            case self::LEVEL_CRITICAL:
                return self::$logDir . "/error-{$date}.log";
                
            case self::LEVEL_WARNING:
                return self::$logDir . "/warning-{$date}.log";
                
            case self::LEVEL_DEBUG:
                return self::$logDir . "/debug-{$date}.log";
                
            default:
                return self::$logDir . "/info-{$date}.log";
        }
    }
    
    /**
     * Write log entry to file with rotation
     */
    private static function writeToFile($logFile, $logEntry) {
        // Check if rotation is needed
        if (file_exists($logFile) && filesize($logFile) > self::$maxFileSize) {
            self::rotateLogFile($logFile);
        }
        
        // Write log entry
        $logLine = json_encode($logEntry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Rotate log file
     */
    private static function rotateLogFile($logFile) {
        $pathInfo = pathinfo($logFile);
        $baseName = $pathInfo['filename'];
        $extension = $pathInfo['extension'] ?? 'log';
        $directory = $pathInfo['dirname'];
        
        // Rotate existing files
        for ($i = self::$maxFiles - 1; $i >= 1; $i--) {
            $oldFile = "{$directory}/{$baseName}.{$i}.{$extension}";
            $newFile = "{$directory}/{$baseName}." . ($i + 1) . ".{$extension}";
            
            if (file_exists($oldFile)) {
                if ($i === self::$maxFiles - 1) {
                    unlink($oldFile); // Delete oldest file
                } else {
                    rename($oldFile, $newFile);
                }
            }
        }
        
        // Move current file to .1
        $rotatedFile = "{$directory}/{$baseName}.1.{$extension}";
        rename($logFile, $rotatedFile);
    }
    
    /**
     * Log HTTP request
     */
    public static function logRequest($response_code = null, $response_time = null) {
        $context = [
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'query_string' => $_SERVER['QUERY_STRING'] ?? '',
            'response_code' => $response_code,
            'response_time_ms' => $response_time,
            'content_length' => $_SERVER['CONTENT_LENGTH'] ?? 0,
            'referer' => $_SERVER['HTTP_REFERER'] ?? '',
        ];
        
        // Don't log request body for security
        // But log if it was JSON
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') !== false) {
            $context['content_type'] = 'application/json';
        }
        
        self::info('HTTP Request', $context);
    }
    
    /**
     * Log authentication events
     */
    public static function logAuth($event, $userId = null, $details = []) {
        $context = array_merge([
            'event' => $event,
            'user_id' => $userId,
            'session_id' => session_id() ?: 'none'
        ], $details);
        
        self::info('Authentication Event', $context);
    }
    
    /**
     * Log security events
     */
    public static function logSecurity($event, $details = []) {
        $context = array_merge([
            'event' => $event,
            'severity' => 'high'
        ], $details);
        
        self::warning('Security Event', $context);
    }
    
    /**
     * Clean old log files
     */
    public static function cleanup($daysToKeep = 30) {
        self::init();
        
        $cutoffTime = time() - ($daysToKeep * 24 * 60 * 60);
        $files = glob(self::$logDir . '/*.log*');
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
            }
        }
    }
    
    /**
     * Get log statistics
     */
    public static function getStats() {
        self::init();
        
        $stats = [
            'log_directory' => self::$logDir,
            'total_files' => 0,
            'total_size_bytes' => 0,
            'files' => []
        ];
        
        $files = glob(self::$logDir . '/*.log*');
        
        foreach ($files as $file) {
            $size = filesize($file);
            $stats['files'][] = [
                'name' => basename($file),
                'size_bytes' => $size,
                'size_mb' => round($size / 1024 / 1024, 2),
                'modified' => date('c', filemtime($file))
            ];
            
            $stats['total_size_bytes'] += $size;
            $stats['total_files']++;
        }
        
        $stats['total_size_mb'] = round($stats['total_size_bytes'] / 1024 / 1024, 2);
        
        return $stats;
    }
}