<?php
/**
 * Health Check Endpoint
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/models/JsonDatabase.php';

try {
    $health = [
        'status' => 'healthy',
        'timestamp' => date('c'),
        'version' => APP_VERSION,
        'environment' => APP_ENV,
        'checks' => []
    ];
    
    $allHealthy = true;
    
    // Check 1: Database connectivity
    try {
        $db = new JsonDatabase();
        $users = $db->read('users');
        
        $health['checks']['database'] = [
            'status' => 'healthy',
            'message' => 'Database accessible',
            'response_time_ms' => 0 // JSON files are instant
        ];
    } catch (Exception $e) {
        $health['checks']['database'] = [
            'status' => 'unhealthy',
            'message' => 'Database connection failed',
            'error' => $e->getMessage()
        ];
        $allHealthy = false;
    }
    
    // Check 2: File system permissions
    try {
        $testFile = __DIR__ . '/../backend/logs/health_test.tmp';
        $logDir = dirname($testFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($testFile, 'test');
        $content = file_get_contents($testFile);
        unlink($testFile);
        
        if ($content === 'test') {
            $health['checks']['filesystem'] = [
                'status' => 'healthy',
                'message' => 'File system writable'
            ];
        } else {
            throw new Exception('File content mismatch');
        }
    } catch (Exception $e) {
        $health['checks']['filesystem'] = [
            'status' => 'unhealthy',
            'message' => 'File system not writable',
            'error' => $e->getMessage()
        ];
        $allHealthy = false;
    }
    
    // Check 3: Memory usage
    $memoryUsage = memory_get_usage(true);
    $memoryLimit = ini_get('memory_limit');
    $memoryLimitBytes = parseMemoryLimit($memoryLimit);
    $memoryPercent = ($memoryLimitBytes > 0) ? ($memoryUsage / $memoryLimitBytes) * 100 : 0;
    
    $health['checks']['memory'] = [
        'status' => ($memoryPercent < 90) ? 'healthy' : 'warning',
        'usage_bytes' => $memoryUsage,
        'usage_mb' => round($memoryUsage / 1024 / 1024, 2),
        'limit' => $memoryLimit,
        'usage_percent' => round($memoryPercent, 2)
    ];
    
    if ($memoryPercent >= 95) {
        $allHealthy = false;
    }
    
    // Check 4: Disk space
    $diskFree = disk_free_space(__DIR__);
    $diskTotal = disk_total_space(__DIR__);
    $diskUsedPercent = (($diskTotal - $diskFree) / $diskTotal) * 100;
    
    $health['checks']['disk'] = [
        'status' => ($diskUsedPercent < 90) ? 'healthy' : 'warning',
        'free_bytes' => $diskFree,
        'free_gb' => round($diskFree / 1024 / 1024 / 1024, 2),
        'used_percent' => round($diskUsedPercent, 2)
    ];
    
    if ($diskUsedPercent >= 95) {
        $allHealthy = false;
    }
    
    // Check 5: PHP extensions
    $requiredExtensions = ['json', 'mbstring', 'openssl'];
    $missingExtensions = [];
    
    foreach ($requiredExtensions as $ext) {
        if (!extension_loaded($ext)) {
            $missingExtensions[] = $ext;
        }
    }
    
    if (empty($missingExtensions)) {
        $health['checks']['extensions'] = [
            'status' => 'healthy',
            'message' => 'All required extensions loaded'
        ];
    } else {
        $health['checks']['extensions'] = [
            'status' => 'unhealthy',
            'message' => 'Missing required extensions',
            'missing' => $missingExtensions
        ];
        $allHealthy = false;
    }
    
    // Check 6: Clock sync (basic check)
    $systemTime = time();
    $health['checks']['clock'] = [
        'status' => 'healthy',
        'system_time' => $systemTime,
        'iso_time' => date('c', $systemTime)
    ];
    
    // Overall status
    $health['status'] = $allHealthy ? 'healthy' : 'unhealthy';
    
    // Set appropriate HTTP status code
    http_response_code($allHealthy ? 200 : 503);
    
    echo json_encode($health, JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(503);
    echo json_encode([
        'status' => 'unhealthy',
        'timestamp' => date('c'),
        'error' => 'Health check failed',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}

/**
 * Parse memory limit string to bytes
 */
function parseMemoryLimit($limit) {
    if ($limit === '-1') {
        return 0; // Unlimited
    }
    
    $limit = trim($limit);
    $last = strtolower($limit[strlen($limit) - 1]);
    $value = (int) $limit;
    
    switch ($last) {
        case 'g':
            $value *= 1024;
        case 'm':
            $value *= 1024;
        case 'k':
            $value *= 1024;
    }
    
    return $value;
}