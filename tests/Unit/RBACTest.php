<?php

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../backend/utils/RBACManager.php';

class RBACTest extends TestCase
{
    private $rbacManager;
    
    protected function setUp(): void
    {
        $this->rbacManager = new RBACManager();
    }
    
    /**
     * Test citizen role has only complaint permissions
     */
    public function testCitizenHasOnlyComplaintPermissions()
    {
        $citizenPermissions = $this->rbacManager->getRolePermissions('citizen');
        
        // Citizen should only have these permissions
        $expectedPermissions = [
            'complaint:create',
            'complaint:list:self',
            'complaint:view:self'
        ];
        
        $this->assertEquals($expectedPermissions, $citizenPermissions);
    }
    
    /**
     * Test citizen cannot access other routes (should return 403)
     */
    public function testCitizenCannotAccessOtherRoutes()
    {
        // Mock user with citizen role
        $citizenUser = [
            'id' => 'citizen_001',
            'role' => 'citizen',
            'status' => 'active'
        ];
        
        // Test forbidden permissions for citizen
        $forbiddenPermissions = [
            'users.view',
            'pharmacies.view',
            'inspections.view',
            'capa.view',
            'violations.view',
            'files.view',
            'notifications.view',
            'reports.view',
            'system.admin',
            'api.write'
        ];
        
        foreach ($forbiddenPermissions as $permission) {
            $hasPermission = $this->rbacManager->checkUserPermission($citizenUser, $permission);
            $this->assertFalse($hasPermission, "Citizen should not have permission: {$permission}");
        }
    }
    
    /**
     * Test inspector has complaint:update_status permission
     */
    public function testInspectorHasComplaintUpdateStatus()
    {
        $inspectorPermissions = $this->rbacManager->getRolePermissions('inspector');
        $this->assertContains('complaint:update_status', $inspectorPermissions);
    }
    
    /**
     * Test admin has all permissions (*)
     */
    public function testAdminHasAllPermissions()
    {
        $adminPermissions = $this->rbacManager->getRolePermissions('admin');
        $this->assertContains('users.*', $adminPermissions);
        $this->assertContains('system.*', $adminPermissions);
    }
}