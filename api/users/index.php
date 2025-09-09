<?php
// تنظیم headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// پاسخ به OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../../backend/config.php';
require_once '../../backend/models/User.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once '../../backend/utils/ErrorHandler.php';

/**
 * API مدیریت کاربران
 */

try {
    // بررسی احراز هویت
    $user = AuthMiddleware::authenticate();
    
    // RBAC check: only admin can access users
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'users.view')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'ACCESS_DENIED']);
        exit;
    }
    
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'احراز هویت ناموفق']);
        exit;
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $userModel = new User();

    switch ($method) {
        case 'GET':
            // دریافت لیست کاربران
            $users = $userModel->getAllUsers();
            
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'data' => $users,
                'count' => count($users)
            ]);
            break;
            
        case 'POST':
            // ایجاد کاربر جدید (فقط برای ادمین)
            if ($user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode([
                    'ok' => false,
                    'error' => 'ACCESS_DENIED',
                    'message' => 'دسترسی غیرمجاز'
                ]);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // بررسی صحت JSON
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'INVALID_JSON',
                    'message' => 'فرمت JSON نامعتبر است'
                ]);
                exit;
            }
            
            if (!$input) {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'MISSING_DATA',
                    'message' => 'داده‌های ورودی الزامی است'
                ]);
                exit;
            }
            
            // اعتبارسنجی ورودی
            $required = ['first_name', 'last_name', 'username', 'email', 'password', 'role'];
            foreach ($required as $field) {
                if (!isset($input[$field]) || trim($input[$field]) === '') {
                    http_response_code(400);
                    echo json_encode(['error' => "فیلد {$field} الزامی است"]);
                    exit;
                }
            }
            
            // اعتبارسنجی فرمت ایمیل
            if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['error' => 'فرمت ایمیل نامعتبر است']);
                exit;
            }
            
            // اعتبارسنجی نقش کاربر
            $validRoles = ['admin', 'inspector', 'user'];
            if (!in_array($input['role'], $validRoles)) {
                http_response_code(400);
                echo json_encode(['error' => 'نقش کاربر نامعتبر است']);
                exit;
            }
            
            // اعتبارسنجی طول رمز عبور
            if (strlen($input['password']) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'رمز عبور باید حداقل 6 کاراکتر باشد']);
                exit;
            }
            
            // اعتبارسنجی وضعیت (در صورت ارسال)
            if (isset($input['status'])) {
                $validStatuses = ['active', 'inactive'];
                if (!in_array($input['status'], $validStatuses)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'وضعیت کاربر نامعتبر است']);
                    exit;
                }
            }
            
            // بررسی یکتا بودن نام کاربری و ایمیل
            $existingUsers = $userModel->getAllUsers();
            
            foreach ($existingUsers as $existingUser) {
                if ($existingUser['username'] === $input['username']) {
                    http_response_code(400);
                    echo json_encode(['error' => 'نام کاربری قبلاً استفاده شده است']);
                    exit;
                }
                
                if ($existingUser['email'] === $input['email']) {
                    http_response_code(400);
                    echo json_encode(['error' => 'ایمیل قبلاً استفاده شده است']);
                    exit;
                }
            }
            
            // تولید شناسه یکتا
            $rolePrefix = [
                'admin' => 'admin',
                'inspector' => 'inspector',
                'user' => 'user'
            ];
            
            $prefix = $rolePrefix[$input['role']] ?? 'user';
            $maxNumber = 0;
            
            foreach ($existingUsers as $existingUser) {
                if (strpos($existingUser['id'], $prefix . '_') === 0) {
                    $number = (int)str_replace($prefix . '_', '', $existingUser['id']);
                    if ($number > $maxNumber) {
                        $maxNumber = $number;
                    }
                }
            }
            
            $newId = $prefix . '_' . str_pad($maxNumber + 1, 3, '0', STR_PAD_LEFT);
            
            // آماده‌سازی داده‌های کاربر
            $userData = [
                'id' => $newId,
                'first_name' => $input['first_name'],
                'last_name' => $input['last_name'],
                'username' => $input['username'],
                'email' => $input['email'],
                'password' => $input['password'], // User model will hash it
                'role' => $input['role'],
                'phone' => $input['phone'] ?? '',
                'national_id' => $input['national_id'] ?? '',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $result = $userModel->register($userData);
            
            if ($result['success']) {
                http_response_code(201);
                echo json_encode([
                    'message' => 'کاربر با موفقیت ایجاد شد',
                    'user' => $result['user']
                ]);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'خطا در ایجاد کاربر']);
            }
            break;
            
        case 'PUT':
            // به‌روزرسانی کاربر (فقط برای ادمین یا خود کاربر)
            $pathInfo = $_SERVER['PATH_INFO'] ?? $_SERVER['REQUEST_URI'] ?? '';
            
            // استخراج userId از URL
            $userId = null;
            if (preg_match('/\/users\/([^\/?]+)/', $pathInfo, $matches)) {
                $userId = $matches[1];
            }
            
            if (!$userId || trim($userId) === '') {
                http_response_code(400);
                echo json_encode(['error' => 'شناسه کاربر الزامی است']);
                exit;
            }
            
            // بررسی دسترسی
            if ($user['role'] !== 'admin' && $user['id'] !== $userId) {
                http_response_code(403);
                echo json_encode(['error' => 'دسترسی غیرمجاز']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // بررسی صحت JSON
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode(['error' => 'فرمت JSON نامعتبر است']);
                exit;
            }
            
            if (!$input) {
                http_response_code(400);
                echo json_encode(['error' => 'داده‌های ورودی الزامی است']);
                exit;
            }
            
            $existingUser = $userModel->getUser($userId);
            
            if (!$existingUser) {
                http_response_code(404);
                echo json_encode(['error' => 'کاربر یافت نشد']);
                exit;
            }
            
            // آماده‌سازی داده‌های به‌روزرسانی
            $updateData = $existingUser;
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            
            // فیلدهای قابل به‌روزرسانی
            $allowedFields = ['first_name', 'last_name', 'email', 'phone', 'national_id'];
            
            // ادمین می‌تواند role و status را نیز تغییر دهد
            if ($user['role'] === 'admin') {
                $allowedFields[] = 'role';
                $allowedFields[] = 'status';
            }
            
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    // اعتبارسنجی ایمیل
                    if ($field === 'email' && !filter_var($input[$field], FILTER_VALIDATE_EMAIL)) {
                        http_response_code(400);
                        echo json_encode(['error' => 'فرمت ایمیل نامعتبر است']);
                        exit;
                    }
                    
                    // اعتبارسنجی نقش کاربر
                    if ($field === 'role') {
                        $validRoles = ['admin', 'inspector', 'user'];
                        if (!in_array($input[$field], $validRoles)) {
                            http_response_code(400);
                            echo json_encode(['error' => 'نقش کاربر نامعتبر است']);
                            exit;
                        }
                    }
                    
                    // اعتبارسنجی وضعیت
                    if ($field === 'status') {
                        $validStatuses = ['active', 'inactive'];
                        if (!in_array($input[$field], $validStatuses)) {
                            http_response_code(400);
                            echo json_encode(['error' => 'وضعیت کاربر نامعتبر است']);
                            exit;
                        }
                    }
                    
                    $updateData[$field] = trim($input[$field]);
                }
            }
            
            // تغییر رمز عبور
            if (!empty($input['password'])) {
                if (strlen($input['password']) < 6) {
                    http_response_code(400);
                    echo json_encode(['error' => 'رمز عبور باید حداقل 6 کاراکتر باشد']);
                    exit;
                }
                $updateData['password'] = password_hash($input['password'], PASSWORD_DEFAULT);
            }
            
            $result = $userModel->updateUser($userId, $updateData);
            
            if ($result['success']) {
                http_response_code(200);
                echo json_encode([
                    'message' => 'کاربر با موفقیت به‌روزرسانی شد',
                    'user' => $result['user']
                ]);
            } else {
                http_response_code(500);
                $errorMessage = isset($result['errors']) ? implode(', ', $result['errors']) : 'خطا در به‌روزرسانی کاربر';
                echo json_encode(['error' => $errorMessage]);
            }
            break;
            
        case 'DELETE':
            // حذف کاربر (فقط برای ادمین)
            if ($user['role'] !== 'admin') {
                http_response_code(403);
                echo json_encode(['error' => 'دسترسی غیرمجاز']);
                exit;
            }
            
            $pathInfo = $_SERVER['PATH_INFO'] ?? $_SERVER['REQUEST_URI'] ?? '';
            
            // استخراج userId از URL
            $userId = null;
            if (preg_match('/\/users\/([^\/?]+)/', $pathInfo, $matches)) {
                $userId = $matches[1];
            }
            
            if (!$userId || trim($userId) === '') {
                http_response_code(400);
                echo json_encode(['error' => 'شناسه کاربر الزامی است']);
                exit;
            }
            
            // جلوگیری از حذف خود ادمین
            if ($user['id'] === $userId) {
                http_response_code(400);
                echo json_encode(['error' => 'نمی‌توانید خودتان را حذف کنید']);
                exit;
            }
            
            if ($userModel->deleteUser($userId)) {
                http_response_code(200);
                echo json_encode(['message' => 'کاربر با موفقیت حذف شد']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'خطا در حذف کاربر']);
            }
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'ok' => false,
                'error' => 'METHOD_NOT_ALLOWED',
                'message' => 'متد غیرمجاز'
            ]);
            break;
    }
    
} catch (Exception $e) {
    // لاگ‌گیری دقیق خطا
    error_log('Users API Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    error_log('Stack trace: ' . $e->getTraceAsString());
    
    // بررسی نوع خطا برای پاسخ مناسب
    if (strpos($e->getMessage(), 'Authentication') !== false) {
        http_response_code(401);
        echo json_encode([
            'ok' => false,
            'error' => 'AUTHENTICATION_FAILED',
            'message' => 'احراز هویت ناموفق'
        ]);
    } elseif (strpos($e->getMessage(), 'Permission') !== false || strpos($e->getMessage(), 'Access') !== false) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED',
            'message' => 'دسترسی مجاز نیست'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => 'SERVER_ERROR',
            'message' => 'خطای داخلی سرور',
            'debug' => DEBUG_MODE ? $e->getMessage() : null
        ]);
    }
}
?>
