<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/utils/NotificationSystem.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * Notifications API Endpoint
 * مدیریت اعلانات و پیام‌های سیستم
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Initialize notification system
    $notificationSystem = new NotificationSystem();
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Extract notification ID and action if present
    $notificationId = null;
    $action = null;
    
    // Parse URL structure: /api/notifications/{id?}/{action?}
    $apiIndex = array_search('notifications', $pathParts);
    if ($apiIndex !== false) {
        $notificationId = $pathParts[$apiIndex + 1] ?? null;
        $action = $pathParts[$apiIndex + 2] ?? null;
    }
    
    // Get request body for POST/PUT requests
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    // Authentication check
    $auth = new Auth();
    $user = $auth->getCurrentUser();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'احراز هویت مورد نیاز است',
            'error_code' => 'AUTHENTICATION_REQUIRED'
        ]);
        exit();
    }
    
    // Route requests based on method and path
    switch ($method) {
        case 'GET':
            handleGetRequest($notificationSystem, $notificationId, $action, $user);
            break;
            
        case 'POST':
            handlePostRequest($notificationSystem, $notificationId, $action, $input, $user);
            break;
            
        case 'PUT':
            handlePutRequest($notificationSystem, $notificationId, $action, $input, $user);
            break;
            
        case 'DELETE':
            handleDeleteRequest($notificationSystem, $notificationId, $user);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'متد HTTP پشتیبانی نمی‌شود',
                'error_code' => 'METHOD_NOT_ALLOWED'
            ]);
            break;
    }
    
} catch (Exception $e) {
    error_log("Notifications API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error_code' => 'INTERNAL_SERVER_ERROR',
        'debug' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($notificationSystem, $notificationId, $action, $user) {
    if ($notificationId && $action) {
        // GET /api/notifications/{id}/{action}
        switch ($action) {
            case 'delivery-status':
                $deliveryLog = Database::where('notification_delivery_log', [
                    'notification_id' => $notificationId,
                    'user_id' => $user['id']
                ]);
                
                echo json_encode([
                    'success' => true,
                    'data' => $deliveryLog
                ]);
                break;
                
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات یافت نشد',
                    'error_code' => 'ACTION_NOT_FOUND'
                ]);
                break;
        }
    } elseif ($notificationId) {
        // GET /api/notifications/{id}
        $notification = Database::queryOne("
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
                un.is_read,
                un.read_at,
                un.is_delivered,
                un.delivered_at,
                un.created_at
            FROM user_notifications un
            JOIN notifications n ON un.notification_id = n.id
            WHERE un.id = :id AND un.user_id = :user_id
        ", [
            'id' => $notificationId,
            'user_id' => $user['id']
        ]);
        
        if ($notification) {
            // Decode JSON data
            $notification['data'] = json_decode($notification['data'] ?? '{}', true);
            
            echo json_encode([
                'success' => true,
                'data' => $notification
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'اعلان یافت نشد',
                'error_code' => 'NOTIFICATION_NOT_FOUND'
            ]);
        }
    } else {
        // GET /api/notifications - List user notifications
        $page = (int)($_GET['page'] ?? 1);
        $perPage = min((int)($_GET['per_page'] ?? 20), 100);
        $unreadOnly = ($_GET['unread_only'] ?? 'false') === 'true';
        $type = $_GET['type'] ?? null;
        
        $options = [
            'limit' => $perPage,
            'offset' => ($page - 1) * $perPage,
            'unread_only' => $unreadOnly
        ];
        
        // Build query conditions
        $conditions = ['user_id' => $user['id']];
        if ($unreadOnly) {
            $conditions['is_read'] = false;
        }
        
        // Add type filter if specified
        $typeCondition = '';
        $params = $conditions;
        if ($type) {
            $typeCondition = 'AND n.type = :type';
            $params['type'] = $type;
        }
        
        // Get notifications with pagination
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
                un.is_read,
                un.read_at,
                un.is_delivered,
                un.delivered_at,
                un.created_at
            FROM user_notifications un
            JOIN notifications n ON un.notification_id = n.id
            WHERE un.user_id = :user_id
              " . ($unreadOnly ? 'AND un.is_read = false' : '') . "
              {$typeCondition}
            ORDER BY 
                CASE n.priority
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'normal' THEN 3
                    WHEN 'low' THEN 4
                END,
                un.created_at DESC
            LIMIT :limit OFFSET :offset
        ", array_merge($params, [
            'limit' => $perPage,
            'offset' => ($page - 1) * $perPage
        ]));
        
        // Get total count
        $totalQuery = "
            SELECT COUNT(*)
            FROM user_notifications un
            JOIN notifications n ON un.notification_id = n.id
            WHERE un.user_id = :user_id
              " . ($unreadOnly ? 'AND un.is_read = false' : '') . "
              {$typeCondition}
        ";
        
        $total = Database::queryOne($totalQuery, $params)['count'] ?? 0;
        
        // Decode JSON data for each notification
        foreach ($notifications as &$notification) {
            $notification['data'] = json_decode($notification['data'] ?? '{}', true);
        }
        
        echo json_encode([
            'success' => true,
            'data' => $notifications,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => (int)$total,
                'total_pages' => ceil($total / $perPage),
                'has_next' => $page < ceil($total / $perPage),
                'has_prev' => $page > 1
            ],
            'unread_count' => $notificationSystem->getUnreadCount($user['id'])
        ]);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($notificationSystem, $notificationId, $action, $input, $user) {
    if ($notificationId && $action) {
        // POST /api/notifications/{id}/{action}
        switch ($action) {
            case 'read':
                // Mark notification as read
                $result = $notificationSystem->markAsRead($notificationId, $user['id']);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'اعلان به عنوان خوانده شده علامت‌گذاری شد'
                    ]);
                } else {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'خطا در علامت‌گذاری اعلان',
                        'error_code' => 'MARK_READ_FAILED'
                    ]);
                }
                break;
                
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات یافت نشد',
                    'error_code' => 'ACTION_NOT_FOUND'
                ]);
                break;
        }
    } else {
        // POST /api/notifications - Send new notification (admin only)
        if (!in_array($user['role'], ['admin', 'inspector'])) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'شما مجوز ارسال اعلان را ندارید',
                'error_code' => 'INSUFFICIENT_PERMISSIONS'
            ]);
            return;
        }
        
        // Validate input
        $validation = validateNotificationInput($input);
        if (!$validation['valid']) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'داده‌های ورودی نامعتبر',
                'errors' => $validation['errors'],
                'error_code' => 'VALIDATION_FAILED'
            ]);
            return;
        }
        
        // Add sender information
        $input['sender_id'] = $user['id'];
        
        // Send notification
        $result = $notificationSystem->sendNotification($input);
        
        if ($result['success']) {
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'اعلان با موفقیت ارسال شد',
                'data' => [
                    'notification_id' => $result['notification_id'],
                    'recipients_count' => $result['recipients_count']
                ]
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'خطا در ارسال اعلان',
                'error' => $result['error'],
                'error_code' => 'SEND_FAILED'
            ]);
        }
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($notificationSystem, $notificationId, $action, $input, $user) {
    if ($action === 'mark-all-read') {
        // PUT /api/notifications/mark-all-read
        $count = $notificationSystem->markAllAsRead($user['id']);
        
        echo json_encode([
            'success' => true,
            'message' => "تعداد {$count} اعلان به عنوان خوانده شده علامت‌گذاری شد",
            'marked_count' => $count
        ]);
    } elseif ($notificationId) {
        // PUT /api/notifications/{id} - Update notification preferences
        $preferences = $input['preferences'] ?? [];
        
        // Update user notification preferences
        $result = updateUserNotificationPreferences($user['id'], $preferences);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'تنظیمات اعلانات به‌روزرسانی شد'
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'خطا در به‌روزرسانی تنظیمات',
                'error_code' => 'UPDATE_PREFERENCES_FAILED'
            ]);
        }
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'درخواست نامعتبر',
            'error_code' => 'INVALID_REQUEST'
        ]);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($notificationSystem, $notificationId, $user) {
    if (!$notificationId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه اعلان مشخص نشده است',
            'error_code' => 'MISSING_NOTIFICATION_ID'
        ]);
        return;
    }
    
    // Check if notification belongs to user
    $notification = Database::queryOne("
        SELECT id FROM user_notifications 
        WHERE id = :id AND user_id = :user_id
    ", [
        'id' => $notificationId,
        'user_id' => $user['id']
    ]);
    
    if (!$notification) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'اعلان یافت نشد',
            'error_code' => 'NOTIFICATION_NOT_FOUND'
        ]);
        return;
    }
    
    try {
        // Soft delete - mark as dismissed
        $result = Database::update('user_notifications', $notificationId, [
            'is_dismissed' => true,
            'dismissed_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'اعلان حذف شد'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'خطا در حذف اعلان',
                'error_code' => 'DELETE_FAILED'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در حذف اعلان',
            'error_code' => 'DELETE_ERROR'
        ]);
    }
}

