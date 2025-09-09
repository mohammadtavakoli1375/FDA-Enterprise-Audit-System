<?php

use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../backend/config.php';

class PollTest extends TestCase
{
    private $baseUrl = 'http://127.0.0.1:8000';
    private $loginData = [
        'login' => 'admin',
        'password' => 'admin123'
    ];
    
    public function testPollingEndpointBasicFlow()
    {
        // Step 1: Login to get valid cookies
        $loginResponse = $this->makeRequest('POST', '/api/auth/login.php', $this->loginData);
        
        $this->assertEquals(200, $loginResponse['status']);
        $this->assertTrue($loginResponse['data']['ok']);
        
        $cookies = $loginResponse['cookies'];
        
        // Step 2: Test polling endpoint without since parameter
        $pollResponse1 = $this->makeRequest('GET', '/api/v2/citizen/notifications/poll.php', [], $cookies);
        
        $this->assertEquals(200, $pollResponse1['status']);
        $this->assertTrue($pollResponse1['data']['ok']);
        $this->assertArrayHasKey('items', $pollResponse1['data']);
        $this->assertArrayHasKey('next_since', $pollResponse1['data']);
        $this->assertArrayHasKey('count', $pollResponse1['data']);
        
        $nextSince = $pollResponse1['data']['next_since'];
        $this->assertNotEmpty($nextSince);
        
        // Step 3: Test polling endpoint with since parameter
        $pollResponse2 = $this->makeRequest('GET', '/api/v2/citizen/notifications/poll.php?since=' . $nextSince, [], $cookies);
        
        $this->assertEquals(200, $pollResponse2['status']);
        $this->assertTrue($pollResponse2['data']['ok']);
        $this->assertArrayHasKey('items', $pollResponse2['data']);
        $this->assertArrayHasKey('next_since', $pollResponse2['data']);
        
        // Step 4: Test with invalid since parameter
        $pollResponse3 = $this->makeRequest('GET', '/api/v2/citizen/notifications/poll.php?since=invalid', [], $cookies);
        
        // Should still work, just ignore invalid since
        $this->assertEquals(200, $pollResponse3['status']);
        $this->assertTrue($pollResponse3['data']['ok']);
    }
    
    public function testPollingWithoutAuthentication()
    {
        // Test polling endpoint without cookies (should fail)
        $pollResponse = $this->makeRequest('GET', '/api/v2/citizen/notifications/poll.php');
        
        $this->assertEquals(401, $pollResponse['status']);
        $this->assertFalse($pollResponse['data']['ok']);
        $this->assertEquals('AUTH_FAILED', $pollResponse['data']['error']);
    }
    
    public function testPollingWithExpiredToken()
    {
        // This test would require a way to create expired tokens
        // For now, we'll just test with invalid cookies
        
        $invalidCookies = [
            'token' => 'invalid.token.here',
            'refresh_token' => 'invalid.refresh.token'
        ];
        
        $pollResponse = $this->makeRequest('GET', '/api/v2/citizen/notifications/poll.php', [], $invalidCookies);
        
        $this->assertEquals(401, $pollResponse['status']);
        $this->assertFalse($pollResponse['data']['ok']);
        $this->assertContains($pollResponse['data']['error'], ['AUTH_FAILED', 'TOKEN_EXPIRED']);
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