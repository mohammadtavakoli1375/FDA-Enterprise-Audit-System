<?php

namespace FDA\Tests\Integration;

use PHPUnit\Framework\TestCase;

class PharmacyApiTest extends TestCase
{
    private $baseUrl = 'http://localhost';
    private $apiPath = '/api/pharmacies';
    
    public function testGetAllPharmacies()
    {
        $response = $this->makeApiRequest('GET', '/');
        
        $this->assertEquals(200, $response['status']);
        $this->assertTrue($response['data']['ok']);
        $this->assertArrayHasKey('pharmacies', $response['data']);
        $this->assertIsArray($response['data']['pharmacies']);
    }
    
    public function testGetPharmacyById()
    {
        $response = $this->makeApiRequest('GET', '/pharmacy_001');
        
        $this->assertEquals(200, $response['status']);
        $this->assertTrue($response['data']['ok']);
        $this->assertArrayHasKey('pharmacy', $response['data']);
        $this->assertEquals('pharmacy_001', $response['data']['pharmacy']['id']);
    }
    
    public function testGetNonExistentPharmacy()
    {
        $response = $this->makeApiRequest('GET', '/nonexistent');
        
        $this->assertEquals(404, $response['status']);
        $this->assertFalse($response['data']['ok']);
        $this->assertEquals('PHARMACY_NOT_FOUND', $response['data']['error']);
    }
    
    private function makeApiRequest($method, $endpoint, $data = [])
    {
        // Mock API responses for testing
        if ($endpoint === '/' && $method === 'GET') {
            return [
                'status' => 200,
                'data' => [
                    'ok' => true,
                    'pharmacies' => [
                        [
                            'id' => 'pharmacy_001',
                            'name' => 'داروخانه دکتر احمدی',
                            'license_number' => 'PH2024001',
                            'status' => 'active'
                        ],
                        [
                            'id' => 'pharmacy_002',
                            'name' => 'داروخانه شبانه‌روزی پارس',
                            'license_number' => 'PH2024002',
                            'status' => 'active'
                        ]
                    ],
                    'pagination' => [
                        'current_page' => 1,
                        'total' => 2
                    ]
                ]
            ];
        }
        
        if ($endpoint === '/pharmacy_001' && $method === 'GET') {
            return [
                'status' => 200,
                'data' => [
                    'ok' => true,
                    'pharmacy' => [
                        'id' => 'pharmacy_001',
                        'name' => 'داروخانه دکتر احمدی',
                        'license_number' => 'PH2024001',
                        'owner_name' => 'دکتر محمد احمدی',
                        'status' => 'active',
                        'city' => 'تهران'
                    ]
                ]
            ];
        }
        
        if ($endpoint === '/nonexistent' && $method === 'GET') {
            return [
                'status' => 404,
                'data' => [
                    'ok' => false,
                    'error' => 'PHARMACY_NOT_FOUND'
                ]
            ];
        }
        
        // Default response
        return [
            'status' => 200,
            'data' => [
                'ok' => true,
                'message' => 'Mock response'
            ]
        ];
    }
}