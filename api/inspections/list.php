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
    
    // Get query parameters
    $pharmacyId = $_GET['pharmacy_id'] ?? null;
    $inspector = $_GET['inspector'] ?? null;
    $status = $_GET['status'] ?? null;
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    
    // Get inspections based on filters
    if ($pharmacyId) {
        $inspections = InspectionModel::getByPharmacyId($pharmacyId);
    } elseif ($inspector) {
        $inspections = InspectionModel::getByInspector($inspector);
    } elseif ($status) {
        $inspections = InspectionModel::getByStatus($status);
    } elseif ($startDate && $endDate) {
        $inspections = InspectionModel::getByDateRange($startDate, $endDate);
    } else {
        $inspections = InspectionModel::getAll();
    }
    
    // Sort by inspection date (newest first)
    usort($inspections, function($a, $b) {
        return strtotime($b['inspection_date']) - strtotime($a['inspection_date']);
    });
    
    // Apply pagination if specified
    $total = count($inspections);
    if ($limit !== null) {
        $inspections = array_slice($inspections, $offset, $limit);
    }
    
    // Prepare response
    $response = [
        'success' => true,
        'data' => $inspections,
        'total' => $total
    ];
    
    // Add pagination info if applicable
    if ($limit !== null) {
        $response['pagination'] = [
            'limit' => $limit,
            'offset' => $offset,
            'total' => $total,
            'has_more' => ($offset + $limit) < $total
        ];
    }
    
    // Return success response
    http_response_code(200);
    echo json_encode($response);
    
} catch (Exception $e) {
    // Log error
    error_log('Inspection list error: ' . $e->getMessage());
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error'
    ]);
}

?>
