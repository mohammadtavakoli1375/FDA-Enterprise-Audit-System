<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/models/CAPA.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    $capaModel = new CAPA();
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            $user = AuthMiddleware::authenticate();
            
            // RBAC check: only admin and inspector can access CAPA
            $rbac = new RBACManager();
            if (!$rbac->checkUserPermission($user, 'capa.view')) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'error' => 'ACCESS_DENIED']);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'CAPA API is working',
                'user' => $user['username'],
                'data' => []
            ]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error',
        'error' => $e->getMessage()
    ]);
}
?>