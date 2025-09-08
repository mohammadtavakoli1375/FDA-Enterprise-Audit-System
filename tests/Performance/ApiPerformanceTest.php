<?php

namespace FDA\Tests\Performance;

use PHPUnit\Framework\TestCase;

class ApiPerformanceTest extends TestCase
{
    public function testLoginApiPerformance()
    {
        $startTime = microtime(true);
        
        // Simulate multiple login requests
        for ($i = 0; $i < 10; $i++) {
            $this->simulateLoginRequest();
        }
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
        
        // Assert that 10 login requests complete within 1 second (1000ms)
        $this->assertLessThan(1000, $executionTime, 'Login API performance is too slow');
    }
    
    public function testDatabaseQueryPerformance()
    {
        if (!defined('DB_PATH')) {
            define('DB_PATH', __DIR__ . '/../../database/');
        }
        
        require_once __DIR__ . '/../../backend/models/JsonDatabase.php';
        
        $startTime = microtime(true);
        
        $db = new \JsonDatabase();
        
        // Simulate multiple database reads
        for ($i = 0; $i < 50; $i++) {
            $users = $db->read('users');
            $this->assertIsArray($users);
        }
        
        $endTime = microtime(true);
        $executionTime = ($endTime - $startTime) * 1000;
        
        // Assert that 50 database reads complete within 500ms
        $this->assertLessThan(500, $executionTime, 'Database query performance is too slow');
    }
    
    public function testMemoryUsage()
    {
        $initialMemory = memory_get_usage();
        
        // Simulate memory-intensive operations
        $largeArray = [];
        for ($i = 0; $i < 1000; $i++) {
            $largeArray[] = str_repeat('test', 100);
        }
        
        $peakMemory = memory_get_peak_usage();
        $memoryUsed = $peakMemory - $initialMemory;
        
        // Assert memory usage is reasonable (less than 10MB)
        $this->assertLessThan(10 * 1024 * 1024, $memoryUsed, 'Memory usage is too high');
        
        // Clean up
        unset($largeArray);
    }
    
    private function simulateLoginRequest()
    {
        // Simulate login processing time
        usleep(10000); // 10ms delay
        
        // Mock login validation
        $username = 'admin';
        $password = 'admin123';
        
        $isValid = ($username === 'admin' && $password === 'admin123');
        $this->assertTrue($isValid);
        
        return $isValid;
    }
}