<?php
/**
 * Role-Based Access Control (RBAC) Manager
 * مدیریت کنترل دسترسی مبتنی بر نقش
 */

class RBACManager {
    private $permissions = [];
    private $roleHierarchy = [];
    
    public function __construct() {
        $this->initializePermissions();
        $this->initializeRoleHierarchy();
    }
    
    /**
     * Initialize system permissions
     */
    private function initializePermissions() {
        $this->permissions = [
            // User Management
            'users.view' => 'مشاهده کاربران',
            'users.create' => 'ایجاد کاربر',
            'users.edit' => 'ویرایش کاربر',
            'users.delete' => 'حذف کاربر',
            'users.manage_roles' => 'مدیریت نقش‌های کاربران',
            
            // Pharmacy Management
            'pharmacies.view' => 'مشاهده داروخانه‌ها',
            'pharmacies.create' => 'ایجاد داروخانه',
            'pharmacies.edit' => 'ویرایش داروخانه',
            'pharmacies.delete' => 'حذف داروخانه',
            'pharmacies.manage' => 'مدیریت کامل داروخانه‌ها',
            
            // Inspection Management
            'inspections.view' => 'مشاهده بازرسی‌ها',
            'inspections.create' => 'ایجاد بازرسی',
            'inspections.edit' => 'ویرایش بازرسی',
            'inspections.delete' => 'حذف بازرسی',
            'inspections.approve' => 'تایید بازرسی',
            'inspections.schedule' => 'زمان‌بندی بازرسی',
            
            // CAPA Management
            'capa.view' => 'مشاهده CAPA',
            'capa.create' => 'ایجاد CAPA',
            'capa.edit' => 'ویرایش CAPA',
            'capa.delete' => 'حذف CAPA',
            'capa.approve' => 'تایید CAPA',
            'capa.assign' => 'واگذاری CAPA',
            'capa.close' => 'بستن CAPA',
            
            // Complaint Management
            'complaints.view' => 'مشاهده شکایات',
            'complaints.create' => 'ایجاد شکایت',
            'complaints.edit' => 'ویرایش شکایت',
            'complaints.delete' => 'حذف شکایت',
            'complaints.investigate' => 'بررسی شکایت',
            'complaints.resolve' => 'حل شکایت',
            
            // Violation Management
            'violations.view' => 'مشاهده تخلفات',
            'violations.create' => 'ایجاد تخلف',
            'violations.edit' => 'ویرایش تخلف',
            'violations.delete' => 'حذف تخلف',
            'violations.investigate' => 'بررسی تخلف',
            'violations.penalize' => 'اعمال جریمه',
            
            // File Management
            'files.view' => 'مشاهده فایل‌ها',
            'files.upload' => 'آپلود فایل',
            'files.download' => 'دانلود فایل',
            'files.delete' => 'حذف فایل',
            'files.manage_permissions' => 'مدیریت مجوزهای فایل',
            'files.verify_integrity' => 'تایید یکپارچگی فایل',
            
            // Notification Management
            'notifications.view' => 'مشاهده اعلانات',
            'notifications.send' => 'ارسال اعلان',
            'notifications.broadcast' => 'ارسال اعلان عمومی',
            'notifications.manage_templates' => 'مدیریت قالب‌های اعلان',
            
            // Reporting
            'reports.view' => 'مشاهده گزارش‌ها',
            'reports.create' => 'ایجاد گزارش',
            'reports.export' => 'خروجی گزارش',
            'reports.advanced' => 'گزارش‌های پیشرفته',
            
            // System Administration
            'system.admin' => 'مدیریت سیستم',
            'system.config' => 'تنظیمات سیستم',
            'system.logs' => 'مشاهده لاگ‌ها',
            'system.backup' => 'پشتیبان‌گیری',
            'system.security' => 'مدیریت امنیت',
            'system.monitoring' => 'نظارت بر سیستم',
            
            // API Access
            'api.read' => 'دسترسی خواندن API',
            'api.write' => 'دسترسی نوشتن API',
            'api.admin' => 'دسترسی مدیریت API'
        ];
    }
    
