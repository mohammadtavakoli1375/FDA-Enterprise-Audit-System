<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

try {
    // Include required files
    require_once __DIR__ . '/../../backend/config.php';
    require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/../../backend/models/InspectionModel.php';
    
    // Authenticate user
    $user = AuthMiddleware::authenticate();
    
    // Check authorization (admin and inspector can view inspections)
    AuthMiddleware::authorize(['admin', 'inspector']);
    
    // Get inspection ID from URL path
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    $pathParts = explode('/', trim($pathInfo, '/'));
    
    // Extract ID from path or query parameter
    $inspectionId = null;
    if (!empty($pathParts[0])) {
        $inspectionId = $pathParts[0];
    } elseif (isset($_GET['id'])) {
        $inspectionId = $_GET['id'];
    }
    
    if (!$inspectionId) {
        throw new Exception('Inspection ID is required');
    }
    
    // Get inspection
    $inspection = InspectionModel::getById($inspectionId);
    
    if (!$inspection) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Inspection not found'
        ]);
        exit();
    }
    
    // Check if user has permission to view this inspection
    // Inspectors can only view their own inspections (unless admin)
    if ($user['role'] === 'inspector' && $inspection['inspector_name'] !== $user['name']) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Access denied'
        ]);
        exit();
    }
    
    // Return success response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $inspection
    ]);
    
} catch (Exception $e) {
    // Log error
    error_log('Inspection get error: ' . $e->getMessage());
    
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

?>
