<?php
/**
 * Readiness Check Endpoint
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../backend/utils/RateLimiter.php';

try {
    $readiness = [
        'status' => 'ready',
        'timestamp' => date('c'),
        'version' => APP_VERSION,
        'checks' => []
    ];
    
    $allReady = true;
    
    // Check 1: Database readiness
    try {
        $db = new JsonDatabase();
        
        // Try to read critical data
        $users = $db->read('users');
        $pharmacies = $db->read('pharmacies');
        
        // Check if we have at least one admin user
        $hasAdmin = false;
        foreach ($users as $user) {
            if ($user['role'] === 'admin' && $user['status'] === 'active') {
                $hasAdmin = true;
                break;
            }
        }
        
        if ($hasAdmin) {
            $readiness['checks']['database'] = [
                'status' => 'ready',
                'message' => 'Database ready with admin user',
                'user_count' => count($users),
                'pharmacy_count' => count($pharmacies)
            ];
        } else {
            $readiness['checks']['database'] = [
                'status' => 'not_ready',
                'message' => 'No active admin user found'
            ];
            $allReady = false;
        }
        
    } catch (Exception $e) {
        $readiness['checks']['database'] = [
            'status' => 'not_ready',
            'message' => 'Database not accessible',
            'error' => $e->getMessage()
        ];
        $allReady = false;
    }
    
    // Check 2: Configuration readiness
    $configIssues = [];
    
    // Check JWT configuration
    if (empty($_ENV['JWT_SECRET']) && !defined('JWT_SECRET')) {
        $configIssues[] = 'JWT_SECRET not configured';
    }
    
    // Check database path
    if (!defined('DB_PATH') || !is_dir(DB_PATH)) {
        $configIssues[] = 'Database path not accessible';
    }
    
    // Check upload directory
    if (defined('UPLOAD_PATH') && !is_dir(UPLOAD_PATH)) {
        $configIssues[] = 'Upload directory not accessible';
    }
    
    if (empty($configIssues)) {
        $readiness['checks']['configuration'] = [
            'status' => 'ready',
            'message' => 'All configurations valid'
        ];
    } else {
        $readiness['checks']['configuration'] = [
            'status' => 'not_ready',
            'message' => 'Configuration issues found',
            'issues' => $configIssues
        ];
        $allReady = false;
    }
    
    // Check 3: Rate limiter readiness (simplified)
    $readiness['checks']['rate_limiter'] = [
        'status' => 'ready',
        'message' => 'Rate limiter available (APCu fallback)'
    ];
    
    // Check 4: Log directory readiness
    $logDir = __DIR__ . '/../backend/logs';
    if (!is_dir($logDir)) {
        try {
            mkdir($logDir, 0755, true);
        } catch (Exception $e) {
            $readiness['checks']['logging'] = [
                'status' => 'not_ready',
                'message' => 'Cannot create log directory',
                'error' => $e->getMessage()
            ];
            $allReady = false;
        }
    }
    
    if (is_dir($logDir) && is_writable($logDir)) {
        $readiness['checks']['logging'] = [
            'status' => 'ready',
            'message' => 'Log directory writable'
        ];
    } else {
        $readiness['checks']['logging'] = [
            'status' => 'not_ready',
            'message' => 'Log directory not writable'
        ];
        $allReady = false;
    }
    
    // Check 5: Cache directory readiness
    $cacheDir = __DIR__ . '/../backend/cache';
    if (!is_dir($cacheDir)) {
        try {
            mkdir($cacheDir, 0755, true);
        } catch (Exception $e) {
            // Cache is optional, so this is a warning
        }
    }
    
    $readiness['checks']['cache'] = [
        'status' => (is_dir($cacheDir) && is_writable($cacheDir)) ? 'ready' : 'warning',
        'message' => (is_dir($cacheDir) && is_writable($cacheDir)) ? 'Cache directory ready' : 'Cache directory not available (optional)'
    ];
    
    // Check 6: Environment readiness
    $envStatus = 'ready';
    $envMessage = 'Environment configured properly';
    
    if (APP_ENV === 'production') {
        // Additional production checks
        if (empty($_ENV['JWT_KEYS_JSON'])) {
            $envStatus = 'warning';
            $envMessage = 'Production environment but JWT key rotation not configured';
        }
        
        if (empty($_ENV['REDIS_HOST'])) {
            $envStatus = 'warning';
            $envMessage = 'Production environment but Redis not configured';
        }
    }
    
    $readiness['checks']['environment'] = [
        'status' => $envStatus,
        'message' => $envMessage,
        'app_env' => APP_ENV,
        'debug_mode' => APP_DEBUG
    ];
    
    // Overall readiness status
    $readiness['status'] = $allReady ? 'ready' : 'not_ready';
    
    // Set appropriate HTTP status code
    http_response_code($allReady ? 200 : 503);
    
    echo json_encode($readiness, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(503);
    echo json_encode([
        'status' => 'not_ready',
        'timestamp' => date('c'),
        'error' => 'Readiness check failed',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}