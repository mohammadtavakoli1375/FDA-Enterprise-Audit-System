<?php
/**
 * Security Enhancement API v2
 * Centralized security management and monitoring
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../backend/middleware/RateLimitMiddleware.php';
require_once __DIR__ . '/../../backend/utils/PIIMasking.php';
require_once __DIR__ . '/../../backend/utils/RecaptchaValidator.php';
require_once __DIR__ . '/../../backend/config.php';

// CORS Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Authentication required for most endpoints
    $publicEndpoints = ['/recaptcha-config', '/rate-limit-info'];
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    
    if (!in_array($pathInfo, $publicEndpoints)) {
        $user = AuthMiddleware::authenticate();
        
        // RBAC check: only admins can access security endpoints
        $rbac = new RBACManager();
        if (!$rbac->checkUserPermission($user, 'security:manage')) {
            http_response_code(403);
            echo json_encode([
                'ok' => false,
                'error' => 'ACCESS_DENIED',
                'message' => 'Access denied: Security management privileges required'
            ]);
            exit;
        }
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            handleGetRequest($pathInfo);
            break;
            
        case 'POST':
            handlePostRequest($pathInfo);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'ok' => false,
                'error' => 'METHOD_NOT_ALLOWED',
                'message' => 'Method not allowed'
            ]);
            break;
    }
    
} catch (Exception $e) {
    error_log('Security API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR',
        'message' => 'Internal server error'
    ]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($pathInfo) {
    switch ($pathInfo) {
        case '':
        case '/':
            // GET / - Security overview
            getSecurityOverview();
            break;
            
        case '/rate-limit-stats':
            // GET /rate-limit-stats - Rate limiting statistics
            getRateLimitStats();
            break;
            
        case '/recaptcha-config':
            // GET /recaptcha-config - reCAPTCHA configuration (public)
            getRecaptchaConfig();
            break;
            
        case '/recaptcha-stats':
            // GET /recaptcha-stats - reCAPTCHA statistics
            getRecaptchaStats();
            break;
            
        case '/pii-audit':
            // GET /pii-audit - PII access audit logs
            getPIIAudit();
            break;
            
        case '/security-logs':
            // GET /security-logs - Security event logs
            getSecurityLogs();
            break;
            
        case '/rate-limit-info':
            // GET /rate-limit-info - Rate limit information (public)
            getRateLimitInfo();
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'ok' => false,
                'error' => 'ENDPOINT_NOT_FOUND',
                'message' => 'Endpoint not found'
            ]);
            break;
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($pathInfo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($pathInfo) {
        case '/verify-recaptcha':
            // POST /verify-recaptcha - Verify reCAPTCHA response
            verifyRecaptcha($input);
            break;
            
        case '/mask-data':
            // POST /mask-data - Mask PII in data
            maskData($input);
            break;
            
        case '/whitelist-ip':
            // POST /whitelist-ip - Whitelist IP address
            whitelistIP($input);
            break;
            
        case '/blacklist-ip':
            // POST /blacklist-ip - Blacklist IP address
            blacklistIP($input);
            break;
            
        case '/test-security':
            // POST /test-security - Test security configurations
            testSecurity();
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'ok' => false,
                'error' => 'ENDPOINT_NOT_FOUND',
                'message' => 'Endpoint not found'
            ]);
            break;
    }
}

/**
 * Get security overview
 */
function getSecurityOverview() {
    $rateLimitMiddleware = new RateLimitMiddleware();
    $recaptcha = new RecaptchaValidator();
    
    // Get statistics
    $rateLimitStats = $rateLimitMiddleware->getStatistics(24);
    $recaptchaStats = $recaptcha->getStatistics(24);
    
    // Security status
    $securityStatus = [
        'rate_limiting' => [
            'enabled' => true,
            'violations_24h' => $rateLimitStats['total_violations'],
            'top_violator' => !empty($rateLimitStats['top_violators']) ? array_keys($rateLimitStats['top_violators'])[0] : null
        ],
        'recaptcha' => [
            'enabled' => $recaptcha->isEnabled(),
            'failures_24h' => $recaptchaStats['total_failures'],
            'config_valid' => $recaptcha->testConfiguration()['connectivity']
        ],
        'pii_protection' => [
            'enabled' => true,
            'masking_available' => class_exists('PIIMasking'),
            'audit_logging' => file_exists(__DIR__ . '/../../logs/pii_audit.log')
        ]
    ];
    
    // Overall security score
    $score = 0;
    $maxScore = 0;
    
    foreach ($securityStatus as $component => $status) {
        $maxScore += 100;
        if ($status['enabled']) {
            $score += 80;
            if (isset($status['config_valid']) && $status['config_valid']) {
                $score += 20;
            } elseif (isset($status['masking_available']) && $status['masking_available']) {
                $score += 20;
            }
        }
    }
    
    $securityScore = round(($score / $maxScore) * 100, 1);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => [
            'security_score' => $securityScore,
            'status' => $securityStatus,
            'summary' => [
                'total_rate_limit_violations' => $rateLimitStats['total_violations'],
                'total_recaptcha_failures' => $recaptchaStats['total_failures'],
                'security_level' => $securityScore >= 80 ? 'high' : ($securityScore >= 60 ? 'medium' : 'low')
            ],
            'timestamp' => date('c')
        ]
    ]);
}

