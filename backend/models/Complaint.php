<?php
require_once 'JsonDatabase.php';

/**
 * کلاس مدیریت شکایات مردمی
 */
class Complaint {
    private $db;
    private $table = 'complaints';
    
    // وضعیت شکایت
    const STATUS_PENDING = 'pending';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_INVESTIGATING = 'investigating';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_CLOSED = 'closed';
    
    // اولویت شکایت
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';
    
    // دسته‌بندی شکایت
    const CATEGORY_DRUG_QUALITY = 'drug_quality';
    const CATEGORY_SERVICE_QUALITY = 'service_quality';
    const CATEGORY_PRICING = 'pricing';
    const CATEGORY_AVAILABILITY = 'availability';
    const CATEGORY_STAFF_BEHAVIOR = 'staff_behavior';
    const CATEGORY_HYGIENE = 'hygiene';
    const CATEGORY_OTHER = 'other';
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    /**
     * ثبت شکایت جدید
     */
    public function create($data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validateComplaintData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // تولید کد پیگیری
        $data['tracking_code'] = $this->generateTrackingCode();
        $data['status'] = self::STATUS_PENDING;
        $data['priority'] = $this->determinePriority($data);
        $data['submitted_at'] = date('Y-m-d H:i:s');
        $data['attachments'] = [];
        $data['responses'] = [];
        $data['assigned_to'] = null;
        
        // ثبت شکایت
        $complaint = $this->db->insert($this->table, $data);
        
        if ($complaint) {
            // ارسال اطلاع‌رسانی
            $this->sendNotification($complaint);
            
            return [
                'success' => true, 
                'complaint' => $complaint,
                'tracking_code' => $complaint['tracking_code']
            ];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در ثبت شکایت']];
    }
    
    /**
     * دریافت اطلاعات شکایت
     */
    public function getComplaint($id) {
        return $this->db->read($this->table, $id);
    }
    
    /**
     * دریافت شکایت با کد پیگیری
     */
    public function getComplaintByTrackingCode($trackingCode) {
        $complaints = $this->db->search($this->table, ['tracking_code' => $trackingCode]);
        return !empty($complaints) ? array_values($complaints)[0] : null;
    }
    
    /**
     * دریافت همه شکایات
     */
    public function getAllComplaints($filters = [], $page = 1, $limit = 20) {
        $complaints = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $complaints = $this->applyFilters($complaints, $filters);
        }
        
        // مرتب‌سازی بر اساس تاریخ
        $complaints = $this->sortComplaints($complaints);
        
        // صفحه‌بندی
        $total = count($complaints);
        $offset = ($page - 1) * $limit;
        $complaints = array_slice($complaints, $offset, $limit, true);
        
        return [
            'complaints' => array_values($complaints),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
    }
    
    /**
     * به‌روزرسانی وضعیت شکایت
     */
    public function updateStatus($id, $status, $userId, $notes = null) {
        $complaint = $this->getComplaint($id);
        
        if (!$complaint) {
            return ['success' => false, 'message' => 'شکایت یافت نشد'];
        }
        
        $validStatuses = [
            self::STATUS_PENDING, self::STATUS_UNDER_REVIEW, 
            self::STATUS_INVESTIGATING, self::STATUS_RESOLVED, 
            self::STATUS_REJECTED, self::STATUS_CLOSED
        ];
        
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'وضعیت نامعتبر'];
        }
        
        $updateData = [
            'status' => $status,
            'last_updated_by' => $userId,
            'last_updated_at' => date('Y-m-d H:i:s')
        ];
        
        // اضافه کردن یادداشت به تاریخچه
        if ($notes) {
            $responses = $complaint['responses'] ?? [];
            $responses[] = [
                'id' => uniqid(),
                'user_id' => $userId,
                'message' => $notes,
                'type' => 'status_update',
                'timestamp' => date('Y-m-d H:i:s')
            ];
            $updateData['responses'] = $responses;
        }
        
        // تنظیم تاریخ حل شدن
        if ($status === self::STATUS_RESOLVED) {
            $updateData['resolved_at'] = date('Y-m-d H:i:s');
        }
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        if ($result) {
            // ارسال اطلاع‌رسانی به شاکی
            $this->sendStatusUpdateNotification($complaint, $status);
        }
        
