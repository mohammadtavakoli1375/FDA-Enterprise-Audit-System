<?php
/**
 * Health Check API v2
 * System health monitoring and status checks
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/utils/JsonDatabase.php';
require_once __DIR__ . '/../../backend/utils/NotificationSystemV2.php';

// CORS Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only GET method allowed
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'METHOD_NOT_ALLOWED',
        'message' => 'Only GET method is allowed'
    ]);
    exit;
}

try {
    $startTime = microtime(true);
    
    // Initialize components
    $db = new JsonDatabase();
    $notificationSystem = new NotificationSystemV2();
    
    // Check system components
    $checks = [
        'timestamp' => date('c'),
        'version' => '2.0',
        'environment' => $_ENV['APP_ENV'] ?? 'development',
        'components' => []
    ];
    
    // Database connectivity check
    try {
        $testData = $db->read('complaints_v2');
        $checks['components']['database'] = [
            'status' => 'healthy',
            'response_time' => round((microtime(true) - $startTime) * 1000, 2) . 'ms',
            'records_count' => count($testData)
        ];
    } catch (Exception $e) {
        $checks['components']['database'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage()
        ];
    }
    
    // File system check
    try {
        $uploadDir = __DIR__ . '/../../uploads/';
        $testFile = $uploadDir . 'health_check_' . time() . '.tmp';
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        file_put_contents($testFile, 'health check');
        $content = file_get_contents($testFile);
        unlink($testFile);
        
        $checks['components']['filesystem'] = [
            'status' => 'healthy',
            'writable' => is_writable($uploadDir),
            'free_space' => formatBytes(disk_free_space($uploadDir))
        ];
    } catch (Exception $e) {
        $checks['components']['filesystem'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage()
        ];
    }
    
    // Memory usage check
    $checks['components']['memory'] = [
        'status' => 'healthy',
        'usage' => formatBytes(memory_get_usage(true)),
        'peak' => formatBytes(memory_get_peak_usage(true)),
        'limit' => ini_get('memory_limit')
    ];
    
    // Feature flags check
    $checks['components']['feature_flags'] = [
        'status' => 'healthy',
        'citizen_form_v2' => $_ENV['FEATURE_CITIZEN_FORM_V2'] ?? 'false',
        'canary_percent' => $_ENV['FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT'] ?? '0',
        'api_version' => $_ENV['API_VERSION_CITIZEN'] ?? 'v1'
    ];
    
    // Notification system check
    try {
        $notifications = $notificationSystem->getUserNotifications('health_check', 1);
        $checks['components']['notifications'] = [
            'status' => 'healthy',
            'queue_size' => count($notifications)
        ];
    } catch (Exception $e) {
        $checks['components']['notifications'] = [
            'status' => 'unhealthy',
            'error' => $e->getMessage()
        ];
    }
    
    // API endpoints check
    $checks['components']['api_endpoints'] = [
        'status' => 'healthy',
        'v1_available' => file_exists(__DIR__ . '/../complaints/index.php'),
        'v2_available' => file_exists(__DIR__ . '/citizen/complaints/index.php'),
        'auth_available' => file_exists(__DIR__ . '/../auth/index.php')
    ];
    
    // Calculate overall health
    $healthyComponents = 0;
    $totalComponents = count($checks['components']);
    
    foreach ($checks['components'] as $component) {
        if ($component['status'] === 'healthy') {
            $healthyComponents++;
        }
    }
    
    $healthPercentage = ($healthyComponents / $totalComponents) * 100;
    
    if ($healthPercentage >= 90) {
        $overallStatus = 'healthy';
        $httpCode = 200;
    } elseif ($healthPercentage >= 70) {
        $overallStatus = 'degraded';
        $httpCode = 200;
    } else {
        $overallStatus = 'unhealthy';
        $httpCode = 503;
    }
    
    $checks['overall'] = [
        'status' => $overallStatus,
        'health_percentage' => round($healthPercentage, 1),
        'healthy_components' => $healthyComponents,
        'total_components' => $totalComponents
    ];
    
    // Response time
    $checks['response_time'] = round((microtime(true) - $startTime) * 1000, 2) . 'ms';
    
    // System info
    $checks['system'] = [
        'php_version' => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'load_average' => function_exists('sys_getloadavg') ? sys_getloadavg() : null,
        'uptime' => getServerUptime()
    ];
    
    http_response_code($httpCode);
    echo json_encode([
        'ok' => $overallStatus === 'healthy',
        'data' => $checks
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    error_log('Health Check Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'HEALTH_CHECK_FAILED',
        'message' => 'Health check failed',
        'timestamp' => date('c')
    ]);
}

/**
 * Format bytes to human readable format
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * Get server uptime (simplified)
 */
function getServerUptime() {
    if (function_exists('shell_exec') && !in_array('shell_exec', explode(',', ini_get('disable_functions')))) {
        $uptime = shell_exec('uptime');
        if ($uptime) {
            return trim($uptime);
        }
    }
    return 'Unknown';
}

?>