/**
 * Get rate limiting statistics
 */
function getRateLimitStats() {
    $hours = min(intval($_GET['hours'] ?? 24), 168); // Max 7 days
    $rateLimitMiddleware = new RateLimitMiddleware();
    $stats = $rateLimitMiddleware->getStatistics($hours);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $stats
    ]);
}

/**
 * Get reCAPTCHA configuration (public endpoint)
 */
function getRecaptchaConfig() {
    $recaptcha = new RecaptchaValidator();
    $config = $recaptcha->getConfig();
    
    // Remove sensitive information
    unset($config['secret_key']);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $config
    ]);
}

/**
 * Get reCAPTCHA statistics
 */
function getRecaptchaStats() {
    $hours = min(intval($_GET['hours'] ?? 24), 168); // Max 7 days
    $recaptcha = new RecaptchaValidator();
    $stats = $recaptcha->getStatistics($hours);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $stats
    ]);
}

/**
 * Get PII audit logs
 */
function getPIIAudit() {
    $limit = min(intval($_GET['limit'] ?? 100), 1000);
    $logFile = __DIR__ . '/../../logs/pii_audit.log';
    
    if (!file_exists($logFile)) {
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => [
                'logs' => [],
                'count' => 0
            ]
        ]);
        return;
    }
    
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $logs = [];
    
    // Get last N lines
    $lines = array_slice($lines, -$limit);
    
    foreach ($lines as $line) {
        $log = json_decode($line, true);
        if ($log) {
            // Mask sensitive data in logs
            if (isset($log['data_hash'])) {
                $log['data_hash'] = substr($log['data_hash'], 0, 8) . '...';
            }
            $logs[] = $log;
        }
    }
    
    // Sort by timestamp (newest first)
    usort($logs, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => [
            'logs' => $logs,
            'count' => count($logs)
        ]
    ]);
}

/**
 * Get security event logs
 */
function getSecurityLogs() {
    $limit = min(intval($_GET['limit'] ?? 100), 1000);
    $logFiles = [
        'rate_limit_violations' => __DIR__ . '/../../logs/rate_limit_violations.log',
        'recaptcha_failures' => __DIR__ . '/../../logs/recaptcha_failures.log',
        'auth_failures' => __DIR__ . '/../../logs/auth_debug.log'
    ];
    
    $allLogs = [];
    
    foreach ($logFiles as $type => $file) {
        if (file_exists($file)) {
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $lines = array_slice($lines, -($limit / count($logFiles))); // Distribute limit
            
            foreach ($lines as $line) {
                $log = json_decode($line, true);
                if ($log) {
                    $log['log_type'] = $type;
                    $allLogs[] = $log;
                }
            }
        }
    }
    
    // Sort by timestamp (newest first)
    usort($allLogs, function($a, $b) {
        $timeA = strtotime($a['timestamp'] ?? '1970-01-01');
        $timeB = strtotime($b['timestamp'] ?? '1970-01-01');
        return $timeB - $timeA;
    });
    
    // Apply final limit
    $allLogs = array_slice($allLogs, 0, $limit);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => [
            'logs' => $allLogs,
            'count' => count($allLogs)
        ]
    ]);
}

/**
 * Get rate limit information (public endpoint)
 */
