<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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
    
    // Check authorization (admin and inspector can create inspections)
    AuthMiddleware::authorize(['admin', 'inspector']);
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    $required = ['pharmacy_id', 'pharmacy_name', 'inspector_name', 'inspection_date'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || empty($input[$field])) {
            throw new Exception("Field '$field' is required");
        }
    }
    
    // Validate inspection date
    $inspectionDate = $input['inspection_date'];
    if (!strtotime($inspectionDate)) {
        throw new Exception('Invalid inspection date format');
    }
    
    // Prepare inspection data
    $inspectionData = [
        'pharmacy_id' => $input['pharmacy_id'],
        'pharmacy_name' => $input['pharmacy_name'],
        'inspector_name' => $input['inspector_name'],
        'inspection_date' => $inspectionDate,
        'status' => $input['status'] ?? 'scheduled',
        'notes' => $input['notes'] ?? ''
    ];
    
    // Create inspection
    $inspection = InspectionModel::create($inspectionData);
    
    // Log the action
    Security::logEvent('INSPECTION_CREATED', [
        'inspection_id' => $inspection['id'],
        'pharmacy_id' => $inspection['pharmacy_id'],
        'inspector' => $inspection['inspector_name'],
        'user_id' => $user['id']
    ]);
    
    // Return success response
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Inspection created successfully',
        'data' => $inspection
    ]);
    
} catch (Exception $e) {
    // Log error
    error_log('Inspection creation error: ' . $e->getMessage());
    
    // Return error response
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

?>
