<?php
require_once 'JsonDatabase.php';

/**
 * کلاس مدیریت داروخانه‌ها
 */
class Pharmacy {
    private $db;
    private $table = 'pharmacies';
    
    // وضعیت داروخانه
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_SUSPENDED = 'suspended';
    const STATUS_CLOSED = 'closed';
    
    // نوع داروخانه
    const TYPE_GENERAL = 'general';
    const TYPE_HOSPITAL = 'hospital';
    const TYPE_SPECIALIZED = 'specialized';
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    /**
     * ثبت داروخانه جدید
     */
    public function create($data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validatePharmacyData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // بررسی تکراری نبودن کد مجوز
        if ($this->licenseExists($data['license_number'])) {
            return ['success' => false, 'errors' => ['license_number' => 'این کد مجوز قبلاً ثبت شده است']];
        }
        
        // تنظیم وضعیت پیش‌فرض
        $data['status'] = $data['status'] ?? self::STATUS_ACTIVE;
        $data['registration_date'] = date('Y-m-d');
        $data['last_inspection'] = null;
        $data['violation_count'] = 0;
        $data['rating'] = 5.0;
        
        // ثبت داروخانه
        $pharmacy = $this->db->insert($this->table, $data);
        
        if ($pharmacy) {
            return ['success' => true, 'pharmacy' => $pharmacy];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در ثبت داروخانه']];
    }
    
    /**
     * دریافت اطلاعات داروخانه
     */
    public function getPharmacy($id) {
        return $this->db->read($this->table, $id);
    }
    
    /**
     * دریافت همه داروخانه‌ها
     */
    public function getAllPharmacies($filters = [], $page = 1, $limit = 20) {
        $pharmacies = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $pharmacies = $this->applyFilters($pharmacies, $filters);
        }
        
        // مرتب‌سازی
        $pharmacies = $this->sortPharmacies($pharmacies);
        
        // صفحه‌بندی
        $total = count($pharmacies);
        $offset = ($page - 1) * $limit;
        $pharmacies = array_slice($pharmacies, $offset, $limit, true);
        
        return [
            'pharmacies' => array_values($pharmacies),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
    }
    
    /**
     * به‌روزرسانی داروخانه
     */
    public function updatePharmacy($id, $data) {
        // بررسی وجود داروخانه
        $pharmacy = $this->getPharmacy($id);
        if (!$pharmacy) {
            return ['success' => false, 'errors' => ['general' => 'داروخانه یافت نشد']];
        }
        
        // اعتبارسنجی داده‌ها
        $validation = $this->validatePharmacyData($data, $id);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // بررسی تکراری نبودن کد مجوز
        if (isset($data['license_number']) && $data['license_number'] !== $pharmacy['license_number']) {
            if ($this->licenseExists($data['license_number'])) {
                return ['success' => false, 'errors' => ['license_number' => 'این کد مجوز قبلاً ثبت شده است']];
            }
        }
        
        $result = $this->db->update($this->table, $id, $data);
        
        if ($result) {
            $updatedPharmacy = $this->getPharmacy($id);
            return ['success' => true, 'pharmacy' => $updatedPharmacy];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در به‌روزرسانی داروخانه']];
    }
    
    /**
     * حذف داروخانه
     */
    public function deletePharmacy($id) {
        return $this->db->delete($this->table, $id);
    }
    
    /**
     * جستجوی داروخانه‌ها
     */
    public function searchPharmacies($query, $filters = []) {
        $pharmacies = $this->db->read($this->table);
        $results = [];
        
        foreach ($pharmacies as $id => $pharmacy) {
            // جستجو در فیلدهای مختلف
            $searchFields = [
                'name', 'license_number', 'owner_name', 'manager_name', 
                'address', 'city', 'phone', 'email'
            ];
            
            $found = false;
            foreach ($searchFields as $field) {
                if (isset($pharmacy[$field]) && 
                    stripos($pharmacy[$field], $query) !== false) {
                    $found = true;
                    break;
                }
            }
            
            if ($found) {
                $results[$id] = $pharmacy;
            }
        }
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $results = $this->applyFilters($results, $filters);
        }
        
        return array_values($results);
    }
    
    /**
     * دریافت داروخانه‌های نزدیک
     */
    public function getNearbyPharmacies($latitude, $longitude, $radius = 5) {
        $pharmacies = $this->db->read($this->table);
        $nearby = [];
        
        foreach ($pharmacies as $id => $pharmacy) {
            if (isset($pharmacy['latitude']) && isset($pharmacy['longitude'])) {
                $distance = $this->calculateDistance(
                    $latitude, $longitude,
                    $pharmacy['latitude'], $pharmacy['longitude']
                );
                
                if ($distance <= $radius) {
                    $pharmacy['distance'] = round($distance, 2);
                    $nearby[$id] = $pharmacy;
                }
            }
        }
        
        // مرتب‌سازی بر اساس فاصله
        uasort($nearby, function($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });
        
        return array_values($nearby);
    }
    
    /**
     * تغییر وضعیت داروخانه
     */
    public function changeStatus($id, $status, $reason = null) {
        $validStatuses = [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_SUSPENDED, self::STATUS_CLOSED];
        
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'وضعیت نامعتبر'];
        }
        
