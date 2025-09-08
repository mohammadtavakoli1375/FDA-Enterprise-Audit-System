<?php
require_once '../../backend/config.php';
require_once '../../backend/models/User.php';
require_once '../../backend/utils/JWT.php';
require_once '../../backend/middleware/AuthMiddleware.php';

/**
 * API احراز هویت - مسیریابی
 */

// تعیین عملیات بر اساس METHOD و PATH
$method = $_SERVER['REQUEST_METHOD'];
$pathInfo = $_SERVER['PATH_INFO'] ?? '';
$segments = explode('/', trim($pathInfo, '/'));
$action = end($segments);

// مسیریابی به فایل‌های مختلف
switch ($action) {
    case 'login':
        include 'login.php';
        break;
        
    case 'register':
        include 'register.php';
        break;
        
    case 'refresh':
        include 'refresh.php';
        break;
        
    case 'logout':
        include 'logout.php';
        break;
        
    default:
        // نمایش اطلاعات API های احراز هویت
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'API احراز هویت',
            'endpoints' => [
                'POST /api/auth/login' => 'ورود کاربر',
                'POST /api/auth/register' => 'ثبت نام کاربر',
                'POST /api/auth/refresh' => 'تجدید توکن',
                'POST /api/auth/logout' => 'خروج کاربر'
            ]
        ]);
        break;
}
?>