    /**
     * Initialize role hierarchy and permissions
     */
    private function initializeRoleHierarchy() {
        $this->roleHierarchy = [
            'admin' => [
                'inherits' => [],
                'permissions' => [
                    // Full system access
                    'users.*',
                    'pharmacies.*',
                    'inspections.*',
                    'capa.*',
                    'complaints.*',
                    'violations.*',
                    'files.*',
                    'notifications.*',
                    'reports.*',
                    'system.*',
                    'api.*'
                ]
            ],
            
            'inspector' => [
                'inherits' => [],
                'permissions' => [
                    // User management (limited)
                    'users.view',
                    
                    // Pharmacy management
                    'pharmacies.view',
                    'pharmacies.edit',
                    
                    // Inspection management
                    'inspections.*',
                    
                    // CAPA management
                    'capa.view',
                    'capa.create',
                    'capa.edit',
                    'capa.approve',
                    'capa.assign',
                    'capa.close',
                    
                    // Complaint management
                    'complaints.view',
                    'complaints.investigate',
                    'complaints.resolve',
                    'complaint:update_status',
                    
                    // Violation management
                    'violations.*',
                    
                    // File management
                    'files.view',
                    'files.upload',
                    'files.download',
                    'files.verify_integrity',
                    
                    // Notifications
                    'notifications.view',
                    'notifications.send',
                    
                    // Reporting
                    'reports.view',
                    'reports.create',
                    'reports.export',
                    
                    // API access
                    'api.read',
                    'api.write'
                ]
            ],
            
            'pharmacy_operator' => [
                'inherits' => [],
                'permissions' => [
                    // Limited user view
                    'users.view',
                    
                    // Own pharmacy management
                    'pharmacies.view',
                    'pharmacies.edit', // Only own pharmacy
                    
                    // Inspection view
                    'inspections.view',
                    
                    // CAPA management (assigned)
                    'capa.view',
                    'capa.edit', // Only assigned CAPAs
                    
                    // Complaint management
                    'complaints.view',
                    'complaints.create',
                    
                    // File management
                    'files.view',
                    'files.upload',
                    'files.download',
                    
                    // Notifications
                    'notifications.view',
                    
                    // Basic reporting
                    'reports.view',
                    
                    // API access
                    'api.read'
                ]
            ],
            
            'citizen' => [
                'inherits' => [],
                'permissions' => [
                    // Complaint management (limited to own complaints only)
                    'complaint:create',
                    'complaint:list:self',
                    'complaint:view:self'
                ]
            ]
        ];
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($userId, $permission, $resourceId = null) {
        $user = Database::find('users', $userId);
        if (!$user) {
            return false;
        }
        
        // Check if user is active
        if ($user['status'] !== 'active') {
            return false;
        }
        
        // Development RBAC Relaxation
        if ($this->isDevRbacRelaxed() && $user['role'] === 'admin') {
            // در محیط development، admin می‌تواند به مسیرهای citizen دسترسی داشته باشد
            if (strpos($permission, 'citizen.') === 0 || $permission === 'notifications.sse') {
                return true;
            }
        }
        
        // Get user role permissions
        $rolePermissions = $this->getRolePermissions($user['role']);
        
        // Check direct permission
        if ($this->checkPermissionMatch($permission, $rolePermissions)) {
            // Additional context-based checks
            return $this->checkContextualPermission($user, $permission, $resourceId);
        }
        
        // Check user-specific permissions
        $userPermissions = $this->getUserSpecificPermissions($userId);
        if ($this->checkPermissionMatch($permission, $userPermissions)) {
            return $this->checkContextualPermission($user, $permission, $resourceId);
        }
        
        return false;
    }
    
    /**
     * Check if development RBAC relaxation is enabled
     */
    private function isDevRbacRelaxed() {
        return (defined('DEV_RBAC_RELAX') && DEV_RBAC_RELAX) || 
               ($_ENV['DEV_RBAC_RELAX'] ?? false) === '1' || 
               ($_ENV['DEV_RBAC_RELAX'] ?? false) === true;
    }
    
    /**
     * Get all permissions for a role
     */
    public function getRolePermissions($role) {
        if (!isset($this->roleHierarchy[$role])) {
            return [];
        }
        
        $permissions = $this->roleHierarchy[$role]['permissions'];
        
        // Add inherited permissions
        foreach ($this->roleHierarchy[$role]['inherits'] as $inheritedRole) {
            $permissions = array_merge($permissions, $this->getRolePermissions($inheritedRole));
        }
        
        return array_unique($permissions);
    }
    
    /**
     * Check if permission matches any in the list (supports wildcards)
     */
    private function checkPermissionMatch($permission, $permissionList) {
        foreach ($permissionList as $allowedPermission) {
            if ($allowedPermission === $permission) {
                return true;
            }
            
            // Check wildcard permissions
            if (str_ends_with($allowedPermission, '*')) {
                $prefix = rtrim($allowedPermission, '*');
                if (str_starts_with($permission, $prefix)) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Check contextual permissions (resource-specific)
     */
    private function checkContextualPermission($user, $permission, $resourceId) {
        // For pharmacy operators, check if they own the resource
        if ($user['role'] === 'pharmacy_operator') {
            return $this->checkPharmacyOperatorAccess($user, $permission, $resourceId);
        }
        
        // For citizens, check if they own the resource
        if ($user['role'] === 'citizen') {
            return $this->checkCitizenAccess($user, $permission, $resourceId);
        }
        
        // Admins and inspectors have full access within their permissions
        return true;
    }
    
    /**
     * Check pharmacy operator access to resources
     */
    private function checkPharmacyOperatorAccess($user, $permission, $resourceId) {
        if (!$resourceId) {
            return true; // No specific resource check needed
        }
        
        // Get user's pharmacy
        $userPharmacy = $this->getUserPharmacy($user['id']);
        if (!$userPharmacy) {
            return false;
        }
        
        // Check resource ownership based on permission type
        if (str_starts_with($permission, 'pharmacies.')) {
            return $resourceId === $userPharmacy['id'];
        }
        
        if (str_starts_with($permission, 'capa.')) {
            $capa = Database::find('capas', $resourceId);
            return $capa && ($capa['pharmacy_id'] === $userPharmacy['id'] || $capa['assigned_to'] === $user['id']);
        }
        
        if (str_starts_with($permission, 'inspections.')) {
            $inspection = Database::find('inspections', $resourceId);
            return $inspection && $inspection['pharmacy_id'] === $userPharmacy['id'];
        }
        
        if (str_starts_with($permission, 'complaints.')) {
            $complaint = Database::find('complaints', $resourceId);
            return $complaint && $complaint['pharmacy_id'] === $userPharmacy['id'];
        }
        
        return true;
    }
    
    /**
     * Check citizen access to resources
     */
    private function checkCitizenAccess($user, $permission, $resourceId) {
        if (!$resourceId) {
            return true;
        }
        
        // Citizens can only access their own complaints and files
        if (str_starts_with($permission, 'complaints.')) {
            $complaint = Database::find('complaints', $resourceId);
            return $complaint && $complaint['created_by'] === $user['id'];
        }
        
        if (str_starts_with($permission, 'files.')) {
            $file = Database::find('file_uploads', $resourceId);
            return $file && $file['uploaded_by'] === $user['id'];
        }
        
        return true;
    }
    
    /**
     * Get user's pharmacy (for pharmacy operators)
     */
    private function getUserPharmacy($userId) {
        // This would depend on your user-pharmacy relationship structure
        // For now, assume there's a user_pharmacies table or pharmacy_id in users table
        $userPharmacy = Database::queryOne("
            SELECT p.* FROM pharmacies p
            JOIN user_pharmacies up ON p.id = up.pharmacy_id
            WHERE up.user_id = :user_id AND up.is_active = true
            LIMIT 1
        ", ['user_id' => $userId]);
        
        return $userPharmacy;
    }
    
    /**
     * Check if user has specific permission (for testing)
     */
    public function checkUserPermission($user, $permission) {
        if (!$user || $user['status'] !== 'active') {
            return false;
        }
        
        $rolePermissions = $this->getRolePermissions($user['role']);
        return $this->checkPermissionMatch($permission, $rolePermissions);
    }
    
    /**
     * Get user-specific permissions
     */
    private function getUserSpecificPermissions($userId) {
        $permissions = Database::where('user_permissions', [
            'user_id' => $userId,
            'is_active' => true
        ]);
        
        $permissionList = [];
        foreach ($permissions as $permission) {
            if (!$permission['expires_at'] || strtotime($permission['expires_at']) > time()) {
                $permissionList[] = $permission['permission'];
            }
        }
        
        return $permissionList;
    }
    
    /**
     * Grant permission to user
     */
    public function grantPermission($userId, $permission, $grantedBy, $expiresAt = null) {
        // Validate permission exists
        if (!$this->isValidPermission($permission)) {
            throw new Exception("Invalid permission: {$permission}");
        }
        
        // Check if granter has permission to grant this
        if (!$this->hasPermission($grantedBy, 'users.manage_roles')) {
            throw new Exception('Insufficient permissions to grant access');
        }
        
        $permissionData = [
            'user_id' => $userId,
            'permission' => $permission,
            'granted_by' => $grantedBy,
            'granted_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expiresAt,
            'is_active' => true
        ];
        
        return Database::insert('user_permissions', $permissionData);
    }
    
    /**
     * Revoke permission from user
     */
    public function revokePermission($userId, $permission, $revokedBy) {
        // Check if revoker has permission
        if (!$this->hasPermission($revokedBy, 'users.manage_roles')) {
            throw new Exception('Insufficient permissions to revoke access');
        }
        
        return Database::query("
            UPDATE user_permissions 
            SET is_active = false, revoked_by = :revoked_by, revoked_at = :revoked_at
            WHERE user_id = :user_id AND permission = :permission AND is_active = true
        ", [
            'user_id' => $userId,
            'permission' => $permission,
            'revoked_by' => $revokedBy,
            'revoked_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Check if permission is valid
     */
    private function isValidPermission($permission) {
        // Check exact match
        if (isset($this->permissions[$permission])) {
            return true;
        }
        
        // Check wildcard patterns
        foreach (array_keys($this->permissions) as $validPermission) {
            if (str_starts_with($permission, rtrim($validPermission, '*'))) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get all available permissions
     */
    public function getAllPermissions() {
        return $this->permissions;
    }
    
    /**
     * Get permissions by category
     */
    public function getPermissionsByCategory() {
        $categories = [];
        
        foreach ($this->permissions as $permission => $description) {
            $category = explode('.', $permission)[0];
            $categories[$category][] = [
                'permission' => $permission,
                'description' => $description
            ];
        }
        
        return $categories;
    }
    
    /**
     * Get user's effective permissions
     */
    public function getUserEffectivePermissions($userId) {
        $user = Database::find('users', $userId);
        if (!$user) {
            return [];
        }
        
        $rolePermissions = $this->getRolePermissions($user['role']);
        $userPermissions = $this->getUserSpecificPermissions($userId);
        
        return array_unique(array_merge($rolePermissions, $userPermissions));
    }
    
    /**
     * Check multiple permissions at once
     */
    public function hasAnyPermission($userId, $permissions, $resourceId = null) {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($userId, $permission, $resourceId)) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Check if user has all permissions
     */
    public function hasAllPermissions($userId, $permissions, $resourceId = null) {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($userId, $permission, $resourceId)) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Get RBAC audit log
     */
    public function getAuditLog($userId = null, $limit = 100) {
        $conditions = [];
        $params = ['limit' => $limit];
        
        if ($userId) {
            $conditions[] = 'user_id = :user_id';
            $params['user_id'] = $userId;
        }
        
        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        
        return Database::query("
            SELECT 
                up.*,
                u1.first_name || ' ' || u1.last_name as user_name,
                u2.first_name || ' ' || u2.last_name as granted_by_name,
                u3.first_name || ' ' || u3.last_name as revoked_by_name
            FROM user_permissions up
            LEFT JOIN users u1 ON up.user_id = u1.id
            LEFT JOIN users u2 ON up.granted_by = u2.id
            LEFT JOIN users u3 ON up.revoked_by = u3.id
            {$whereClause}
            ORDER BY up.granted_at DESC
            LIMIT :limit
        ", $params);
    }
}

?>