        $updateData = ['status' => $status];
        if ($reason) {
            $updateData['status_reason'] = $reason;
            $updateData['status_changed_at'] = date('Y-m-d H:i:s');
        }
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'وضعیت داروخانه تغییر یافت' : 'خطا در تغییر وضعیت'];
    }
    
    /**
     * به‌روزرسانی امتیاز داروخانه
     */
    public function updateRating($id, $rating) {
        if ($rating < 1 || $rating > 5) {
            return ['success' => false, 'message' => 'امتیاز باید بین 1 تا 5 باشد'];
        }
        
        $result = $this->db->update($this->table, $id, ['rating' => $rating]);
        
        return ['success' => $result, 'message' => $result ? 'امتیاز به‌روزرسانی شد' : 'خطا در به‌روزرسانی امتیاز'];
    }
    
    /**
     * دریافت آمار داروخانه‌ها
     */
    public function getStats() {
        $pharmacies = $this->db->read($this->table);
        
        $stats = [
            'total' => count($pharmacies),
            'active' => 0,
            'inactive' => 0,
            'suspended' => 0,
            'closed' => 0,
            'by_type' => [
                self::TYPE_GENERAL => 0,
                self::TYPE_HOSPITAL => 0,
                self::TYPE_SPECIALIZED => 0
            ],
            'by_city' => [],
            'average_rating' => 0
        ];
        
        $totalRating = 0;
        
        foreach ($pharmacies as $pharmacy) {
            // آمار وضعیت
            if (isset($stats[$pharmacy['status']])) {
                $stats[$pharmacy['status']]++;
            }
            
            // آمار نوع
            if (isset($stats['by_type'][$pharmacy['type']])) {
                $stats['by_type'][$pharmacy['type']]++;
            }
            
            // آمار شهر
            $city = $pharmacy['city'] ?? 'نامشخص';
            $stats['by_city'][$city] = ($stats['by_city'][$city] ?? 0) + 1;
            
            // محاسبه میانگین امتیاز
            $totalRating += $pharmacy['rating'] ?? 0;
        }
        
        if ($stats['total'] > 0) {
            $stats['average_rating'] = round($totalRating / $stats['total'], 2);
        }
        
        return $stats;
    }
    
    /**
     * اعمال فیلترها
     */
    private function applyFilters($pharmacies, $filters) {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $pharmacies = array_filter($pharmacies, function($pharmacy) use ($field, $value) {
                    return isset($pharmacy[$field]) && $pharmacy[$field] === $value;
                });
            }
        }
        
        return $pharmacies;
    }
    
    /**
     * مرتب‌سازی داروخانه‌ها
     */
    private function sortPharmacies($pharmacies, $sortBy = 'name', $direction = 'ASC') {
        uasort($pharmacies, function($a, $b) use ($sortBy, $direction) {
            $valueA = $a[$sortBy] ?? '';
            $valueB = $b[$sortBy] ?? '';
            
            if ($direction === 'DESC') {
                return $valueB <=> $valueA;
            }
            return $valueA <=> $valueB;
        });
        
        return $pharmacies;
    }
    
    /**
     * محاسبه فاصله بین دو نقطه جغرافیایی
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earthRadius = 6371; // شعاع زمین به کیلومتر
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        
        return $earthRadius * $c;
    }
    
    /**
     * بررسی وجود کد مجوز
     */
    private function licenseExists($licenseNumber, $excludeId = null) {
        $pharmacies = $this->db->search($this->table, ['license_number' => $licenseNumber]);
        
        if ($excludeId) {
            unset($pharmacies[$excludeId]);
        }
        
        return !empty($pharmacies);
    }
    
    /**
     * اعتبارسنجی داده‌های داروخانه
     */
    private function validatePharmacyData($data, $excludeId = null) {
        $errors = [];
        
        // نام داروخانه
        if (empty($data['name'])) {
            $errors['name'] = 'نام داروخانه الزامی است';
        }
        
        // کد مجوز
        if (empty($data['license_number'])) {
            $errors['license_number'] = 'کد مجوز الزامی است';
        }
        
        // نام مالک
        if (empty($data['owner_name'])) {
            $errors['owner_name'] = 'نام مالک الزامی است';
        }
        
        // نام مدیر فنی
        if (empty($data['manager_name'])) {
            $errors['manager_name'] = 'نام مدیر فنی الزامی است';
        }
        
        // آدرس
        if (empty($data['address'])) {
            $errors['address'] = 'آدرس الزامی است';
        }
        
        // شهر
        if (empty($data['city'])) {
            $errors['city'] = 'شهر الزامی است';
        }
        
        // تلفن
        if (empty($data['phone'])) {
            $errors['phone'] = 'شماره تلفن الزامی است';
        } elseif (!preg_match('/^[0-9+\-\s()]+$/', $data['phone'])) {
            $errors['phone'] = 'فرمت شماره تلفن نامعتبر است';
        }
        
        // ایمیل
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'فرمت ایمیل نامعتبر است';
        }
        
        // نوع داروخانه
        $validTypes = [self::TYPE_GENERAL, self::TYPE_HOSPITAL, self::TYPE_SPECIALIZED];
        if (!empty($data['type']) && !in_array($data['type'], $validTypes)) {
            $errors['type'] = 'نوع داروخانه نامعتبر است';
        }
        
        // مختصات جغرافیایی
        if (!empty($data['latitude']) && (!is_numeric($data['latitude']) || $data['latitude'] < -90 || $data['latitude'] > 90)) {
            $errors['latitude'] = 'عرض جغرافیایی نامعتبر است';
        }
        
        if (!empty($data['longitude']) && (!is_numeric($data['longitude']) || $data['longitude'] < -180 || $data['longitude'] > 180)) {
            $errors['longitude'] = 'طول جغرافیایی نامعتبر است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
}

?>