<?php
require_once 'JsonDatabase.php';

/**
 * کلاس مدیریت هشدارها
 */
class Alert {
    private $db;
    private $table = 'alerts';
    
    // نوع هشدار
    const TYPE_VIOLATION_OVERDUE = 'violation_overdue';
    const TYPE_INSPECTION_DUE = 'inspection_due';
    const TYPE_LICENSE_EXPIRY = 'license_expiry';
    const TYPE_COMPLAINT_URGENT = 'complaint_urgent';
    const TYPE_SYSTEM_MAINTENANCE = 'system_maintenance';
    const TYPE_SECURITY_BREACH = 'security_breach';
    const TYPE_DATA_BACKUP = 'data_backup';
    const TYPE_CUSTOM = 'custom';
    
    // اولویت هشدار
    const PRIORITY_LOW = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_CRITICAL = 'critical';
    
    // وضعیت هشدار
    const STATUS_ACTIVE = 'active';
    const STATUS_ACKNOWLEDGED = 'acknowledged';
    const STATUS_RESOLVED = 'resolved';
    const STATUS_DISMISSED = 'dismissed';
    
    // کانال ارسال
    const CHANNEL_EMAIL = 'email';
    const CHANNEL_SMS = 'sms';
    const CHANNEL_PUSH = 'push';
    const CHANNEL_SYSTEM = 'system';
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    /**
     * ایجاد هشدار جدید
     */
    public function createAlert($data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validateAlertData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // تنظیم مقادیر پیش‌فرض
        $data['status'] = $data['status'] ?? self::STATUS_ACTIVE;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['acknowledged_at'] = null;
        $data['resolved_at'] = null;
        $data['dismissed_at'] = null;
        $data['recipients'] = $data['recipients'] ?? [];
        $data['delivery_status'] = [];
        
        // ثبت هشدار
        $alert = $this->db->insert($this->table, $data);
        
        if ($alert) {
            // ارسال هشدار
            $this->sendAlert($alert);
            
            return ['success' => true, 'alert' => $alert];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در ایجاد هشدار']];
    }
    
    /**
     * دریافت هشدار
     */
    public function getAlert($id) {
        return $this->db->read($this->table, $id);
    }
    
    /**
     * دریافت همه هشدارها
     */
    public function getAllAlerts($filters = [], $page = 1, $limit = 20) {
        $alerts = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            $alerts = $this->applyFilters($alerts, $filters);
        }
        
        // مرتب‌سازی بر اساس اولویت و تاریخ
        $alerts = $this->sortAlerts($alerts);
        
        // صفحه‌بندی
        $total = count($alerts);
        $offset = ($page - 1) * $limit;
        $alerts = array_slice($alerts, $offset, $limit, true);
        
        return [
            'alerts' => array_values($alerts),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
    }
    
    /**
     * تأیید هشدار
     */
    public function acknowledgeAlert($id, $userId, $notes = null) {
        $alert = $this->getAlert($id);
        
        if (!$alert) {
            return ['success' => false, 'message' => 'هشدار یافت نشد'];
        }
        
        $updateData = [
            'status' => self::STATUS_ACKNOWLEDGED,
            'acknowledged_by' => $userId,
            'acknowledged_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($notes) {
            $updateData['acknowledgment_notes'] = $notes;
        }
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'هشدار تأیید شد' : 'خطا در تأیید هشدار'];
    }
    
