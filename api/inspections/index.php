<?php
declare(strict_types=1);

// Define DB_PATH before loading models
define('DB_PATH', dirname(__DIR__, 2) . '/database/');

require_once '../../backend/config.php';
require_once '../../backend/models/Inspection.php';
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
 * API مدیریت بازرسی‌ها
 */

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $inspectionModel = new Inspection();
    
    switch ($method) {
        case 'GET':
            handleGetRequest($inspectionModel);
            break;
            
        case 'POST':
            handlePostRequest($inspectionModel);
            break;
            
        case 'PUT':
            handlePutRequest($inspectionModel);
            break;
            
        case 'DELETE':
            handleDeleteRequest($inspectionModel);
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
function handleGetRequest($inspectionModel) {
    // بررسی دسترسی
    try {
        $user = AuthMiddleware::authenticate();
    } catch (Exception $e) {
        // اگر احراز هویت ناموفق بود، کاربر مهمان در نظر گرفته شود
        $user = ['role' => 'guest', 'user_id' => null];
    }
    
    // اگر کاربر عادی است، فقط بازرسی‌های تکمیل شده را نشان بده
    $showAll = in_array($user['role'], ['admin', 'inspector']); // فقط ادمین و بازرس همه را ببینند
    
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // دریافت یک بازرسی
        $inspection = $inspectionModel->getInspection($id);
        
        if ($inspection) {
            // بررسی دسترسی - موقتاً غیرفعال
            // if ($user['role'] === 'pharmacy_operator') {
            //     // اپراتور داروخانه فقط می‌تواند بازرسی‌های داروخانه خود را ببیند
            //     // این بخش نیاز به پیاده‌سازی ارتباط کاربر با داروخانه دارد
            // }
            
            echo json_encode([
                'success' => true,
                'inspection' => $inspection
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'بازرسی یافت نشد'
            ]);
        }
        
    } else {
        // دریافت لیست بازرسی‌ها
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        
        // فیلترها
        $filters = [];
        if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
        if (!empty($_GET['type'])) $filters['type'] = $_GET['type'];
        if (!empty($_GET['pharmacy_id'])) $filters['pharmacy_id'] = $_GET['pharmacy_id'];
        if (!empty($_GET['inspector_id'])) $filters['inspector_id'] = $_GET['inspector_id'];
        
        // فیلتر بر اساس نقش کاربر
        if ($user['role'] === 'inspector') {
            $filters['inspector_id'] = $user['user_id'];
        }
        
        // اگر کاربر عادی است، فقط بازرسی‌های تکمیل شده را نشان بده
        if (!$showAll) {
            $filters['status'] = 'completed';
        }
        
        $result = $inspectionModel->getAllInspections($filters, $page, $limit);
        echo json_encode([
            'success' => true,
            'inspections' => $result['inspections'],
            'pagination' => $result['pagination']
        ]);
    }
}

/**
 * مدیریت درخواست‌های POST
 */
function handlePostRequest($inspectionModel) {
    // بررسی دسترسی (فقط مدیر و بازرس)
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    $action = $_GET['action'] ?? 'create';
    $id = $_GET['id'] ?? null;
    
    // دریافت داده‌های ورودی
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        $input = $_POST;
    }
    
    switch ($action) {
        case 'create':
            // ایجاد بازرسی جدید
            $rules = [
                'pharmacy_id' => ['required' => true, 'type' => 'string'],
                'type' => ['required' => true, 'type' => 'string'],
                'scheduled_date' => ['required' => true, 'type' => 'string'],
                'scheduled_time' => ['type' => 'string']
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
            
            // ایجاد بازرسی
            $result = $inspectionModel->create($data);
            
            if ($result['success']) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'بازرسی با موفقیت ایجاد شد',
                    'inspection' => $result['inspection']
                ]);
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'خطا در ایجاد بازرسی',
                    'errors' => $result['errors']
                ]);
            }
            break;
            
        case 'start':
            // شروع بازرسی
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه بازرسی مورد نیاز است'
                ]);
                return;
            }
            
            $result = $inspectionModel->startInspection($id, $user['user_id']);
            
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
            break;
            
        case 'complete':
            // تکمیل بازرسی
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه بازرسی مورد نیاز است'
                ]);
                return;
            }
            
            $result = $inspectionModel->completeInspection($id, $input);
            
            if ($result['success']) {
                echo json_encode([
                    'success' => true,
                    'message' => $result['message'],
                    'score' => $result['score'],
                    'result' => $result['result']
                ]);
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
            break;
            
        case 'cancel':
            // لغو بازرسی
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه بازرسی مورد نیاز است'
                ]);
                return;
            }
            
            $reason = $input['reason'] ?? 'دلیل مشخص نشده';
            $result = $inspectionModel->cancelInspection($id, $reason);
            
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
            break;
            
        case 'attachment':
            // اضافه کردن پیوست
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه بازرسی مورد نیاز است'
                ]);
                return;
            }
            
            // مدیریت آپلود فایل
            if (!isset($_FILES['file'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'فایل مورد نیاز است'
                ]);
                return;
            }
            
            $uploadResult = handleFileUpload($_FILES['file'], 'inspections');
            
            if ($uploadResult['success']) {
                $result = $inspectionModel->addAttachment($id, $uploadResult['file']);
                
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
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => $uploadResult['message']
                ]);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'عملیات نامعتبر'
            ]);
            break;
    }
}

/**
 * مدیریت درخواست‌های PUT
 */
function handlePutRequest($inspectionModel) {
    // بررسی دسترسی
    AuthMiddleware::authorize(['admin', 'inspector']);
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه بازرسی مورد نیاز است'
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
    
    // به‌روزرسانی بازرسی
    $result = $inspectionModel->updateInspection($id, $data);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'بازرسی با موفقیت به‌روزرسانی شد',
            'inspection' => $result['inspection']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در به‌روزرسانی بازرسی',
            'errors' => $result['errors']
        ]);
    }
}

/**
 * مدیریت درخواست‌های DELETE
 */
function handleDeleteRequest($inspectionModel) {
    // فقط مدیر می‌تواند بازرسی حذف کند
    AuthMiddleware::requireAdmin();
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه بازرسی مورد نیاز است'
        ]);
        return;
    }
    
    // حذف بازرسی (در واقع لغو)
    $result = $inspectionModel->cancelInspection($id, 'حذف شده توسط مدیر');
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'بازرسی با موفقیت حذف شد'
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'بازرسی یافت نشد یا خطا در حذف'
        ]);
    }
}

/**
 * مدیریت آپلود فایل
 */
function handleFileUpload($file, $folder) {
    // بررسی خطاهای آپلود
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'خطا در آپلود فایل'];
    }
    
    // بررسی اندازه فایل
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'اندازه فایل بیش از حد مجاز است'];
    }
    
    // بررسی نوع فایل
    $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'نوع فایل مجاز نیست'];
    }
    
    // ایجاد نام فایل یکتا
    $fileName = uniqid() . '_' . time() . '.' . $fileExtension;
    $uploadPath = UPLOADS_PATH . $folder . '/';
    
    // ایجاد پوشه در صورت عدم وجود
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }
    
    $filePath = $uploadPath . $fileName;
    
    // انتقال فایل
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return [
            'success' => true,
            'file' => [
                'filename' => $file['name'],
                'path' => $folder . '/' . $fileName,
                'type' => $file['type'],
                'size' => $file['size']
            ]
        ];
    } else {
        return ['success' => false, 'message' => 'خطا در ذخیره فایل'];
    }
}

?>
