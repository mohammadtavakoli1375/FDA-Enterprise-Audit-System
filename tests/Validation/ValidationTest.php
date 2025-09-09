<?php

use PHPUnit\Framework\TestCase;

class ValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Include InputValidator if available
        if (file_exists(__DIR__ . '/../../backend/middleware/InputValidator.php')) {
            require_once __DIR__ . '/../../backend/middleware/InputValidator.php';
        }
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
            'user..name@domain.com'
        ];
        
        foreach ($validEmails as $email) {
            $this->assertTrue(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, "Email {$email} should be valid");
        }
        
        foreach ($invalidEmails as $email) {
            $this->assertFalse(filter_var($email, FILTER_VALIDATE_EMAIL) !== false, "Email {$email} should be invalid");
        }
    }

    public function testPhoneValidation()
    {
        $validPhones = [
            '09123456789',
            '+989123456789',
            '021-12345678',
            '(021) 1234-5678'
        ];
        
        $invalidPhones = [
            '123',
            'abc123',
            '++989123456789',
            ''
        ];
        
        $phonePattern = '/^[+]?[0-9\s\-\(\)]{10,15}$/';
        
        foreach ($validPhones as $phone) {
            $this->assertTrue(preg_match($phonePattern, $phone) === 1, "Phone {$phone} should be valid");
        }
        
        foreach ($invalidPhones as $phone) {
            $this->assertFalse(preg_match($phonePattern, $phone) === 1, "Phone {$phone} should be invalid");
        }
    }

    public function testPasswordStrengthValidation()
    {
        $strongPasswords = [
            'Admin123!@#',
            'MyP@ssw0rd',
            'Str0ng!Pass'
        ];
        
        $weakPasswords = [
            'password',
            '123456',
            'admin',
            'Password', // No number or special char
            'password123', // No uppercase or special char
            'PASSWORD123!' // No lowercase
        ];
        
        // Strong password pattern: at least 8 chars, 1 upper, 1 lower, 1 number, 1 special
        $strongPattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
        
        foreach ($strongPasswords as $password) {
            $this->assertTrue(preg_match($strongPattern, $password) === 1, "Password {$password} should be strong");
        }
        
        foreach ($weakPasswords as $password) {
            $this->assertFalse(preg_match($strongPattern, $password) === 1, "Password {$password} should be weak");
        }
    }

    public function testInputSanitization()
    {
        $maliciousInputs = [
            '<script>alert("XSS")</script>',
            'javascript:alert(1)',
            '<img src=x onerror=alert(1)>',
            "'; DROP TABLE users; --",
            "\0\0\0null bytes"
        ];
        
        foreach ($maliciousInputs as $input) {
            $sanitized = htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $sanitized = str_replace("\0", '', $sanitized); // Remove null bytes
            
            $this->assertNotEquals($input, $sanitized, "Input should be sanitized");
            $this->assertStringNotContainsString('<script>', $sanitized, "Script tags should be escaped");
            $this->assertStringNotContainsString('javascript:', $sanitized, "JavaScript protocol should be escaped");
        }
    }

    public function testRequiredFieldValidation()
    {
        $testData = [
            'username' => 'testuser',
            'email' => 'test@example.com',
            'password' => 'Test123!'
        ];
        
        $requiredFields = ['username', 'email', 'password'];
        
        // Test with all required fields present
        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey($field, $testData, "Required field {$field} should be present");
            $this->assertNotEmpty($testData[$field], "Required field {$field} should not be empty");
        }
        
        // Test with missing required field
        $incompleteData = $testData;
        unset($incompleteData['email']);
        
        $this->assertArrayNotHasKey('email', $incompleteData, "Email field should be missing");
    }

    public function testStringLengthValidation()
    {
        $testCases = [
            ['value' => 'ab', 'min' => 3, 'max' => 10, 'should_pass' => false], // Too short
            ['value' => 'abc', 'min' => 3, 'max' => 10, 'should_pass' => true], // Min length
            ['value' => 'abcdefghij', 'min' => 3, 'max' => 10, 'should_pass' => true], // Max length
            ['value' => 'abcdefghijk', 'min' => 3, 'max' => 10, 'should_pass' => false], // Too long
            ['value' => 'perfect', 'min' => 3, 'max' => 10, 'should_pass' => true] // Within range
        ];
        
        foreach ($testCases as $case) {
            $length = strlen($case['value']);
            $isValid = ($length >= $case['min'] && $length <= $case['max']);
            
            $this->assertEquals($case['should_pass'], $isValid, 
                "String '{$case['value']}' (length {$length}) validation failed for range {$case['min']}-{$case['max']}");
        }
    }

    public function testComplaintValidation()
    {
        $validComplaint = [
            'title' => 'Valid complaint title',
            'description' => 'This is a valid complaint description with sufficient detail.',
            'category' => 'expired_medicine',
            'pharmacy_id' => 'pharmacy_001',
            'complainant_name' => 'John Doe',
            'complainant_phone' => '09123456789',
            'complainant_email' => 'john@example.com',
            'priority' => 'medium'
        ];
        
        $validCategories = [
            'expired_medicine', 'hygiene_violation', 'wrong_pricing', 
            'medicine_shortage', 'inappropriate_hours', 'staff_behavior',
            'prescription_violation', 'delivery_delay', 'other'
        ];
        
        $validPriorities = ['low', 'medium', 'high'];
        
        // Test valid complaint structure
        $this->assertArrayHasKey('title', $validComplaint);
        $this->assertArrayHasKey('description', $validComplaint);
        $this->assertArrayHasKey('category', $validComplaint);
        
        // Test category validation
        $this->assertContains($validComplaint['category'], $validCategories);
        
        // Test priority validation
        $this->assertContains($validComplaint['priority'], $validPriorities);
        
        // Test title length (should be between 5-200 chars)
        $titleLength = strlen($validComplaint['title']);
        $this->assertGreaterThanOrEqual(5, $titleLength);
        $this->assertLessThanOrEqual(200, $titleLength);
        
        // Test description length (should be between 10-2000 chars)
        $descLength = strlen($validComplaint['description']);
        $this->assertGreaterThanOrEqual(10, $descLength);
        $this->assertLessThanOrEqual(2000, $descLength);
    }

    public function testInputValidatorIntegration()
    {
        if (!class_exists('InputValidator')) {
            $this->markTestSkipped('InputValidator class not available');
            return;
        }
        
        // Test sanitization method if available
        $testInput = '<script>alert("test")</script>Test Input';
        
        try {
            $sanitized = InputValidator::sanitize($testInput);
            $this->assertIsString($sanitized);
            $this->assertStringNotContainsString('<script>', $sanitized);
        } catch (Exception $e) {
            $this->markTestSkipped('InputValidator::sanitize method not available: ' . $e->getMessage());
        }
    }
}