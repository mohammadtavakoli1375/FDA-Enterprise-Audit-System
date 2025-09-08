<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';

try {
    $raw = file_get_contents('php://input') ?: '';
    // حذف BOM/NBSP/Whitespace نامرئی
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $raw = preg_replace('/\xC2\xA0/u', ' ', $raw); // NBSP → space
    $json = json_decode(trim($raw), true, 512, JSON_THROW_ON_ERROR);

    $login = isset($json['login']) ? trim((string)$json['login']) :
             (isset($json['email']) ? trim((string)$json['email']) :
             (isset($json['username']) ? trim((string)$json['username']) : ''));

    $password = isset($json['password']) ? (string)$json['password'] : '';

    if ($login === '' || strlen($password) < 6) {
        http_response_code(422);
        echo json_encode(['ok'=>false,'error'=>'VALIDATION_FAILED']); exit;
    }

    // تشخیص ایمیل/یوزرنیم و نرمال‌سازی
    $isEmail = str_contains($login, '@');
    if ($isEmail) { $login = strtolower($login); } else { $login = strtolower($login); } // case-insensitive

    $db = new JsonDatabase(DB_PATH); // از config.php
    $user = $db->getUserByLogin($login); // باید هر دو حالت email/username را پوشش دهد

    if (!$user || empty($user['password']) || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['ok'=>false,'error'=>'INVALID_CREDENTIALS']); exit;
    }

    // تولید JWT Token
    require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
    $token = AuthMiddleware::generateToken($user);

    echo json_encode([
        'ok' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'] ?? null,
            'name' => ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''),
            'email' => $user['email'] ?? '',
            'username' => $user['username'] ?? '',
            'role' => $user['role'] ?? 'user'
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    error_log('Login error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'SERVER_ERROR']);
}
?>