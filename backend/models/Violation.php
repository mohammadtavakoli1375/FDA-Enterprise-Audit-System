<?php
require_once 'JsonDatabase.php';

/**
 * کلاس مدیریت تخلفات
 */
class Violation {
    private $db;
    private $table = 'violations';
    
    // شدت تخلف
    const SEVERITY_MINOR = 'minor';
    const SEVERITY_MAJOR = 'major';
    const SEVERITY_CRITICAL = 'critical';
    
    // وضعیت تخلف
    const STATUS_OPEN = 'open';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_CLOSED = 'closed';
    
    // نوع تخلف
    const TYPE_HYGIENE = 'hygiene';
    const TYPE_STORAGE = 'storage';
    const TYPE_DOCUMENTATION = 'documentation';
    const TYPE_LICENSING = 'licensing';
    const TYPE_PERSONNEL = 'personnel';
    const TYPE_EQUIPMENT = 'equipment';
    const TYPE_PRESCRIPTION = 'prescription';
    const TYPE_OTHER = 'other';
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    /**
     * ثبت تخلف جدید
     */
    public function create($data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validateViolationData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // تنظیم وضعیت پیش‌فرض
        $data['status'] = $data['status'] ?? self::STATUS_OPEN;
        $data['reported_date'] = date('Y-m-d');
        $data['due_date'] = $this->calculateDueDate($data['severity']);
        $data['actions_taken'] = [];
        $data['attachments'] = [];
        $data['follow_ups'] = [];
        
        // ثبت تخلف
        $violation = $this->db->insert($this->table, $data);
        
        if ($violation) {
            // ارسال هشدار
            $this->sendViolationAlert($violation);
            
            return ['success' => true, 'violation' => $violation];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در ثبت تخلف']];
    }
    
    /**
     * دریافت اطلاعات تخلف
     */
    public function getViolation($id) {
        return $this->db->read($this->table, $id);
    }
    
    /**
     * دریافت همه تخلفات
     */
    public function getAllViolations($filters = [], $page = 1, $limit = 20) {
        $violations = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $violations = $this->applyFilters($violations, $filters);
        }
        
        // مرتب‌سازی بر اساس تاریخ
        $violations = $this->sortViolations($violations);
        
        // صفحه‌بندی
        $total = count($violations);
        $offset = ($page - 1) * $limit;
        $violations = array_slice($violations, $offset, $limit, true);
        
        return [
            'violations' => array_values($violations),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
    }
    
    /**
     * به‌روزرسانی تخلف
     */
    public function updateViolation($id, $data) {
        // بررسی وجود تخلف
        $violation = $this->getViolation($id);
        if (!$violation) {
            return ['success' => false, 'errors' => ['general' => 'تخلف یافت نشد']];
        }
        
        $result = $this->db->update($this->table, $id, $data);
        
        if ($result) {
            $updatedViolation = $this->getViolation($id);
            return ['success' => true, 'violation' => $updatedViolation];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در به‌روزرسانی تخلف']];
    }
    
    /**
     * تغییر وضعیت تخلف
     */
    public function changeStatus($id, $status, $userId, $notes = null) {
        $violation = $this->getViolation($id);
        
        if (!$violation) {
            return ['success' => false, 'message' => 'تخلف یافت نشد'];
        }
        
        $validStatuses = [self::STATUS_OPEN, self::STATUS_IN_PROGRESS, self::STATUS_RESOLVED, self::STATUS_CLOSED];
        
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'وضعیت نامعتبر'];
        }
        
        $updateData = [
            'status' => $status,
            'last_updated_by' => $userId,
            'last_updated_at' => date('Y-m-d H:i:s')
        ];
        
        // تنظیم تاریخ حل شدن
        if ($status === self::STATUS_RESOLVED) {
            $updateData['resolved_date'] = date('Y-m-d');
        } elseif ($status === self::STATUS_CLOSED) {
            $updateData['closed_date'] = date('Y-m-d');
        }
        
        // اضافه کردن یادداشت به تاریخچه
        if ($notes) {
            $followUps = $violation['follow_ups'] ?? [];
            $followUps[] = [
                'id' => uniqid(),
                'user_id' => $userId,
                'action' => 'status_change',
                'notes' => $notes,
                'old_status' => $violation['status'],
                'new_status' => $status,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            $updateData['follow_ups'] = $followUps;
        }
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        if ($result) {
            // ارسال اطلاع‌رسانی
            $this->sendStatusUpdateNotification($violation, $status);
        }
        
        return ['success' => $result, 'message' => $result ? 'وضعیت تخلف تغییر یافت' : 'خطا در تغییر وضعیت'];
    }
    
    /**
     * اضافه کردن اقدام انجام شده
     */
    public function addAction($id, $userId, $action, $description) {
        $violation = $this->getViolation($id);
        
        if (!$violation) {
            return ['success' => false, 'message' => 'تخلف یافت نشد'];
        }
        
        $actions = $violation['actions_taken'] ?? [];
        $actions[] = [
            'id' => uniqid(),
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $result = $this->db->update($this->table, $id, ['actions_taken' => $actions]);
        
        return ['success' => $result, 'message' => $result ? 'اقدام اضافه شد' : 'خطا در اضافه کردن اقدام'];
    }
    
    /**
     * اضافه کردن پیوست
     */
    public function addAttachment($id, $attachment) {
        $violation = $this->getViolation($id);
        
        if (!$violation) {
            return ['success' => false, 'message' => 'تخلف یافت نشد'];
        }
        
        $attachments = $violation['attachments'] ?? [];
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
     * دریافت تخلفات داروخانه
     */
    public function getPharmacyViolations($pharmacyId) {
        return $this->db->search($this->table, ['pharmacy_id' => $pharmacyId]);
    }
    
    /**
     * دریافت تخلفات بازرسی
     */
    public function getInspectionViolations($inspectionId) {
        return $this->db->search($this->table, ['inspection_id' => $inspectionId]);
    }
    
    /**
     * دریافت تخلفات منقضی شده
     */
    public function getOverdueViolations() {
        $violations = $this->db->read($this->table);
        $overdue = [];
        $today = date('Y-m-d');
        
        foreach ($violations as $violation) {
            if (in_array($violation['status'], [self::STATUS_OPEN, self::STATUS_IN_PROGRESS]) &&
                isset($violation['due_date']) && $violation['due_date'] < $today) {
                $overdue[] = $violation;
            }
        }
        
        return $overdue;
    }
    
    /**
     * دریافت آمار تخلفات
     */
    public function getStats($filters = []) {
        $violations = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $violations = $this->applyFilters($violations, $filters);
        }
        
        $stats = [
            'total' => count($violations),
            'open' => 0,
            'in_progress' => 0,
            'resolved' => 0,
            'closed' => 0,
            'overdue' => 0,
            'by_severity' => [
                self::SEVERITY_MINOR => 0,
                self::SEVERITY_MAJOR => 0,
                self::SEVERITY_CRITICAL => 0
            ],
            'by_type' => [
                self::TYPE_HYGIENE => 0,
                self::TYPE_STORAGE => 0,
                self::TYPE_DOCUMENTATION => 0,
                self::TYPE_LICENSING => 0,
                self::TYPE_PERSONNEL => 0,
                self::TYPE_EQUIPMENT => 0,
                self::TYPE_PRESCRIPTION => 0,
                self::TYPE_OTHER => 0
            ],
            'average_resolution_time' => 0
        ];
        
        $totalResolutionTime = 0;
        $resolvedCount = 0;
        $today = date('Y-m-d');
        
        foreach ($violations as $violation) {
            // آمار وضعیت
            if (isset($stats[$violation['status']])) {
                $stats[$violation['status']]++;
            }
            
            // آمار منقضی شده
            if (in_array($violation['status'], [self::STATUS_OPEN, self::STATUS_IN_PROGRESS]) &&
                isset($violation['due_date']) && $violation['due_date'] < $today) {
                $stats['overdue']++;
            }
            
            // آمار شدت
            if (isset($stats['by_severity'][$violation['severity']])) {
                $stats['by_severity'][$violation['severity']]++;
            }
            
            // آمار نوع
            if (isset($stats['by_type'][$violation['type']])) {
                $stats['by_type'][$violation['type']]++;
            }
            
            // محاسبه میانگین زمان حل شدن
            if (isset($violation['resolved_date']) && isset($violation['reported_date'])) {
                $reportedTime = strtotime($violation['reported_date']);
                $resolvedTime = strtotime($violation['resolved_date']);
                $resolutionTime = ($resolvedTime - $reportedTime) / (24 * 3600); // روز
                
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
     * محاسبه تاریخ سررسید
     */
    private function calculateDueDate($severity) {
        $days = [
            self::SEVERITY_CRITICAL => 3,  // 3 روز
            self::SEVERITY_MAJOR => 7,     // 1 هفته
            self::SEVERITY_MINOR => 30     // 1 ماه
        ];
        
        $daysToAdd = $days[$severity] ?? 30;
        return date('Y-m-d', strtotime("+{$daysToAdd} days"));
    }
    
    /**
     * ارسال هشدار تخلف
     */
    private function sendViolationAlert($violation) {
        // ارسال ایمیل یا پیامک هشدار
        // این بخش بر اساس نیاز پیاده‌سازی می‌شود
    }
    
    /**
     * ارسال اطلاع‌رسانی تغییر وضعیت
     */
    private function sendStatusUpdateNotification($violation, $newStatus) {
        // ارسال اطلاع‌رسانی تغییر وضعیت
        // این بخش بر اساس نیاز پیاده‌سازی می‌شود
    }
    
    /**
     * اعمال فیلترها
     */
    private function applyFilters($violations, $filters) {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $violations = array_filter($violations, function($violation) use ($field, $value) {
                    return isset($violation[$field]) && $violation[$field] === $value;
                });
            }
        }
        
        return $violations;
    }
    
    /**
     * مرتب‌سازی تخلفات
     */
    private function sortViolations($violations, $sortBy = 'reported_date', $direction = 'DESC') {
        uasort($violations, function($a, $b) use ($sortBy, $direction) {
            $valueA = $a[$sortBy] ?? '';
            $valueB = $b[$sortBy] ?? '';
            
            if ($direction === 'DESC') {
                return $valueB <=> $valueA;
            }
            return $valueA <=> $valueB;
        });
        
        return $violations;
    }
    
    /**
     * اعتبارسنجی داده‌های تخلف
     */
    private function validateViolationData($data) {
        $errors = [];
        
        // شناسه داروخانه
        if (empty($data['pharmacy_id'])) {
            $errors['pharmacy_id'] = 'شناسه داروخانه الزامی است';
        }
        
        // عنوان تخلف
        if (empty($data['title'])) {
            $errors['title'] = 'عنوان تخلف الزامی است';
        }
        
        // شرح تخلف
        if (empty($data['description'])) {
            $errors['description'] = 'شرح تخلف الزامی است';
        }
        
        // نوع تخلف
        $validTypes = [
            self::TYPE_HYGIENE, self::TYPE_STORAGE, self::TYPE_DOCUMENTATION,
            self::TYPE_LICENSING, self::TYPE_PERSONNEL, self::TYPE_EQUIPMENT,
            self::TYPE_PRESCRIPTION, self::TYPE_OTHER
        ];
        
        if (empty($data['type']) || !in_array($data['type'], $validTypes)) {
            $errors['type'] = 'نوع تخلف نامعتبر است';
        }
        
        // شدت تخلف
        $validSeverities = [self::SEVERITY_MINOR, self::SEVERITY_MAJOR, self::SEVERITY_CRITICAL];
        
        if (empty($data['severity']) || !in_array($data['severity'], $validSeverities)) {
            $errors['severity'] = 'شدت تخلف نامعتبر است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
}

?>