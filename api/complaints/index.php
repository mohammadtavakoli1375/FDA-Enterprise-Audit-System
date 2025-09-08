<?php
declare(strict_types=1);

// Define DB_PATH before loading models
define('DB_PATH', dirname(__DIR__, 2) . '/database/');

require_once '../../backend/config.php';
require_once '../../backend/models/Complaint.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

// تنظیم header برای JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// مدیریت OPTIONS request برای CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * API مدیریت شکایات مردمی
 */

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $complaintModel = new Complaint();
    
    switch ($method) {
        case 'GET':
            handleGetRequest($complaintModel);
            break;
            
        case 'POST':
            handlePostRequest($complaintModel);
            break;
            
        case 'PUT':
            handlePutRequest($complaintModel);
            break;
            
        case 'DELETE':
            handleDeleteRequest($complaintModel);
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
function handleGetRequest($complaintModel) {
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // بررسی دسترسی برای مشاهده جزئیات - موقتاً غیرفعال
        // $user = AuthMiddleware::requireUser();
        
        // دریافت یک شکایت
        $complaint = $complaintModel->getComplaint($id);
        
        if ($complaint) {
            // بررسی دسترسی - موقتاً غیرفعال
            // if ($user['role'] === 'citizen' && 
            //     (!isset($complaint['complainant_email']) || $complaint['complainant_email'] !== $user['email'])) {
            //     http_response_code(403);
            //     echo json_encode([
            //         'success' => false,
            //         'message' => 'دسترسی مجاز نیست'
            //     ]);
            //     return;
            // }
            
            echo json_encode([
                'success' => true,
                'complaint' => $complaint
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'شکایت یافت نشد'
            ]);
        }
        
    } else {
        // بررسی دسترسی برای مشاهده لیست - موقتاً غیرفعال
        // $user = AuthMiddleware::authenticate();
        
        // اگر کاربر عادی است، فقط شکایات حل شده را نشان بده
        $showAll = true; // موقتاً همه را نشان بده
        
        // دریافت لیست شکایات
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        $search = $_GET['search'] ?? null;
        
        // فیلترها
        $filters = [];
        if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
        if (!empty($_GET['category'])) $filters['category'] = $_GET['category'];
        if (!empty($_GET['priority'])) $filters['priority'] = $_GET['priority'];
        if (!empty($_GET['pharmacy_id'])) $filters['pharmacy_id'] = $_GET['pharmacy_id'];
        
        // اگر کاربر عادی است، فقط شکایات خودش را نشان بده - موقتاً غیرفعال
        // if ($user['role'] === 'user') {
        //     $filters['user_id'] = $user['user_id'];
        // }
        
        if ($search) {
            // جستجو
            $complaints = $complaintModel->searchComplaints($search, $filters);
            echo json_encode([
                'success' => true,
                'complaints' => $complaints,
                'total' => count($complaints)
            ]);
        } else {
            // دریافت همه
            $result = $complaintModel->getAllComplaints($filters, $page, $limit);
            echo json_encode([
                'success' => true,
                'complaints' => $result['complaints'],
                'pagination' => $result['pagination']
            ]);
        }
    }
}

/**
 * مدیریت درخواست‌های POST
 */
function handlePostRequest($complaintModel) {
    // محدودیت نرخ درخواست
    AuthMiddleware::rateLimit(5, 300); // 5 شکایت در 5 دقیقه
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // اعتبارسنجی ورودی‌ها
    $rules = [
        'subject' => ['required' => true, 'type' => 'string', 'max_length' => 200],
        'description' => ['required' => true, 'type' => 'string', 'max_length' => 2000],
        'category' => ['required' => true, 'type' => 'string'],
        'pharmacy_id' => ['type' => 'string'],
        'pharmacy_name' => ['type' => 'string', 'max_length' => 100],
        'incident_date' => ['type' => 'string']
    ];
    
    // اگر شکایت ناشناس نیست، فیلدهای اضافی الزامی هستند
    if (!isset($input['is_anonymous']) || !$input['is_anonymous']) {
        $rules['complainant_name'] = ['required' => true, 'type' => 'string', 'max_length' => 100];
        $rules['complainant_phone'] = ['type' => 'string', 'max_length' => 15];
        $rules['complainant_email'] = ['type' => 'email', 'max_length' => 100];
    }
    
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
    
    // ثبت شکایت
    $result = $complaintModel->create($data);
    
    if ($result['success']) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'شکایت با موفقیت ثبت شد',
            'complaint' => $result['complaint'],
            'tracking_code' => $result['tracking_code']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در ثبت شکایت',
            'errors' => $result['errors']
        ]);
    }
}

/**
 * مدیریت درخواست‌های PUT
 */
function handlePutRequest($complaintModel) {
    // بررسی دسترسی
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    $id = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? 'update';
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه شکایت مورد نیاز است'
        ]);
        return;
    }
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'داده‌های ورودی مورد نیاز است'
        ]);
        return;
    }
    
    switch ($action) {
        case 'status':
            // تغییر وضعیت شکایت
            $status = $input['status'] ?? null;
            $notes = $input['notes'] ?? null;
            
            if (!$status) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'وضعیت جدید مورد نیاز است'
                ]);
                return;
            }
            
            $result = $complaintModel->updateStatus($id, $status, $user['user_id'], $notes);
            break;
            
        case 'assign':
            // اختصاص شکایت
            $assignedTo = $input['assigned_to'] ?? null;
            
            if (!$assignedTo) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'کاربر مقصد مورد نیاز است'
                ]);
                return;
            }
            
            $result = $complaintModel->assignComplaint($id, $assignedTo, $user['user_id']);
            break;
            
        case 'response':
            // اضافه کردن پاسخ
            $message = $input['message'] ?? null;
            
            if (!$message) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'متن پاسخ مورد نیاز است'
                ]);
                return;
            }
            
            $result = $complaintModel->addResponse($id, $user['user_id'], $message);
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
function handleDeleteRequest($complaintModel) {
    // فقط مدیر می‌تواند شکایت حذف کند
    AuthMiddleware::requireAdmin();
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه شکایت مورد نیاز است'
        ]);
        return;
    }
    
    // حذف شکایت (در واقع تغییر وضعیت به حذف شده)
    $user = AuthMiddleware::requireAdmin(); // Get the admin user data from the middleware
    $result = $complaintModel->updateStatus($id, 'deleted', $user['user_id'], 'شکایت توسط مدیر حذف شد');
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'شکایت با موفقیت حذف شد'
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'شکایت یافت نشد یا خطا در حذف'
        ]);
    }
}

?>
