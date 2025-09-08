<?php
/**
 * Citizen Complaints API v2 - File Upload Endpoint
 * Enhanced file management with forensics integration
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../../../../backend/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../../../backend/models/ComplaintV2.php';
require_once __DIR__ . '/../../../../backend/utils/FileForensics.php';
require_once __DIR__ . '/../../../../backend/config.php';

// CORS Headers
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

// Only POST method allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'METHOD_NOT_ALLOWED',
        'message' => 'Only POST method is allowed'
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
    
    // Get complaint ID from URL path
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    $complaintId = trim($pathInfo, '/');
    
    if (empty($complaintId)) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'COMPLAINT_ID_REQUIRED',
            'message' => 'Complaint ID is required'
        ]);
        exit;
    }
    
    // Initialize models
    $complaintModel = new ComplaintV2();
    $fileForensics = new FileForensics();
    
    // Verify complaint ownership
    $complaint = $complaintModel->findByIdForUser($complaintId, $user['id']);
    if (!$complaint) {
        http_response_code(404);
        echo json_encode([
            'ok' => false,
            'error' => 'COMPLAINT_NOT_FOUND',
            'message' => 'Complaint not found or access denied'
        ]);
        exit;
    }
    
    // Check if files were uploaded
    if (empty($_FILES) || !isset($_FILES['files'])) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'NO_FILES_UPLOADED',
            'message' => 'No files were uploaded'
        ]);
        exit;
    }
    
    $uploadedFiles = $_FILES['files'];
    $processedFiles = [];
    $errors = [];
    
    // Handle multiple files
    $fileCount = is_array($uploadedFiles['name']) ? count($uploadedFiles['name']) : 1;
    
    // Limit number of files
    if ($fileCount > 5) {
        http_response_code(400);
        echo json_encode([
            'ok' => false,
            'error' => 'TOO_MANY_FILES',
            'message' => 'Maximum 5 files allowed per upload'
        ]);
        exit;
    }
    
    for ($i = 0; $i < $fileCount; $i++) {
        $file = [
            'name' => is_array($uploadedFiles['name']) ? $uploadedFiles['name'][$i] : $uploadedFiles['name'],
            'type' => is_array($uploadedFiles['type']) ? $uploadedFiles['type'][$i] : $uploadedFiles['type'],
            'tmp_name' => is_array($uploadedFiles['tmp_name']) ? $uploadedFiles['tmp_name'][$i] : $uploadedFiles['tmp_name'],
            'error' => is_array($uploadedFiles['error']) ? $uploadedFiles['error'][$i] : $uploadedFiles['error'],
            'size' => is_array($uploadedFiles['size']) ? $uploadedFiles['size'][$i] : $uploadedFiles['size']
        ];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = [
                'file' => $file['name'],
                'error' => 'UPLOAD_ERROR',
                'message' => 'File upload failed with error code: ' . $file['error']
            ];
            continue;
        }
        
        // Validate file size (5MB max)
        if ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = [
                'file' => $file['name'],
                'error' => 'FILE_TOO_LARGE',
                'message' => 'File size exceeds 5MB limit'
            ];
            continue;
        }
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf', 'text/plain', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        if (!in_array($file['type'], $allowedTypes)) {
            $errors[] = [
                'file' => $file['name'],
                'error' => 'INVALID_FILE_TYPE',
                'message' => 'File type not allowed. Allowed types: JPEG, PNG, GIF, PDF, TXT, DOC, DOCX'
            ];
            continue;
        }
        
        try {
            // Process file with forensics
            $forensicResult = $fileForensics->processFile($file['tmp_name'], $file['name'], [
                'complaint_id' => $complaintId,
                'user_id' => $user['id'],
                'upload_context' => 'citizen_complaint_v2'
            ]);
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $uniqueFilename = 'complaint_v2_' . $complaintId . '_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $uploadPath = __DIR__ . '/../../../../uploads/complaints_v2/' . $uniqueFilename;
            
            // Create directory if it doesn't exist
            $uploadDir = dirname($uploadPath);
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $fileMetadata = [
                    'original_name' => $file['name'],
                    'stored_name' => $uniqueFilename,
                    'file_path' => 'uploads/complaints_v2/' . $uniqueFilename,
                    'file_size' => $file['size'],
                    'file_type' => $file['type'],
                    'upload_date' => date('c'),
                    'forensic_hash' => $forensicResult['hash'] ?? null,
                    'forensic_signature' => $forensicResult['signature'] ?? null,
                    'qr_code' => $forensicResult['qr_code'] ?? null,
                    'watermark' => $forensicResult['watermark'] ?? null
                ];
                
                $processedFiles[] = $fileMetadata;
                
            } else {
                $errors[] = [
                    'file' => $file['name'],
                    'error' => 'MOVE_FAILED',
                    'message' => 'Failed to save uploaded file'
                ];
            }
            
        } catch (Exception $e) {
            error_log('File processing error: ' . $e->getMessage());
            $errors[] = [
                'file' => $file['name'],
                'error' => 'PROCESSING_ERROR',
                'message' => 'File processing failed: ' . $e->getMessage()
            ];
        }
    }
    
    // Update complaint with file attachments
    if (!empty($processedFiles)) {
        $success = $complaintModel->attachFiles($complaintId, $processedFiles, $user['id']);
        
        if (!$success) {
            // Clean up uploaded files if database update failed
            foreach ($processedFiles as $fileData) {
                $filePath = __DIR__ . '/../../../../' . $fileData['file_path'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
            
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'DATABASE_UPDATE_FAILED',
                'message' => 'Failed to update complaint with file attachments'
            ]);
            exit;
        }
    }
    
    // Prepare response
    $response = [
        'ok' => true,
        'message' => 'File upload completed',
        'data' => [
            'uploaded_files' => count($processedFiles),
            'failed_files' => count($errors),
            'files' => $processedFiles
        ]
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    
    http_response_code(200);
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('File upload API v2 Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR',
        'message' => 'Internal server error'
    ]);
}

?>