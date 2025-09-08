<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Alert.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API مدیریت هشدارها
 */

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $alertModel = new Alert();
    
    switch ($method) {
        case 'GET':
            handleGetRequest($alertModel);
            break;
            
        case 'POST':
            handlePostRequest($alertModel);
            break;
            
        case 'PUT':
            handlePutRequest($alertModel);
            break;
            
        case 'DELETE':
            handleDeleteRequest($alertModel);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

/**
 * مدیریت درخواست‌های GET
 */
function handleGetRequest($alertModel) {
    // بررسی دسترسی
    $user = AuthMiddleware::authenticate();
    
    $id = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? null;
    
    if ($action === 'active') {
        // دریافت هشدارهای فعال
        $activeAlerts = $alertModel->getActiveAlerts($user['user_id']);
        
        echo json_encode([
            'success' => true,
            'alerts' => $activeAlerts,
            'total' => count($activeAlerts)
        ]);
        return;
    }
    
    if ($action === 'critical') {
        // دریافت هشدارهای بحرانی
        AuthMiddleware::authorize(['admin', 'inspector']);
        $criticalAlerts = $alertModel->getCriticalAlerts();
        
        echo json_encode([
            'success' => true,
            'alerts' => $criticalAlerts,
            'total' => count($criticalAlerts)
        ]);
        return;
    }
    
    if ($action === 'check') {
        // بررسی و ایجاد هشدارهای خودکار
        AuthMiddleware::requireAdmin();
        $autoAlerts = $alertModel->checkAndCreateAutoAlerts();
        
        echo json_encode([
            'success' => true,
            'message' => 'بررسی هشدارهای خودکار انجام شد',
            'created_alerts' => count($autoAlerts),
            'alerts' => $autoAlerts
        ]);
        return;
    }
    
    if ($id) {
        // دریافت یک هشدار
        $alert = $alertModel->getAlert($id);
        
        if ($alert) {
            // بررسی دسترسی به هشدار
            if (!canAccessAlert($user, $alert)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'دسترسی مجاز نیست'
                ]);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'alert' => $alert
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'هشدار یافت نشد'
            ]);
        }
        
    } else {
        // دریافت لیست هشدارها
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        
        // فیلترها
        $filters = [];
        if (!empty($_GET['type'])) $filters['type'] = $_GET['type'];
        if (!empty($_GET['priority'])) $filters['priority'] = $_GET['priority'];
        if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
        
        // محدودیت دسترسی برای کاربران عادی
        if (!in_array($user['role'], ['admin', 'inspector'])) {
            $filters['recipients'] = $user['user_id'];
        }
        
        $result = $alertModel->getAllAlerts($filters, $page, $limit);
        
        // فیلتر کردن هشدارها بر اساس دسترسی
        $result['alerts'] = array_filter($result['alerts'], function($alert) use ($user) {
            return canAccessAlert($user, $alert);
        });
        
        echo json_encode([
            'success' => true,
            'alerts' => array_values($result['alerts']),
            'pagination' => $result['pagination']
        ]);
    }
}

/**
 * مدیریت درخواست‌های POST
 */
function handlePostRequest($alertModel) {
    // بررسی دسترسی (فقط مدیر و بازرس)
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // اعتبارسنجی ورودی‌ها
    $rules = [
        'type' => ['required' => true, 'type' => 'string'],
        'priority' => ['required' => true, 'type' => 'string'],
        'title' => ['required' => true, 'type' => 'string', 'max_length' => 200],
        'message' => ['required' => true, 'type' => 'string', 'max_length' => 1000],
        'channels' => ['required' => true, 'type' => 'array'],
        'recipients' => ['type' => 'array']
    ];
    
    $errors = AuthMiddleware::validateInput($input, $rules);
    
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'داده‌های ورودی نامعتبر',
            'errors' => $errors
        ]);
        return;
    }
    
    // پاکسازی ورودی‌ها
    $data = AuthMiddleware::sanitizeInput($input);
    
    // ایجاد هشدار
    $result = $alertModel->createAlert($data);
    
    if ($result['success']) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'هشدار با موفقیت ایجاد شد',
            'alert' => $result['alert']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در ایجاد هشدار',
            'errors' => $result['errors']
        ]);
    }
}

