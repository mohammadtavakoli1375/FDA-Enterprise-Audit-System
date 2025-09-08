<?php
/**
 * Citizen Complaints API v2 - Main Endpoint
 * Enhanced complaint management with comprehensive features
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../../../backend/models/ComplaintV2.php';
require_once __DIR__ . '/../../../../backend/utils/validators/ComplaintValidator.php';
require_once __DIR__ . '/../../../../backend/config.php';

// CORS Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Feature flag check
if (!isset($_ENV['FEATURE_CITIZEN_FORM_V2']) || $_ENV['FEATURE_CITIZEN_FORM_V2'] !== 'true') {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'error' => 'FEATURE_DISABLED',
        'message' => 'Citizen Form v2 is currently disabled'
    ]);
    exit;
}

try {
    // Authentication required
    $user = AuthMiddleware::authenticate();
    
    // RBAC check: only citizens can access this endpoint
    $rbac = new RBACManager();
    if (!$rbac->checkUserPermission($user, 'complaint:create')) {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'error' => 'ACCESS_DENIED',
            'message' => 'Access denied: Insufficient permissions'
        ]);
        exit;
    }
    
    // Initialize models
    $complaintModel = new ComplaintV2();
    $validator = new ComplaintValidator();
    
    $method = $_SERVER['REQUEST_METHOD'];
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    
    switch ($method) {
        case 'GET':
            handleGetRequest($complaintModel, $user, $pathInfo);
            break;
            
        case 'POST':
            handlePostRequest($complaintModel, $validator, $user, $pathInfo);
            break;
            
        case 'PATCH':
            handlePatchRequest($complaintModel, $validator, $user, $pathInfo);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'ok' => false,
                'error' => 'METHOD_NOT_ALLOWED',
                'message' => 'Method not allowed'
            ]);
            break;
    }
    
} catch (Exception $e) {
    error_log('Complaint API v2 Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR',
        'message' => 'Internal server error'
    ]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($complaintModel, $user, $pathInfo) {
    if (empty($pathInfo) || $pathInfo === '/') {
        // GET / - List user's complaints
        $page = intval($_GET['page'] ?? 1);
        $limit = min(intval($_GET['limit'] ?? 20), 100); // Max 100 per page
        $offset = ($page - 1) * $limit;
        
        $filters = [];
        if (isset($_GET['status'])) {
            $filters['status'] = $_GET['status'];
        }
        if (isset($_GET['category'])) {
            $filters['category'] = $_GET['category'];
        }
        
        $complaints = $complaintModel->listByUser($user['id'], $filters, $limit, $offset);
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => $complaints,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => count($complaints)
            ]
        ]);
        
    } else {
        // GET /{id} - Get specific complaint
        $complaintId = trim($pathInfo, '/');
        
        // Check if it's a tracking code (starts with FD-)
        if (strpos($complaintId, 'FD-') === 0) {
            $complaint = $complaintModel->findByTrackingCodeForUser($complaintId, $user['id']);
        } else {
            $complaint = $complaintModel->findByIdForUser($complaintId, $user['id']);
        }
        
        if (!$complaint) {
            http_response_code(404);
            echo json_encode([
                'ok' => false,
                'error' => 'COMPLAINT_NOT_FOUND',
                'message' => 'Complaint not found'
            ]);
            return;
        }
        
        http_response_code(200);
        echo json_encode([
            'ok' => true,
            'data' => $complaint
        ]);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($complaintModel, $validator, $user, $pathInfo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'INVALID_JSON',
            'message' => 'Invalid JSON in request body'
        ]);
        return;
    }
    
    if ($pathInfo === '/draft') {
        // POST /draft - Create draft complaint
        $validation = $validator->validateDraft($input);
        
        if (!$validation['valid']) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'error' => 'VALIDATION_ERROR',
                'message' => 'Validation failed',
                'errors' => $validation['errors']
            ]);
            return;
        }
        
        $input['user_id'] = $user['id'];
        $input['status'] = 'draft';
        
        $result = $complaintModel->create($input);
        
        http_response_code(201);
        echo json_encode([
            'ok' => true,
            'data' => $result,
            'message' => 'Draft complaint created successfully'
        ]);
        
    } elseif (empty($pathInfo) || $pathInfo === '/') {
        // POST / - Create complaint
        $validation = $validator->validateCreate($input);
        
        if (!$validation['valid']) {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'error' => 'VALIDATION_ERROR',
                'message' => 'Validation failed',
                'errors' => $validation['errors']
            ]);
            return;
        }
        
        $input['user_id'] = $user['id'];
        
        $result = $complaintModel->create($input);
        
        http_response_code(201);
        echo json_encode([
            'ok' => true,
            'data' => $result,
            'message' => 'Complaint created successfully'
        ]);
        
    } else {
        // Handle file uploads for specific complaint
        $complaintId = trim($pathInfo, '/');
        if (strpos($complaintId, '/files') !== false) {
            $complaintId = str_replace('/files', '', $complaintId);
            handleFileUpload($complaintModel, $complaintId, $user);
        } else {
            http_response_code(404);
            echo json_encode([
                'ok' => false,
                'error' => 'ENDPOINT_NOT_FOUND',
                'message' => 'Endpoint not found'
            ]);
        }
    }
}

/**
 * Handle PATCH requests
 */
function handlePatchRequest($complaintModel, $validator, $user, $pathInfo) {
    if (empty($pathInfo) || $pathInfo === '/') {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'COMPLAINT_ID_REQUIRED',
            'message' => 'Complaint ID is required for updates'
        ]);
        return;
    }
    
    $complaintId = trim($pathInfo, '/');
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'INVALID_JSON',
            'message' => 'Invalid JSON in request body'
        ]);
        return;
    }
    
    $validation = $validator->validateUpdate($input);
    
    if (!$validation['valid']) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'VALIDATION_ERROR',
            'message' => 'Validation failed',
            'errors' => $validation['errors']
        ]);
        return;
    }
    
    try {
        $success = $complaintModel->update($complaintId, $input, $user['id']);
        
        if ($success) {
            http_response_code(200);
            echo json_encode([
                'ok' => true,
                'message' => 'Complaint updated successfully'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'UPDATE_FAILED',
                'message' => 'Failed to update complaint'
            ]);
        }
        
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Access denied') !== false) {
            http_response_code(403);
            echo json_encode([
                'ok' => false,
                'error' => 'ACCESS_DENIED',
                'message' => $e->getMessage()
            ]);
        } elseif (strpos($e->getMessage(), 'not found') !== false) {
            http_response_code(404);
            echo json_encode([
                'ok' => false,
                'error' => 'COMPLAINT_NOT_FOUND',
                'message' => $e->getMessage()
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'ok' => false,
                'error' => 'UPDATE_ERROR',
                'message' => $e->getMessage()
            ]);
        }
    }
}

/**
 * Handle file uploads
 */
function handleFileUpload($complaintModel, $complaintId, $user) {
    // This will be implemented in Phase 4 with FileForensics integration
    http_response_code(501);
    echo json_encode([
        'ok' => false,
        'error' => 'NOT_IMPLEMENTED',
        'message' => 'File upload will be implemented in Phase 4'
    ]);
}

?>