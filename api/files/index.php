<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/utils/FileForensics.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * File Management API
 * مدیریت فایل‌ها و تحلیل قانونی
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Initialize FileForensics
    $fileForensics = new FileForensics();
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Extract file ID and action if present
    $fileId = null;
    $action = null;
    
    // Parse URL structure: /api/files/{id?}/{action?}
    $apiIndex = array_search('files', $pathParts);
    if ($apiIndex !== false) {
        $fileId = $pathParts[$apiIndex + 1] ?? null;
        $action = $pathParts[$apiIndex + 2] ?? null;
    }
    
    // Authentication check
    $auth = new Auth();
    $user = $auth->getCurrentUser();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'احراز هویت مورد نیاز است',
            'error_code' => 'AUTHENTICATION_REQUIRED'
        ]);
        exit();
    }
    
    // Route requests based on method and path
    switch ($method) {
        case 'GET':
            handleGetRequest($fileForensics, $fileId, $action, $user);
            break;
            
        case 'POST':
            handlePostRequest($fileForensics, $fileId, $action, $user);
            break;
            
        case 'PUT':
            handlePutRequest($fileForensics, $fileId, $action, $user);
            break;
            
        case 'DELETE':
            handleDeleteRequest($fileForensics, $fileId, $user);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'متد HTTP پشتیبانی نمی‌شود',
                'error_code' => 'METHOD_NOT_ALLOWED'
            ]);
            break;
    }
    
} catch (Exception $e) {
    error_log("Files API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error_code' => 'INTERNAL_SERVER_ERROR',
        'debug' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($fileForensics, $fileId, $action, $user) {
    if ($fileId && $action) {
        // GET /api/files/{id}/{action}
        switch ($action) {
            case 'download':
                handleFileDownload($fileId, $user);
                break;
                
            case 'verify':
                $verification = $fileForensics->verifyFileIntegrity($fileId);
                echo json_encode([
                    'success' => true,
                    'data' => $verification
                ]);
                break;
                
            case 'qr':
                $qrData = $fileForensics->generateVerificationQR($fileId);
                if ($qrData) {
                    echo json_encode([
                        'success' => true,
                        'data' => $qrData
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'فایل یافت نشد',
                        'error_code' => 'FILE_NOT_FOUND'
                    ]);
                }
                break;
                
            case 'activities':
                $activities = Database::where('file_activities', ['file_id' => $fileId], 50);
                echo json_encode([
                    'success' => true,
                    'data' => $activities
                ]);
                break;
                
            case 'chain':
                $chain = Database::where('evidence_chain', ['file_id' => $fileId], null, 0);
                echo json_encode([
                    'success' => true,
                    'data' => $chain
                ]);
                break;
                
            case 'integrity-history':
                $history = Database::where('file_integrity_checks', ['file_id' => $fileId], 20);
                echo json_encode([
                    'success' => true,
                    'data' => $history
                ]);
                break;
                
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات یافت نشد',
                    'error_code' => 'ACTION_NOT_FOUND'
                ]);
                break;
        }
    } elseif ($fileId) {
        // GET /api/files/{id}
        $file = Database::find('file_uploads', $fileId);
        
        if ($file && !$file['is_deleted']) {
            // Check permissions
            if (!hasFilePermission($fileId, $user['id'], 'read')) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'شما مجوز دسترسی به این فایل را ندارید',
                    'error_code' => 'ACCESS_DENIED'
                ]);
                return;
            }
            
            // Decode JSON fields
            $file['forensic_data'] = json_decode($file['forensic_data'] ?? '{}', true);
            $file['digital_signature'] = json_decode($file['digital_signature'] ?? '{}', true);
            
            // Remove sensitive paths for security
            unset($file['file_path'], $file['watermark_path']);
            
            echo json_encode([
                'success' => true,
                'data' => $file
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'فایل یافت نشد',
                'error_code' => 'FILE_NOT_FOUND'
            ]);
        }
    } else {
        // GET /api/files - List files with filters
        $filters = [];
        $page = (int)($_GET['page'] ?? 1);
        $perPage = min((int)($_GET['per_page'] ?? 20), 100);
        
        // Apply filters
        if (!empty($_GET['related_type'])) {
            $filters['related_type'] = $_GET['related_type'];
        }
        if (!empty($_GET['related_id'])) {
            $filters['related_id'] = $_GET['related_id'];
        }
        if (!empty($_GET['uploaded_by'])) {
            $filters['uploaded_by'] = $_GET['uploaded_by'];
        }
        if (!empty($_GET['mime_type'])) {
            $filters['mime_type'] = $_GET['mime_type'];
        }
        if (!empty($_GET['integrity_status'])) {
            $filters['integrity_status'] = $_GET['integrity_status'];
        }
        
        // Always filter out deleted files
        $filters['is_deleted'] = false;
        
        // Handle search
        if (!empty($_GET['search'])) {
            $searchResults = Database::search('file_uploads', $_GET['search'], ['original_name'], $perPage);
            
            // Filter results based on permissions
            $filteredResults = [];
            foreach ($searchResults as $file) {
                if (hasFilePermission($file['id'], $user['id'], 'read')) {
                    // Remove sensitive data
                    unset($file['file_path'], $file['watermark_path']);
                    $file['forensic_data'] = json_decode($file['forensic_data'] ?? '{}', true);
                    $filteredResults[] = $file;
                }
            }
            
            echo json_encode([
                'success' => true,
                'data' => $filteredResults,
                'pagination' => [
                    'page' => 1,
                    'per_page' => $perPage,
                    'total' => count($filteredResults),
                    'total_pages' => 1
                ]
            ]);
        } else {
            $result = Database::paginate('file_uploads', $page, $perPage, $filters, 'created_at DESC');
            
            // Filter results based on permissions and clean sensitive data
            $filteredData = [];
            foreach ($result['data'] as $file) {
                if (hasFilePermission($file['id'], $user['id'], 'read')) {
                    unset($file['file_path'], $file['watermark_path']);
                    $file['forensic_data'] = json_decode($file['forensic_data'] ?? '{}', true);
                    $filteredData[] = $file;
                }
            }
            
            echo json_encode([
                'success' => true,
                'data' => $filteredData,
                'pagination' => [
                    'page' => $result['page'],
                    'per_page' => $result['per_page'],
                    'total' => count($filteredData), // Note: This might not be accurate for pagination
                    'total_pages' => $result['total_pages'],
                    'has_next' => $result['has_next'],
                    'has_prev' => $result['has_prev']
                ]
            ]);
        }
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($fileForensics, $fileId, $action, $user) {
    if ($fileId && $action) {
        // POST /api/files/{id}/{action}
        switch ($action) {
            case 'integrity-check':
                // Manual integrity check
                if (!hasFilePermission($fileId, $user['id'], 'read')) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شما مجوز دسترسی به این فایل را ندارید',
                        'error_code' => 'ACCESS_DENIED'
                    ]);
                    return;
                }
                
                $verification = $fileForensics->verifyFileIntegrity($fileId);
                
                // Log the manual check
                Database::insert('file_integrity_checks', [
                    'file_id' => $fileId,
                    'check_type' => 'manual',
                    'expected_hash' => $verification['original_hash'] ?? '',
                    'actual_hash' => $verification['current_hash'] ?? '',
                    'integrity_status' => $verification['valid'] ? 'verified' : 'compromised',
                    'checked_by' => $user['id'],
                    'automated' => false
                ]);
                
                echo json_encode([
                    'success' => true,
                    'data' => $verification
                ]);
                break;
                
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات یافت نشد',
                    'error_code' => 'ACTION_NOT_FOUND'
                ]);
                break;
        }
    } else {
        // POST /api/files - Upload new file
        if (empty($_FILES['file'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'هیچ فایلی آپلود نشده است',
                'error_code' => 'NO_FILE_UPLOADED'
            ]);
            return;
        }
        
        $relatedType = $_POST['related_type'] ?? null;
        $relatedId = $_POST['related_id'] ?? null;
        
        $result = $fileForensics->uploadFile($_FILES['file'], $user['id'], $relatedType, $relatedId);
        
        if ($result['success']) {
            // Set default permissions
            setDefaultFilePermissions($result['file']['id'], $user['id']);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'فایل با موفقیت آپلود شد',
                'data' => $result['file'],
                'forensic_data' => $result['forensic_data']
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'خطا در آپلود فایل',
                'errors' => $result['errors'],
                'error_code' => 'UPLOAD_FAILED'
            ]);
        }
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($fileForensics, $fileId, $action, $user) {
    if (!$fileId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه فایل مشخص نشده است',
            'error_code' => 'MISSING_FILE_ID'
        ]);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    if ($action) {
        // PUT /api/files/{id}/{action}
        switch ($action) {
            case 'permissions':
                // Update file permissions
                if (!hasFilePermission($fileId, $user['id'], 'admin') && $user['role'] !== 'admin') {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شما مجوز تغییر دسترسی‌ها را ندارید',
                        'error_code' => 'INSUFFICIENT_PERMISSIONS'
                    ]);
                    return;
                }
                
                $permissions = $input['permissions'] ?? [];
                $result = updateFilePermissions($fileId, $permissions, $user['id']);
                
                echo json_encode([
                    'success' => $result,
                    'message' => $result ? 'دسترسی‌ها با موفقیت به‌روزرسانی شد' : 'خطا در به‌روزرسانی دسترسی‌ها'
                ]);
                break;
                
            default:
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات یافت نشد',
                    'error_code' => 'ACTION_NOT_FOUND'
                ]);
                break;
        }
    } else {
        // PUT /api/files/{id} - Update file metadata
        if (!hasFilePermission($fileId, $user['id'], 'write')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'شما مجوز ویرایش این فایل را ندارید',
                'error_code' => 'ACCESS_DENIED'
            ]);
            return;
        }
        
        $updateData = [];
        if (isset($input['original_name'])) {
            $updateData['original_name'] = $input['original_name'];
        }
        
        if (!empty($updateData)) {
            $updatedFile = Database::update('file_uploads', $fileId, $updateData);
            
            // Log the update
            Database::insert('file_activities', [
                'file_id' => $fileId,
                'user_id' => $user['id'],
                'action' => 'updated',
                'description' => 'اطلاعات فایل به‌روزرسانی شد',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'فایل با موفقیت به‌روزرسانی شد',
                'data' => $updatedFile
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'هیچ داده‌ای برای به‌روزرسانی ارسال نشده است',
                'error_code' => 'NO_UPDATE_DATA'
            ]);
        }
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($fileForensics, $fileId, $user) {
    if (!$fileId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه فایل مشخص نشده است',
            'error_code' => 'MISSING_FILE_ID'
        ]);
        return;
    }
    
    // Check permissions
    if (!hasFilePermission($fileId, $user['id'], 'delete') && $user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز حذف این فایل را ندارید',
            'error_code' => 'ACCESS_DENIED'
        ]);
        return;
    }
    
    try {
        // Soft delete - mark as deleted instead of physical deletion
        $result = Database::update('file_uploads', $fileId, [
            'is_deleted' => true,
            'deleted_at' => date('Y-m-d H:i:s'),
            'deleted_by' => $user['id'],
            'deletion_reason' => 'حذف توسط کاربر'
        ]);
        
        if ($result) {
            // Log the deletion
            Database::insert('file_activities', [
                'file_id' => $fileId,
                'user_id' => $user['id'],
                'action' => 'deleted',
                'description' => 'فایل حذف شد',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'فایل با موفقیت حذف شد'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'خطا در حذف فایل',
                'error_code' => 'DELETE_FAILED'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در حذف فایل',
            'error_code' => 'DELETE_ERROR'
        ]);
    }
}

