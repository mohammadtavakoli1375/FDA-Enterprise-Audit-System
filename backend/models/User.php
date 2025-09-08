<?php
require_once __DIR__ . '/JsonDatabase.php';
require_once __DIR__ . '/../utils/PasswordPolicy.php';
require_once __DIR__ . '/../utils/SessionManager.php';
require_once __DIR__ . '/../utils/MFA.php';

/**
 * کلاس مدیریت کاربران
 */
class User {
    private $table = 'users';
    private $db;
    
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
        $this->db = new JsonDatabase();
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
        
        // اعتبارسنجی رمز عبور با PasswordPolicy
        $passwordValidation = PasswordPolicy::validate($data['password']);
        if (!$passwordValidation['valid']) {
            return ['success' => false, 'errors' => ['password' => $passwordValidation['errors']]];
        }
        
        // رمزگذاری پسورد
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['password_changed_at'] = date('Y-m-d H:i:s');
        $data['status'] = self::STATUS_ACTIVE;
        $data['last_login'] = null;
        $data['login_attempts'] = 0;
        $data['mfa_enabled'] = false;
        $data['mfa_method'] = 'sms';
        
        // ثبت کاربر
        $user = Database::insert($this->table, $data);
        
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
        $users = $this->db->read($this->table);
        $user = null;
        
        foreach ($users as $u) {
            if ($u['username'] === $username || $u['email'] === $username) {
                $user = $u;
                break;
            }
        }
        
        if (!$user) {
            return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
        }
        
        // بررسی وضعیت کاربر
        if ($user['status'] !== self::STATUS_ACTIVE) {
            return ['success' => false, 'message' => 'حساب کاربری غیرفعال است'];
        }
        
        // بررسی تعداد تلاش‌های ناموفق
        if (isset($user['login_attempts']) && $user['login_attempts'] >= 5) {
            return ['success' => false, 'message' => 'حساب کاربری به دلیل تلاش‌های ناموفق مسدود شده است'];
        }
        
        // بررسی رمز عبور
        if (!password_verify($password, $user['password'])) {
            // افزایش تعداد تلاش‌های ناموفق
            $user['login_attempts'] = ($user['login_attempts'] ?? 0) + 1;
            $this->db->write($this->table, [$user['id'] => $user]);
            
            return ['success' => false, 'message' => 'نام کاربری یا رمز عبور اشتباه است'];
        }
        
        // بررسی انقضای رمز عبور
        if (isset($user['password_changed_at']) && 
            PasswordPolicy::isExpired($user['password_changed_at'])) {
            return [
                'success' => false, 
                'message' => 'رمز عبور منقضی شده است',
                'requires_password_change' => true
            ];
        }
        
        // ایجاد جلسه
        SessionManager::init();
        $sessionId = SessionManager::createSession(
            $user['id'],
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        );
        
        // بررسی MFA
        $requiresMfa = isset($user['mfa_enabled']) && $user['mfa_enabled'];
        
        // به‌روزرسانی اطلاعات ورود
        $user['last_login'] = date('Y-m-d H:i:s');
        $user['login_attempts'] = 0;
        $this->db->write($this->table, [$user['id'] => $user]);
        
        // حذف پسورد از پاسخ
        unset($user['password']);
        
        $response = [
            'success' => true, 
            'user' => $user,
            'session_id' => $sessionId
        ];
        
        // اگر MFA فعال است، کد ارسال کن
        if ($requiresMfa) {
            MFA::init();
            $mfaResult = MFA::generateCode($user['id'], $user['mfa_method'] ?? 'sms');
            $response['requires_mfa'] = true;
            $response['mfa_method'] = $user['mfa_method'] ?? 'sms';
        }
        
        return $response;
    }
    
    /**
     * دریافت اطلاعات کاربر
     */
    public function getUser($id) {
        $user = Database::find($this->table, $id);
        
        if ($user) {
            unset($user['password']);
        }
        
        return $user;
    }
    
    /**
     * دریافت همه کاربران
     */
    public function getAllUsers($filters = []) {
        if (!empty($filters)) {
            $users = Database::where($this->table, $filters);
        } else {
            $users = Database::read($this->table);
        }
        
        // حذف پسوردها
        foreach ($users as &$user) {
            unset($user['password']);
        }
        
        return $users;
    }
    
    /**
     * دریافت کاربران بر اساس نقش
     */
    public function getUsersByRole($role) {
        $users = Database::where($this->table, ['role' => $role]);
        
        // حذف پسوردها
        foreach ($users as &$user) {
            unset($user['password']);
        }
        
        return $users;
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
        
        $result = Database::update($this->table, $id, $data);
        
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
        return Database::delete($this->table, $id);
    }
    
    /**
     * تغییر وضعیت کاربر
     */
    public function changeStatus($id, $status) {
        $validStatuses = [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_SUSPENDED];
        
        if (!in_array($status, $validStatuses)) {
            return ['success' => false, 'message' => 'وضعیت نامعتبر'];
        }
        
        $result = Database::update($this->table, $id, ['status' => $status]);
        
        return ['success' => $result, 'message' => $result ? 'وضعیت کاربر تغییر یافت' : 'خطا در تغییر وضعیت'];
    }
    
    /**
     * بررسی وجود ایمیل
     */
    private function emailExists($email, $excludeId = null) {
        $users = Database::where($this->table, ['email' => $email]);
        
        if ($excludeId && !empty($users)) {
            $users = array_filter($users, function($user) use ($excludeId) {
                return $user['id'] !== $excludeId;
            });
        }
        
        return !empty($users);
    }
    
    /**
     * بررسی وجود نام کاربری
     */
    private function usernameExists($username, $excludeId = null) {
        $users = Database::where($this->table, ['username' => $username]);
        
        if ($excludeId && !empty($users)) {
            $users = array_filter($users, function($user) use ($excludeId) {
                return $user['id'] !== $excludeId;
            });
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
        $stats = [
            'total' => Database::count($this->table),
            'active' => Database::count($this->table, ['status' => self::STATUS_ACTIVE]),
            'inactive' => Database::count($this->table, ['status' => self::STATUS_INACTIVE]),
            'suspended' => Database::count($this->table, ['status' => self::STATUS_SUSPENDED]),
            'by_role' => [
                self::ROLE_ADMIN => Database::count($this->table, ['role' => self::ROLE_ADMIN]),
                self::ROLE_INSPECTOR => Database::count($this->table, ['role' => self::ROLE_INSPECTOR]),
                self::ROLE_PHARMACY_OPERATOR => Database::count($this->table, ['role' => self::ROLE_PHARMACY_OPERATOR]),
                self::ROLE_CITIZEN => Database::count($this->table, ['role' => self::ROLE_CITIZEN])
            ]
        ];
        
        return $stats;
    }
}

?>