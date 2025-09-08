<?php
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../backend/utils/Tracking.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../../backend/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'METHOD_NOT_ALLOWED'
    ]);
    exit;
}

try {
    // Authentication required
    $user = AuthMiddleware::authenticate();
    
    // RBAC check: complaint:create
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'complaint:create')) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED'
        ]);
        exit;
    }
    
    // Get request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    if (empty($input['title'])) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'TITLE_REQUIRED'
        ]);
        exit;
    }
    
    if (empty($input['description'])) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'DESCRIPTION_REQUIRED'
        ]);
        exit;
    }
    
    // Initialize database
    $db = new JsonDatabase();
    
    // Generate unique tracking code
    $trackingCode = Tracking::generateUnique(function($code) use ($db) {
        $complaints = $db->read('complaints');
        foreach ($complaints as $complaint) {
            if ($complaint['tracking_code'] === $code) {
                return true; // Code exists
            }
        }
        return false; // Code is unique
    });
    
    // Generate unique ID
    $complaintId = 'complaint_' . time() . '_' . rand(1000, 9999);
    
    // Create complaint data
    $complaintData = [
        'id' => $complaintId,
        'citizen_id' => $user['id'],
        'title' => trim($input['title']),
        'description' => trim($input['description']),
        'category' => $input['category'] ?? null,
        'attachments' => $input['attachments'] ?? [],
        'status' => 'submitted',
        'tracking_code' => $trackingCode,
        'created_at' => date('c'), // ISO 8601 format
        'updated_at' => date('c')
    ];
    
    // Save to database
    $complaints = $db->read('complaints');
    $complaints[] = $complaintData;
    $db->write('complaints', $complaints);
    
    // Return success response
    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'data' => [
            'id' => $complaintId,
            'tracking_code' => $trackingCode
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Complaint creation error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR'
    ]);
}
?>