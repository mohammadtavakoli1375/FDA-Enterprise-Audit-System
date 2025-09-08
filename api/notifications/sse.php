<?php
/**
 * Server-Sent Events (SSE) Endpoint
 * ارسال اعلانات بلادرنگ به کاربران
 */

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/utils/NotificationSystem.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Cache-Control');

// Disable output buffering
if (ob_get_level()) {
    ob_end_clean();
}

// Set execution time limit
set_time_limit(0);
ini_set('max_execution_time', 0);

try {
    // Authentication check
    $auth = new Auth();
    $user = $auth->getCurrentUser();
    
    if (!$user) {
        sendSSEMessage('error', [
            'message' => 'احراز هویت مورد نیاز است',
            'code' => 'AUTHENTICATION_REQUIRED'
        ]);
        exit();
    }
    
    // Initialize notification system
    $notificationSystem = new NotificationSystem();
    $redis = getRedisConnection();
    
    // Generate unique connection ID
    $connectionId = 'sse_' . $user['id'] . '_' . uniqid();
    
    // Subscribe user to real-time notifications
    $notificationSystem->subscribeUser($user['id'], $connectionId);
    
    // Send initial connection message
    sendSSEMessage('connected', [
        'connection_id' => $connectionId,
        'user_id' => $user['id'],
        'timestamp' => time()
    ]);
    
    // Send initial unread count
    $unreadCount = $notificationSystem->getUnreadCount($user['id']);
    sendSSEMessage('unread_count', [
        'count' => $unreadCount
    ]);
    
    // Main SSE loop
    $lastPing = time();
    $channels = ['fda:notifications', 'fda:alerts', 'fda:system'];
    
    while (true) {
        // Check if connection is still alive
        if (connection_aborted()) {
            break;
        }
        
        // Send periodic ping to keep connection alive
        $currentTime = time();
        if ($currentTime - $lastPing >= 30) { // Every 30 seconds
            sendSSEMessage('ping', [
                'timestamp' => $currentTime,
                'server_time' => date('Y-m-d H:i:s')
            ]);
            $lastPing = $currentTime;
        }
        
        // Check for new notifications in Redis
        foreach ($channels as $channel) {
            $messages = $redis->lrange($channel . ':' . $user['id'], 0, -1);
            
            if (!empty($messages)) {
                foreach ($messages as $message) {
                    $data = json_decode($message, true);
                    if ($data) {
                        sendSSEMessage('notification', $data);
                    }
                }
                
                // Clear processed messages
                $redis->del($channel . ':' . $user['id']);
            }
        }
        
        // Check for direct user notifications
        $userNotifications = checkForNewNotifications($user['id']);
        if (!empty($userNotifications)) {
            foreach ($userNotifications as $notification) {
                sendSSEMessage('notification', $notification);
            }
        }
        
        // Check for system alerts
        $systemAlerts = checkForSystemAlerts($user['id']);
        if (!empty($systemAlerts)) {
            foreach ($systemAlerts as $alert) {
                sendSSEMessage('alert', $alert);
            }
        }
        
        // Sleep for a short time to prevent excessive CPU usage
        usleep(500000); // 0.5 seconds
    }
    
} catch (Exception $e) {
    error_log("SSE Error: " . $e->getMessage());
    
    sendSSEMessage('error', [
        'message' => 'خطای داخلی سرور',
        'code' => 'INTERNAL_SERVER_ERROR'
    ]);
} finally {
    // Clean up connection
    if (isset($notificationSystem) && isset($connectionId) && isset($user)) {
        $notificationSystem->unsubscribeUser($user['id'], $connectionId);
    }
}

/**
 * Send SSE message to client
 */
function sendSSEMessage($event, $data) {
    echo "event: {$event}\n";
    echo "data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
    
    // Flush output immediately
    if (ob_get_level()) {
        ob_flush();
    }
    flush();
}

/**
 * Check for new notifications for user
 */
function checkForNewNotifications($userId) {
    static $lastCheck = 0;
    
    $currentTime = time();
    
    // Only check every 5 seconds to reduce database load
    if ($currentTime - $lastCheck < 5) {
        return [];
    }
    
    $lastCheck = $currentTime;
    
    // Get notifications from the last minute that haven't been delivered via SSE
    $notifications = Database::query("
        SELECT 
            un.id,
            n.id as notification_id,
            n.type,
            n.title,
            n.message,
            n.data,
            n.priority,
            n.action_url,
            n.icon,
            n.sound,
            un.created_at
        FROM user_notifications un
        JOIN notifications n ON un.notification_id = n.id
        WHERE un.user_id = :user_id
          AND un.is_delivered = false
          AND un.created_at > :since
        ORDER BY un.created_at DESC
        LIMIT 10
    ", [
        'user_id' => $userId,
        'since' => date('Y-m-d H:i:s', $currentTime - 60) // Last minute
    ]);
    
    // Mark as delivered
    foreach ($notifications as $notification) {
        Database::update('user_notifications', $notification['id'], [
            'is_delivered' => true,
            'delivered_at' => date('Y-m-d H:i:s'),
            'delivery_method' => 'realtime'
        ]);
        
        // Decode JSON data
        $notification['data'] = json_decode($notification['data'] ?? '{}', true);
    }
    
    return $notifications;
}

/**
 * Check for system alerts
 */
function checkForSystemAlerts($userId) {
    static $lastAlertCheck = 0;
    
    $currentTime = time();
    
    // Check for alerts every 30 seconds
    if ($currentTime - $lastAlertCheck < 30) {
        return [];
    }
    
    $lastAlertCheck = $currentTime;
    
    // Get user info for role-based alerts
    $user = Database::find('users', $userId);
    if (!$user) {
        return [];
    }
    
    // Get active system alerts that user hasn't acknowledged
    $alerts = Database::query("
        SELECT 
            sa.id,
            sa.alert_type,
            sa.severity,
            sa.title,
            sa.message,
            sa.is_dismissible,
            sa.show_in_banner,
            sa.banner_color,
            sa.created_at
        FROM system_alerts sa
        LEFT JOIN user_alert_acknowledgments uaa ON sa.id = uaa.alert_id AND uaa.user_id = :user_id
        WHERE sa.is_active = true
          AND sa.starts_at <= CURRENT_TIMESTAMP
          AND (sa.ends_at IS NULL OR sa.ends_at > CURRENT_TIMESTAMP)
          AND uaa.id IS NULL
          AND (
              sa.affects_all_users = true
              OR :user_role = ANY(SELECT jsonb_array_elements_text(sa.affected_roles))
          )
        ORDER BY 
            CASE sa.severity
                WHEN 'critical' THEN 1
                WHEN 'error' THEN 2
                WHEN 'warning' THEN 3
                WHEN 'info' THEN 4
            END,
            sa.created_at DESC
        LIMIT 5
    ", [
        'user_id' => $userId,
        'user_role' => $user['role']
    ]);
    
    return $alerts;
}

/**
 * Handle graceful shutdown
 */
function handleShutdown() {
    global $notificationSystem, $connectionId, $user;
    
    if (isset($notificationSystem) && isset($connectionId) && isset($user)) {
        $notificationSystem->unsubscribeUser($user['id'], $connectionId);
    }
}

// Register shutdown function
register_shutdown_function('handleShutdown');

// Handle client disconnect
ignore_user_abort(false);

?>
