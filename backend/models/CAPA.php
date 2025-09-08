<?php
require_once __DIR__ . '/JsonDatabase.php';
require_once __DIR__ . '/../config.php';

/**
 * کلاس مدیریت CAPA (Corrective and Preventive Action)
 * مدیریت چرخه حیات اقدامات اصلاحی و پیشگیرانه
 */
class CAPA {
    private $table = 'capas';
    private $db;
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    // انواع CAPA
    const TYPE_CORRECTIVE = 'corrective';     // اصلاحی
    const TYPE_PREVENTIVE = 'preventive';     // پیشگیرانه
    const TYPE_BOTH = 'both';                 // ترکیبی
    
    // وضعیت‌های CAPA
    const STATUS_DRAFT = 'draft';             // پیش‌نویس
    const STATUS_SUBMITTED = 'submitted';     // ارسال شده
    const STATUS_UNDER_REVIEW = 'under_review'; // در حال بررسی
    const STATUS_APPROVED = 'approved';       // تایید شده
    const STATUS_REJECTED = 'rejected';       // رد شده
    const STATUS_IN_PROGRESS = 'in_progress'; // در حال اجرا
    const STATUS_COMPLETED = 'completed';     // تکمیل شده
    const STATUS_VERIFIED = 'verified';       // تایید نهایی
    const STATUS_CLOSED = 'closed';           // بسته شده
    const STATUS_CANCELLED = 'cancelled';     // لغو شده
    
    // اولویت‌ها
    const PRIORITY_LOW = 'low';               // کم
    const PRIORITY_MEDIUM = 'medium';         // متوسط
    const PRIORITY_HIGH = 'high';             // بالا
    const PRIORITY_CRITICAL = 'critical';    // بحرانی
    
    /**
     * دریافت تمام CAPAها
     */
    public function getAll() {
        return $this->db->read($this->table) ?: [];
    }
    
    /**
     * دریافت CAPA بر اساس ID
     */
    public function getById($id) {
        return $this->db->read($this->table, $id);
    }
    
    /**
     * ایجاد CAPA جدید
     */
    public function create($data, $user) {
        $id = 'capa_' . time() . '_' . rand(1000, 9999);
        
        $capa = [
            'id' => $id,
            'title' => $data['title'] ?? 'CAPA جدید',
            'description' => $data['description'] ?? '',
            'type' => $data['type'] ?? self::TYPE_CORRECTIVE,
            'priority' => $data['priority'] ?? self::PRIORITY_MEDIUM,
            'status' => self::STATUS_DRAFT,
            'created_by' => $user['id'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->write($this->table, $capa, $id);
        return $id;
    }
    
    /**
     * بروزرسانی CAPA
     */
    public function update($id, $data, $user) {
        $capa = $this->getById($id);
        if (!$capa) {
            return false;
        }
        
        $capa = array_merge($capa, $data);
        $capa['updated_at'] = date('Y-m-d H:i:s');
        $capa['updated_by'] = $user['id'];
        
        $this->db->write($this->table, $capa, $id);
        return true;
    }
    
    /**
     * حذف CAPA
     */
    public function delete($id, $user) {
        $capa = $this->getById($id);
        if (!$capa) {
            return false;
        }
        
        // Soft delete - change status to cancelled
        return $this->update($id, ['status' => self::STATUS_CANCELLED], $user);
    }
}
?>