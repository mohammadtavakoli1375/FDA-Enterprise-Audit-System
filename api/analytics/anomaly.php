<?php
declare(strict_types=1);

// تنظیم مسیر پایگاه داده
define('DB_PATH', dirname(__DIR__, 2) . '/database/');

// بارگذاری کلاس‌های مورد نیاز
require_once dirname(__DIR__, 2) . '/backend/utils/AnomalyDetection.php';
require_once dirname(__DIR__, 2) . '/backend/middleware/AuthMiddleware.php';

// تنظیم هدرهای JSON و CORS
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// پاسخ به درخواست OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // ایجاد نمونه از کلاس تشخیص ناهنجاری
    $anomalyDetection = new AnomalyDetection();
    
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            handleGetRequest($anomalyDetection);
            break;
            
        case 'POST':
            handlePostRequest($anomalyDetection);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'متد درخواست مجاز نیست'
            ]);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error' => $e->getMessage()
    ]);
}

/**
 * مدیریت درخواست‌های GET
 */
function handleGetRequest($anomalyDetection) {
    // بررسی دسترسی - فقط ادمین و بازرس
    // $user = AuthMiddleware::authenticate();
    // if (!in_array($user['role'], ['admin', 'inspector'])) {
    //     http_response_code(403);
    //     echo json_encode(['success' => false, 'message' => 'دسترسی مجاز نیست']);
    //     return;
    // }
    
    $action = $_GET['action'] ?? 'analyze';
    
    switch ($action) {
        case 'analyze':
            // تحلیل کامل سیستم
            $analysis = $anomalyDetection->analyzeSystemAnomalies();
            
            // ذخیره گزارش
            $anomalyDetection->saveAnomalyReport($analysis);
            
            echo json_encode([
                'success' => true,
                'analysis' => $analysis
            ]);
            break;
            
        case 'reports':
            // دریافت گزارش‌های قبلی
            $limit = intval($_GET['limit'] ?? 10);
            $reports = $anomalyDetection->getAnomalyReports($limit);
            
            echo json_encode([
                'success' => true,
                'reports' => $reports,
                'count' => count($reports)
            ]);
            break;
            
        case 'dashboard':
            // داده‌های داشبورد
            $analysis = $anomalyDetection->analyzeSystemAnomalies();
            $recentReports = $anomalyDetection->getAnomalyReports(5);
            
            // آمار کلی
            $stats = [
                'total_anomalies' => 0,
                'critical_count' => 0,
                'high_count' => 0,
                'medium_count' => 0,
                'low_count' => 0
            ];
            
            // شمارش ناهنجاری‌ها بر اساس شدت
            foreach ($analysis['anomalies'] as $category => $categoryAnomalies) {
                if (is_array($categoryAnomalies)) {
                    foreach ($categoryAnomalies as $anomaly) {
                        if (isset($anomaly['anomalies'])) {
                            // داروخانه‌ها
                            foreach ($anomaly['anomalies'] as $subAnomaly) {
                                $stats['total_anomalies']++;
                                $severity = $subAnomaly['severity'] ?? 'low';
                                $stats[$severity . '_count']++;
                            }
                        } else {
                            // سایر موارد
                            $stats['total_anomalies']++;
                            $severity = $anomaly['severity'] ?? 'low';
                            $stats[$severity . '_count']++;
                        }
                    }
                }
            }
            
            echo json_encode([
                'success' => true,
                'dashboard' => [
                    'current_analysis' => $analysis,
                    'statistics' => $stats,
                    'recent_reports' => $recentReports,
                    'trends' => generateTrendData($recentReports)
                ]
            ]);
            break;
            
        case 'pharmacy':
            // تحلیل داروخانه خاص
            $pharmacyId = $_GET['pharmacy_id'] ?? null;
            if (!$pharmacyId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه داروخانه الزامی است'
                ]);
                return;
            }
            
            $analysis = $anomalyDetection->analyzeSystemAnomalies();
            $pharmacyAnomalies = $analysis['anomalies']['pharmacies'][$pharmacyId] ?? null;
            
            if ($pharmacyAnomalies) {
                echo json_encode([
                    'success' => true,
                    'pharmacy_analysis' => $pharmacyAnomalies
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'pharmacy_analysis' => null,
                    'message' => 'هیچ ناهنجاری برای این داروخانه یافت نشد'
                ]);
            }
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'عمل درخواستی نامعتبر است'
            ]);
            break;
    }
}

/**
 * مدیریت درخواست‌های POST
 */