/**
 * مدیریت درخواست‌های PUT
 */
function handlePutRequest($alertModel) {
    // بررسی دسترسی
    $user = AuthMiddleware::authenticate();
    
    $id = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? 'acknowledge';
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه هشدار مورد نیاز است'
        ]);
        return;
    }
    
    // بررسی وجود هشدار و دسترسی
    $alert = $alertModel->getAlert($id);
    if (!$alert) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'هشدار یافت نشد'
        ]);
        return;
    }
    
    if (!canAccessAlert($user, $alert)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'دسترسی مجاز نیست'
        ]);
        return;
    }
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    switch ($action) {
        case 'acknowledge':
            // تأیید هشدار
            $notes = $input['notes'] ?? null;
            $result = $alertModel->acknowledgeAlert($id, $user['user_id'], $notes);
            break;
            
        case 'resolve':
            // حل هشدار
            AuthMiddleware::authorize(['admin', 'inspector']);
            $resolution = $input['resolution'] ?? null;
            $result = $alertModel->resolveAlert($id, $user['user_id'], $resolution);
            break;
            
        case 'dismiss':
            // رد هشدار
            AuthMiddleware::authorize(['admin', 'inspector']);
            $reason = $input['reason'] ?? null;
            $result = $alertModel->dismissAlert($id, $user['user_id'], $reason);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'عملیات نامعتبر'
            ]);
            return;
    }
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => $result['message']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['message']
        ]);
    }
}

/**
 * مدیریت درخواست‌های DELETE
 */
function handleDeleteRequest($alertModel) {
    // فقط مدیر می‌تواند هشدار حذف کند
    $user = AuthMiddleware::requireAdmin();
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه هشدار مورد نیاز است'
        ]);
        return;
    }
    
    // در واقع هشدار را حذف نمی‌کنیم، بلکه آن را رد می‌کنیم
    $result = $alertModel->dismissAlert($id, $user['user_id'], 'حذف شده توسط مدیر');
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'هشدار با موفقیت حذف شد'
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'هشدار یافت نشد یا خطا در حذف'
        ]);
    }
}

/**
 * بررسی دسترسی به هشدار
 */
function canAccessAlert($user, $alert) {
    // مدیر و بازرس به همه هشدارها دسترسی دارند
    if (in_array($user['role'], ['admin', 'inspector'])) {
        return true;
    }
    
    // سایر کاربران فقط به هشدارهای مخصوص خود دسترسی دارند
    return empty($alert['recipients']) || in_array($user['user_id'], $alert['recipients']);
}

/**
 * ترجمه نوع هشدار
 */
function translateAlertType($type) {
    $translations = [
        'violation_overdue' => 'تخلف منقضی شده',
        'inspection_due' => 'بازرسی سررسید',
        'license_expiry' => 'انقضای مجوز',
        'complaint_urgent' => 'شکایت فوری',
        'system_maintenance' => 'تعمیرات سیستم',
        'security_breach' => 'نقض امنیت',
        'data_backup' => 'پشتیبان‌گیری داده‌ها',
        'custom' => 'سفارشی'
    ];
    
    return $translations[$type] ?? $type;
}

/**
 * ترجمه اولویت هشدار
 */
function translateAlertPriority($priority) {
    $translations = [
        'low' => 'کم',
        'medium' => 'متوسط',
        'high' => 'بالا',
        'critical' => 'بحرانی'
    ];
    
    return $translations[$priority] ?? $priority;
}

/**
 * ترجمه وضعیت هشدار
 */
function translateAlertStatus($status) {
    $translations = [
        'active' => 'فعال',
        'acknowledged' => 'تأیید شده',
        'resolved' => 'حل شده',
        'dismissed' => 'رد شده'
    ];
    
    return $translations[$status] ?? $status;
}

?>
