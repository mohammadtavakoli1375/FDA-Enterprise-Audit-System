<?php
require_once 'JsonDatabase.php';

/**
 * کلاس مدیریت بازرسی‌ها
 */
class Inspection {
    private $db;
    private $table = 'inspections';
    
    // وضعیت بازرسی
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    
    // نوع بازرسی
    const TYPE_ROUTINE = 'routine';
    const TYPE_COMPLAINT = 'complaint';
    const TYPE_FOLLOW_UP = 'follow_up';
    const TYPE_EMERGENCY = 'emergency';
    
    // نتیجه بازرسی
    const RESULT_SATISFACTORY = 'satisfactory';
    const RESULT_MINOR_VIOLATIONS = 'minor_violations';
    const RESULT_MAJOR_VIOLATIONS = 'major_violations';
    const RESULT_CRITICAL_VIOLATIONS = 'critical_violations';
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    /**
     * ایجاد بازرسی جدید
     */
    public function create($data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validateInspectionData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // تنظیم وضعیت پیش‌فرض
        $data['status'] = $data['status'] ?? self::STATUS_SCHEDULED;
        $data['scheduled_date'] = $data['scheduled_date'] ?? date('Y-m-d');
        $data['checklist_items'] = $this->getDefaultChecklist();
        $data['violations'] = [];
        $data['attachments'] = [];
        $data['score'] = null;
        $data['result'] = null;
        
        // ایجاد بازرسی
        $inspection = $this->db->insert($this->table, $data);
        
        if ($inspection) {
            return ['success' => true, 'inspection' => $inspection];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در ایجاد بازرسی']];
    }
    
    /**
     * دریافت اطلاعات بازرسی
     */
    public function getInspection($id) {
        return $this->db->read($this->table, $id);
    }
    
    /**
     * دریافت همه بازرسی‌ها
     */
    public function getAllInspections($filters = [], $page = 1, $limit = 20) {
        $inspections = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $inspections = $this->applyFilters($inspections, $filters);
        }
        
        // مرتب‌سازی بر اساس تاریخ
        $inspections = $this->sortInspections($inspections);
        
        // صفحه‌بندی
        $total = count($inspections);
        $offset = ($page - 1) * $limit;
        $inspections = array_slice($inspections, $offset, $limit, true);
        
        return [
            'inspections' => array_values($inspections),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
    }
    
    /**
     * به‌روزرسانی بازرسی
     */
    public function updateInspection($id, $data) {
        // بررسی وجود بازرسی
        $inspection = $this->getInspection($id);
        if (!$inspection) {
            return ['success' => false, 'errors' => ['general' => 'بازرسی یافت نشد']];
        }
        
        $result = $this->db->update($this->table, $id, $data);
        
        if ($result) {
            $updatedInspection = $this->getInspection($id);
            return ['success' => true, 'inspection' => $updatedInspection];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در به‌روزرسانی بازرسی']];
    }
    
    /**
     * شروع بازرسی
     */
    public function startInspection($id, $inspectorId) {
        $inspection = $this->getInspection($id);
        
        if (!$inspection) {
            return ['success' => false, 'message' => 'بازرسی یافت نشد'];
        }
        
        if ($inspection['status'] !== self::STATUS_SCHEDULED) {
            return ['success' => false, 'message' => 'بازرسی قابل شروع نیست'];
        }
        
        $updateData = [
            'status' => self::STATUS_IN_PROGRESS,
            'actual_start_time' => date('Y-m-d H:i:s'),
            'inspector_id' => $inspectorId
        ];
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'بازرسی شروع شد' : 'خطا در شروع بازرسی'];
    }
    
    /**
     * تکمیل بازرسی
     */
    public function completeInspection($id, $data) {
        $inspection = $this->getInspection($id);
        
        if (!$inspection) {
            return ['success' => false, 'message' => 'بازرسی یافت نشد'];
        }
        
        if ($inspection['status'] !== self::STATUS_IN_PROGRESS) {
            return ['success' => false, 'message' => 'بازرسی قابل تکمیل نیست'];
        }
        
        // محاسبه امتیاز و نتیجه
        $score = $this->calculateScore($data['checklist_items'] ?? $inspection['checklist_items']);
        $result = $this->determineResult($score, $data['violations'] ?? []);
        
        $updateData = [
            'status' => self::STATUS_COMPLETED,
            'actual_end_time' => date('Y-m-d H:i:s'),
            'checklist_items' => $data['checklist_items'] ?? $inspection['checklist_items'],
            'violations' => $data['violations'] ?? [],
            'notes' => $data['notes'] ?? '',
            'recommendations' => $data['recommendations'] ?? '',
            'score' => $score,
            'result' => $result,
            'inspector_signature' => $data['inspector_signature'] ?? null,
            'pharmacy_representative_signature' => $data['pharmacy_representative_signature'] ?? null
        ];
        
        $updateResult = $this->db->update($this->table, $id, $updateData);
        
        if ($updateResult) {
            // به‌روزرسانی آخرین بازرسی داروخانه
            $this->updatePharmacyLastInspection($inspection['pharmacy_id'], $id);
            
            return ['success' => true, 'message' => 'بازرسی تکمیل شد', 'score' => $score, 'result' => $result];
        }
        
        return ['success' => false, 'message' => 'خطا در تکمیل بازرسی'];
    }
    
    /**
     * لغو بازرسی
     */
    public function cancelInspection($id, $reason) {
        $inspection = $this->getInspection($id);
        
        if (!$inspection) {
            return ['success' => false, 'message' => 'بازرسی یافت نشد'];
        }
        
        if ($inspection['status'] === self::STATUS_COMPLETED) {
            return ['success' => false, 'message' => 'بازرسی تکمیل شده قابل لغو نیست'];
        }
        
        $updateData = [
            'status' => self::STATUS_CANCELLED,
            'cancellation_reason' => $reason,
            'cancelled_at' => date('Y-m-d H:i:s')
        ];
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'بازرسی لغو شد' : 'خطا در لغو بازرسی'];
    }
    