    /**
     * حل کردن هشدار
     */
    public function resolveAlert($id, $userId, $resolution = null) {
        $alert = $this->getAlert($id);
        
        if (!$alert) {
            return ['success' => false, 'message' => 'هشدار یافت نشد'];
        }
        
        $updateData = [
            'status' => self::STATUS_RESOLVED,
            'resolved_by' => $userId,
            'resolved_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($resolution) {
            $updateData['resolution'] = $resolution;
        }
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'هشدار حل شد' : 'خطا در حل هشدار'];
    }
    
    /**
     * رد کردن هشدار
     */
    public function dismissAlert($id, $userId, $reason = null) {
        $alert = $this->getAlert($id);
        
        if (!$alert) {
            return ['success' => false, 'message' => 'هشدار یافت نشد'];
        }
        
        $updateData = [
            'status' => self::STATUS_DISMISSED,
            'dismissed_by' => $userId,
            'dismissed_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($reason) {
            $updateData['dismissal_reason'] = $reason;
        }
        
        $result = $this->db->update($this->table, $id, $updateData);
        
        return ['success' => $result, 'message' => $result ? 'هشدار رد شد' : 'خطا در رد هشدار'];
    }
    
    /**
     * دریافت هشدارهای فعال
     */
    public function getActiveAlerts($userId = null) {
        $alerts = $this->db->search($this->table, ['status' => self::STATUS_ACTIVE]);
        
        // فیلتر بر اساس کاربر
        if ($userId) {
            $alerts = array_filter($alerts, function($alert) use ($userId) {
                return empty($alert['recipients']) || in_array($userId, $alert['recipients']);
            });
        }
        
        // مرتب‌سازی بر اساس اولویت
        return $this->sortAlerts($alerts);
    }
    
    /**
     * دریافت هشدارهای بحرانی
     */
    public function getCriticalAlerts() {
        return $this->db->search($this->table, [
            'priority' => self::PRIORITY_CRITICAL,
            'status' => self::STATUS_ACTIVE
        ]);
    }
    
    /**
     * بررسی و ایجاد هشدارهای خودکار
     */
    public function checkAndCreateAutoAlerts() {
        $alerts = [];
        
        // بررسی تخلفات منقضی شده
        $alerts = array_merge($alerts, $this->checkOverdueViolations());
        
        // بررسی بازرسی‌های سررسید
        $alerts = array_merge($alerts, $this->checkDueInspections());
        
        // بررسی انقضای مجوزها
        $alerts = array_merge($alerts, $this->checkLicenseExpiry());
        
        // بررسی شکایات فوری
        $alerts = array_merge($alerts, $this->checkUrgentComplaints());
        
        return $alerts;
    }
    
    /**
     * بررسی تخلفات منقضی شده
     */
    private function checkOverdueViolations() {
        require_once 'Violation.php';
        $violationModel = new Violation();
        $overdueViolations = $violationModel->getOverdueViolations();
        
        $alerts = [];
        
        foreach ($overdueViolations as $violation) {
            // بررسی اینکه آیا قبلاً هشدار ایجاد شده یا نه
            $existingAlert = $this->db->search($this->table, [
                'type' => self::TYPE_VIOLATION_OVERDUE,
                'reference_id' => $violation['id'],
                'status' => self::STATUS_ACTIVE
            ]);
            
            if (empty($existingAlert)) {
                $alertData = [
                    'type' => self::TYPE_VIOLATION_OVERDUE,
                    'priority' => $this->getPriorityBySeverity($violation['severity']),
                    'title' => 'تخلف منقضی شده',
                    'message' => "تخلف '{$violation['title']}' در داروخانه {$violation['pharmacy_id']} منقضی شده است.",
                    'reference_id' => $violation['id'],
                    'reference_type' => 'violation',
                    'channels' => [self::CHANNEL_EMAIL, self::CHANNEL_SYSTEM],
                    'recipients' => $this->getInspectorIds()
                ];
                
                $result = $this->createAlert($alertData);
                if ($result['success']) {
                    $alerts[] = $result['alert'];
                }
            }
        }
        
        return $alerts;
    }
    
    /**
     * بررسی بازرسی‌های سررسید
     */
    private function checkDueInspections() {
        require_once 'Inspection.php';
        $inspectionModel = new Inspection();
        
        // بازرسی‌های برنامه‌ریزی شده که نزدیک سررسید هستند
        $inspections = $inspectionModel->getAllInspections(['status' => 'scheduled'])['inspections'];
        $alerts = [];
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        foreach ($inspections as $inspection) {
            if ($inspection['scheduled_date'] <= $tomorrow) {
                $existingAlert = $this->db->search($this->table, [
                    'type' => self::TYPE_INSPECTION_DUE,
                    'reference_id' => $inspection['id'],
                    'status' => self::STATUS_ACTIVE
                ]);
                
                if (empty($existingAlert)) {
                    $alertData = [
                        'type' => self::TYPE_INSPECTION_DUE,
                        'priority' => self::PRIORITY_MEDIUM,
                        'title' => 'بازرسی سررسید',
                        'message' => "بازرسی داروخانه {$inspection['pharmacy_id']} در تاریخ {$inspection['scheduled_date']} برنامه‌ریزی شده است.",
                        'reference_id' => $inspection['id'],
                        'reference_type' => 'inspection',
                        'channels' => [self::CHANNEL_EMAIL, self::CHANNEL_SYSTEM],
                        'recipients' => [$inspection['inspector_id']]
                    ];
                    
                    $result = $this->createAlert($alertData);
                    if ($result['success']) {
                        $alerts[] = $result['alert'];
                    }
                }
            }
        }
        
        return $alerts;
    }
    
    /**
     * بررسی انقضای مجوزها
     */
    private function checkLicenseExpiry() {
        require_once 'Pharmacy.php';
        $pharmacyModel = new Pharmacy();
        $pharmacies = $pharmacyModel->getAllPharmacies()['pharmacies'];
        
        $alerts = [];
        $nextMonth = date('Y-m-d', strtotime('+30 days'));
        
        foreach ($pharmacies as $pharmacy) {
            if (isset($pharmacy['license_expiry']) && $pharmacy['license_expiry'] <= $nextMonth) {
                $existingAlert = $this->db->search($this->table, [
                    'type' => self::TYPE_LICENSE_EXPIRY,
                    'reference_id' => $pharmacy['id'],
                    'status' => self::STATUS_ACTIVE
                ]);
                
                if (empty($existingAlert)) {
                    $priority = $pharmacy['license_expiry'] <= date('Y-m-d') ? 
                        self::PRIORITY_CRITICAL : self::PRIORITY_HIGH;
                    
                    $alertData = [
                        'type' => self::TYPE_LICENSE_EXPIRY,
                        'priority' => $priority,
                        'title' => 'انقضای مجوز داروخانه',
                        'message' => "مجوز داروخانه '{$pharmacy['name']}' در تاریخ {$pharmacy['license_expiry']} منقضی می‌شود.",
                        'reference_id' => $pharmacy['id'],
                        'reference_type' => 'pharmacy',
                        'channels' => [self::CHANNEL_EMAIL, self::CHANNEL_SMS, self::CHANNEL_SYSTEM],
                        'recipients' => $this->getAdminIds()
                    ];
                    
                    $result = $this->createAlert($alertData);
                    if ($result['success']) {
                        $alerts[] = $result['alert'];
                    }
                }
            }
        }
        
        return $alerts;
    }
    
    /**
     * بررسی شکایات فوری
     */
    private function checkUrgentComplaints() {
        require_once 'Complaint.php';
        $complaintModel = new Complaint();
        $urgentComplaints = $complaintModel->getAllComplaints(['priority' => 'high'])['complaints'];
        
        $alerts = [];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        foreach ($urgentComplaints as $complaint) {
            // شکایات فوری که بیش از یک روز پاسخ داده نشده‌اند
            if ($complaint['status'] === 'pending' && $complaint['created_at'] <= $yesterday) {
                $existingAlert = $this->db->search($this->table, [
                    'type' => self::TYPE_COMPLAINT_URGENT,
                    'reference_id' => $complaint['id'],
                    'status' => self::STATUS_ACTIVE
                ]);
                
                if (empty($existingAlert)) {
                    $alertData = [
                        'type' => self::TYPE_COMPLAINT_URGENT,
                        'priority' => self::PRIORITY_HIGH,
                        'title' => 'شکایت فوری بدون پاسخ',
                        'message' => "شکایت فوری با کد پیگیری {$complaint['tracking_code']} بیش از یک روز بدون پاسخ مانده است.",
                        'reference_id' => $complaint['id'],
                        'reference_type' => 'complaint',
                        'channels' => [self::CHANNEL_EMAIL, self::CHANNEL_SYSTEM],
                        'recipients' => $this->getInspectorIds()
                    ];
                    
                    $result = $this->createAlert($alertData);
                    if ($result['success']) {
                        $alerts[] = $result['alert'];
                    }
                }
            }
        }
        
        return $alerts;
    }
    
    /**
     * ارسال هشدار
     */
    private function sendAlert($alert) {
        $deliveryStatus = [];
        
        foreach ($alert['channels'] as $channel) {
            switch ($channel) {
                case self::CHANNEL_EMAIL:
                    $deliveryStatus[$channel] = $this->sendEmailAlert($alert);
                    break;
                    
                case self::CHANNEL_SMS:
                    $deliveryStatus[$channel] = $this->sendSMSAlert($alert);
                    break;
                    
                case self::CHANNEL_PUSH:
                    $deliveryStatus[$channel] = $this->sendPushAlert($alert);
                    break;
                    
                case self::CHANNEL_SYSTEM:
                    $deliveryStatus[$channel] = ['success' => true, 'message' => 'ثبت شد در سیستم'];
                    break;
            }
        }
        
        // به‌روزرسانی وضعیت ارسال
        $this->db->update($this->table, $alert['id'], ['delivery_status' => $deliveryStatus]);
    }
    
    /**
     * ارسال ایمیل هشدار
     */
    private function sendEmailAlert($alert) {
        // پیاده‌سازی ارسال ایمیل
        // این بخش بر اساس تنظیمات SMTP پیاده‌سازی می‌شود
        return ['success' => true, 'message' => 'ایمیل ارسال شد'];
    }
    
    /**
     * ارسال پیامک هشدار
     */
    private function sendSMSAlert($alert) {
        // پیاده‌سازی ارسال پیامک
        // این بخش بر اساس سرویس پیامک پیاده‌سازی می‌شود
        return ['success' => true, 'message' => 'پیامک ارسال شد'];
    }
    
    /**
     * ارسال اعلان Push
     */
    private function sendPushAlert($alert) {
        // پیاده‌سازی ارسال Push Notification
        // این بخش بر اساس سرویس اعلان‌ها پیاده‌سازی می‌شود
        return ['success' => true, 'message' => 'اعلان ارسال شد'];
    }
    
    /**
     * دریافت شناسه مدیران
     */
    private function getAdminIds() {
        require_once 'User.php';
        $userModel = new User();
        $admins = $userModel->getUsersByRole('admin');
        return array_column($admins, 'id');
    }
    
    /**
     * دریافت شناسه بازرسان
     */
    private function getInspectorIds() {
        require_once 'User.php';
        $userModel = new User();
        $inspectors = $userModel->getUsersByRole('inspector'); // Using getUsersByRole() to get inspectors
        return array_column($inspectors, 'id');
    }
    
    /**
     * تعیین اولویت بر اساس شدت
     */
    private function getPriorityBySeverity($severity) {
        $mapping = [
            'critical' => self::PRIORITY_CRITICAL,
            'major' => self::PRIORITY_HIGH,
            'minor' => self::PRIORITY_MEDIUM
        ];
        
        return $mapping[$severity] ?? self::PRIORITY_MEDIUM;
    }
    
    /**
     * اعمال فیلترها
     */
    private function applyFilters($alerts, $filters) {
        foreach ($filters as $field => $value) {
            if ($value !== null && $value !== '') {
                $alerts = array_filter($alerts, function($alert) use ($field, $value) {
                    return isset($alert[$field]) && $alert[$field] === $value;
                });
            }
        }
        
        return $alerts;
    }
    
    /**
     * مرتب‌سازی هشدارها
     */
    private function sortAlerts($alerts) {
        $priorityOrder = [
            self::PRIORITY_CRITICAL => 4,
            self::PRIORITY_HIGH => 3,
            self::PRIORITY_MEDIUM => 2,
            self::PRIORITY_LOW => 1
        ];
        
        uasort($alerts, function($a, $b) use ($priorityOrder) {
            $priorityA = $priorityOrder[$a['priority']] ?? 0;
            $priorityB = $priorityOrder[$b['priority']] ?? 0;
            
            if ($priorityA === $priorityB) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            }
            
            return $priorityB - $priorityA;
        });
        
        return $alerts;
    }
    
    /**
     * اعتبارسنجی داده‌های هشدار
     */
    private function validateAlertData($data) {
        $errors = [];
        
        // نوع هشدار
        $validTypes = [
            self::TYPE_VIOLATION_OVERDUE, self::TYPE_INSPECTION_DUE,
            self::TYPE_LICENSE_EXPIRY, self::TYPE_COMPLAINT_URGENT,
            self::TYPE_SYSTEM_MAINTENANCE, self::TYPE_SECURITY_BREACH,
            self::TYPE_DATA_BACKUP, self::TYPE_CUSTOM
        ];
        
        if (empty($data['type']) || !in_array($data['type'], $validTypes)) {
            $errors['type'] = 'نوع هشدار نامعتبر است';
        }
        
        // اولویت
        $validPriorities = [self::PRIORITY_LOW, self::PRIORITY_MEDIUM, self::PRIORITY_HIGH, self::PRIORITY_CRITICAL];
        
        if (empty($data['priority']) || !in_array($data['priority'], $validPriorities)) {
            $errors['priority'] = 'اولویت هشدار نامعتبر است';
        }
        
        // عنوان
        if (empty($data['title'])) {
            $errors['title'] = 'عنوان هشدار الزامی است';
        }
        
        // پیام
        if (empty($data['message'])) {
            $errors['message'] = 'متن هشدار الزامی است';
        }
        
        // کانال‌های ارسال
        if (empty($data['channels']) || !is_array($data['channels'])) {
            $errors['channels'] = 'حداقل یک کانال ارسال الزامی است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
}

?>