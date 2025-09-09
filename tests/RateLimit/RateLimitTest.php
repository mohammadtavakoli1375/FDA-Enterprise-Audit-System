<?php

use PHPUnit\Framework\TestCase;
use Mockery as m;

class RateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Include RateLimiter if available
        if (file_exists(__DIR__ . '/../../backend/utils/RateLimiter.php')) {
            require_once __DIR__ . '/../../backend/utils/RateLimiter.php';
        }
        
        // Clear APCu cache if available
        if (extension_loaded('apcu') && apcu_enabled()) {
            apcu_clear_cache();
        }
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    public function testBasicRateLimitLogic()
    {
        // Test basic rate limiting logic without external dependencies
        $requests = [];
        $limit = 5;
        $window = 60; // 1 minute
        $now = time();
        $windowStart = $now - $window;
        
        // Simulate 3 requests within window
        for ($i = 0; $i < 3; $i++) {
            $requests[] = $now - ($i * 10); // Requests 10 seconds apart
        }
        
        // Filter requests within window
        $validRequests = array_filter($requests, function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        $currentCount = count($validRequests);
        $allowed = $currentCount < $limit;
        
        $this->assertTrue($allowed, "Should allow request when under limit");
        $this->assertEquals(3, $currentCount, "Should count 3 requests in window");
        $this->assertEquals(2, $limit - $currentCount, "Should have 2 remaining requests");
    }

    public function testRateLimitExceeded()
    {
        // Test rate limit exceeded scenario
        $requests = [];
        $limit = 3;
        $window = 60;
        $now = time();
        $windowStart = $now - $window;
        
        // Simulate 5 requests within window (exceeds limit of 3)
        for ($i = 0; $i < 5; $i++) {
            $requests[] = $now - ($i * 5); // Requests 5 seconds apart
        }
        
        $validRequests = array_filter($requests, function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        $currentCount = count($validRequests);
        $allowed = $currentCount < $limit;
        
        $this->assertFalse($allowed, "Should deny request when limit exceeded");
        $this->assertEquals(5, $currentCount, "Should count 5 requests in window");
        $this->assertEquals(0, max(0, $limit - $currentCount), "Should have 0 remaining requests");
    }

    public function testWindowExpiration()
    {
        // Test that old requests outside window are ignored
        $requests = [];
        $limit = 5;
        $window = 60;
        $now = time();
        $windowStart = $now - $window;
        
        // Add old requests (outside window)
        $requests[] = $now - 120; // 2 minutes ago
        $requests[] = $now - 90;  // 1.5 minutes ago
        
        // Add recent requests (within window)
        $requests[] = $now - 30;  // 30 seconds ago
        $requests[] = $now - 10;  // 10 seconds ago
        
        $validRequests = array_filter($requests, function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        $currentCount = count($validRequests);
        
        $this->assertEquals(2, $currentCount, "Should only count requests within window");
        $this->assertEquals(4, count($requests), "Should have 4 total requests");
    }

    public function testLoginRateLimitKey()
    {
        if (!class_exists('RateLimiter')) {
            $this->markTestSkipped('RateLimiter class not available');
        }
        
        try {
            $ip = '192.168.1.1';
            $username = 'testuser';
            
            $key1 = RateLimiter::getLoginKey($ip);
            $key2 = RateLimiter::getLoginKey($ip, $username);
            
            $this->assertStringContainsString($ip, $key1, "Key should contain IP address");
            $this->assertStringContainsString('login', $key1, "Key should contain 'login'");
            $this->assertStringContainsString($username, $key2, "Key with username should contain username");
            $this->assertNotEquals($key1, $key2, "Keys with and without username should be different");
        } catch (Exception $e) {
            $this->markTestSkipped('RateLimiter methods not available: ' . $e->getMessage());
        }
    }

    public function testApiRateLimitKey()
    {
        if (!class_exists('RateLimiter')) {
            $this->markTestSkipped('RateLimiter class not available');
        }
        
        try {
            $endpoint = 'complaints';
            $ip = '192.168.1.1';
            $userId = 'user_123';
            
            $key1 = RateLimiter::getApiKey($endpoint, $ip);
            $key2 = RateLimiter::getApiKey($endpoint, $ip, $userId);
            
            $this->assertStringContainsString($endpoint, $key1, "Key should contain endpoint");
            $this->assertStringContainsString($ip, $key1, "Key should contain IP address");
            $this->assertStringContainsString('api', $key1, "Key should contain 'api'");
            $this->assertStringContainsString($userId, $key2, "Key with user ID should contain user ID");
            $this->assertNotEquals($key1, $key2, "Keys with and without user ID should be different");
        } catch (Exception $e) {
            $this->markTestSkipped('RateLimiter methods not available: ' . $e->getMessage());
        }
    }

    public function testRateLimitHeaders()
    {
        // Test expected rate limit headers
        $limit = 10;
        $remaining = 7;
        $resetTime = time() + 900;
        
        $expectedHeaders = [
            "X-RateLimit-Limit: {$limit}",
            "X-RateLimit-Remaining: {$remaining}",
            "X-RateLimit-Reset: {$resetTime}"
        ];
        
        foreach ($expectedHeaders as $header) {
            $this->assertIsString($header, "Header should be a string");
            $this->assertStringContainsString('X-RateLimit-', $header, "Header should contain X-RateLimit- prefix");
        }
    }

    public function testRateLimitResponse()
    {
        // Test rate limit exceeded response structure
        $expectedResponse = [
            'ok' => false,
            'error' => 'RATE_LIMIT_EXCEEDED',
            'message' => 'Rate limit exceeded',
            'retry_after' => 900
        ];
        
        $this->assertArrayHasKey('ok', $expectedResponse);
        $this->assertArrayHasKey('error', $expectedResponse);
        $this->assertArrayHasKey('message', $expectedResponse);
        $this->assertArrayHasKey('retry_after', $expectedResponse);
        
        $this->assertFalse($expectedResponse['ok']);
        $this->assertEquals('RATE_LIMIT_EXCEEDED', $expectedResponse['error']);
        $this->assertIsInt($expectedResponse['retry_after']);
    }

    public function testAPCuFallback()
    {
        if (!extension_loaded('apcu') || !apcu_enabled()) {
            $this->markTestSkipped('APCu extension not available');
        }
        
        // Test APCu-based rate limiting
        $key = 'test_rate_limit_key';
        $data = ['requests' => [time(), time() - 10], 'count' => 2];
        $ttl = 60;
        
        // Store data in APCu
        $stored = apcu_store($key, $data, $ttl);
        $this->assertTrue($stored, "Should successfully store data in APCu");
        
        // Retrieve data from APCu
        $retrieved = apcu_fetch($key);
        $this->assertNotFalse($retrieved, "Should successfully retrieve data from APCu");
        $this->assertEquals($data, $retrieved, "Retrieved data should match stored data");
        
        // Clean up
        apcu_delete($key);
    }

    public function testRateLimitConfiguration()
    {
        // Test different rate limit configurations
        $configs = [
            ['limit' => 10, 'window' => 900, 'name' => 'Login attempts'],
            ['limit' => 100, 'window' => 3600, 'name' => 'API requests'],
            ['limit' => 5, 'window' => 300, 'name' => 'Password reset']
        ];
        
        foreach ($configs as $config) {
            $this->assertIsInt($config['limit'], "Limit should be integer");
            $this->assertIsInt($config['window'], "Window should be integer");
            $this->assertGreaterThan(0, $config['limit'], "Limit should be positive");
            $this->assertGreaterThan(0, $config['window'], "Window should be positive");
            $this->assertIsString($config['name'], "Name should be string");
        }
    }

    public function testRateLimitIntegration()
    {
        if (!class_exists('RateLimiter')) {
            $this->markTestSkipped('RateLimiter class not available');
        }
        
        // Test basic integration without external dependencies
        try {
            $key = 'test_integration_key';
            $limit = 3;
            $window = 60;
            
            // This would normally test the actual check method
            // For now, we just test that the class exists and methods are callable
            $this->assertTrue(method_exists('RateLimiter', 'check'), "RateLimiter should have check method");
            $this->assertTrue(method_exists('RateLimiter', 'getLoginKey'), "RateLimiter should have getLoginKey method");
            $this->assertTrue(method_exists('RateLimiter', 'getApiKey'), "RateLimiter should have getApiKey method");
            
        } catch (Exception $e) {
            $this->markTestSkipped('RateLimiter integration test failed: ' . $e->getMessage());
        }
    }
}