    /**
     * اضافه کردن پیوست
     */
    public function addAttachment($id, $attachment) {
        $inspection = $this->getInspection($id);
        
        if (!$inspection) {
            return ['success' => false, 'message' => 'بازرسی یافت نشد'];
        }
        
        $attachments = $inspection['attachments'] ?? [];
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
     * دریافت بازرسی‌های داروخانه
     */
    public function getPharmacyInspections($pharmacyId) {
        return $this->db->search($this->table, ['pharmacy_id' => $pharmacyId]);
    }
    
    /**
     * دریافت بازرسی‌های بازرس
     */
    public function getInspectorInspections($inspectorId) {
        return $this->db->search($this->table, ['inspector_id' => $inspectorId]);
    }
    
    /**
     * دریافت آمار بازرسی‌ها
     */
    public function getStats($filters = []) {
        $inspections = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $inspections = $this->applyFilters($inspections, $filters);
        }
        
        $stats = [
            'total' => count($inspections),
            'scheduled' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'by_type' => [
                self::TYPE_ROUTINE => 0,
                self::TYPE_COMPLAINT => 0,
                self::TYPE_FOLLOW_UP => 0,
                self::TYPE_EMERGENCY => 0
            ],
            'by_result' => [
                self::RESULT_SATISFACTORY => 0,
                self::RESULT_MINOR_VIOLATIONS => 0,
                self::RESULT_MAJOR_VIOLATIONS => 0,
                self::RESULT_CRITICAL_VIOLATIONS => 0
            ],
            'average_score' => 0
        ];
        
        $totalScore = 0;
        $completedCount = 0;
        
        foreach ($inspections as $inspection) {
            // آمار وضعیت
            if (isset($stats[$inspection['status']])) {
                $stats[$inspection['status']]++;
            }
            
            // آمار نوع
            if (isset($stats['by_type'][$inspection['type']])) {
                $stats['by_type'][$inspection['type']]++;
            }
            
            // آمار نتیجه
            if (isset($inspection['result']) && isset($stats['by_result'][$inspection['result']])) {
                $stats['by_result'][$inspection['result']]++;
            }
            
            // محاسبه میانگین امتیاز
            if (isset($inspection['score']) && $inspection['score'] !== null) {
                $totalScore += $inspection['score'];
                $completedCount++;
            }
        }
        
        if ($completedCount > 0) {
            $stats['average_score'] = round($totalScore / $completedCount, 2);
        }
        
        return $stats;
    }
    
