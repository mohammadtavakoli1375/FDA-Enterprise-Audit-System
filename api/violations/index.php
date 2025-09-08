<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Violation.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API مدیریت تخلفات
 */

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $violationModel = new Violation();
    
    switch ($method) {
        case 'GET':
            handleGetRequest($violationModel);
            break;
            
        case 'POST':
            handlePostRequest($violationModel);
            break;
            
        case 'PUT':
            handlePutRequest($violationModel);
            break;
            
        case 'DELETE':
            handleDeleteRequest($violationModel);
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
function handleGetRequest($violationModel) {
    // بررسی دسترسی
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    $id = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? null;
    
    if ($action === 'overdue') {
        // دریافت تخلفات منقضی شده
        $overdueViolations = $violationModel->getOverdueViolations();
        
        echo json_encode([
            'success' => true,
            'violations' => $overdueViolations,
            'total' => count($overdueViolations)
        ]);
        return;
    }
    
    if ($action === 'stats') {
        // دریافت آمار تخلفات
        $filters = [];
        if (!empty($_GET['pharmacy_id'])) $filters['pharmacy_id'] = $_GET['pharmacy_id'];
        if (!empty($_GET['severity'])) $filters['severity'] = $_GET['severity'];
        if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
        
        $stats = $violationModel->getStats($filters);
        
        echo json_encode([
            'success' => true,
            'stats' => $stats
        ]);
        return;
    }
    
    if ($id) {
        // دریافت یک تخلف
        $violation = $violationModel->getViolation($id);
        
        if ($violation) {
            echo json_encode([
                'success' => true,
                'violation' => $violation
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'تخلف یافت نشد'
            ]);
        }
        
    } else {
        // دریافت لیست تخلفات
        $page = intval($_GET['page'] ?? 1);
        $limit = intval($_GET['limit'] ?? 20);
        
        // فیلترها
        $filters = [];
        if (!empty($_GET['pharmacy_id'])) $filters['pharmacy_id'] = $_GET['pharmacy_id'];
        if (!empty($_GET['inspection_id'])) $filters['inspection_id'] = $_GET['inspection_id'];
        if (!empty($_GET['severity'])) $filters['severity'] = $_GET['severity'];
        if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
        if (!empty($_GET['type'])) $filters['type'] = $_GET['type'];
        
        $result = $violationModel->getAllViolations($filters, $page, $limit);
        echo json_encode([
            'success' => true,
            'violations' => $result['violations'],
            'pagination' => $result['pagination']
        ]);
    }
}

/**
 * مدیریت درخواست‌های POST
 */
function handlePostRequest($violationModel) {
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
            // ایجاد تخلف جدید
            $rules = [
                'pharmacy_id' => ['required' => true, 'type' => 'string'],
                'title' => ['required' => true, 'type' => 'string', 'max_length' => 200],
                'description' => ['required' => true, 'type' => 'string', 'max_length' => 2000],
                'type' => ['required' => true, 'type' => 'string'],
                'severity' => ['required' => true, 'type' => 'string'],
                'inspection_id' => ['type' => 'string']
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
            $data['reported_by'] = $user['user_id'];
            
            // ایجاد تخلف
            $result = $violationModel->create($data);
            
            if ($result['success']) {
                http_response_code(201);
                echo json_encode([
                    'success' => true,
                    'message' => 'تخلف با موفقیت ثبت شد',
                    'violation' => $result['violation']
                ]);
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'خطا در ثبت تخلف',
                    'errors' => $result['errors']
                ]);
            }
            break;
            
        case 'action':
            // اضافه کردن اقدام
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه تخلف مورد نیاز است'
                ]);
                return;
            }
            
            $action = $input['action'] ?? null;
            $description = $input['description'] ?? null;
            
            if (!$action || !$description) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'اقدام و توضیحات مورد نیاز است'
                ]);
                return;
            }
            
            $result = $violationModel->addAction($id, $user['user_id'], $action, $description);
            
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
                    'message' => 'شناسه تخلف مورد نیاز است'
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
            
            $uploadResult = handleFileUpload($_FILES['file'], 'violations');
            
            if ($uploadResult['success']) {
                $result = $violationModel->addAttachment($id, $uploadResult['file']);
                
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
function handlePutRequest($violationModel) {
    // بررسی دسترسی
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    $id = $_GET['id'] ?? null;
    $action = $_GET['action'] ?? 'update';
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه تخلف مورد نیاز است'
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
            // تغییر وضعیت تخلف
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
            
            $result = $violationModel->changeStatus($id, $status, $user['user_id'], $notes);
            break;
            
        case 'update':
        default:
            // به‌روزرسانی تخلف
            $data = AuthMiddleware::sanitizeInput($input);
            $result = $violationModel->updateViolation($id, $data);
            break;
    }
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => $result['message'] ?? 'تخلف با موفقیت به‌روزرسانی شد'
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['message'] ?? 'خطا در به‌روزرسانی تخلف'
        ]);
    }
}

/**
 * مدیریت درخواست‌های DELETE
 */
function handleDeleteRequest($violationModel) {
    // فقط مدیر می‌تواند تخلف حذف کند
    $user = AuthMiddleware::requireAdmin();
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه تخلف مورد نیاز است'
        ]);
        return;
    }
    
    // در واقع تخلف را حذف نمی‌کنیم، بلکه وضعیت آن را به بسته شده تغییر می‌دهیم
    $result = $violationModel->changeStatus($id, 'closed', $user['user_id'], 'تخلف توسط مدیر بسته شد');
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'تخلف با موفقیت بسته شد'
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'تخلف یافت نشد یا خطا در بستن'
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
