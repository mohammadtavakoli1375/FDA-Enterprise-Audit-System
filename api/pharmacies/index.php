<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Pharmacy.php';
require_once '../../backend/middleware/Auth.php';

/**
 * API مدیریت داروخانه‌ها
 */

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $pharmacyModel = new Pharmacy();
    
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
function handleGetRequest($pharmacyModel) {
    // بررسی دسترسی - همه کاربران احراز هویت شده می‌توانند داروخانه‌ها را ببینند
    $user = AuthMiddleware::authenticate();
    
    // اگر کاربر عادی است، فقط داروخانه‌های فعال را نشان بده
    $showAll = in_array($user['role'], ['admin', 'inspector']);
    
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // دریافت یک داروخانه
        $pharmacy = $pharmacyModel->getPharmacy($id);
        
        if ($pharmacy) {
            echo json_encode([
                'success' => true,
                'pharmacy' => $pharmacy
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'داروخانه یافت نشد'
            ]);
        }
        
    } else {
        // دریافت لیست داروخانه‌ها
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        $search = $_GET['search'] ?? null;
        
        // فیلترها
        $filters = [];
        if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
        if (!empty($_GET['city'])) $filters['city'] = $_GET['city'];
        if (!empty($_GET['type'])) $filters['type'] = $_GET['type'];
        
        // اگر کاربر عادی است، فقط داروخانه‌های فعال را نشان بده
        if (!$showAll) {
            $filters['status'] = 'active';
        }
        
        if ($search) {
            // جستجو
            $pharmacies = $pharmacyModel->searchPharmacies($search, $filters);
            echo json_encode([
                'success' => true,
                'pharmacies' => $pharmacies,
                'total' => count($pharmacies)
            ]);
        } else {
            // دریافت همه
            $result = $pharmacyModel->getAllPharmacies($filters, $page, $limit);
            echo json_encode([
                'success' => true,
                'pharmacies' => $result['pharmacies'],
                'pagination' => $result['pagination']
            ]);
        }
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