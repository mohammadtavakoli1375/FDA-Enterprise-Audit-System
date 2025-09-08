<?php
require_once '../../backend/config.php';
require_once '../../backend/models/Pharmacy.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * API جستجوی داروخانه‌های نزدیک
 */

// فقط درخواست GET مجاز است
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'متد درخواست مجاز نیست']);
    exit;
}

try {
    // دریافت پارامترها
    $latitude = $_GET['lat'] ?? null;
    $longitude = $_GET['lng'] ?? null;
    $radius = floatval($_GET['radius'] ?? 5); // پیش‌فرض 5 کیلومتر
    
    // اعتبارسنجی پارامترها
    if (!$latitude || !$longitude) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'مختصات جغرافیایی مورد نیاز است',
            'required_params' => ['lat', 'lng']
        ]);
        exit;
    }
    
    if (!is_numeric($latitude) || !is_numeric($longitude)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'مختصات جغرافیایی نامعتبر است'
        ]);
        exit;
    }
    
    if ($radius <= 0 || $radius > 50) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شعاع جستجو باید بین 1 تا 50 کیلومتر باشد'
        ]);
        exit;
    }
    
    // جستجوی داروخانه‌های نزدیک
    $pharmacyModel = new Pharmacy();
    $nearbyPharmacies = $pharmacyModel->getNearbyPharmacies(
        floatval($latitude),
        floatval($longitude),
        $radius
    );
    
    // فیلتر کردن داروخانه‌های فعال
    $activePharmacies = array_filter($nearbyPharmacies, function($pharmacy) {
        return $pharmacy['status'] === Pharmacy::STATUS_ACTIVE;
    });
    
    // اضافه کردن اطلاعات اضافی
    foreach ($activePharmacies as &$pharmacy) {
        // بررسی وضعیت باز/بسته بودن
        $pharmacy['is_open'] = isPharmacyOpen($pharmacy['working_hours']);
        
        // اضافه کردن خدمات به صورت فارسی
        $pharmacy['services_fa'] = translateServices($pharmacy['services'] ?? []);
        
        // اضافه کردن امکانات به صورت فارسی
        $pharmacy['facilities_fa'] = translateFacilities($pharmacy['facilities'] ?? []);
    }
    
    echo json_encode([
        'success' => true,
        'pharmacies' => array_values($activePharmacies),
        'total' => count($activePharmacies),
        'search_params' => [
            'latitude' => floatval($latitude),
            'longitude' => floatval($longitude),
            'radius' => $radius
        ]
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
 * بررسی باز/بسته بودن داروخانه
 */
function isPharmacyOpen($workingHours) {
    if (!$workingHours || !is_array($workingHours)) {
        return false;
    }
    
    $currentDay = strtolower(date('l')); // نام روز به انگلیسی
    $currentTime = date('H:i');
    
    // تبدیل نام روزهای انگلیسی به فارسی
    $dayMapping = [
        'saturday' => 'saturday',
        'sunday' => 'sunday',
        'monday' => 'monday',
        'tuesday' => 'tuesday',
        'wednesday' => 'wednesday',
        'thursday' => 'thursday',
        'friday' => 'friday'
    ];
    
    $persianDay = $dayMapping[$currentDay] ?? null;
    
    if (!$persianDay || !isset($workingHours[$persianDay])) {
        return false;
    }
    
    $daySchedule = $workingHours[$persianDay];
    
    if (!isset($daySchedule['open']) || !isset($daySchedule['close'])) {
        return false;
    }
    
    $openTime = $daySchedule['open'];
    $closeTime = $daySchedule['close'];
    
    // بررسی داروخانه‌های 24 ساعته
    if ($openTime === '00:00' && $closeTime === '23:59') {
        return true;
    }
    
    // بررسی ساعت فعلی
    if ($closeTime < $openTime) {
        // داروخانه تا نیمه‌شب باز است
        return $currentTime >= $openTime || $currentTime <= $closeTime;
    } else {
        // ساعت کاری عادی
        return $currentTime >= $openTime && $currentTime <= $closeTime;
    }
}

/**
 * ترجمه خدمات به فارسی
 */
function translateServices($services) {
    $translations = [
        'prescription' => 'نسخه‌پیچی',
        'otc' => 'داروهای بدون نسخه',
        'consultation' => 'مشاوره دارویی',
        'delivery' => 'تحویل در محل',
        'emergency' => 'اورژانس',
        'insurance' => 'بیمه',
        'online_order' => 'سفارش آنلاین'
    ];
    
    $result = [];
    foreach ($services as $service) {
        $result[] = $translations[$service] ?? $service;
    }
    
    return $result;
}

/**
 * ترجمه امکانات به فارسی
 */
function translateFacilities($facilities) {
    $translations = [
        'parking' => 'پارکینگ',
        'wheelchair_access' => 'دسترسی ویلچر',
        'air_conditioning' => 'تهویه مطبوع',
        '24h_service' => 'خدمات 24 ساعته',
        'drive_through' => 'سرویس درایو',
        'online_payment' => 'پرداخت آنلاین',
        'home_delivery' => 'تحویل در منزل'
    ];
    
    $result = [];
    foreach ($facilities as $facility) {
        $result[] = $translations[$facility] ?? $facility;
    }
    
    return $result;
}

?>
