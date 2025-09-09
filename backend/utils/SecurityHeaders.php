<?php
/**
 * Security Headers Manager
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

class SecurityHeaders {
    
    /**
     * Set all security headers
     */
    public static function setAll($isProduction = false) {
        self::setCORS($isProduction);
        self::setCSP($isProduction);
        self::setSecurityHeaders();
    }
    
    /**
     * Set CORS headers based on environment
     */
    public static function setCORS($isProduction = false) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        if ($isProduction) {
            // Production: Only allow specific domains
            $allowedOrigins = [
                'https://fda.gov.ir',
                'https://www.fda.gov.ir',
                'https://audit.fda.gov.ir'
            ];
            
            if (in_array($origin, $allowedOrigins)) {
                header("Access-Control-Allow-Origin: {$origin}");
            }
        } else {
            // Development: Allow localhost and 127.0.0.1
            if (preg_match('/^https?:\/\/(localhost|127\.0\.0\.1)(:[0-9]+)?$/', $origin)) {
                header("Access-Control-Allow-Origin: {$origin}");
            }
        }
        
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Max-Age: 86400'); // 24 hours
        header('Vary: Origin');
    }
    
    /**
     * Set Content Security Policy
     */
    public static function setCSP($isProduction = false) {
        if ($isProduction) {
            // Strict CSP for production
            $csp = "default-src 'self'; " .
                   "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
                   "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
                   "font-src 'self' https://fonts.gstatic.com; " .
                   "img-src 'self' data: https:; " .
                   "connect-src 'self' https://api.fda.gov.ir; " .
                   "frame-ancestors 'none'; " .
                   "base-uri 'self'; " .
                   "form-action 'self'";
        } else {
            // Relaxed CSP for development
            $csp = "default-src 'self' 'unsafe-inline' 'unsafe-eval' http: https: data: blob:; " .
                   "frame-ancestors 'none'; " .
                   "base-uri 'self'";
        }
        
        header("Content-Security-Policy: {$csp}");
    }
    
    /**
     * Set other security headers
     */
    public static function setSecurityHeaders() {
        // Prevent MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // Prevent clickjacking
        header('X-Frame-Options: DENY');
        
        // Control referrer information
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // XSS Protection (legacy browsers)
        header('X-XSS-Protection: 1; mode=block');
        
        // Prevent caching of sensitive content
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // HSTS (only in production with HTTPS)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
        }
        
        // Permissions Policy (formerly Feature Policy)
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    }
    
    /**
     * Handle preflight OPTIONS requests
     */
    public static function handlePreflight() {
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
    
    /**
     * Validate origin for CSRF protection
     */
    public static function validateOrigin($isProduction = false) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        
        if ($isProduction) {
            $allowedOrigins = [
                'https://fda.gov.ir',
                'https://www.fda.gov.ir',
                'https://audit.fda.gov.ir'
            ];
            
            // Check origin or referer
            $validOrigin = in_array($origin, $allowedOrigins);
            $validReferer = false;
            
            foreach ($allowedOrigins as $allowedOrigin) {
                if (strpos($referer, $allowedOrigin) === 0) {
                    $validReferer = true;
                    break;
                }
            }
            
            if (!$validOrigin && !$validReferer) {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'INVALID_ORIGIN',
                    'message' => 'Request from unauthorized origin'
                ]);
                exit;
            }
        }
    }
    
    /**
     * Generate and validate CSRF token
     */
    public static function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        
        if (empty($sessionToken) || empty($token)) {
            return false;
        }
        
        return hash_equals($sessionToken, $token);
    }
    
    /**
     * Enforce CSRF protection for state-changing requests
     */
    public static function enforceCSRF() {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Only enforce CSRF for state-changing methods
        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? 
                     $_POST['csrf_token'] ?? 
                     (json_decode(file_get_contents('php://input'), true)['csrf_token'] ?? '');
            
            if (!self::validateCSRFToken($token)) {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'CSRF_TOKEN_MISMATCH',
                    'message' => 'Invalid or missing CSRF token'
                ]);
                exit;
            }
        }
    }
    
    /**
     * Log security events
     */
    private static function logSecurityEvent($event, $details = []) {
        $logEntry = [
            'timestamp' => date('c'),
            'event' => $event,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'details' => $details
        ];
        
        $logFile = __DIR__ . '/../logs/security.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
}