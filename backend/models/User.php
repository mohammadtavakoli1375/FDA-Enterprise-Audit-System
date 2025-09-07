<?php
require_once 'Database.php';

/**
 * کلاس مدیریت کاربران
 */
class User {
    private $db;
    private $table = 'users';
    
    // نقش‌های کاربری
    const ROLE_ADMIN = 'admin';
    const ROLE_INSPECTOR = 'inspector';
    const ROLE_PHARMACY_OPERATOR = 'pharmacy_operator';
    const ROLE_CITIZEN = 'citizen';
    
    // وضعیت کاربر
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_SUSPENDED = 'suspended';
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * ثبت کاربر جدید
     */
    public function register($data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validateUserData($data);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // بررسی تکراری نبودن ایمیل و نام کاربری
        if ($this->emailExists($data['email'])) {
            return ['success' => false, 'errors' => ['email' => 'این ایمیل قبلاً ثبت شده است']];
        }
        
        if ($this->usernameExists($data['username'])) {
            return ['success' => false, 'errors' => ['username' => 'این نام کاربری قبلاً ثبت شده است']];
        }
        
        // رمزگذاری پسورد
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['status'] = self::STATUS_ACTIVE;
        $data['last_login'] = null;
        $data['login_attempts'] = 0;
        
        // ثبت کاربر
        $user = $this->db->insert($this->table, $data);
        
        if ($user) {
            // حذف پسورد از پاسخ
            unset($user['password']);
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در ثبت کاربر']];
    }
    
    /**
     * ورود کاربر
     */
    public function login($username, $password) {
        // جستجوی کاربر
        $users = $this->db->search($this->table, ['username' => $username]);
        
        if (empty($users)) {
            $users = $this->db->search($this->table, ['email' => $username]);
        }
        
        if (empty($users)) {
            return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
        }
        
        $user = array_values($users)[0];
        
        // بررسی وضعیت کاربر
        if ($user['status'] !== self::STATUS_ACTIVE) {
            return ['success' => false, 'message' => 'حساب کاربری غیرفعال است'];
        }
        
        // بررسی تعداد تلاش‌های ناموفق
        if ($user['login_attempts'] >= 5) {
            return ['success' => false, 'message' => 'حساب کاربری به دلیل تلاش‌های ناموفق مسدود شده است'];
        }
        
        // بررسی رمز عبور
        if (!password_verify($password, $user['password'])) {
            // افزایش تعداد تلاش‌های ناموفق
            $this->db->update($this->table, $user['id'], [
                'login_attempts' => $user['login_attempts'] + 1
            ]);
            
            return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
        }
        
        // به‌روزرسانی اطلاعات ورود
        $this->db->update($this->table, $user['id'], [
            'last_login' => date('Y-m-d H:i:s'),
            'login_attempts' => 0
        ]);
        
        // حذف پسورد از پاسخ
        unset($user['password']);
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * دریافت اطلاعات کاربر
     */
    public function getUser($id) {
        $user = $this->db->read($this->table, $id);
        
        if ($user) {
            unset($user['password']);
        }
        
        return $user;
    }
    
    /**
     * دریافت همه کاربران
     */
    public function getAllUsers($filters = []) {
        $users = $this->db->read($this->table);
        
        // اعمال فیلترها
        if (!empty($filters)) {
            foreach ($filters as $field => $value) {
                $users = array_filter($users, function($user) use ($field, $value) {
                    return isset($user[$field]) && $user[$field] === $value;
                });
            }
        }
        
        // حذف پسوردها
        foreach ($users as &$user) {
            unset($user['password']);
        }
        
        return array_values($users);
    }
    
    /**
     * دریافت کاربران بر اساس نقش
     */
    public function getUsersByRole($role) {
        $users = $this->db->search($this->table, ['role' => $role]);
        
        // حذف پسوردها
        foreach ($users as &$user) {
            unset($user['password']);
        }
        
        return array_values($users);
    }
    
    /**
     * به‌روزرسانی کاربر
     */
    public function updateUser($id, $data) {
        // اعتبارسنجی داده‌ها
        $validation = $this->validateUserData($data, $id);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }
        
        // رمزگذاری پسورد در صورت وجود
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }
        
        $result = $this->db->update($this->table, $id, $data);
        
        if ($result) {
            $user = $this->getUser($id);
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'errors' => ['general' => 'خطا در به‌روزرسانی کاربر']];
    }
    
