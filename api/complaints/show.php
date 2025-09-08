<?php
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../../backend/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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
    
    // RBAC check: complaint:view:self
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'complaint:view:self')) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED'
        ]);
        exit;
    }
    
    // Get parameters
    $complaintId = $_GET['id'] ?? null;
    $trackingCode = $_GET['tracking'] ?? null;
    
    if (!$complaintId && !$trackingCode) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'ID_OR_TRACKING_REQUIRED'
        ]);
        exit;
    }
    
    // Initialize database
    $db = new JsonDatabase();
    
    // Get all complaints
    $allComplaints = $db->read('complaints');
    
    // Find the complaint
    $complaint = null;
    foreach ($allComplaints as $c) {
        if (($complaintId && $c['id'] === $complaintId) || 
            ($trackingCode && $c['tracking_code'] === $trackingCode)) {
            $complaint = $c;
            break;
        }
    }
    
    // Check if complaint exists
    if (!$complaint) {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'COMPLAINT_NOT_FOUND'
        ]);
        exit;
    }
    
    // Check ownership - citizen can only view their own complaints
    if ($complaint['citizen_id'] !== $user['id']) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED'
        ]);
        exit;
    }
    
    // Return complaint data
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $complaint
    ]);
    
} catch (Exception $e) {
    error_log('Complaint show error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR'
    ]);
}
?>