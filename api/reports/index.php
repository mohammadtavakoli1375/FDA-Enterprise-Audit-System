<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Database.php';
require_once '../../backend/models/Pharmacy.php';
require_once '../../backend/models/Inspection.php';
require_once '../../backend/models/Violation.php';
require_once '../../backend/models/Complaint.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API گزارش‌گیری - مسیریابی
 */

// بررسی احراز هویت
$authResult = AuthMiddleware::authenticate();
if (!$authResult['success']) {
    http_response_code(401);
    echo json_encode($authResult);
    exit;
}

$user = $authResult['user'];

// تعیین عملیات بر اساس METHOD و PATH
$method = $_SERVER['REQUEST_METHOD'];
$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$segments = explode('/', trim($pathInfo, '/'));
$action = end($segments);

// مسیریابی به فایل‌های مختلف
switch ($action) {
    case 'dashboard':
        include 'dashboard.php';
        break;
        
    default:
        // نمایش اطلاعات API های گزارش‌گیری
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'API گزارش‌گیری',
            'endpoints' => [
                'GET /api/reports/dashboard' => 'داشبورد مدیریتی و آمار کلی'
            ]
        ]);
        break;
}
?>