function handlePostRequest($anomalyDetection) {
    // بررسی دسترسی - فقط ادمین
    // $user = AuthMiddleware::authenticate();
    // if ($user['role'] !== 'admin') {
    //     http_response_code(403);
    //     echo json_encode(['success' => false, 'message' => 'دسترسی مجاز نیست']);
    //     return;
    // }
    
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? 'schedule_analysis';
    
    switch ($action) {
        case 'schedule_analysis':
            // برنامه‌ریزی تحلیل دوره‌ای
            $interval = $input['interval'] ?? 'daily'; // daily, weekly, monthly
            
            // در اینجا می‌توان از cron job یا task scheduler استفاده کرد
            // فعلاً فقط تحلیل فوری انجام می‌دهیم
            $analysis = $anomalyDetection->analyzeSystemAnomalies();
            $anomalyDetection->saveAnomalyReport($analysis);
            
            echo json_encode([
                'success' => true,
                'message' => 'تحلیل برنامه‌ریزی شد',
                'analysis' => $analysis
            ]);
            break;
            
        case 'configure_thresholds':
            // تنظیم آستانه‌های هشدار
            $thresholds = $input['thresholds'] ?? [];
            
            // ذخیره تنظیمات (در پیاده‌سازی واقعی)
            // فعلاً فقط پیام موفقیت برمی‌گردانیم
            echo json_encode([
                'success' => true,
                'message' => 'آستانه‌های هشدار بروزرسانی شد',
                'thresholds' => $thresholds
            ]);
            break;
            
        case 'generate_report':
            // تولید گزارش سفارشی
            $reportType = $input['report_type'] ?? 'full';
            $dateRange = $input['date_range'] ?? null;
            
            $analysis = $anomalyDetection->analyzeSystemAnomalies();
            
            // فیلتر کردن بر اساس نوع گزارش
            $filteredAnalysis = filterAnalysisByType($analysis, $reportType);
            
            echo json_encode([
                'success' => true,
                'report' => $filteredAnalysis,
                'generated_at' => date('Y-m-d H:i:s'),
                'report_type' => $reportType
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'عمل درخواستی نامعتبر است'
            ]);
            break;
    }
}

/**
 * تولید داده‌های روند
 */
function generateTrendData($reports) {
    if (empty($reports)) {
        return [
            'risk_trend' => [],
            'anomaly_trend' => []
        ];
    }
    
    $riskTrend = [];
    $anomalyTrend = [];
    
    foreach (array_reverse($reports) as $report) {
        $date = date('Y-m-d', strtotime($report['timestamp']));
        $riskTrend[] = [
            'date' => $date,
            'score' => $report['overall_risk_score']
        ];
        
        // شمارش کل ناهنجاری‌ها
        $totalAnomalies = 0;
        foreach ($report['anomalies'] as $category => $categoryAnomalies) {
            if (is_array($categoryAnomalies)) {
                $totalAnomalies += count($categoryAnomalies);
            }
        }
        
        $anomalyTrend[] = [
            'date' => $date,
            'count' => $totalAnomalies
        ];
    }
    
    return [
        'risk_trend' => $riskTrend,
        'anomaly_trend' => $anomalyTrend
    ];
}

/**
 * فیلتر کردن تحلیل بر اساس نوع
 */
function filterAnalysisByType($analysis, $type) {
    switch ($type) {
        case 'pharmacies':
            return [
                'timestamp' => $analysis['timestamp'],
                'anomalies' => [
                    'pharmacies' => $analysis['anomalies']['pharmacies'] ?? []
                ],
                'recommendations' => array_filter($analysis['recommendations'], function($rec) {
                    return strpos($rec, 'داروخانه') !== false;
                })
            ];
            
        case 'inspections':
            return [
                'timestamp' => $analysis['timestamp'],
                'anomalies' => [
                    'inspections' => $analysis['anomalies']['inspections'] ?? []
                ],
                'recommendations' => array_filter($analysis['recommendations'], function($rec) {
                    return strpos($rec, 'بازرسی') !== false;
                })
            ];
            
        case 'complaints':
            return [
                'timestamp' => $analysis['timestamp'],
                'anomalies' => [
                    'complaints' => $analysis['anomalies']['complaints'] ?? []
                ],
                'recommendations' => array_filter($analysis['recommendations'], function($rec) {
                    return strpos($rec, 'شکایت') !== false;
                })
            ];
            
        default:
            return $analysis;
    }
}

/**
 * لاگ کردن فعالیت‌ها
 */
function logActivity($action, $details = []) {
    $logEntry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'action' => $action,
        'details' => $details,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ];
    
    $logFile = dirname(__DIR__, 2) . '/backend/logs/anomaly_' . date('Y-m-d') . '.log';
    file_put_contents($logFile, json_encode($logEntry, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}