/**
 * Validate notification input
 */
function validateNotificationInput($input) {
    $errors = [];
    
    // Required fields
    if (empty($input['type'])) {
        $errors['type'] = 'نوع اعلان الزامی است';
    }
    
    if (empty($input['title'])) {
        $errors['title'] = 'عنوان اعلان الزامی است';
    }
    
    if (empty($input['message'])) {
        $errors['message'] = 'متن اعلان الزامی است';
    }
    
    if (empty($input['recipients']) || !is_array($input['recipients'])) {
        $errors['recipients'] = 'لیست گیرندگان الزامی است و باید آرایه باشد';
    }
    
    // Validate priority
    if (isset($input['priority'])) {
        $validPriorities = ['low', 'normal', 'high', 'critical'];
        if (!in_array($input['priority'], $validPriorities)) {
            $errors['priority'] = 'اولویت نامعتبر است';
        }
    }
    
    // Validate recipients exist
    if (!empty($input['recipients'])) {
        foreach ($input['recipients'] as $userId) {
            $user = Database::find('users', $userId);
            if (!$user) {
                $errors['recipients'] = "کاربر با شناسه {$userId} یافت نشد";
                break;
            }
        }
    }
    
    return ['valid' => empty($errors), 'errors' => $errors];
}

/**
 * Update user notification preferences
 */
function updateUserNotificationPreferences($userId, $preferences) {
    try {
        foreach ($preferences as $type => $settings) {
            $existingPreference = Database::queryOne("
                SELECT id FROM user_notification_preferences 
                WHERE user_id = :user_id AND notification_type = :type
            ", [
                'user_id' => $userId,
                'type' => $type
            ]);
            
            $preferenceData = [
                'user_id' => $userId,
                'notification_type' => $type,
                'realtime_enabled' => $settings['realtime_enabled'] ?? true,
                'email_enabled' => $settings['email_enabled'] ?? true,
                'sms_enabled' => $settings['sms_enabled'] ?? false,
                'push_enabled' => $settings['push_enabled'] ?? true,
                'min_priority' => $settings['min_priority'] ?? 'normal'
            ];
            
            if ($existingPreference) {
                Database::update('user_notification_preferences', $existingPreference['id'], $preferenceData);
            } else {
                Database::insert('user_notification_preferences', $preferenceData);
            }
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error updating notification preferences: " . $e->getMessage());
        return false;
    }
}

?>
