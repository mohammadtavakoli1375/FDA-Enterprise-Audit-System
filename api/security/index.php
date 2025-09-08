<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/utils/SecurityManager.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * Security Management API
 * مدیریت امنیت و کنترل دسترسی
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
    // Initialize security managers
    $securityManager = new SecurityManager();
    $rbacManager = new RBACManager();
    
    // Set security headers
    $securityManager->setSecurityHeaders();
    
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Extract resource and action
    $resource = null;
    $action = null;
    $id = null;
    
    // Parse URL structure: /api/security/{resource}/{id?}/{action?}
    $apiIndex = array_search('security', $pathParts);
    if ($apiIndex !== false) {
        $resource = $pathParts[$apiIndex + 1] ?? null;
        $id = $pathParts[$apiIndex + 2] ?? null;
        $action = $pathParts[$apiIndex + 3] ?? null;
        
        // If id is not numeric/uuid, it might be an action
        if ($id && !preg_match('/^[a-f0-9-]+$/i', $id) && !is_numeric($id)) {
            $action = $id;
            $id = null;
        }
    }
    
    // Get request body
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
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
    
    // Check if user has system security permissions
    if (!$rbacManager->hasPermission($user['id'], 'system.security')) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز دسترسی به تنظیمات امنیتی را ندارید',
            'error_code' => 'INSUFFICIENT_PERMISSIONS'
        ]);
        exit();
    }
    
    // Rate limiting check
    $rateLimitResult = $securityManager->checkRateLimit(
        'security_api:' . $user['id'],
        50, // 50 requests per hour for security API
        3600
    );
    
    if (!$rateLimitResult['allowed']) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'محدودیت تعداد درخواست',
            'error_code' => 'RATE_LIMIT_EXCEEDED',
            'retry_after' => $rateLimitResult['retry_after']
        ]);
        exit();
    }
    
    // Route requests
    switch ($method) {
        case 'GET':
            handleGetRequest($securityManager, $rbacManager, $resource, $id, $action, $user);
            break;
            
        case 'POST':
            handlePostRequest($securityManager, $rbacManager, $resource, $id, $action, $input, $user);
            break;
            
        case 'PUT':
            handlePutRequest($securityManager, $rbacManager, $resource, $id, $action, $input, $user);
            break;
            
        case 'DELETE':
            handleDeleteRequest($securityManager, $rbacManager, $resource, $id, $user);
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
    error_log("Security API Error: " . $e->getMessage());
    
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
function handleGetRequest($securityManager, $rbacManager, $resource, $id, $action, $user) {
    switch ($resource) {
        case 'dashboard':
            $timeframe = $_GET['timeframe'] ?? '24h';
            $dashboard = $securityManager->getSecurityDashboard($timeframe);
            
            echo json_encode([
                'success' => true,
                'data' => $dashboard
            ]);
            break;
            
        case 'logs':
            $page = (int)($_GET['page'] ?? 1);
            $perPage = min((int)($_GET['per_page'] ?? 50), 200);
            $severity = $_GET['severity'] ?? null;
            $eventType = $_GET['event_type'] ?? null;
            
            $conditions = [];
            $params = [];
            
            if ($severity) {
                $conditions[] = 'severity = :severity';
                $params['severity'] = $severity;
            }
            
            if ($eventType) {
                $conditions[] = 'event_type = :event_type';
                $params['event_type'] = $eventType;
            }
            
            $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
            
            $logs = Database::query("
                SELECT 
                    sl.*,
                    u.username,
                    u.first_name || ' ' || u.last_name as user_name
                FROM security_logs sl
                LEFT JOIN users u ON sl.user_id = u.id
                {$whereClause}
                ORDER BY sl.created_at DESC
                LIMIT :limit OFFSET :offset
            ", array_merge($params, [
                'limit' => $perPage,
                'offset' => ($page - 1) * $perPage
            ]));
            
            // Get total count
            $total = Database::queryOne(
                "SELECT COUNT(*) as count FROM security_logs sl {$whereClause}",
                $params
            )['count'];
            
            echo json_encode([
                'success' => true,
                'data' => $logs,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => (int)$total,
                    'total_pages' => ceil($total / $perPage)
                ]
            ]);
            break;
            
        case 'sessions':
            $sessions = Database::query("
                SELECT * FROM active_user_sessions
                ORDER BY last_activity DESC
                LIMIT 100
            ");
            
            echo json_encode([
                'success' => true,
                'data' => $sessions
            ]);
            break;
            
        case 'incidents':
            if ($id) {
                // Get specific incident
                $incident = Database::queryOne("
                    SELECT * FROM security_incidents_dashboard
                    WHERE id = :id
                ", ['id' => $id]);
                
                if ($incident) {
                    echo json_encode([
                        'success' => true,
                        'data' => $incident
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'حادثه امنیتی یافت نشد',
                        'error_code' => 'INCIDENT_NOT_FOUND'
                    ]);
                }
            } else {
                // Get all incidents
                $status = $_GET['status'] ?? null;
                $severity = $_GET['severity'] ?? null;
                
                $conditions = [];
                $params = [];
                
                if ($status) {
                    $conditions[] = 'status = :status';
                    $params['status'] = $status;
                }
                
                if ($severity) {
                    $conditions[] = 'severity = :severity';
                    $params['severity'] = $severity;
                }
                
                $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
                
                $incidents = Database::query("
                    SELECT * FROM security_incidents_dashboard
                    {$whereClause}
                    ORDER BY detected_at DESC
                    LIMIT 50
                ", $params);
                
                echo json_encode([
                    'success' => true,
                    'data' => $incidents
                ]);
            }
            break;
            
        case 'permissions':
            if ($action === 'available') {
                // Get all available permissions
                $permissions = $rbacManager->getPermissionsByCategory();
                
                echo json_encode([
                    'success' => true,
                    'data' => $permissions
                ]);
            } elseif ($id) {
                // Get user permissions
                $userPermissions = $rbacManager->getUserEffectivePermissions($id);
                $auditLog = $rbacManager->getAuditLog($id, 20);
                
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'permissions' => $userPermissions,
                        'audit_log' => $auditLog
                    ]
                ]);
            } else {
                // Get permissions summary
                $summary = Database::query("
                    SELECT * FROM user_permissions_summary
                    ORDER BY username
                ");
                
                echo json_encode([
                    'success' => true,
                    'data' => $summary
                ]);
            }
            break;
            
        case 'stats':
            $hoursBack = (int)($_GET['hours'] ?? 24);
            $stats = Database::queryOne(
                "SELECT * FROM get_security_stats(:hours)",
                ['hours' => $hoursBack]
            );
            
            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
            break;
            
        case 'anomalies':
            if ($id) {
                // Get anomalies for specific user
                $anomalies = Database::query(
                    "SELECT * FROM detect_user_anomalies(:user_id)",
                    ['user_id' => $id]
                );
                
                echo json_encode([
                    'success' => true,
                    'data' => $anomalies
                ]);
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه کاربر مورد نیاز است',
                    'error_code' => 'USER_ID_REQUIRED'
                ]);
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'منبع یافت نشد',
                'error_code' => 'RESOURCE_NOT_FOUND'
            ]);
            break;
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($securityManager, $rbacManager, $resource, $id, $action, $input, $user) {
    switch ($resource) {
        case 'incidents':
            // Create new security incident
            $validation = validateIncidentData($input);
            if (!$validation['valid']) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'داده‌های ورودی نامعتبر',
                    'errors' => $validation['errors'],
                    'error_code' => 'VALIDATION_FAILED'
                ]);
                return;
            }
            
            $incidentData = [
                'incident_type' => $input['incident_type'],
                'severity' => $input['severity'],
                'title' => $input['title'],
                'description' => $input['description'] ?? null,
                'affected_users' => json_encode($input['affected_users'] ?? []),
                'affected_resources' => json_encode($input['affected_resources'] ?? []),
                'detected_by' => $user['id'],
                'assigned_to' => $input['assigned_to'] ?? null,
                'evidence' => json_encode($input['evidence'] ?? []),
                'impact_level' => $input['impact_level'] ?? 'medium',
                'data_compromised' => $input['data_compromised'] ?? false,
                'systems_affected' => $input['systems_affected'] ?? 0
            ];
            
            $incident = Database::insert('security_incidents', $incidentData);
            
            // Log the incident creation
            $securityManager->logSecurityEvent('incident_created', [
                'incident_id' => $incident['id'],
                'incident_type' => $incident['incident_type'],
                'severity' => $incident['severity']
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'حادثه امنیتی با موفقیت ثبت شد',
                'data' => $incident
            ]);
            break;
            
        case 'permissions':
            if ($action === 'grant') {
                // Grant permission to user
                $targetUserId = $input['user_id'] ?? null;
                $permission = $input['permission'] ?? null;
                $expiresAt = $input['expires_at'] ?? null;
                
                if (!$targetUserId || !$permission) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شناسه کاربر و مجوز الزامی است',
                        'error_code' => 'MISSING_REQUIRED_FIELDS'
                    ]);
                    return;
                }
                
                try {
                    $result = $rbacManager->grantPermission($targetUserId, $permission, $user['id'], $expiresAt);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'مجوز با موفقیت اعطا شد',
                        'data' => $result
                    ]);
                } catch (Exception $e) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'error_code' => 'PERMISSION_GRANT_FAILED'
                    ]);
                }
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'عملیات نامعتبر',
                    'error_code' => 'INVALID_ACTION'
                ]);
            }
            break;
            
        case 'sessions':
            if ($action === 'terminate') {
                // Terminate user session
                $sessionId = $input['session_id'] ?? null;
                
                if (!$sessionId) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شناسه جلسه مورد نیاز است',
                        'error_code' => 'SESSION_ID_REQUIRED'
                    ]);
                    return;
                }
                
                $result = Database::update('user_sessions', $sessionId, [
                    'is_active' => false,
                    'logout_reason' => 'forced_by_admin'
                ]);
                
                if ($result) {
                    $securityManager->logSecurityEvent('session_terminated', [
                        'session_id' => $sessionId,
                        'terminated_by' => $user['id']
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'جلسه با موفقیت خاتمه یافت'
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'جلسه یافت نشد',
                        'error_code' => 'SESSION_NOT_FOUND'
                    ]);
                }
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'منبع یافت نشد',
                'error_code' => 'RESOURCE_NOT_FOUND'
            ]);
            break;
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($securityManager, $rbacManager, $resource, $id, $action, $input, $user) {
    switch ($resource) {
        case 'incidents':
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه حادثه مورد نیاز است',
                    'error_code' => 'INCIDENT_ID_REQUIRED'
                ]);
                return;
            }
            
            $updateData = [];
            
            if (isset($input['status'])) {
                $updateData['status'] = $input['status'];
                if ($input['status'] === 'resolved') {
                    $updateData['resolved_at'] = date('Y-m-d H:i:s');
                    $updateData['resolved_by'] = $user['id'];
                }
            }
            
            if (isset($input['assigned_to'])) {
                $updateData['assigned_to'] = $input['assigned_to'];
            }
            
            if (isset($input['response_actions'])) {
                $updateData['response_actions'] = json_encode($input['response_actions']);
            }
            
            if (!empty($updateData)) {
                $result = Database::update('security_incidents', $id, $updateData);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'حادثه امنیتی به‌روزرسانی شد',
                        'data' => $result
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'حادثه یافت نشد',
                        'error_code' => 'INCIDENT_NOT_FOUND'
                    ]);
                }
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'هیچ داده‌ای برای به‌روزرسانی ارسال نشده',
                    'error_code' => 'NO_UPDATE_DATA'
                ]);
            }
            break;
            
        case 'permissions':
            if ($action === 'revoke') {
                $targetUserId = $input['user_id'] ?? null;
                $permission = $input['permission'] ?? null;
                
                if (!$targetUserId || !$permission) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شناسه کاربر و مجوز الزامی است',
                        'error_code' => 'MISSING_REQUIRED_FIELDS'
                    ]);
                    return;
                }
                
                try {
                    $result = $rbacManager->revokePermission($targetUserId, $permission, $user['id']);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => 'مجوز با موفقیت لغو شد'
                    ]);
                } catch (Exception $e) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'error_code' => 'PERMISSION_REVOKE_FAILED'
                    ]);
                }
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'منبع یافت نشد',
                'error_code' => 'RESOURCE_NOT_FOUND'
            ]);
            break;
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($securityManager, $rbacManager, $resource, $id, $user) {
    switch ($resource) {
        case 'logs':
            if ($id) {
                // Delete specific log entry (admin only)
                if ($user['role'] !== 'admin') {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'message' => 'فقط مدیران سیستم می‌توانند لاگ‌ها را حذف کنند',
                        'error_code' => 'ADMIN_ONLY'
                    ]);
                    return;
                }
                
                $result = Database::delete('security_logs', $id);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'لاگ امنیتی حذف شد'
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'لاگ یافت نشد',
                        'error_code' => 'LOG_NOT_FOUND'
                    ]);
                }
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه لاگ مورد نیاز است',
                    'error_code' => 'LOG_ID_REQUIRED'
                ]);
            }
            break;
            
        default:
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'منبع یافت نشد',
                'error_code' => 'RESOURCE_NOT_FOUND'
            ]);
            break;
    }
}

/**
 * Validate incident data
 */
function validateIncidentData($data) {
    $errors = [];
    
    if (empty($data['incident_type'])) {
        $errors['incident_type'] = 'نوع حادثه الزامی است';
    }
    
    if (empty($data['severity'])) {
        $errors['severity'] = 'شدت حادثه الزامی است';
    } elseif (!in_array($data['severity'], ['low', 'medium', 'high', 'critical'])) {
        $errors['severity'] = 'شدت حادثه نامعتبر است';
    }
    
    if (empty($data['title'])) {
        $errors['title'] = 'عنوان حادثه الزامی است';
    }
    
    return ['valid' => empty($errors), 'errors' => $errors];
}

?>
