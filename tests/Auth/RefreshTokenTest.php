<?php

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class RefreshTokenTest extends TestCase
{
    private $baseUrl = 'http://127.0.0.1:8000';
    private $loginData = [
        'login' => 'admin',
        'password' => 'admin123'
    ];
    
    public function testLoginRefreshRotationLogout()
    {
        // Step 1: Login
        $loginResponse = $this->makeRequest('POST', '/api/auth/login.php', $this->loginData);
        
        $this->assertEquals(200, $loginResponse['status']);
        $this->assertTrue($loginResponse['data']['ok']);
        $this->assertNotEmpty($loginResponse['cookies']);
        
        $cookies = $loginResponse['cookies'];
        $this->assertArrayHasKey('token', $cookies);
        $this->assertArrayHasKey('refresh_token', $cookies);
        
        $originalRefreshToken = $cookies['refresh_token'];
        
        // Step 2: Wait a moment then refresh
        sleep(1);
        
        $refreshResponse = $this->makeRequest('POST', '/api/auth/refresh.php', [], $cookies);
        
        $this->assertEquals(200, $refreshResponse['status']);
        $this->assertTrue($refreshResponse['data']['ok']);
        
        $newCookies = $refreshResponse['cookies'];
        $this->assertArrayHasKey('token', $newCookies);
        $this->assertArrayHasKey('refresh_token', $newCookies);
        
        // Step 3: Check rotation (if enabled)
        if (defined('REFRESH_TOKEN_ROTATE') && REFRESH_TOKEN_ROTATE) {
            $this->assertNotEquals($originalRefreshToken, $newCookies['refresh_token']);
        }
        
        // Step 4: Logout
        $logoutResponse = $this->makeRequest('POST', '/api/auth/logout.php', [], $newCookies);
        
        $this->assertEquals(200, $logoutResponse['status']);
        
        // Step 5: Try refresh after logout (should fail)
        $failedRefreshResponse = $this->makeRequest('POST', '/api/auth/refresh.php', [], $newCookies);
        
        $this->assertEquals(401, $failedRefreshResponse['status']);
    }
    
    private function makeRequest($method, $endpoint, $data = [], $cookies = [])
    {
        $url = $this->baseUrl . $endpoint;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (!empty($data)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            }
        }
        
        if (!empty($cookies)) {
            $cookieString = [];
            foreach ($cookies as $name => $value) {
                $cookieString[] = $name . '=' . $value;
            }
            curl_setopt($ch, CURLOPT_COOKIE, implode('; ', $cookieString));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        
        curl_close($ch);
        
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        
        // Parse cookies from response headers
        $responseCookies = [];
        preg_match_all('/Set-Cookie: ([^=]+)=([^;]+)/', $headers, $matches);
        if (!empty($matches[1])) {
            for ($i = 0; $i < count($matches[1]); $i++) {
                $responseCookies[$matches[1][$i]] = $matches[2][$i];
            }
        }
        
        return [
            'status' => $httpCode,
            'data' => json_decode($body, true) ?: [],
            'cookies' => $responseCookies,
            'headers' => $headers,
            'body' => $body
        ];
    }
}