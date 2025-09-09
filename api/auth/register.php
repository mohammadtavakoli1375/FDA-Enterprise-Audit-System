<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';

// فقط درخواست POST مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    $raw = file_get_contents('php://input') ?: '';
    // حذف BOM/NBSP/Whitespace نامرئی
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $raw = preg_replace('/\xC2\xA0/u', ' ', $raw); // NBSP → space
    $json = json_decode(trim($raw), true, 512, JSON_THROW_ON_ERROR);

    // اعتبارسنجی فیلدهای الزامی
    $required_fields = ['first_name', 'last_name', 'username', 'email', 'password', 'phone', 'national_id'];
    foreach ($required_fields as $field) {
        if (empty($json[$field])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'VALIDATION_FAILED', 'message' => "فیلد {$field} الزامی است"]);
            exit;
        }
    }

    $first_name = trim($json['first_name']);
    $last_name = trim($json['last_name']);
    $username = strtolower(trim($json['username']));
    $email = strtolower(trim($json['email']));
    $password = $json['password'];
    $phone = trim($json['phone']);
    $national_id = trim($json['national_id']);
    $role = $json['role'] ?? 'citizen';

    // اعتبارسنجی بیشتر
    if (strlen($password) < 6) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'VALIDATION_FAILED', 'message' => 'رمز عبور باید حداقل 6 کاراکتر باشد']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'VALIDATION_FAILED', 'message' => 'فرمت ایمیل صحیح نیست']);
        exit;
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'VALIDATION_FAILED', 'message' => 'نام کاربری فقط می‌تواند شامل حروف انگلیسی، اعداد و _ باشد']);
        exit;
    }

    if (!preg_match('/^[0-9]{10}$/', $national_id)) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'VALIDATION_FAILED', 'message' => 'کد ملی باید 10 رقم باشد']);
        exit;
    }
    
    $db = new JsonDatabase(DB_PATH);
    
    // بررسی تکراری بودن نام کاربری
    $existing_user = $db->getUserByLogin($username);
    if ($existing_user) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'USER_EXISTS', 'message' => 'نام کاربری قبلاً استفاده شده است']);
        exit;
    }

    // بررسی تکراری بودن ایمیل
    $existing_email = $db->getUserByLogin($email);
    if ($existing_email) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'EMAIL_EXISTS', 'message' => 'ایمیل قبلاً استفاده شده است']);
        exit;
    }

    // تولید ID یکتا
    $user_id = $role . '_' . time() . '_' . rand(100, 999);

    // ایجاد کاربر جدید
    $new_user = [
        'id' => $user_id,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'username' => $username,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'status' => 'active',
        'phone' => $phone,
        'national_id' => $national_id,
        'last_login' => null,
        'login_attempts' => 0,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];

    // ذخیره کاربر در دیتابیس
    $users = $db->read('users');
    $users[$user_id] = $new_user;
    $db->write('users', $users);

    echo json_encode([
        'ok' => true,
        'message' => 'ثبت نام با موفقیت انجام شد',
        'user_id' => $user_id
    ]);

} catch (JsonException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'INVALID_JSON', 'message' => 'فرمت JSON نامعتبر است']);
} catch (Exception $e) {
    error_log('Register error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'SERVER_ERROR', 'message' => 'خطای سرور']);
}
?>
