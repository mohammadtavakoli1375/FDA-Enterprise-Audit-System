<?php
declare(strict_types=1);

// Define DB_PATH before loading models
define('DB_PATH', dirname(__DIR__, 2) . '/database/');

require_once '../../backend/config.php';
require_once '../../backend/models/Pharmacy.php';
require_once '../../backend/utils/ErrorHandler.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API مدیریت داروخانه‌ها
 */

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

// راه‌اندازی error handler
ErrorHandler::init();

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $pharmacyModel = new Pharmacy();
    
    // لاگ درخواست API
    ErrorHandler::logApiRequest($method, '/api/pharmacies', $_REQUEST);
    
    switch ($method) {
        case 'GET':
            handleGetRequest($pharmacyModel);
            break;
            
        case 'POST':
            handlePostRequest($pharmacyModel);
            break;
            
        case 'PUT':
            handlePutRequest($pharmacyModel);
            break;
            
        case 'DELETE':
            handleDeleteRequest($pharmacyModel);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'ok' => false,
                'error' => 'METHOD_NOT_ALLOWED',
                'message' => 'متد درخواست مجاز نیست'
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
    
} catch (\Throwable $e) {
    ErrorHandler::logError($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR',
        'message' => 'خطای داخلی سرور'
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * مدیریت درخواست‌های GET
 */
function handleGetRequest($pharmacyModel) {
    try {
        // بررسی دسترسی - همه کاربران احراز هویت شده می‌توانند داروخانه‌ها را ببینند
        // $user = AuthMiddleware::authenticate(); // موقتاً غیرفعال برای تست
        
        $id = $_GET['id'] ?? null;
        
        if ($id) {
            // دریافت یک داروخانه
            $pharmacy = $pharmacyModel->getPharmacy($id);
            
            if ($pharmacy) {
                echo json_encode([
                    'ok' => true,
                    'data' => $pharmacy
                ], JSON_UNESCAPED_UNICODE);
            } else {
                http_response_code(404);
                echo json_encode([
                    'ok' => false,
                    'error' => 'NOT_FOUND',
                    'message' => 'داروخانه یافت نشد'
                ], JSON_UNESCAPED_UNICODE);
            }
            
        } else {
            // دریافت لیست داروخانه‌ها
            $result = $pharmacyModel->getAllPharmacies();
            
            // استخراج آرایه داروخانه‌ها از نتیجه
            $pharmacies = [];
            if (is_array($result) && isset($result['pharmacies'])) {
                $pharmacies = $result['pharmacies'];
            } elseif (is_array($result)) {
                $pharmacies = $result;
            }
            
            echo json_encode([
                'ok' => true,
                'pharmacies' => $pharmacies,
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => count($pharmacies),
                    'total' => count($pharmacies),
                    'total_pages' => 1
                ]
            ], JSON_UNESCAPED_UNICODE);
        }
        
    } catch (\Throwable $e) {
        ErrorHandler::logError('handleGetRequest error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => 'SERVER_ERROR',
            'message' => 'خطا در دریافت داده‌ها'
        ], JSON_UNESCAPED_UNICODE);
    }
}

/**
 * مدیریت درخواست‌های POST
 */
function handlePostRequest($pharmacyModel) {
    // بررسی دسترسی (فقط مدیر و بازرس)
    AuthMiddleware::authorize(['admin', 'inspector']);
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    // اعتبارسنجی ورودی‌ها
    $rules = [
        'name' => ['required' => true, 'type' => 'string', 'max_length' => 100],
        'license_number' => ['required' => true, 'type' => 'string', 'max_length' => 50],
        'owner_name' => ['required' => true, 'type' => 'string', 'max_length' => 100],
        'manager_name' => ['required' => true, 'type' => 'string', 'max_length' => 100],
        'address' => ['required' => true, 'type' => 'string', 'max_length' => 500],
        'city' => ['required' => true, 'type' => 'string', 'max_length' => 50],
        'phone' => ['required' => true, 'type' => 'string', 'max_length' => 20],
        'email' => ['type' => 'email', 'max_length' => 100]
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
    
    // ایجاد داروخانه
    $result = $pharmacyModel->create($data);
    
    if ($result['success']) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'داروخانه با موفقیت ثبت شد',
            'pharmacy' => $result['pharmacy']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در ثبت داروخانه',
            'errors' => $result['errors']
        ]);
    }
}

/**
 * مدیریت درخواست‌های PUT
 */
function handlePutRequest($pharmacyModel) {
    // بررسی دسترسی
    AuthMiddleware::authorize(['admin', 'inspector']);
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه داروخانه مورد نیاز است'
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
    
    // پاکسازی ورودی‌ها
    $data = AuthMiddleware::sanitizeInput($input);
    
    // به‌روزرسانی داروخانه
    $result = $pharmacyModel->updatePharmacy($id, $data);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'داروخانه با موفقیت به‌روزرسانی شد',
            'pharmacy' => $result['pharmacy']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در به‌روزرسانی داروخانه',
            'errors' => $result['errors']
        ]);
    }
}

/**
 * مدیریت درخواست‌های DELETE
 */
function handleDeleteRequest($pharmacyModel) {
    // بررسی دسترسی (فقط مدیر)
    AuthMiddleware::requireAdmin();
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه داروخانه مورد نیاز است'
        ]);
        return;
    }
    
    // حذف داروخانه
    $result = $pharmacyModel->deletePharmacy($id);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'داروخانه با موفقیت حذف شد'
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'داروخانه یافت نشد یا خطا در حذف'
        ]);
    }
}

?>
