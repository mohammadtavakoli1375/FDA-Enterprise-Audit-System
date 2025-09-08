<?php
require_once '../../backend/config.php';
require_once '../../backend/models/User.php';
require_once '../../backend/models/Pharmacy.php';
require_once '../../backend/models/Inspection.php';
require_once '../../backend/models/Complaint.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API داشبورد مدیریتی - آمار و گزارش‌های کلی
 */

// فقط درخواست GET مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // بررسی دسترسی
    $user = AuthMiddleware::authorize(['admin', 'inspector']);
    
    // دریافت فیلترهای زمانی
    $dateFrom = $_GET['date_from'] ?? date('Y-m-01'); // اول ماه جاری
    $dateTo = $_GET['date_to'] ?? date('Y-m-d'); // امروز
    $period = $_GET['period'] ?? 'month'; // day, week, month, year
    
    // اعتبارسنجی تاریخ‌ها
    if (!strtotime($dateFrom) || !strtotime($dateTo)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'فرمت تاریخ نامعتبر است'
        ]);
        exit;
    }
    
    // ایجاد نمونه‌های مدل‌ها
    $userModel = new User();
    $pharmacyModel = new Pharmacy();
    $inspectionModel = new Inspection();
    $complaintModel = new Complaint();
    
    // فیلترهای زمانی برای مدل‌ها
    $timeFilters = [
        'date_from' => $dateFrom,
        'date_to' => $dateTo
    ];
    
    // آمار کلی
    $overview = [
        'users' => $userModel->getStats(),
        'pharmacies' => $pharmacyModel->getStats(),
        'inspections' => $inspectionModel->getStats($timeFilters),
        'complaints' => $complaintModel->getStats($timeFilters)
    ];
    
    // آمار عملکرد
    $performance = [
        'inspection_completion_rate' => calculateInspectionCompletionRate($inspectionModel, $timeFilters),
        'complaint_resolution_rate' => calculateComplaintResolutionRate($complaintModel, $timeFilters),
        'average_response_time' => calculateAverageResponseTime($complaintModel, $timeFilters),
        'pharmacy_compliance_rate' => calculatePharmacyComplianceRate($pharmacyModel, $inspectionModel)
    ];
    
    // آمار روندها (Trends)
    $trends = [
        'daily_inspections' => getDailyInspections($inspectionModel, $dateFrom, $dateTo),
        'daily_complaints' => getDailyComplaints($complaintModel, $dateFrom, $dateTo),
        'monthly_pharmacy_registrations' => getMonthlyPharmacyRegistrations($pharmacyModel),
        'violation_trends' => getViolationTrends($inspectionModel, $timeFilters)
    ];
    
    // آمار جغرافیایی
    $geographical = [
        'pharmacies_by_city' => $overview['pharmacies']['by_city'],
        'complaints_by_region' => getComplaintsByRegion($complaintModel, $timeFilters),
        'inspection_coverage' => getInspectionCoverage($pharmacyModel, $inspectionModel, $timeFilters)
    ];
    
    // هشدارها و اعلان‌ها
    $alerts = [
        'overdue_inspections' => getOverdueInspections($inspectionModel),
        'high_priority_complaints' => getHighPriorityComplaints($complaintModel),
        'non_compliant_pharmacies' => getNonCompliantPharmacies($pharmacyModel, $inspectionModel),
        'system_notifications' => getSystemNotifications()
    ];
    
    // آمار بازرسان
    $inspectorStats = [];
    if ($user['role'] === 'admin') {
        $inspectorStats = getInspectorPerformance($userModel, $inspectionModel, $timeFilters);
    }
    
    // ترکیب همه آمارها
    $dashboard = [
        'period' => [
            'from' => $dateFrom,
            'to' => $dateTo,
            'type' => $period
        ],
        'overview' => $overview,
        'performance' => $performance,
        'trends' => $trends,
        'geographical' => $geographical,
        'alerts' => $alerts,
        'inspector_stats' => $inspectorStats,
        'generated_at' => date('Y-m-d H:i:s'),
        'generated_by' => $user['username']
    ];
    
    echo json_encode([
        'success' => true,
        'dashboard' => $dashboard
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

/**
 * محاسبه نرخ تکمیل بازرسی‌ها
 */
function calculateInspectionCompletionRate($inspectionModel, $filters) {
    $inspections = $inspectionModel->getAllInspections($filters)['inspections'];
    $total = count($inspections);
    
    if ($total === 0) {
        return 0;
    }
    
    $completed = array_filter($inspections, function($inspection) {
        return $inspection['status'] === 'completed';
    });
    
    return round((count($completed) / $total) * 100, 2);
}

/**
 * محاسبه نرخ حل شدن شکایات
 */
function calculateComplaintResolutionRate($complaintModel, $filters) {
    $complaints = $complaintModel->getAllComplaints($filters)['complaints'];
    $total = count($complaints);
    
    if ($total === 0) {
        return 0;
    }
    
    $resolved = array_filter($complaints, function($complaint) {
        return in_array($complaint['status'], ['resolved', 'closed']);
    });
    
    return round((count($resolved) / $total) * 100, 2);
}

/**
 * محاسبه میانگین زمان پاسخ
 */
function calculateAverageResponseTime($complaintModel, $filters) {
    $complaints = $complaintModel->getAllComplaints($filters)['complaints'];
    $totalTime = 0;
    $count = 0;
    
    foreach ($complaints as $complaint) {
        if (isset($complaint['resolved_at']) && isset($complaint['submitted_at'])) {
            $submittedTime = strtotime($complaint['submitted_at']);
            $resolvedTime = strtotime($complaint['resolved_at']);
            $totalTime += ($resolvedTime - $submittedTime) / (24 * 3600); // روز
            $count++;
        }
    }
    
    return $count > 0 ? round($totalTime / $count, 2) : 0;
}

/**
 * محاسبه نرخ انطباق داروخانه‌ها
 */
function calculatePharmacyComplianceRate($pharmacyModel, $inspectionModel) {
    $pharmacies = $pharmacyModel->getAllPharmacies()['pharmacies'];
    $compliantCount = 0;
    
    foreach ($pharmacies as $pharmacy) {
        $inspections = $inspectionModel->getPharmacyInspections($pharmacy['id']);
        $latestInspection = null;
        
        foreach ($inspections as $inspection) {
            if ($inspection['status'] === 'completed' && 
                (!$latestInspection || $inspection['actual_end_time'] > $latestInspection['actual_end_time'])) {
                $latestInspection = $inspection;
            }
        }
        
        if ($latestInspection && $latestInspection['result'] === 'satisfactory') {
            $compliantCount++;
        }
    }
    
    return count($pharmacies) > 0 ? round(($compliantCount / count($pharmacies)) * 100, 2) : 0;
}

/**
 * دریافت آمار روزانه بازرسی‌ها
 */
function getDailyInspections($inspectionModel, $dateFrom, $dateTo) {
    $inspections = $inspectionModel->getAllInspections()['inspections'];
    $dailyStats = [];
    
    $currentDate = strtotime($dateFrom);
    $endDate = strtotime($dateTo);
    
    while ($currentDate <= $endDate) {
        $dateStr = date('Y-m-d', $currentDate);
        $count = 0;
        
        foreach ($inspections as $inspection) {
            if (isset($inspection['scheduled_date']) && $inspection['scheduled_date'] === $dateStr) {
                $count++;
            }
        }
        
        $dailyStats[] = [
            'date' => $dateStr,
            'count' => $count
        ];
        
        $currentDate = strtotime('+1 day', $currentDate);
    }
    
    return $dailyStats;
}

/**
 * دریافت آمار روزانه شکایات
 */
function getDailyComplaints($complaintModel, $dateFrom, $dateTo) {
    $complaints = $complaintModel->getAllComplaints()['complaints'];
    $dailyStats = [];
    
    $currentDate = strtotime($dateFrom);
    $endDate = strtotime($dateTo);
    
    while ($currentDate <= $endDate) {
        $dateStr = date('Y-m-d', $currentDate);
        $count = 0;
        
        foreach ($complaints as $complaint) {
            if (isset($complaint['submitted_at']) && 
                date('Y-m-d', strtotime($complaint['submitted_at'])) === $dateStr) {
                $count++;
            }
        }
        
        $dailyStats[] = [
            'date' => $dateStr,
            'count' => $count
        ];
        
        $currentDate = strtotime('+1 day', $currentDate);
    }
    
    return $dailyStats;
}

/**
 * دریافت آمار ماهانه ثبت داروخانه‌ها
 */
function getMonthlyPharmacyRegistrations($pharmacyModel) {
    $pharmacies = $pharmacyModel->getAllPharmacies()['pharmacies'];
    $monthlyStats = [];
    
    // آمار 12 ماه گذشته
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-{$i} months"));
        $count = 0;
        
        foreach ($pharmacies as $pharmacy) {
            if (isset($pharmacy['registration_date']) && 
                date('Y-m', strtotime($pharmacy['registration_date'])) === $month) {
                $count++;
            }
        }
        
        $monthlyStats[] = [
            'month' => $month,
            'count' => $count
        ];
    }
    
    return $monthlyStats;
}

/**
 * دریافت روند تخلفات
 */
function getViolationTrends($inspectionModel, $filters) {
    $inspections = $inspectionModel->getAllInspections($filters)['inspections'];
    $violationStats = [
        'minor' => 0,
        'major' => 0,
        'critical' => 0
    ];
    
    foreach ($inspections as $inspection) {
        if (isset($inspection['violations']) && is_array($inspection['violations'])) {
            foreach ($inspection['violations'] as $violation) {
                if (isset($violation['severity']) && isset($violationStats[$violation['severity']])) {
                    $violationStats[$violation['severity']]++;
                }
            }
        }
    }
    
    return $violationStats;
}

/**
 * دریافت شکایات بر اساس منطقه
 */
function getComplaintsByRegion($complaintModel, $filters) {
    $complaints = $complaintModel->getAllComplaints($filters)['complaints'];
    $regionStats = [];
    
    foreach ($complaints as $complaint) {
        // استخراج منطقه از نام داروخانه یا آدرس
        $region = 'نامشخص';
        if (isset($complaint['pharmacy_name'])) {
            // منطق استخراج منطقه از نام داروخانه
            $region = extractRegionFromPharmacyName($complaint['pharmacy_name']);
        }
        
        $regionStats[$region] = ($regionStats[$region] ?? 0) + 1;
    }
    
    return $regionStats;
}

/**
 * دریافت پوشش بازرسی
 */
function getInspectionCoverage($pharmacyModel, $inspectionModel, $filters) {
    $pharmacies = $pharmacyModel->getAllPharmacies()['pharmacies'];
    $inspections = $inspectionModel->getAllInspections($filters)['inspections'];
    
    $inspectedPharmacies = [];
    foreach ($inspections as $inspection) {
        if ($inspection['status'] === 'completed') {
            $inspectedPharmacies[$inspection['pharmacy_id']] = true;
        }
    }
    
    $totalPharmacies = count($pharmacies);
    $inspectedCount = count($inspectedPharmacies);
    
    return [
        'total_pharmacies' => $totalPharmacies,
        'inspected_pharmacies' => $inspectedCount,
        'coverage_percentage' => $totalPharmacies > 0 ? round(($inspectedCount / $totalPharmacies) * 100, 2) : 0
    ];
}

/**
 * دریافت بازرسی‌های عقب‌افتاده
 */
function getOverdueInspections($inspectionModel) {
    $inspections = $inspectionModel->getAllInspections()['inspections'];
    $overdue = [];
    $today = date('Y-m-d');
    
    foreach ($inspections as $inspection) {
        if ($inspection['status'] === 'scheduled' && 
            isset($inspection['scheduled_date']) && 
            $inspection['scheduled_date'] < $today) {
            $overdue[] = $inspection;
        }
    }
    
    return array_slice($overdue, 0, 10); // فقط 10 مورد اول
}

/**
 * دریافت شکایات با اولویت بالا
 */
function getHighPriorityComplaints($complaintModel) {
    $complaints = $complaintModel->getAllComplaints(['priority' => 'urgent'])['complaints'];
    return array_slice($complaints, 0, 10); // فقط 10 مورد اول
}

/**
 * دریافت داروخانه‌های غیرمنطبق
 */
function getNonCompliantPharmacies($pharmacyModel, $inspectionModel) {
    $pharmacies = $pharmacyModel->getAllPharmacies()['pharmacies'];
    $nonCompliant = [];
    
    foreach ($pharmacies as $pharmacy) {
        $inspections = $inspectionModel->getPharmacyInspections($pharmacy['id']);
        $hasRecentViolation = false;
        
        foreach ($inspections as $inspection) {
            if ($inspection['status'] === 'completed' && 
                in_array($inspection['result'], ['major_violations', 'critical_violations'])) {
                $hasRecentViolation = true;
                break;
            }
        }
        
        if ($hasRecentViolation) {
            $nonCompliant[] = $pharmacy;
        }
    }
    
    return array_slice($nonCompliant, 0, 10); // فقط 10 مورد اول
}

/**
 * دریافت اعلان‌های سیستم
 */
function getSystemNotifications() {
    return [
        [
            'type' => 'info',
            'title' => 'به‌روزرسانی سیستم',
            'message' => 'سیستم با موفقیت به‌روزرسانی شد',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-2 hours'))
        ],
        [
            'type' => 'warning',
            'title' => 'پشتیبان‌گیری',
            'message' => 'پشتیبان‌گیری خودکار انجام شد',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-1 day'))
        ]
    ];
}

/**
 * دریافت عملکرد بازرسان
 */
function getInspectorPerformance($userModel, $inspectionModel, $filters) {
    $inspectors = $userModel->getAllUsers(['role' => 'inspector']);
    $performance = [];
    
    foreach ($inspectors as $inspector) {
        $inspections = $inspectionModel->getInspectorInspections($inspector['id']);
        $completed = array_filter($inspections, function($inspection) {
            return $inspection['status'] === 'completed';
        });
        
        $performance[] = [
            'inspector_name' => $inspector['first_name'] . ' ' . $inspector['last_name'],
            'total_inspections' => count($inspections),
            'completed_inspections' => count($completed),
            'completion_rate' => count($inspections) > 0 ? round((count($completed) / count($inspections)) * 100, 2) : 0
        ];
    }
    
    return $performance;
}

/**
 * استخراج منطقه از نام داروخانه
 */
function extractRegionFromPharmacyName($pharmacyName) {
    // منطق ساده برای استخراج منطقه
    $regions = ['تهران', 'اصفهان', 'مشهد', 'شیراز', 'تبریز', 'کرج', 'اهواز'];
    
    foreach ($regions as $region) {
        if (strpos($pharmacyName, $region) !== false) {
            return $region;
        }
    }
    
    return 'سایر';
}

?>
