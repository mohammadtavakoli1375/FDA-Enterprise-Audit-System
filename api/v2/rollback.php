<?php
/**
 * Emergency Rollback API v2
 * Emergency rollback system for immediate recovery
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../backend/utils/RollbackManager.php';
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
    // Authentication required
    $user = AuthMiddleware::authenticate();
    
    // RBAC check: only admins can access rollback
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'system:rollback')) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED',
            'message' => 'Access denied: Admin privileges required for rollback operations'
        ]);
        exit;
    }
    
    // Initialize rollback manager
    $rollbackManager = new RollbackManager();
    
    $method = $_SERVER['REQUEST_METHOD'];
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    
    switch ($method) {
        case 'GET':
            handleGetRequest($rollbackManager, $pathInfo);
            break;
            
        case 'POST':
            handlePostRequest($rollbackManager, $pathInfo);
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
    error_log('Rollback API Error: ' . $e->getMessage());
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
function handleGetRequest($rollbackManager, $pathInfo) {
    if (empty($pathInfo) || $pathInfo === '/') {
        // GET / - List available backups
        $backups = $rollbackManager->listBackups();
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => [
                'backups' => $backups,
                'total_count' => count($backups)
            ]
        ]);
        
    } elseif ($pathInfo === '/logs') {
        // GET /logs - Get rollback logs
        $limit = min(intval($_GET['limit'] ?? 50), 200);
        $logs = $rollbackManager->getLogs($limit);
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => [
                'logs' => $logs,
                'count' => count($logs)
            ]
        ]);
        
    } elseif ($pathInfo === '/status') {
        // GET /status - Get rollback system status
        $backups = $rollbackManager->listBackups();
        $logs = $rollbackManager->getLogs(10);
        
        // Check if system is in rollback state
        $isRolledBack = false;
        $lastRollback = null;
        
        foreach ($logs as $log) {
            if ($log['action'] === 'ROLLBACK_COMPLETED') {
                $isRolledBack = true;
                $lastRollback = $log;
                break;
            } elseif ($log['action'] === 'BACKUP_CREATED') {
                break; // New deployment after rollback
            }
        }
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => [
                'is_rolled_back' => $isRolledBack,
                'last_rollback' => $lastRollback,
                'available_backups' => count($backups),
                'latest_backup' => $backups[0] ?? null,
                'feature_flags' => [
                    'citizen_form_v2' => $_ENV['FEATURE_CITIZEN_FORM_V2'] ?? 'false',
                    'canary_percent' => $_ENV['FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT'] ?? '0'
                ]
            ]
        ]);
        
    } else {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'ENDPOINT_NOT_FOUND',
            'message' => 'Endpoint not found'
        ]);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($rollbackManager, $pathInfo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($pathInfo === '/backup') {
        // POST /backup - Create new backup
        $version = $input['version'] ?? 'v2';
        $result = $rollbackManager->createBackup($version);
        
        if ($result['success']) {
            http_response_code(201);
            echo json_encode([
                'ok' => true,
                'message' => 'Backup created successfully',
                'data' => $result
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'BACKUP_FAILED',
                'message' => 'Failed to create backup',
                'details' => $result['error']
            ]);
        }
        
    } elseif ($pathInfo === '/rollback') {
        // POST /rollback - Execute emergency rollback
        $backupId = $input['backup_id'] ?? null;
        $confirmToken = $input['confirm_token'] ?? null;
        
        // Require confirmation token for safety
        $expectedToken = hash('sha256', 'EMERGENCY_ROLLBACK_' . date('Y-m-d'));
        if ($confirmToken !== $expectedToken) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'error' => 'INVALID_CONFIRMATION',
                'message' => 'Invalid confirmation token. Emergency rollback requires proper authorization.',
                'expected_format' => 'SHA256 hash of "EMERGENCY_ROLLBACK_YYYY-MM-DD"'
            ]);
            return;
        }
        
        $result = $rollbackManager->emergencyRollback($backupId);
        
        if ($result['success']) {
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'message' => 'Emergency rollback completed successfully',
                'data' => $result,
                'warning' => 'System has been rolled back. Please verify functionality and restart services if needed.'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'ROLLBACK_FAILED',
                'message' => 'Emergency rollback failed',
                'details' => $result['error']
            ]);
        }
        
    } elseif ($pathInfo === '/cleanup') {
        // POST /cleanup - Clean old backups
        $keepCount = intval($input['keep_count'] ?? 10);
        $keepCount = max(1, min($keepCount, 50)); // Between 1 and 50
        
        $result = $rollbackManager->cleanOldBackups($keepCount);
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'message' => 'Backup cleanup completed',
            'data' => $result
        ]);
        
    } elseif ($pathInfo === '/disable-v2') {
        // POST /disable-v2 - Emergency disable of v2 features
        $envPath = __DIR__ . '/../../.env';
        
        if (file_exists($envPath)) {
            $envContent = file_get_contents($envPath);
            
            // Disable citizen form v2
            $envContent = preg_replace(
                '/FEATURE_CITIZEN_FORM_V2=true/',
                'FEATURE_CITIZEN_FORM_V2=false',
                $envContent
            );
            
            // Set canary to 0
            $envContent = preg_replace(
                '/FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT=\d+/',
                'FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT=0',
                $envContent
            );
            
            file_put_contents($envPath, $envContent);
            
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'message' => 'Citizen Form v2 has been disabled',
                'data' => [
                    'feature_disabled' => true,
                    'canary_percent' => 0,
                    'timestamp' => date('c')
                ]
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'CONFIG_NOT_FOUND',
                'message' => 'Configuration file not found'
            ]);
        }
        
    } else {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'ENDPOINT_NOT_FOUND',
            'message' => 'Endpoint not found'
        ]);
    }
}

?>