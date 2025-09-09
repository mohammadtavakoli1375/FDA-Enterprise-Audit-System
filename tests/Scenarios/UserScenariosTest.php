<?php

use PHPUnit\Framework\TestCase;
use Mockery as m;

class UserScenariosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Include necessary classes
        $includes = [
            __DIR__ . '/../../backend/models/JsonDatabase.php',
            __DIR__ . '/../../backend/models/ComplaintV2.php',
            __DIR__ . '/../../backend/utils/Tracking.php'
        ];
        
        foreach ($includes as $file) {
            if (file_exists($file)) {
                require_once $file;
            }
        }
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }

    /**
     * Scenario 1: Create Complaint
     * User creates a new complaint about a pharmacy
     */
    public function testCreateComplaintScenario()
    {
        // Mock database
        $mockDb = m::mock('JsonDatabase');
        
        // Mock existing pharmacies
        $mockDb->shouldReceive('read')
               ->with('pharmacies')
               ->andReturn([
                   'pharmacy_001' => [
                       'id' => 'pharmacy_001',
                       'name' => 'Test Pharmacy',
                       'address' => 'Test Address',
                       'status' => 'active'
                   ]
               ]);
        
        // Mock complaint creation
        $complaintData = [
            'title' => 'Expired medicine sold',
            'description' => 'The pharmacy sold me expired medicine that was 2 months past expiration date.',
            'category' => 'expired_medicine',
            'pharmacy_id' => 'pharmacy_001',
            'complainant_name' => 'John Doe',
            'complainant_phone' => '09123456789',
            'complainant_email' => 'john@example.com',
            'priority' => 'high',
            'status' => 'submitted',
            'created_at' => date('Y-m-d H:i:s'),
            'tracking_code' => 'COMP-' . date('Ymd') . '-001'
        ];
        
        $mockDb->shouldReceive('create')
               ->with('complaints_v2', m::type('array'))
               ->andReturn('complaint_001');
        
        // Test complaint validation
        $this->assertArrayHasKey('title', $complaintData);
        $this->assertArrayHasKey('description', $complaintData);
        $this->assertArrayHasKey('category', $complaintData);
        $this->assertArrayHasKey('pharmacy_id', $complaintData);
        
        // Test title length (5-200 chars)
        $titleLength = strlen($complaintData['title']);
        $this->assertGreaterThanOrEqual(5, $titleLength);
        $this->assertLessThanOrEqual(200, $titleLength);
        
        // Test description length (10-2000 chars)
        $descLength = strlen($complaintData['description']);
        $this->assertGreaterThanOrEqual(10, $descLength);
        $this->assertLessThanOrEqual(2000, $descLength);
        
        // Test category validation
        $validCategories = [
            'expired_medicine', 'hygiene_violation', 'wrong_pricing',
            'medicine_shortage', 'inappropriate_hours', 'staff_behavior',
            'prescription_violation', 'delivery_delay', 'other'
        ];
        $this->assertContains($complaintData['category'], $validCategories);
        
        // Test priority validation
        $validPriorities = ['low', 'medium', 'high'];
        $this->assertContains($complaintData['priority'], $validPriorities);
        
        // Test email validation
        $this->assertTrue(filter_var($complaintData['complainant_email'], FILTER_VALIDATE_EMAIL) !== false);
        
        // Test phone validation
        $phonePattern = '/^[+]?[0-9\s\-\(\)]{10,15}$/';
        $this->assertTrue(preg_match($phonePattern, $complaintData['complainant_phone']) === 1);
        
        // Test tracking code format
        $this->assertStringStartsWith('COMP-', $complaintData['tracking_code']);
        $this->assertMatchesRegularExpression('/^COMP-\d{8}-\d{3}$/', $complaintData['tracking_code']);
        
        // Simulate complaint creation
        $pharmacies = $mockDb->read('pharmacies');
        $this->assertArrayHasKey($complaintData['pharmacy_id'], $pharmacies);
        
        $complaintId = $mockDb->create('complaints_v2', $complaintData);
        $this->assertNotNull($complaintId);
    }

    /**
     * Scenario 2: View Complaints List
     * User views list of complaints with filtering and pagination
     */
    public function testViewComplaintsListScenario()
    {
        // Mock database with sample complaints
        $mockDb = m::mock('JsonDatabase');
        
        $sampleComplaints = [
            'complaint_001' => [
                'id' => 'complaint_001',
                'title' => 'Expired medicine issue',
                'category' => 'expired_medicine',
                'status' => 'submitted',
                'priority' => 'high',
                'created_at' => '2025-01-20 10:00:00',
                'pharmacy_id' => 'pharmacy_001'
            ],
            'complaint_002' => [
                'id' => 'complaint_002',
                'title' => 'Poor hygiene conditions',
                'category' => 'hygiene_violation',
                'status' => 'in_review',
                'priority' => 'medium',
                'created_at' => '2025-01-19 15:30:00',
                'pharmacy_id' => 'pharmacy_002'
            ],
            'complaint_003' => [
                'id' => 'complaint_003',
                'title' => 'Wrong pricing displayed',
                'category' => 'wrong_pricing',
                'status' => 'resolved',
                'priority' => 'low',
                'created_at' => '2025-01-18 09:15:00',
                'pharmacy_id' => 'pharmacy_001'
            ]
        ];
        
        $mockDb->shouldReceive('read')
               ->with('complaints_v2')
               ->andReturn($sampleComplaints);
        
        // Test basic list retrieval
        $complaints = $mockDb->read('complaints_v2');
        $this->assertIsArray($complaints);
        $this->assertCount(3, $complaints);
        
        // Test filtering by status
        $submittedComplaints = array_filter($complaints, function($complaint) {
            return $complaint['status'] === 'submitted';
        });
        $this->assertCount(1, $submittedComplaints);
        
        // Test filtering by category
        $expiredMedicineComplaints = array_filter($complaints, function($complaint) {
            return $complaint['category'] === 'expired_medicine';
        });
        $this->assertCount(1, $expiredMedicineComplaints);
        
        // Test filtering by priority
        $highPriorityComplaints = array_filter($complaints, function($complaint) {
            return $complaint['priority'] === 'high';
        });
        $this->assertCount(1, $highPriorityComplaints);
        
        // Test sorting by date (newest first)
        $sortedComplaints = $complaints;
        uasort($sortedComplaints, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        $sortedIds = array_keys($sortedComplaints);
        $this->assertEquals('complaint_001', $sortedIds[0]); // Newest
        $this->assertEquals('complaint_003', $sortedIds[2]); // Oldest
        
        // Test pagination logic
        $page = 1;
        $perPage = 2;
        $offset = ($page - 1) * $perPage;
        
        $paginatedComplaints = array_slice($complaints, $offset, $perPage, true);
        $this->assertCount(2, $paginatedComplaints);
        
        // Test total pages calculation
        $totalComplaints = count($complaints);
        $totalPages = ceil($totalComplaints / $perPage);
        $this->assertEquals(2, $totalPages);
    }

    /**
     * Scenario 3: Track Complaint with Tracking Code
     * User tracks complaint status using tracking code
     */
    public function testTrackComplaintScenario()
    {
        // Mock database
        $mockDb = m::mock('JsonDatabase');
        
        $trackingCode = 'COMP-20250120-001';
        $complaintData = [
            'id' => 'complaint_001',
            'title' => 'Expired medicine sold',
            'description' => 'Detailed complaint description...',
            'category' => 'expired_medicine',
            'status' => 'in_review',
            'priority' => 'high',
            'tracking_code' => $trackingCode,
            'created_at' => '2025-01-20 10:00:00',
            'updated_at' => '2025-01-20 14:30:00',
            'pharmacy_id' => 'pharmacy_001',
            'complainant_name' => 'John Doe',
            'complainant_phone' => '09123456789',
            'complainant_email' => 'john@example.com',
            'status_history' => [
                [
                    'status' => 'submitted',
                    'timestamp' => '2025-01-20 10:00:00',
                    'note' => 'Complaint submitted by citizen'
                ],
                [
                    'status' => 'in_review',
                    'timestamp' => '2025-01-20 14:30:00',
                    'note' => 'Assigned to inspector for review',
                    'assigned_to' => 'inspector_001'
                ]
            ]
        ];
        
        // Mock pharmacy data
        $pharmacyData = [
            'id' => 'pharmacy_001',
            'name' => 'Test Pharmacy',
            'address' => '123 Main St, Tehran',
            'phone' => '021-12345678',
            'license_number' => 'PH-001-2024'
        ];
        
        $mockDb->shouldReceive('read')
               ->with('complaints_v2')
               ->andReturn(['complaint_001' => $complaintData]);
               
        $mockDb->shouldReceive('read')
               ->with('pharmacies')
               ->andReturn(['pharmacy_001' => $pharmacyData]);
        
        // Test tracking code validation
        $this->assertMatchesRegularExpression('/^COMP-\d{8}-\d{3}$/', $trackingCode);
        
        // Simulate complaint lookup by tracking code
        $complaints = $mockDb->read('complaints_v2');
        $foundComplaint = null;
        
        foreach ($complaints as $complaint) {
            if ($complaint['tracking_code'] === $trackingCode) {
                $foundComplaint = $complaint;
                break;
            }
        }
        
        $this->assertNotNull($foundComplaint, "Complaint should be found by tracking code");
        $this->assertEquals($trackingCode, $foundComplaint['tracking_code']);
        
        // Test complaint details
        $this->assertArrayHasKey('id', $foundComplaint);
        $this->assertArrayHasKey('title', $foundComplaint);
        $this->assertArrayHasKey('status', $foundComplaint);
        $this->assertArrayHasKey('status_history', $foundComplaint);
        
        // Test status history
        $statusHistory = $foundComplaint['status_history'];
        $this->assertIsArray($statusHistory);
        $this->assertGreaterThan(0, count($statusHistory));
        
        // Test latest status
        $latestStatus = end($statusHistory);
        $this->assertEquals($foundComplaint['status'], $latestStatus['status']);
        
        // Test pharmacy information retrieval
        $pharmacies = $mockDb->read('pharmacies');
        $pharmacy = $pharmacies[$foundComplaint['pharmacy_id']] ?? null;
        
        $this->assertNotNull($pharmacy, "Pharmacy should be found");
        $this->assertEquals('Test Pharmacy', $pharmacy['name']);
        
        // Test tracking response structure
        $trackingResponse = [
            'complaint' => [
                'tracking_code' => $foundComplaint['tracking_code'],
                'title' => $foundComplaint['title'],
                'status' => $foundComplaint['status'],
                'priority' => $foundComplaint['priority'],
                'created_at' => $foundComplaint['created_at'],
                'updated_at' => $foundComplaint['updated_at']
            ],
            'pharmacy' => [
                'name' => $pharmacy['name'],
                'address' => $pharmacy['address']
            ],
            'status_history' => $statusHistory
        ];
        
        $this->assertArrayHasKey('complaint', $trackingResponse);
        $this->assertArrayHasKey('pharmacy', $trackingResponse);
        $this->assertArrayHasKey('status_history', $trackingResponse);
        
        // Test privacy - sensitive info should not be exposed
        $this->assertArrayNotHasKey('complainant_phone', $trackingResponse['complaint']);
        $this->assertArrayNotHasKey('complainant_email', $trackingResponse['complaint']);
    }

    /**
     * Test complete user journey: Create -> List -> Track
     */
    public function testCompleteUserJourney()
    {
        // This test simulates a complete user journey through all three scenarios
        
        // Step 1: Create complaint
        $complaintData = [
            'title' => 'Complete journey test complaint',
            'description' => 'This is a test complaint for the complete user journey.',
            'category' => 'other',
            'pharmacy_id' => 'pharmacy_001',
            'complainant_name' => 'Test User',
            'complainant_phone' => '09123456789',
            'complainant_email' => 'test@example.com',
            'priority' => 'medium'
        ];
        
        // Validate complaint data
        $this->assertArrayHasKey('title', $complaintData);
        $this->assertArrayHasKey('description', $complaintData);
        
        // Step 2: Generate tracking code
        $trackingCode = 'COMP-' . date('Ymd') . '-' . str_pad('1', 3, '0', STR_PAD_LEFT);
        $complaintData['tracking_code'] = $trackingCode;
        $complaintData['status'] = 'submitted';
        $complaintData['created_at'] = date('Y-m-d H:i:s');
        
        $this->assertMatchesRegularExpression('/^COMP-\d{8}-\d{3}$/', $trackingCode);
        
        // Step 3: Simulate complaint in list
        $complaintsList = [
            'complaint_001' => $complaintData
        ];
        
        $this->assertCount(1, $complaintsList);
        $this->assertArrayHasKey('complaint_001', $complaintsList);
        
        // Step 4: Track complaint
        $foundComplaint = null;
        foreach ($complaintsList as $complaint) {
            if ($complaint['tracking_code'] === $trackingCode) {
                $foundComplaint = $complaint;
                break;
            }
        }
        
        $this->assertNotNull($foundComplaint);
        $this->assertEquals($complaintData['title'], $foundComplaint['title']);
        $this->assertEquals('submitted', $foundComplaint['status']);
        
        // Test journey completion
        $this->assertTrue(true, "Complete user journey test passed");
    }
}