<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Complaint.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API پیگیری شکایت با کد پیگیری
 */

// فقط درخواست GET مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // محدودیت نرخ درخواست
    AuthMiddleware::rateLimit(20, 300); // 20 درخواست در 5 دقیقه
    
    // دریافت کد پیگیری
    $trackingCode = $_GET['code'] ?? null;
    
    if (!$trackingCode) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'کد پیگیری مورد نیاز است',
            'error_code' => 'TRACKING_CODE_REQUIRED'
        ]);
        exit;
    }
    
    // اعتبارسنجی فرمت کد پیگیری
    if (!preg_match('/^C\d{10}$/', $trackingCode)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'فرمت کد پیگیری نامعتبر است',
            'error_code' => 'INVALID_TRACKING_CODE_FORMAT'
        ]);
        exit;
    }
    
    // جستجوی شکایت
    $complaintModel = new Complaint();
    $complaint = $complaintModel->getComplaintByTrackingCode($trackingCode);
    
    if (!$complaint) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'شکایتی با این کد پیگیری یافت نشد',
            'error_code' => 'COMPLAINT_NOT_FOUND'
        ]);
        exit;
    }
    
    // آماده‌سازی اطلاعات برای نمایش عمومی
    $publicInfo = [
        'tracking_code' => $complaint['tracking_code'],
        'subject' => $complaint['subject'],
        'category' => $complaint['category'],
        'category_fa' => translateCategory($complaint['category']),
        'status' => $complaint['status'],
        'status_fa' => translateStatus($complaint['status']),
        'priority' => $complaint['priority'],
        'priority_fa' => translatePriority($complaint['priority']),
        'submitted_at' => $complaint['submitted_at'],
        'last_updated_at' => $complaint['last_updated_at'],
        'resolved_at' => $complaint['resolved_at'] ?? null,
        'pharmacy_name' => $complaint['pharmacy_name'] ?? null
    ];
    
    // اضافه کردن پاسخ‌های عمومی
    $publicResponses = [];
    if (isset($complaint['responses']) && is_array($complaint['responses'])) {
        foreach ($complaint['responses'] as $response) {
            if ($response['type'] === 'public_response' || $response['type'] === 'status_update') {
                $publicResponses[] = [
                    'message' => $response['message'],
                    'timestamp' => $response['timestamp'],
                    'type' => $response['type']
                ];
            }
        }
    }
    $publicInfo['responses'] = $publicResponses;
    
    // محاسبه زمان سپری شده
    $submittedTime = strtotime($complaint['submitted_at']);
    $currentTime = time();
    $elapsedDays = floor(($currentTime - $submittedTime) / (24 * 3600));
    $publicInfo['elapsed_days'] = $elapsedDays;
    
    // تخمین زمان حل شدن
    if ($complaint['status'] !== 'resolved' && $complaint['status'] !== 'closed') {
        $estimatedDays = getEstimatedResolutionDays($complaint['category'], $complaint['priority']);
        $publicInfo['estimated_resolution_days'] = $estimatedDays;
    }
    
    // وضعیت پیشرفت
    $publicInfo['progress'] = calculateProgress($complaint['status']);
    
    echo json_encode([
        'success' => true,
        'complaint' => $publicInfo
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
 * ترجمه دسته‌بندی به فارسی
 */
function translateCategory($category) {
    $translations = [
        'drug_quality' => 'کیفیت دارو',
        'service_quality' => 'کیفیت خدمات',
        'pricing' => 'قیمت‌گذاری',
        'availability' => 'موجودی دارو',
        'staff_behavior' => 'رفتار پرسنل',
        'hygiene' => 'بهداشت',
        'other' => 'سایر'
    ];
    
    return $translations[$category] ?? $category;
}

/**
 * ترجمه وضعیت به فارسی
 */
function translateStatus($status) {
    $translations = [
        'pending' => 'در انتظار بررسی',
        'under_review' => 'در حال بررسی',
        'investigating' => 'در حال تحقیق',
        'resolved' => 'حل شده',
        'rejected' => 'رد شده',
        'closed' => 'بسته شده'
    ];
    
    return $translations[$status] ?? $status;
}

/**
 * ترجمه اولویت به فارسی
 */
function translatePriority($priority) {
    $translations = [
        'low' => 'کم',
        'medium' => 'متوسط',
        'high' => 'بالا',
        'urgent' => 'فوری'
    ];
    
    return $translations[$priority] ?? $priority;
}

/**
 * تخمین روزهای حل شدن
 */
function getEstimatedResolutionDays($category, $priority) {
    $baseDays = [
        'drug_quality' => 7,
        'service_quality' => 5,
        'pricing' => 3,
        'availability' => 2,
        'staff_behavior' => 5,
        'hygiene' => 7,
        'other' => 5
    ];
    
    $priorityMultiplier = [
        'urgent' => 0.5,
        'high' => 0.7,
        'medium' => 1.0,
        'low' => 1.5
    ];
    
    $base = $baseDays[$category] ?? 5;
    $multiplier = $priorityMultiplier[$priority] ?? 1.0;
    
    return ceil($base * $multiplier);
}

/**
 * محاسبه درصد پیشرفت
 */
function calculateProgress($status) {
    $progressMap = [
        'pending' => 10,
        'under_review' => 30,
        'investigating' => 60,
        'resolved' => 100,
        'rejected' => 100,
        'closed' => 100
    ];
    
    return $progressMap[$status] ?? 0;
}

?>
