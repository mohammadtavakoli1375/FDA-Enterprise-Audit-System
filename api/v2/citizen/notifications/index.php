<?php
/**
 * Citizen Notifications API v2
 * Manage in-app notifications for citizens
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../../../backend/utils/NotificationSystemV2.php';
require_once __DIR__ . '/../../../../backend/config.php';

// CORS Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Feature flag check
if (!isset($_ENV['FEATURE_CITIZEN_FORM_V2']) || $_ENV['FEATURE_CITIZEN_FORM_V2'] !== 'true') {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'error' => 'FEATURE_DISABLED',
        'message' => 'Citizen Form v2 is currently disabled'
    ]);
    exit;
}

try {
    // Authentication required
    $user = AuthMiddleware::authenticate();
    
    // RBAC check: only citizens can access this endpoint
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'complaint:create')) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED',
            'message' => 'Access denied: Insufficient permissions'
        ]);
        exit;
    }
    
    // Initialize notification system
    $notificationSystem = new NotificationSystemV2();
    
    $method = $_SERVER['REQUEST_METHOD'];
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    
    switch ($method) {
        case 'GET':
            handleGetRequest($notificationSystem, $user, $pathInfo);
            break;
            
        case 'PATCH':
            handlePatchRequest($notificationSystem, $user, $pathInfo);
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
    error_log('Notifications API v2 Error: ' . $e->getMessage());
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
function handleGetRequest($notificationSystem, $user, $pathInfo) {
    if (empty($pathInfo) || $pathInfo === '/') {
        // GET / - List user's notifications
        $limit = min(intval($_GET['limit'] ?? 20), 100); // Max 100 per request
        $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === 'true';
        
        $notifications = $notificationSystem->getUserNotifications($user['id'], $limit, $unreadOnly);
        
        // Count unread notifications
        $unreadCount = 0;
        foreach ($notifications as $notification) {
            if (!$notification['is_read']) {
                $unreadCount++;
            }
        }
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => $notifications,
            'meta' => [
                'total' => count($notifications),
                'unread_count' => $unreadCount,
                'limit' => $limit
            ]
        ]);
        
    } elseif ($pathInfo === '/unread-count') {
        // GET /unread-count - Get count of unread notifications
        $notifications = $notificationSystem->getUserNotifications($user['id'], 1000, true);
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => [
                'unread_count' => count($notifications)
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
 * Handle PATCH requests
 */
function handlePatchRequest($notificationSystem, $user, $pathInfo) {
    if (empty($pathInfo) || $pathInfo === '/') {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'NOTIFICATION_ID_REQUIRED',
            'message' => 'Notification ID is required'
        ]);
        return;
    }
    
    $notificationId = trim($pathInfo, '/');
    
    // Check if it's a mark-as-read request
    if (strpos($notificationId, '/read') !== false) {
        $notificationId = str_replace('/read', '', $notificationId);
        
        $success = $notificationSystem->markAsRead($notificationId, $user['id']);
        
        if ($success) {
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'message' => 'Notification marked as read'
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'ok' => false,
                'error' => 'NOTIFICATION_NOT_FOUND',
                'message' => 'Notification not found'
            ]);
        }
        
    } elseif ($pathInfo === '/mark-all-read') {
        // Mark all notifications as read
        $notifications = $notificationSystem->getUserNotifications($user['id'], 1000, true);
        $markedCount = 0;
        
        foreach ($notifications as $notification) {
            if ($notificationSystem->markAsRead($notification['id'], $user['id'])) {
                $markedCount++;
            }
        }
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'message' => 'All notifications marked as read',
            'data' => [
                'marked_count' => $markedCount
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

?>