        return ['success' => $result, 'message' => $result ? 'وضعیت شکایت به‌روزرسانی شد' : 'خطا در به‌روزرسانی'];
    }
    
    /**
     * اختصاص شکایت به کاربر
     */
    public function assignComplaint($id, $assignedTo, $assignedBy) {
        $complaint = $this->getComplaint($id);
        
        if (!$complaint) {
            return ['success' => false, 'message' => 'شکایت یافت نشد'];
        }
        
        $updateData = [
            'assigned_to' => $assignedTo,
            'assigned_by' => $assignedBy,
            'assigned_at' => date('Y-m-d H:i:s'),
            'status' => self::STATUS_UNDER_REVIEW
        ];
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'شکایت اختصاص یافت' : 'خطا در اختصاص شکایت'];
    }
    
    /**
     * اضافه کردن پاسخ به شکایت
     */
    public function addResponse($id, $userId, $message, $type = 'response') {
        $complaint = $this->getComplaint($id);
        
        if (!$complaint) {
            return ['success' => false, 'message' => 'شکایت یافت نشد'];
        }
        
        $responses = $complaint['responses'] ?? [];
        $responses[] = [
            'id' => uniqid(),
            'user_id' => $userId,
            'message' => $message,
            'type' => $type,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $result = $this->db->update($this->table, $id, ['responses' => $responses]);
        
        if ($result) {
            // ارسال اطلاع‌رسانی
            $this->sendResponseNotification($complaint, $message);
        }
        
        return ['success' => $result, 'message' => $result ? 'پاسخ اضافه شد' : 'خطا در اضافه کردن پاسخ'];
    }
    
    /**
     * اضافه کردن پیوست
     */
    public function addAttachment($id, $attachment) {
        $complaint = $this->getComplaint($id);
        
        if (!$complaint) {
            return ['success' => false, 'message' => 'شکایت یافت نشد'];
        }
        
        $attachments = $complaint['attachments'] ?? [];
        $attachments[] = [
            'id' => uniqid(),
            'filename' => $attachment['filename'],
            'path' => $attachment['path'],
            'type' => $attachment['type'],
            'size' => $attachment['size'],
            'uploaded_at' => date('Y-m-d H:i:s')
        ];
        
        $result = $this->db->update($this->table, $id, ['attachments' => $attachments]);
        
        return ['success' => $result, 'message' => $result ? 'پیوست اضافه شد' : 'خطا در اضافه کردن پیوست'];
    }
    
    /**
     * جستجوی شکایات
     */
    public function searchComplaints($query, $filters = []) {
        $complaints = $this->db->read($this->table);
        $results = [];
        
        foreach ($complaints as $id => $complaint) {
            // جستجو در فیلدهای مختلف
            $searchFields = [
                'tracking_code', 'complainant_name', 'subject', 
                'description', 'pharmacy_name'
            ];
            
            $found = false;
            foreach ($searchFields as $field) {
                if (isset($complaint[$field]) && 
                    stripos($complaint[$field], $query) !== false) {
                    $found = true;
                    break;
                }
            }
            
            if ($found) {
                $results[$id] = $complaint;
            }
        }
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $results = $this->applyFilters($results, $filters);
        }
        
        return array_values($results);
    }
    
    /**
     * دریافت شکایات داروخانه
     */
    public function getPharmacyComplaints($pharmacyId) {
        return $this->db->search($this->table, ['pharmacy_id' => $pharmacyId]);
    }
    
    /**
     * دریافت آمار شکایات
     */
    public function getStats($filters = []) {
        $complaints = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $complaints = $this->applyFilters($complaints, $filters);
        }
        
        $stats = [
            'total' => count($complaints),
            'pending' => 0,
            'under_review' => 0,
            'investigating' => 0,
            'resolved' => 0,
            'rejected' => 0,
            'closed' => 0,
            'by_category' => [
                self::CATEGORY_DRUG_QUALITY => 0,
                self::CATEGORY_SERVICE_QUALITY => 0,
                self::CATEGORY_PRICING => 0,
                self::CATEGORY_AVAILABILITY => 0,
                self::CATEGORY_STAFF_BEHAVIOR => 0,
                self::CATEGORY_HYGIENE => 0,
                self::CATEGORY_OTHER => 0
            ],
            'by_priority' => [
                self::PRIORITY_LOW => 0,
                self::PRIORITY_MEDIUM => 0,
                self::PRIORITY_HIGH => 0,
                self::PRIORITY_URGENT => 0
            ],
            'average_resolution_time' => 0
        ];
        
        $totalResolutionTime = 0;
        $resolvedCount = 0;
        
        foreach ($complaints as $complaint) {
            // آمار وضعیت
            if (isset($stats[$complaint['status']])) {
                $stats[$complaint['status']]++;
            }
            
            // آمار دسته‌بندی
            if (isset($stats['by_category'][$complaint['category']])) {
                $stats['by_category'][$complaint['category']]++;
            }
            
            // آمار اولویت
            if (isset($stats['by_priority'][$complaint['priority']])) {
                $stats['by_priority'][$complaint['priority']]++;
            }
            
            // محاسبه میانگین زمان حل شدن
            if (isset($complaint['resolved_at']) && isset($complaint['submitted_at'])) {
                $submittedTime = strtotime($complaint['submitted_at']);
                $resolvedTime = strtotime($complaint['resolved_at']);
                $resolutionTime = ($resolvedTime - $submittedTime) / (24 * 3600); // روز
                
                $totalResolutionTime += $resolutionTime;
                $resolvedCount++;
            }
        }
        
        if ($resolvedCount > 0) {
            $stats['average_resolution_time'] = round($totalResolutionTime / $resolvedCount, 2);
        }
        
        return $stats;
    }
    
    /**
     * تولید کد پیگیری
     */
    private function generateTrackingCode() {
        do {
            $code = 'C' . date('Y') . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
            $existing = $this->db->search($this->table, ['tracking_code' => $code]);
        } while (!empty($existing));
        
        return $code;
    }
    
    /**
     * تعیین اولویت شکایت
     */
    private function determinePriority($data) {
        // کلمات کلیدی برای تعیین اولویت
        $urgentKeywords = ['مسمومیت', 'آلرژی', 'عوارض جانبی', 'اورژانس'];
        $highKeywords = ['کیفیت دارو', 'تاریخ گذشته', 'نگهداری نامناسب'];
        
        $text = strtolower($data['subject'] . ' ' . $data['description']);
        
        foreach ($urgentKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return self::PRIORITY_URGENT;
            }
        }
        
        foreach ($highKeywords as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return self::PRIORITY_HIGH;
            }
        }
        
        return self::PRIORITY_MEDIUM;
    }
    
    /**
     * ارسال اطلاع‌رسانی
     */
    private function sendNotification($complaint) {
        // ارسال ایمیل یا پیامک تأیید ثبت شکایت
        // این بخش بر اساس نیاز پیاده‌سازی می‌شود
    }
    
    /**
     * ارسال اطلاع‌رسانی تغییر وضعیت
     */
    private function sendStatusUpdateNotification($complaint, $newStatus) {
        // ارسال اطلاع‌رسانی تغییر وضعیت به شاکی
        // این بخش بر اساس نیاز پیاده‌سازی می‌شود
    }
    
    /**
     * ارسال اطلاع‌رسانی پاسخ
     */
    private function sendResponseNotification($complaint, $message) {
        // ارسال اطلاع‌رسانی پاسخ جدید به شاکی
        // این بخش بر اساس نیاز پیاده‌سازی می‌شود
    }
    
    /**
     * اعمال فیلترها
     */
    private function applyFilters($complaints, $filters) {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $complaints = array_filter($complaints, function($complaint) use ($field, $value) {
                    return isset($complaint[$field]) && $complaint[$field] === $value;
                });
            }
        }
        
        return $complaints;
    }
    
    /**
     * مرتب‌سازی شکایات
     */
    private function sortComplaints($complaints, $sortBy = 'submitted_at', $direction = 'DESC') {
        uasort($complaints, function($a, $b) use ($sortBy, $direction) {
            $valueA = $a[$sortBy] ?? '';
            $valueB = $b[$sortBy] ?? '';
            
            if ($direction === 'DESC') {
                return $valueB <=> $valueA;
            }
            return $valueA <=> $valueB;
        });
        
        return $complaints;
    }
    
    /**
     * اعتبارسنجی داده‌های شکایت
     */
    private function validateComplaintData($data) {
        $errors = [];
        
        // موضوع شکایت
        if (empty($data['subject'])) {
            $errors['subject'] = 'موضوع شکایت الزامی است';
        }
        
        // شرح شکایت
        if (empty($data['description'])) {
            $errors['description'] = 'شرح شکایت الزامی است';
        }
        
        // دسته‌بندی
        $validCategories = [
            self::CATEGORY_DRUG_QUALITY, self::CATEGORY_SERVICE_QUALITY,
            self::CATEGORY_PRICING, self::CATEGORY_AVAILABILITY,
            self::CATEGORY_STAFF_BEHAVIOR, self::CATEGORY_HYGIENE,
            self::CATEGORY_OTHER
        ];
        
        if (empty($data['category']) || !in_array($data['category'], $validCategories)) {
            $errors['category'] = 'دسته‌بندی شکایت الزامی است';
        }
        
        // اطلاعات شاکی (در صورت عدم ناشناس بودن)
        if (!isset($data['is_anonymous']) || !$data['is_anonymous']) {
            if (empty($data['complainant_name'])) {
                $errors['complainant_name'] = 'نام شاکی الزامی است';
            }
            
            if (empty($data['complainant_phone']) && empty($data['complainant_email'])) {
                $errors['contact'] = 'حداقل یکی از شماره تلفن یا ایمیل الزامی است';
            }
        }
        
        // ایمیل (در صورت وجود)
        if (!empty($data['complainant_email']) && !filter_var($data['complainant_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['complainant_email'] = 'فرمت ایمیل نامعتبر است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
}

?>