    /**
     * دریافت چک‌لیست پیش‌فرض
     */
    private function getDefaultChecklist() {
        return [
            [
                'id' => 'license_validity',
                'title' => 'اعتبار مجوز فعالیت',
                'description' => 'بررسی اعتبار و تاریخ انقضای مجوز فعالیت داروخانه',
                'category' => 'legal',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'pharmacist_presence',
                'title' => 'حضور داروساز مسئول',
                'description' => 'بررسی حضور داروساز مسئول در ساعات کاری',
                'category' => 'personnel',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'drug_storage',
                'title' => 'شرایط نگهداری دارو',
                'description' => 'بررسی دما، رطوبت و شرایط نگهداری داروها',
                'category' => 'storage',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'prescription_handling',
                'title' => 'رسیدگی به نسخه‌ها',
                'description' => 'بررسی نحوه رسیدگی و ثبت نسخه‌های پزشکی',
                'category' => 'prescription',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'cleanliness',
                'title' => 'بهداشت و نظافت',
                'description' => 'بررسی وضعیت بهداشت و نظافت محیط داروخانه',
                'category' => 'hygiene',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'equipment_calibration',
                'title' => 'کالیبراسیون تجهیزات',
                'description' => 'بررسی کالیبراسیون ترازو و سایر تجهیزات',
                'category' => 'equipment',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'record_keeping',
                'title' => 'نگهداری سوابق',
                'description' => 'بررسی نگهداری و ثبت سوابق خرید و فروش',
                'category' => 'records',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ],
            [
                'id' => 'controlled_substances',
                'title' => 'داروهای کنترل شده',
                'description' => 'بررسی نگهداری و ثبت داروهای کنترل شده',
                'category' => 'controlled',
                'required' => true,
                'checked' => false,
                'notes' => ''
            ]
        ];
    }
    
    /**
     * محاسبه امتیاز بازرسی
     */
    private function calculateScore($checklistItems) {
        $totalItems = count($checklistItems);
        $checkedItems = 0;
        
        foreach ($checklistItems as $item) {
            if ($item['checked']) {
                $checkedItems++;
            }
        }
        
        return $totalItems > 0 ? round(($checkedItems / $totalItems) * 100, 2) : 0;
    }
    
    /**
     * تعیین نتیجه بازرسی
     */
    private function determineResult($score, $violations) {
        $criticalViolations = array_filter($violations, function($v) {
            return $v['severity'] === 'critical';
        });
        
        $majorViolations = array_filter($violations, function($v) {
            return $v['severity'] === 'major';
        });
        
        if (!empty($criticalViolations)) {
            return self::RESULT_CRITICAL_VIOLATIONS;
        }
        
        if (!empty($majorViolations)) {
            return self::RESULT_MAJOR_VIOLATIONS;
        }
        
        if ($score < 70 || !empty($violations)) {
            return self::RESULT_MINOR_VIOLATIONS;
        }
        
        return self::RESULT_SATISFACTORY;
    }
    
    /**
     * به‌روزرسانی آخرین بازرسی داروخانه
     */
    private function updatePharmacyLastInspection($pharmacyId, $inspectionId) {
        require_once 'Pharmacy.php';
        $pharmacyModel = new Pharmacy();
        $pharmacyModel->updatePharmacy($pharmacyId, [
            'last_inspection' => date('Y-m-d'),
            'last_inspection_id' => $inspectionId
        ]);
    }
    
    /**
     * اعمال فیلترها
     */
    private function applyFilters($inspections, $filters) {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $inspections = array_filter($inspections, function($inspection) use ($field, $value) {
                    return isset($inspection[$field]) && $inspection[$field] === $value;
                });
            }
        }
        
        return $inspections;
    }
    
    /**
     * مرتب‌سازی بازرسی‌ها
     */
    private function sortInspections($inspections, $sortBy = 'scheduled_date', $direction = 'DESC') {
        uasort($inspections, function($a, $b) use ($sortBy, $direction) {
            $valueA = $a[$sortBy] ?? '';
            $valueB = $b[$sortBy] ?? '';
            
            if ($direction === 'DESC') {
                return $valueB <=> $valueA;
            }
            return $valueA <=> $valueB;
        });
        
        return $inspections;
    }
    
    /**
     * اعتبارسنجی داده‌های بازرسی
     */
    private function validateInspectionData($data) {
        $errors = [];
        
        // شناسه داروخانه
        if (empty($data['pharmacy_id'])) {
            $errors['pharmacy_id'] = 'شناسه داروخانه الزامی است';
        }
        
        // نوع بازرسی
        $validTypes = [self::TYPE_ROUTINE, self::TYPE_COMPLAINT, self::TYPE_FOLLOW_UP, self::TYPE_EMERGENCY];
        if (empty($data['type']) || !in_array($data['type'], $validTypes)) {
            $errors['type'] = 'نوع بازرسی نامعتبر است';
        }
        
        // تاریخ برنامه‌ریزی شده
        if (!empty($data['scheduled_date']) && !strtotime($data['scheduled_date'])) {
            $errors['scheduled_date'] = 'فرمت تاریخ نامعتبر است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
}

?>