<?php
/**
 * Server-Sent Events (SSE) Endpoint v2
 * Real-time notifications for citizen users
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../../../backend/utils/NotificationSystemV2.php';
require_once __DIR__ . '/../../../../backend/config.php';

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Authorization');

// Disable output buffering
if (ob_get_level()) {
    ob_end_clean();
}

// Feature flag check
if (!isset($_ENV['FEATURE_CITIZEN_FORM_V2']) || $_ENV['FEATURE_CITIZEN_FORM_V2'] !== 'true') {
    echo "event: error\n";
    echo "data: {\"error\": \"FEATURE_DISABLED\", \"message\": \"Citizen Form v2 is currently disabled\"}\n\n";
    flush();
    exit;
}

try {
    // Authentication required
    $user = AuthMiddleware::authenticate();
    
    // RBAC check: only citizens can access this endpoint
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'complaint:create')) {
        echo "event: error\n";
        echo "data: {\"error\": \"ACCESS_DENIED\", \"message\": \"Access denied: Insufficient permissions\"}\n\n";
        flush();
        exit;
    }
    
    // Initialize notification system
    $notificationSystem = new NotificationSystemV2();
    
    // Get last event ID from query parameter
    $lastEventId = intval($_GET['lastEventId'] ?? 0);
    
    // Send initial connection event
    echo "event: connected\n";
    echo "data: {\"message\": \"Connected to notification stream\", \"user_id\": \"" . $user['id'] . "\"}\n\n";
    flush();
    
    // Keep connection alive and send events
    $startTime = time();
    $maxDuration = 300; // 5 minutes max connection time
    $heartbeatInterval = 30; // Send heartbeat every 30 seconds
    $lastHeartbeat = time();
    
    while (time() - $startTime < $maxDuration) {
        // Check for connection abort
        if (connection_aborted()) {
            break;
        }
        
        // Get new events
        $events = $notificationSystem->getSSEEvents($user['id'], $lastEventId);
        
        // Send events
        foreach ($events as $event) {
            echo "id: " . $event['id'] . "\n";
            echo "event: " . $event['event'] . "\n";
            echo "data: " . $event['data'] . "\n\n";
            flush();
            
            $lastEventId = $event['id'];
        }
        
        // Send heartbeat
        if (time() - $lastHeartbeat >= $heartbeatInterval) {
            echo "event: heartbeat\n";
            echo "data: {\"timestamp\": \"" . date('c') . "\", \"server_time\": " . time() . "}\n\n";
            flush();
            $lastHeartbeat = time();
        }
        
        // Sleep for 1 second before checking again
        sleep(1);
    }
    
    // Send connection close event
    echo "event: close\n";
    echo "data: {\"message\": \"Connection closed\", \"reason\": \"timeout\"}\n\n";
    flush();
    
} catch (Exception $e) {
    error_log('SSE Error: ' . $e->getMessage());
    echo "event: error\n";
    echo "data: {\"error\": \"SERVER_ERROR\", \"message\": \"Internal server error\"}\n\n";
    flush();
}

?>