function getRateLimitInfo() {
    $limits = RateLimitMiddleware::LIMITS;
    
    // Convert to user-friendly format
    $info = [];
    foreach ($limits as $type => $config) {
        $info[$type] = [
            'requests_per_hour' => $config['requests'],
            'window_minutes' => $config['window'] / 60,
            'description' => self::getLimitDescription($type)
        ];
    }
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $info
    ]);
}

/**
 * Verify reCAPTCHA response
 */
function verifyRecaptcha($input) {
    $response = $input['response'] ?? '';
    $action = $input['action'] ?? null;
    $minScore = floatval($input['min_score'] ?? 0.5);
    
    $recaptcha = new RecaptchaValidator();
    $result = $recaptcha->verify($response, $_SERVER['REMOTE_ADDR'], $action, $minScore);
    
    http_response_code($result['success'] ? 200 : 400);
    echo json_encode([
        'ok' => $result['success'],
        'data' => $result
    ]);
}

/**
 * Mask PII in data
 */
function maskData($input) {
    $data = $input['data'] ?? [];
    $options = $input['options'] ?? [];
    
    if (empty($data)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'MISSING_DATA',
            'message' => 'Data to mask is required'
        ]);
        return;
    }
    
    $maskedData = PIIMasking::maskArray($data, $options);
    $validation = PIIMasking::validateMasking($maskedData);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => [
            'masked_data' => $maskedData,
            'validation' => $validation
        ]
    ]);
}

/**
 * Whitelist IP address
 */
function whitelistIP($input) {
    $ip = $input['ip'] ?? '';
    $reason = $input['reason'] ?? '';
    
    if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'INVALID_IP',
            'message' => 'Valid IP address is required'
        ]);
        return;
    }
    
    $rateLimitMiddleware = new RateLimitMiddleware();
    $rateLimitMiddleware->whitelistIP($ip, $reason);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'message' => 'IP address whitelisted successfully',
        'data' => [
            'ip' => $ip,
            'reason' => $reason,
            'timestamp' => date('c')
        ]
    ]);
}

/**
 * Blacklist IP address
 */
function blacklistIP($input) {
    $ip = $input['ip'] ?? '';
    $reason = $input['reason'] ?? '';
    $duration = intval($input['duration'] ?? 3600); // Default 1 hour
    
    if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'INVALID_IP',
            'message' => 'Valid IP address is required'
        ]);
        return;
    }
    
    $rateLimitMiddleware = new RateLimitMiddleware();
    $rateLimitMiddleware->blacklistIP($ip, $reason, $duration);
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'message' => 'IP address blacklisted successfully',
        'data' => [
            'ip' => $ip,
            'reason' => $reason,
            'duration' => $duration,
            'expires_at' => date('c', time() + $duration),
            'timestamp' => date('c')
        ]
    ]);
}

/**
 * Test security configurations
 */
function testSecurity() {
    $results = [];
    
    // Test reCAPTCHA
    $recaptcha = new RecaptchaValidator();
    $results['recaptcha'] = $recaptcha->testConfiguration();
    
    // Test rate limiting
    $rateLimitMiddleware = new RateLimitMiddleware();
    $results['rate_limiting'] = [
        'enabled' => true,
        'limits_configured' => count(RateLimitMiddleware::LIMITS),
        'storage_writable' => is_writable(__DIR__ . '/../../database/')
    ];
    
    // Test PII masking
    $testData = [
        'name' => 'John Doe',
        'phone' => '09123456789',
        'email' => 'john@example.com'
    ];
    
    $maskedData = PIIMasking::maskArray($testData);
    $validation = PIIMasking::validateMasking($maskedData);
    
    $results['pii_masking'] = [
        'enabled' => true,
        'test_passed' => $validation['is_valid'],
        'sample_masked' => $maskedData
    ];
    
    // Overall status
    $allPassed = $results['recaptcha']['connectivity'] && 
                 $results['rate_limiting']['storage_writable'] && 
                 $results['pii_masking']['test_passed'];
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => [
            'overall_status' => $allPassed ? 'passed' : 'failed',
            'tests' => $results,
            'timestamp' => date('c')
        ]
    ]);
}

/**
 * Get limit description
 */
function getLimitDescription($type) {
    $descriptions = [
        'api_general' => 'General API requests',
        'api_auth' => 'Authentication attempts',
        'api_complaints' => 'Complaint submissions',
        'api_upload' => 'File uploads',
        'api_citizen_v2' => 'Citizen API v2 requests'
    ];
    
    return $descriptions[$type] ?? 'Unknown limit type';
}

?>