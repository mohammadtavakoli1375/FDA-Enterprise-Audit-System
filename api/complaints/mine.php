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
    
    // RBAC check: complaint:list:self
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'complaint:list:self')) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED'
        ]);
        exit;
    }
    
    // Initialize database
    $db = new JsonDatabase();
    
    // Get all complaints
    $allComplaints = $db->read('complaints');
    
    // Filter complaints for current user only
    $userComplaints = [];
    foreach ($allComplaints as $complaint) {
        if ($complaint['citizen_id'] === $user['id']) {
            $userComplaints[] = $complaint;
        }
    }
    
    // Sort by created_at descending (newest first)
    usort($userComplaints, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Return user's complaints
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $userComplaints,
        'count' => count($userComplaints)
    ]);
    
} catch (Exception $e) {
    error_log('Complaint list error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR'
    ]);
}
?>