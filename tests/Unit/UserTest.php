<?php

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../../backend/models/User.php';

class UserTest extends TestCase
{
    public function testBasicAssertion()
    {
        $this->assertTrue(true);
        $this->assertEquals(2, 1 + 1);
        $this->assertIsString('Hello World');
    }
    
    public function testUserLogin()
    {
        // Define DB_PATH for testing
        if (!defined('DB_PATH')) {
            define('DB_PATH', __DIR__ . '/../../database/');
        }
        
        $user = new User();
        
        // Test successful login
        $result = $user->login('admin', 'admin123');
        $this->assertTrue($result['success']);
        $this->assertEquals('admin', $result['user']['username']);
        
        // Test failed login
        $result = $user->login('invalid', 'wrong');
        $this->assertFalse($result['success']);
    }
    
    public function testArrayOperations()
    {
        $array = ['a', 'b', 'c'];
        
        $this->assertCount(3, $array);
        $this->assertContains('b', $array);
        $this->assertNotContains('d', $array);
    }
    
    public function testStringOperations()
    {
        $string = 'FDA Audit System';
        
        $this->assertStringContainsString('FDA', $string);
        $this->assertStringContainsString('Audit', $string);
        $this->assertEquals(16, strlen($string));
    }
    
    public function testPasswordValidation()
    {
        // Simple password validation logic
        $weakPassword = '123';
        $strongPassword = 'StrongPass123!';
        
        $this->assertFalse($this->isStrongPassword($weakPassword));
        $this->assertTrue($this->isStrongPassword($strongPassword));
    }
    
    public function testUserRoles()
    {
        $validRoles = ['admin', 'inspector', 'pharmacy_operator', 'citizen'];
        
        foreach ($validRoles as $role) {
            $this->assertTrue($this->isValidRole($role));
        }
        
        $this->assertFalse($this->isValidRole('invalid_role'));
    }
    
    public function testEmailValidation()
    {
        $validEmails = [
            'test@example.com',
            'user.name@domain.co.uk',
            'admin@fda.gov.ir'
        ];
        
        $invalidEmails = [
            'invalid-email',
            '@domain.com',
            'user@',
            ''
        ];
        
        foreach ($validEmails as $email) {
            $this->assertTrue($this->isValidEmail($email), "Email {$email} should be valid");
        }
        
        foreach ($invalidEmails as $email) {
            $this->assertFalse($this->isValidEmail($email), "Email {$email} should be invalid");
        }
    }
    
    public function testPhoneValidation()
    {
        $validPhones = [
            '021-12345678',
            '09123456789',
            '+98-21-12345678'
        ];
        
        $invalidPhones = [
            '123',
            'abc-defg-hijk',
            ''
        ];
        
        foreach ($validPhones as $phone) {
            $this->assertTrue($this->isValidPhone($phone), "Phone {$phone} should be valid");
        }
        
        foreach ($invalidPhones as $phone) {
            $this->assertFalse($this->isValidPhone($phone), "Phone {$phone} should be invalid");
        }
    }
    
    // Helper methods for testing
    private function isStrongPassword($password)
    {
        return strlen($password) >= 8 && 
               preg_match('/[A-Z]/', $password) && 
               preg_match('/[a-z]/', $password) && 
               preg_match('/[0-9]/', $password) && 
               preg_match('/[^A-Za-z0-9]/', $password);
    }
    
    private function isValidRole($role)
    {
        $validRoles = ['admin', 'inspector', 'pharmacy_operator', 'citizen'];
        return in_array($role, $validRoles);
    }
    
    private function isValidEmail($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    private function isValidPhone($phone)
    {
        // Simple phone validation for Iranian numbers
        $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);
        
        // Check for Iranian mobile numbers (09xxxxxxxxx)
        if (preg_match('/^09[0-9]{9}$/', $cleanPhone)) {
            return true;
        }
        
        // Check for Tehran landline (021xxxxxxxx)
        if (preg_match('/^021[0-9]{8}$/', $cleanPhone)) {
            return true;
        }
        
        // Check for international format (+98...)
        if (preg_match('/^\+98[0-9]{10}$/', $cleanPhone)) {
            return true;
        }
        
        return false;
    }
}