    /**
     * حذف کاربر
     */
    public function deleteUser($id) {
        return $this->db->delete($this->table, $id);
    }
    
    /**
     * تغییر وضعیت کاربر
     */
    public function changeStatus($id, $status) {
        $validStatuses = [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_SUSPENDED];
        
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'وضعیت نامعتبر'];
        }
        
        $result = $this->db->update($this->table, $id, ['status' => $status]);
        
        return ['success' => $result, 'message' => $result ? 'وضعیت کاربر تغییر یافت' : 'خطا در تغییر وضعیت'];
    }
    
    /**
     * بررسی وجود ایمیل
     */
    private function emailExists($email, $excludeId = null) {
        $users = $this->db->search($this->table, ['email' => $email]);
        
        if ($excludeId) {
            unset($users[$excludeId]);
        }
        
        return !empty($users);
    }
    
    /**
     * بررسی وجود نام کاربری
     */
    private function usernameExists($username, $excludeId = null) {
        $users = $this->db->search($this->table, ['username' => $username]);
        
        if ($excludeId) {
            unset($users[$excludeId]);
        }
        
        return !empty($users);
    }
    
    /**
     * اعتبارسنجی داده‌های کاربر
     */
    private function validateUserData($data, $excludeId = null) {
        $errors = [];
        
        // نام
        if (empty($data['first_name'])) {
            $errors['first_name'] = 'نام الزامی است';
        }
        
        // نام خانوادگی
        if (empty($data['last_name'])) {
            $errors['last_name'] = 'نام خانوادگی الزامی است';
        }
        
        // نام کاربری
        if (empty($data['username'])) {
            $errors['username'] = 'نام کاربری الزامی است';
        } elseif (strlen($data['username']) < 3) {
            $errors['username'] = 'نام کاربری باید حداقل 3 کاراکتر باشد';
        } elseif (!$excludeId && $this->usernameExists($data['username'], $excludeId)) {
            $errors['username'] = 'این نام کاربری قبلاً ثبت شده است';
        }
        
        // ایمیل
        if (empty($data['email'])) {
            $errors['email'] = 'ایمیل الزامی است';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'فرمت ایمیل نامعتبر است';
        } elseif (!$excludeId && $this->emailExists($data['email'], $excludeId)) {
            $errors['email'] = 'این ایمیل قبلاً ثبت شده است';
        }
        
        // رمز عبور (فقط برای کاربر جدید یا تغییر رمز)
        if (!$excludeId || (!empty($data['password']))) {
            if (empty($data['password'])) {
                $errors['password'] = 'رمز عبور الزامی است';
            } elseif (strlen($data['password']) < 6) {
                $errors['password'] = 'رمز عبور باید حداقل 6 کاراکتر باشد';
            }
        }
        
        // نقش کاربری
        $validRoles = [self::ROLE_ADMIN, self::ROLE_INSPECTOR, self::ROLE_PHARMACY_OPERATOR, self::ROLE_CITIZEN];
        if (empty($data['role']) || !in_array($data['role'], $validRoles)) {
            $errors['role'] = 'نقش کاربری نامعتبر است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    /**
     * دریافت آمار کاربران
     */
    public function getStats() {
        $users = $this->db->read($this->table);
        
        $stats = [
            'total' => count($users),
            'active' => 0,
            'inactive' => 0,
            'suspended' => 0,
            'by_role' => [
                self::ROLE_ADMIN => 0,
                self::ROLE_INSPECTOR => 0,
                self::ROLE_PHARMACY_OPERATOR => 0,
                self::ROLE_CITIZEN => 0
            ]
        ];
        
        foreach ($users as $user) {
            // آمار وضعیت
            if (isset($stats[$user['status']])) {
                $stats[$user['status']]++;
            }
            
            // آمار نقش
            if (isset($stats['by_role'][$user['role']])) {
                $stats['by_role'][$user['role']]++;
            }
        }
        
        return $stats;
    }
}

?>