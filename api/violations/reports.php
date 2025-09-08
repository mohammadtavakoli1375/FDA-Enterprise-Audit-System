<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Violation.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API گزارش‌گیری تخلفات
 */

try {
    // بررسی دسترسی
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    $violationModel = new Violation();
    $action = $_GET['action'] ?? 'summary';
    
    switch ($action) {
        case 'summary':
            generateSummaryReport($violationModel);
            break;
            
        case 'detailed':
            generateDetailedReport($violationModel);
            break;
            
        case 'trends':
            generateTrendsReport($violationModel);
            break;
            
        case 'pharmacy':
            generatePharmacyReport($violationModel);
            break;
            
        case 'export':
            exportViolationsData($violationModel);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'نوع گزارش نامعتبر است'
            ]);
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
 * گزارش خلاصه تخلفات
 */
function generateSummaryReport($violationModel) {
    $filters = [];
    
    // اعمال فیلترهای زمانی
    if (!empty($_GET['from_date'])) {
        $filters['from_date'] = $_GET['from_date'];
    }
    if (!empty($_GET['to_date'])) {
        $filters['to_date'] = $_GET['to_date'];
    }
    
    // دریافت آمار کلی
    $stats = $violationModel->getStats($filters);
    
    // دریافت تخلفات منقضی شده
    $overdueViolations = $violationModel->getOverdueViolations();
    
    // محاسبه نرخ حل شدن
    $resolutionRate = 0;
    if ($stats['total'] > 0) {
        $resolved = $stats['resolved'] + $stats['closed'];
        $resolutionRate = round(($resolved / $stats['total']) * 100, 2);
    }
    
    // تخلفات بحرانی باز
    $criticalOpen = array_filter($violationModel->getAllViolations(['severity' => 'critical', 'status' => 'open'])['violations']);
    
    $report = [
        'period' => [
            'from' => $filters['from_date'] ?? 'ابتدا',
            'to' => $filters['to_date'] ?? 'امروز'
        ],
        'overview' => [
            'total_violations' => $stats['total'],
            'open_violations' => $stats['open'],
            'in_progress_violations' => $stats['in_progress'],
            'resolved_violations' => $stats['resolved'],
            'closed_violations' => $stats['closed'],
            'overdue_violations' => count($overdueViolations),
            'resolution_rate' => $resolutionRate,
            'average_resolution_time' => $stats['average_resolution_time']
        ],
        'by_severity' => $stats['by_severity'],
        'by_type' => $stats['by_type'],
        'critical_open' => array_slice($criticalOpen, 0, 10), // فقط 10 مورد اول
        'overdue_summary' => array_slice($overdueViolations, 0, 10), // فقط 10 مورد اول
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode([
        'success' => true,
        'report' => $report
    ]);
}

/**
 * گزارش تفصیلی تخلفات
 */
function generateDetailedReport($violationModel) {
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 50);
    
    $filters = [];
    if (!empty($_GET['pharmacy_id'])) $filters['pharmacy_id'] = $_GET['pharmacy_id'];
    if (!empty($_GET['severity'])) $filters['severity'] = $_GET['severity'];
    if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
    if (!empty($_GET['type'])) $filters['type'] = $_GET['type'];
    
    $result = $violationModel->getAllViolations($filters, $page, $limit);
    
    // اضافه کردن اطلاعات تکمیلی
    foreach ($result['violations'] as &$violation) {
        // محاسبه روزهای باقی‌مانده
        if (isset($violation['due_date'])) {
            $dueDate = new DateTime($violation['due_date']);
            $today = new DateTime();
            $interval = $today->diff($dueDate);
            
            if ($dueDate < $today) {
                $violation['days_overdue'] = $interval->days;
                $violation['is_overdue'] = true;
            } else {
                $violation['days_remaining'] = $interval->days;
                $violation['is_overdue'] = false;
            }
        }
        
        // محاسبه زمان حل شدن
        if (isset($violation['resolved_date']) && isset($violation['reported_date'])) {
            $reportedDate = new DateTime($violation['reported_date']);
            $resolvedDate = new DateTime($violation['resolved_date']);
            $resolutionTime = $reportedDate->diff($resolvedDate)->days;
            $violation['resolution_time_days'] = $resolutionTime;
        }
        
        // ترجمه فیلدها
        $violation['severity_text'] = translateSeverity($violation['severity']);
        $violation['status_text'] = translateStatus($violation['status']);
        $violation['type_text'] = translateType($violation['type']);
    }
    
    echo json_encode([
        'success' => true,
        'violations' => $result['violations'],
        'pagination' => $result['pagination'],
        'filters_applied' => $filters,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
}

/**
 * گزارش روند تخلفات
 */
function generateTrendsReport($violationModel) {
    $violations = $violationModel->getAllViolations()['violations'];
    
    // تجزیه و تحلیل روند ماهانه
    $monthlyTrends = [];
    $currentMonth = date('Y-m');
    
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-{$i} months"));
        $monthlyTrends[$month] = [
            'month' => $month,
            'total' => 0,
            'critical' => 0,
            'major' => 0,
            'minor' => 0,
            'resolved' => 0
        ];
    }
    
    foreach ($violations as $violation) {
        $reportedMonth = date('Y-m', strtotime($violation['reported_date']));
        
        if (isset($monthlyTrends[$reportedMonth])) {
            $monthlyTrends[$reportedMonth]['total']++;
            $monthlyTrends[$reportedMonth][$violation['severity']]++;
            
            if (in_array($violation['status'], ['resolved', 'closed'])) {
                $monthlyTrends[$reportedMonth]['resolved']++;
            }
        }
    }
    
    // تجزیه و تحلیل بر اساس نوع تخلف
    $typeAnalysis = [];
    $types = ['hygiene', 'storage', 'documentation', 'licensing', 'personnel', 'equipment', 'prescription', 'other'];
    
    foreach ($types as $type) {
        $typeViolations = array_filter($violations, function($v) use ($type) {
            return $v['type'] === $type;
        });
        
        $resolved = array_filter($typeViolations, function($v) {
            return in_array($v['status'], ['resolved', 'closed']);
        });
        
        $typeAnalysis[$type] = [
            'type' => $type,
            'type_text' => translateType($type),
            'total' => count($typeViolations),
            'resolved' => count($resolved),
            'resolution_rate' => count($typeViolations) > 0 ? round((count($resolved) / count($typeViolations)) * 100, 2) : 0
        ];
    }
    
    // تحلیل عملکرد داروخانه‌ها
    $pharmacyPerformance = [];
    $pharmacyViolations = [];
    
    foreach ($violations as $violation) {
        $pharmacyId = $violation['pharmacy_id'];
        if (!isset($pharmacyViolations[$pharmacyId])) {
            $pharmacyViolations[$pharmacyId] = [
                'total' => 0,
                'critical' => 0,
                'resolved' => 0
            ];
        }
        
        $pharmacyViolations[$pharmacyId]['total']++;
        
        if ($violation['severity'] === 'critical') {
            $pharmacyViolations[$pharmacyId]['critical']++;
        }
        
        if (in_array($violation['status'], ['resolved', 'closed'])) {
            $pharmacyViolations[$pharmacyId]['resolved']++;
        }
    }
    
    // مرتب‌سازی داروخانه‌ها بر اساس تعداد تخلفات
    arsort($pharmacyViolations);
    $topViolators = array_slice($pharmacyViolations, 0, 10, true);
    
    $report = [
        'monthly_trends' => array_values($monthlyTrends),
        'type_analysis' => array_values($typeAnalysis),
        'top_violators' => $topViolators,
        'period' => [
            'from' => date('Y-m', strtotime('-11 months')),
            'to' => date('Y-m')
        ],
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode([
        'success' => true,
        'report' => $report
    ]);
}

/**
 * گزارش تخلفات داروخانه خاص
 */
function generatePharmacyReport($violationModel) {
    $pharmacyId = $_GET['pharmacy_id'] ?? null;
    
    if (!$pharmacyId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه داروخانه مورد نیاز است'
        ]);
        return;
    }
    
    $violations = $violationModel->getPharmacyViolations($pharmacyId);
    
    // آمار کلی
    $stats = [
        'total' => count($violations),
        'open' => 0,
        'resolved' => 0,
        'overdue' => 0,
        'by_severity' => ['critical' => 0, 'major' => 0, 'minor' => 0],
        'by_type' => []
    ];
    
    $today = date('Y-m-d');
    
    foreach ($violations as $violation) {
        // آمار وضعیت
        if ($violation['status'] === 'open') $stats['open']++;
        if (in_array($violation['status'], ['resolved', 'closed'])) $stats['resolved']++;
        
        // آمار منقضی شده
        if (in_array($violation['status'], ['open', 'in_progress']) && 
            isset($violation['due_date']) && $violation['due_date'] < $today) {
            $stats['overdue']++;
        }
        
        // آمار شدت
        if (isset($stats['by_severity'][$violation['severity']])) {
            $stats['by_severity'][$violation['severity']]++;
        }
        
        // آمار نوع
        if (!isset($stats['by_type'][$violation['type']])) {
            $stats['by_type'][$violation['type']] = 0;
        }
        $stats['by_type'][$violation['type']]++;
    }
    
    // مرتب‌سازی بر اساس تاریخ
    usort($violations, function($a, $b) {
        return strtotime($b['reported_date']) - strtotime($a['reported_date']);
    });
    
    $report = [
        'pharmacy_id' => $pharmacyId,
        'stats' => $stats,
        'violations' => $violations,
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode([
        'success' => true,
        'report' => $report
    ]);
}

/**
 * صادرات داده‌های تخلفات
 */
function exportViolationsData($violationModel) {
    $format = $_GET['format'] ?? 'json';
    $filters = [];
    
    // اعمال فیلترها
    if (!empty($_GET['pharmacy_id'])) $filters['pharmacy_id'] = $_GET['pharmacy_id'];
    if (!empty($_GET['severity'])) $filters['severity'] = $_GET['severity'];
    if (!empty($_GET['status'])) $filters['status'] = $_GET['status'];
    
    $violations = $violationModel->getAllViolations($filters, 1, 1000)['violations'];
    
    switch ($format) {
        case 'csv':
            exportToCSV($violations);
            break;
            
        case 'json':
        default:
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="violations_export_' . date('Y-m-d') . '.json"');
            echo json_encode([
                'violations' => $violations,
                'exported_at' => date('Y-m-d H:i:s'),
                'total_records' => count($violations)
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
    }
}

/**
 * صادرات به فرمت CSV
 */
function exportToCSV($violations) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="violations_export_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // BOM برای پشتیبانی از UTF-8 در Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // سرتیترها
    fputcsv($output, [
        'شناسه',
        'شناسه داروخانه',
        'عنوان',
        'شرح',
        'نوع',
        'شدت',
        'وضعیت',
        'گزارش‌دهنده',
        'تاریخ گزارش',
        'تاریخ سررسید',
        'تاریخ حل شدن'
    ]);
    
    // داده‌ها
    foreach ($violations as $violation) {
        fputcsv($output, [
            $violation['id'],
            $violation['pharmacy_id'],
            $violation['title'],
            $violation['description'],
            translateType($violation['type']),
            translateSeverity($violation['severity']),
            translateStatus($violation['status']),
            $violation['reported_by'],
            $violation['reported_date'],
            $violation['due_date'] ?? '',
            $violation['resolved_date'] ?? ''
        ]);
    }
    
    fclose($output);
}

/**
 * ترجمه شدت تخلف
 */
function translateSeverity($severity) {
    $translations = [
        'critical' => 'بحرانی',
        'major' => 'مهم',
        'minor' => 'جزئی'
    ];
    
    return $translations[$severity] ?? $severity;
}

/**
 * ترجمه وضعیت تخلف
 */
function translateStatus($status) {
    $translations = [
        'open' => 'باز',
        'in_progress' => 'در حال بررسی',
        'resolved' => 'حل شده',
        'closed' => 'بسته شده'
    ];
    
    return $translations[$status] ?? $status;
}

/**
 * ترجمه نوع تخلف
 */
function translateType($type) {
    $translations = [
        'hygiene' => 'بهداشت',
        'storage' => 'نگهداری',
        'documentation' => 'مستندسازی',
        'licensing' => 'مجوزها',
        'personnel' => 'پرسنل',
        'equipment' => 'تجهیزات',
        'prescription' => 'نسخه‌پیچی',
        'other' => 'سایر'
    ];
    
    return $translations[$type] ?? $type;
}

?>