/**
 * Handle file download
 */
function handleFileDownload($fileId, $user) {
    // Check permissions
    if (!hasFilePermission($fileId, $user['id'], 'read')) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز دانلود این فایل را ندارید',
            'error_code' => 'ACCESS_DENIED'
        ]);
        return;
    }
    
    $file = Database::find('file_uploads', $fileId);
    
    if (!$file || $file['is_deleted']) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'فایل یافت نشد',
            'error_code' => 'FILE_NOT_FOUND'
        ]);
        return;
    }
    
    $filePath = $file['file_path'];
    
    if (!file_exists($filePath)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'فایل فیزیکی یافت نشد',
            'error_code' => 'PHYSICAL_FILE_NOT_FOUND'
        ]);
        return;
    }
    
    // Log the download
    Database::insert('file_activities', [
        'file_id' => $fileId,
        'user_id' => $user['id'],
        'action' => 'downloaded',
        'description' => 'فایل دانلود شد',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
    
    // Set headers for file download
    header('Content-Type: ' . $file['mime_type']);
    header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
    header('Content-Length: ' . $file['file_size']);
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
    
    // Output file content
    readfile($filePath);
    exit();
}

/**
 * Check if user has permission to access file
 */
function hasFilePermission($fileId, $userId, $permissionType) {
    // Check if user is the uploader
    $file = Database::find('file_uploads', $fileId);
    if ($file && $file['uploaded_by'] === $userId) {
        return true;
    }
    
    // Check explicit permissions
    $permissions = Database::where('file_permissions', [
        'file_id' => $fileId,
        'is_active' => true
    ]);
    
    foreach ($permissions as $permission) {
        // Check if permission is expired
        if ($permission['expires_at'] && strtotime($permission['expires_at']) < time()) {
            continue;
        }
        
        // Check user-specific permission
        if ($permission['user_id'] === $userId) {
            return $permission['permission_type'] === $permissionType || $permission['permission_type'] === 'admin';
        }
        
        // Check role-based permission
        if ($permission['role']) {
            $user = Database::find('users', $userId);
            if ($user && $user['role'] === $permission['role']) {
                return $permission['permission_type'] === $permissionType || $permission['permission_type'] === 'admin';
            }
        }
    }
    
    return false;
}

/**
 * Set default permissions for uploaded file
 */
function setDefaultFilePermissions($fileId, $uploaderId) {
    // Give full access to uploader
    Database::insert('file_permissions', [
        'file_id' => $fileId,
        'user_id' => $uploaderId,
        'permission_type' => 'admin',
        'granted_by' => $uploaderId
    ]);
    
    // Give read access to inspectors
    Database::insert('file_permissions', [
        'file_id' => $fileId,
        'role' => 'inspector',
        'permission_type' => 'read',
        'granted_by' => $uploaderId
    ]);
    
    // Give read access to admins
    Database::insert('file_permissions', [
        'file_id' => $fileId,
        'role' => 'admin',
        'permission_type' => 'admin',
        'granted_by' => $uploaderId
    ]);
}

/**
 * Update file permissions
 */
function updateFilePermissions($fileId, $permissions, $grantedBy) {
    try {
        // Remove existing permissions
        Database::query("DELETE FROM file_permissions WHERE file_id = :file_id", ['file_id' => $fileId]);
        
        // Add new permissions
        foreach ($permissions as $permission) {
            $permissionData = [
                'file_id' => $fileId,
                'permission_type' => $permission['type'],
                'granted_by' => $grantedBy,
                'is_active' => true
            ];
            
            if (isset($permission['user_id'])) {
                $permissionData['user_id'] = $permission['user_id'];
            } elseif (isset($permission['role'])) {
                $permissionData['role'] = $permission['role'];
            }
            
            if (isset($permission['expires_at'])) {
                $permissionData['expires_at'] = $permission['expires_at'];
            }
            
            Database::insert('file_permissions', $permissionData);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error updating file permissions: " . $e->getMessage());
        return false;
    }
}

?>
