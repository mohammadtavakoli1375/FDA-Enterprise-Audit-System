<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/utils/RiskScoringEngine.php';
require_once __DIR__ . '/../../backend/utils/RBACManager.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * Analytics and Business Intelligence API
 * تحلیلات و هوش تجاری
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
    // Initialize components
    $riskEngine = new RiskScoringEngine();
    $rbacManager = new RBACManager();
    
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Extract resource and parameters
    $resource = null;
    $id = null;
    $action = null;
    
    // Parse URL structure: /api/analytics/{resource}/{id?}/{action?}
    $apiIndex = array_search('analytics', $pathParts);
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
    
    // Check analytics permissions
    if (!$rbacManager->hasPermission($user['id'], 'reports.view')) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز دسترسی به تحلیلات را ندارید',
            'error_code' => 'INSUFFICIENT_PERMISSIONS'
        ]);
        exit();
    }
    
    // Route requests
    switch ($method) {
        case 'GET':
            handleGetRequest($riskEngine, $rbacManager, $resource, $id, $action, $user);
            break;
            
        case 'POST':
            handlePostRequest($riskEngine, $rbacManager, $resource, $id, $action, $input, $user);
            break;
            
        case 'PUT':
            handlePutRequest($riskEngine, $rbacManager, $resource, $id, $action, $input, $user);
            break;
            
        case 'DELETE':
            handleDeleteRequest($riskEngine, $rbacManager, $resource, $id, $user);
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
    error_log("Analytics API Error: " . $e->getMessage());
    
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
function handleGetRequest($riskEngine, $rbacManager, $resource, $id, $action, $user) {
    switch ($resource) {
        case 'dashboard':
            if ($action === 'executive') {
                $dashboard = getExecutiveDashboard();
            } elseif ($action === 'operational') {
                $dashboard = getOperationalDashboard();
            } elseif ($action === 'risk') {
                $dashboard = getRiskDashboard($riskEngine);
            } else {
                $dashboard = getMainDashboard($riskEngine);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $dashboard
            ]);
            break;
            
        case 'risk':
            if ($id && $action === 'assessment') {
                // Get specific risk assessment
                $entityType = $_GET['entity_type'] ?? 'pharmacy';
                
                try {
                    switch ($entityType) {
                        case 'pharmacy':
                            $assessment = $riskEngine->calculatePharmacyRisk($id);
                            break;
                        case 'capa':
                            $assessment = $riskEngine->calculateCAPARisk($id);
                            break;
                        case 'inspection':
                            $assessment = $riskEngine->calculateInspectionRisk($id);
                            break;
                        case 'complaint':
                            $assessment = $riskEngine->calculateComplaintRisk($id);
                            break;
                        default:
                            throw new Exception('Invalid entity type');
                    }
                    
                    echo json_encode([
                        'success' => true,
                        'data' => $assessment
                    ]);
                } catch (Exception $e) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'error_code' => 'RISK_CALCULATION_FAILED'
                    ]);
                }
            } elseif ($action === 'distribution') {
                // Get risk distribution
                $entityType = $_GET['entity_type'] ?? null;
                $distribution = Database::query(
                    "SELECT * FROM get_risk_distribution(:entity_type)",
                    ['entity_type' => $entityType]
                );
                
                echo json_encode([
                    'success' => true,
                    'data' => $distribution
                ]);
            } elseif ($action === 'high-risk') {
                // Get high-risk entities
                $entityType = $_GET['entity_type'] ?? null;
                $limit = min((int)($_GET['limit'] ?? 50), 200);
                
                $highRiskEntities = $riskEngine->getHighRiskEntities($entityType, $limit);
                
                echo json_encode([
                    'success' => true,
                    'data' => $highRiskEntities
                ]);
            } elseif ($action === 'trends') {
                // Get risk trends
                if (!$id) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شناسه موجودیت مورد نیاز است',
                        'error_code' => 'ENTITY_ID_REQUIRED'
                    ]);
                    return;
                }
                
                $entityType = $_GET['entity_type'] ?? 'pharmacy';
                $days = (int)($_GET['days'] ?? 90);
                
                $trends = $riskEngine->getRiskTrends($entityType, $id, $days);
                
                echo json_encode([
                    'success' => true,
                    'data' => $trends
                ]);
            } else {
                // Get risk statistics
                $entityType = $_GET['entity_type'] ?? null;
                $stats = $riskEngine->getRiskStatistics($entityType);
                
                echo json_encode([
                    'success' => true,
                    'data' => $stats
                ]);
            }
            break;
            
        case 'kpi':
            if ($id) {
                // Get specific KPI values
                $days = (int)($_GET['days'] ?? 30);
                $kpiValues = Database::query("
                    SELECT 
                        kv.*,
                        kd.kpi_name,
                        kd.target_value,
                        kd.display_format
                    FROM kpi_values kv
                    JOIN kpi_definitions kd ON kv.kpi_id = kd.id
                    WHERE kv.kpi_id = :kpi_id
                      AND kv.period_start >= :since
                    ORDER BY kv.period_start DESC
                ", [
                    'kpi_id' => $id,
                    'since' => date('Y-m-d', strtotime("-{$days} days"))
                ]);
                
                echo json_encode([
                    'success' => true,
                    'data' => $kpiValues
                ]);
            } else {
                // Get all KPIs with latest values
                $kpis = Database::query("
                    SELECT 
                        kd.*,
                        kv.kpi_value as current_value,
                        kv.status as current_status,
                        kv.calculated_at as last_calculated
                    FROM kpi_definitions kd
                    LEFT JOIN LATERAL (
                        SELECT kpi_value, status, calculated_at
                        FROM kpi_values kv2
                        WHERE kv2.kpi_id = kd.id
                        ORDER BY kv2.calculated_at DESC
                        LIMIT 1
                    ) kv ON true
                    WHERE kd.is_active = true
                    ORDER BY kd.kpi_category, kd.kpi_name
                ");
                
                echo json_encode([
                    'success' => true,
                    'data' => $kpis
                ]);
            }
            break;
            
        case 'metrics':
            if ($action === 'trending') {
                $category = $_GET['category'] ?? 'performance';
                $days = (int)($_GET['days'] ?? 30);
                
                $trends = Database::query(
                    "SELECT * FROM get_trending_metrics(:category, :days)",
                    ['category' => $category, 'days' => $days]
                );
                
                echo json_encode([
                    'success' => true,
                    'data' => $trends
                ]);
            } else {
                // Get metrics by category
                $category = $_GET['category'] ?? null;
                $days = (int)($_GET['days'] ?? 7);
                
                $conditions = [];
                $params = ['since' => date('Y-m-d H:i:s', strtotime("-{$days} days"))];
                
                if ($category) {
                    $conditions[] = 'metric_category = :category';
                    $params['category'] = $category;
                }
                
                $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) . ' AND' : 'WHERE';
                
                $metrics = Database::query("
                    SELECT 
                        metric_name,
                        metric_category,
                        metric_type,
                        AVG(metric_value) as avg_value,
                        MAX(metric_value) as max_value,
                        MIN(metric_value) as min_value,
                        COUNT(*) as data_points
                    FROM bi_metrics
                    {$whereClause} calculation_date >= :since
                    GROUP BY metric_name, metric_category, metric_type
                    ORDER BY metric_category, metric_name
                ", $params);
                
                echo json_encode([
                    'success' => true,
                    'data' => $metrics
                ]);
            }
            break;
            
        case 'reports':
            if ($action === 'compliance') {
                $report = generateComplianceReport();
            } elseif ($action === 'performance') {
                $report = generatePerformanceReport();
            } elseif ($action === 'risk-summary') {
                $report = generateRiskSummaryReport();
            } else {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'نوع گزارش مشخص نشده است',
                    'error_code' => 'REPORT_TYPE_REQUIRED'
                ]);
                return;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $report
            ]);
            break;
            
        case 'materialized-views':
            if ($action === 'refresh') {
                // Refresh materialized views
                Database::query("SELECT refresh_bi_materialized_views()");
                
                echo json_encode([
                    'success' => true,
                    'message' => 'نماهای محاسباتی به‌روزرسانی شدند'
                ]);
            } else {
                // Get materialized view data
                $viewName = $_GET['view'] ?? 'pharmacy_risk_summary';
                
                $allowedViews = [
                    'pharmacy_risk_summary' => 'mv_pharmacy_risk_summary',
                    'capa_performance' => 'mv_capa_performance',
                    'inspection_trends' => 'mv_inspection_trends'
                ];
                
                if (!isset($allowedViews[$viewName])) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'نمای محاسباتی نامعتبر',
                        'error_code' => 'INVALID_VIEW_NAME'
                    ]);
                    return;
                }
                
                $limit = min((int)($_GET['limit'] ?? 100), 500);
                $data = Database::query(
                    "SELECT * FROM {$allowedViews[$viewName]} LIMIT :limit",
                    ['limit' => $limit]
                );
                
                echo json_encode([
                    'success' => true,
                    'data' => $data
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
function handlePostRequest($riskEngine, $rbacManager, $resource, $id, $action, $input, $user) {
    switch ($resource) {
        case 'kpi':
            if ($action === 'calculate') {
                // Calculate KPI value
                $kpiId = $input['kpi_id'] ?? null;
                $periodStart = $input['period_start'] ?? null;
                $periodEnd = $input['period_end'] ?? null;
                
                if (!$kpiId || !$periodStart || !$periodEnd) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => 'پارامترهای مورد نیاز ارسال نشده است',
                        'error_code' => 'MISSING_PARAMETERS'
                    ]);
                    return;
                }
                
                try {
                    $value = Database::queryOne(
                        "SELECT calculate_kpi_value(:kpi_id, :period_start, :period_end) as value",
                        [
                            'kpi_id' => $kpiId,
                            'period_start' => $periodStart,
                            'period_end' => $periodEnd
                        ]
                    )['value'];
                    
                    // Store the calculated value
                    $kpiValue = Database::insert('kpi_values', [
                        'kpi_id' => $kpiId,
                        'kpi_value' => $value,
                        'period_start' => $periodStart,
                        'period_end' => $periodEnd,
                        'status' => determineKPIStatus($kpiId, $value)
                    ]);
                    
                    echo json_encode([
                        'success' => true,
                        'data' => $kpiValue
                    ]);
                } catch (Exception $e) {
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'error_code' => 'KPI_CALCULATION_FAILED'
                    ]);
                }
            } else {
                // Create new KPI definition
                if (!$rbacManager->hasPermission($user['id'], 'reports.create')) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'message' => 'شما مجوز ایجاد KPI را ندارید',
                        'error_code' => 'INSUFFICIENT_PERMISSIONS'
                    ]);
                    return;
                }
                
                $validation = validateKPIData($input);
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
                
                $kpiData = [
                    'kpi_name' => $input['kpi_name'],
                    'kpi_description' => $input['kpi_description'] ?? null,
                    'kpi_category' => $input['kpi_category'],
                    'calculation_formula' => $input['calculation_formula'],
                    'data_sources' => json_encode($input['data_sources'] ?? []),
                    'update_frequency' => $input['update_frequency'],
                    'target_value' => $input['target_value'] ?? null,
                    'warning_threshold' => $input['warning_threshold'] ?? null,
                    'critical_threshold' => $input['critical_threshold'] ?? null,
                    'display_format' => $input['display_format'] ?? 'number',
                    'chart_type' => $input['chart_type'] ?? 'line',
                    'owner_id' => $user['id'],
                    'created_by' => $user['id']
                ];
                
                $kpi = Database::insert('kpi_definitions', $kpiData);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'KPI با موفقیت ایجاد شد',
                    'data' => $kpi
                ]);
            }
            break;
            
        case 'metrics':
            // Store new metric value
            if (!$rbacManager->hasPermission($user['id'], 'reports.create')) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'شما مجوز ثبت متریک را ندارید',
                    'error_code' => 'INSUFFICIENT_PERMISSIONS'
                ]);
                return;
            }
            
            $metricData = [
                'metric_name' => $input['metric_name'],
                'metric_category' => $input['metric_category'],
                'metric_type' => $input['metric_type'],
                'metric_value' => $input['metric_value'],
                'metric_unit' => $input['metric_unit'] ?? null,
                'dimensions' => json_encode($input['dimensions'] ?? []),
                'period_start' => $input['period_start'],
                'period_end' => $input['period_end'],
                'calculation_method' => $input['calculation_method'] ?? null,
                'data_sources' => json_encode($input['data_sources'] ?? [])
            ];
            
            $metric = Database::insert('bi_metrics', $metricData);
            
            echo json_encode([
                'success' => true,
                'message' => 'متریک با موفقیت ثبت شد',
                'data' => $metric
            ]);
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
function handlePutRequest($riskEngine, $rbacManager, $resource, $id, $action, $input, $user) {
    switch ($resource) {
        case 'kpi':
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه KPI مورد نیاز است',
                    'error_code' => 'KPI_ID_REQUIRED'
                ]);
                return;
            }
            
            if (!$rbacManager->hasPermission($user['id'], 'reports.edit')) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'شما مجوز ویرایش KPI را ندارید',
                    'error_code' => 'INSUFFICIENT_PERMISSIONS'
                ]);
                return;
            }
            
            $updateData = [];
            $allowedFields = [
                'kpi_description', 'target_value', 'warning_threshold', 
                'critical_threshold', 'display_format', 'chart_type', 'is_active'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($input[$field])) {
                    $updateData[$field] = $input[$field];
                }
            }
            
            if (!empty($updateData)) {
                $result = Database::update('kpi_definitions', $id, $updateData);
                
                if ($result) {
                    echo json_encode([
                        'success' => true,
                        'message' => 'KPI با موفقیت به‌روزرسانی شد',
                        'data' => $result
                    ]);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'KPI یافت نشد',
                        'error_code' => 'KPI_NOT_FOUND'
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
function handleDeleteRequest($riskEngine, $rbacManager, $resource, $id, $user) {
    if (!$rbacManager->hasPermission($user['id'], 'reports.delete')) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز حذف را ندارید',
            'error_code' => 'INSUFFICIENT_PERMISSIONS'
        ]);
        return;
    }
    
    switch ($resource) {
        case 'kpi':
            if (!$id) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'شناسه KPI مورد نیاز است',
                    'error_code' => 'KPI_ID_REQUIRED'
                ]);
                return;
            }
            
            // Soft delete by setting is_active to false
            $result = Database::update('kpi_definitions', $id, ['is_active' => false]);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'KPI با موفقیت حذف شد'
                ]);
            } else {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'KPI یافت نشد',
                    'error_code' => 'KPI_NOT_FOUND'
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
 * Helper functions
 */

function getMainDashboard($riskEngine) {
    return [
        'overview' => getOverviewMetrics(),
        'risk_summary' => $riskEngine->getRiskStatistics(),
        'recent_activities' => getRecentActivities(),
        'alerts' => getActiveAlerts()
    ];
}

function getExecutiveDashboard() {
    return [
        'kpi_summary' => getKPISummary(),
        'compliance_overview' => getComplianceOverview(),
        'risk_trends' => getRiskTrends(),
        'performance_metrics' => getPerformanceMetrics()
    ];
}

function getOperationalDashboard() {
    return [
        'workload_distribution' => getWorkloadDistribution(),
        'pending_actions' => getPendingActions(),
        'resource_utilization' => getResourceUtilization(),
        'operational_metrics' => getOperationalMetrics()
    ];
}

function getRiskDashboard($riskEngine) {
    return [
        'risk_distribution' => Database::query("SELECT * FROM get_risk_distribution(NULL)"),
        'high_risk_entities' => $riskEngine->getHighRiskEntities(null, 20),
        'risk_mitigation_status' => getRiskMitigationStatus(),
        'risk_trends' => getRiskTrendsSummary()
    ];
}

function getOverviewMetrics() {
    return [
        'total_pharmacies' => Database::count('pharmacies', ['status' => 'active']),
        'total_inspections' => Database::count('inspections', ['created_at >=' => date('Y-m-d', strtotime('-1 year'))]),
        'open_capas' => Database::count('capas', ['status' => 'open']),
        'pending_complaints' => Database::count('complaints', ['status' => 'pending'])
    ];
}

function validateKPIData($data) {
    $errors = [];
    
    if (empty($data['kpi_name'])) {
        $errors['kpi_name'] = 'نام KPI الزامی است';
    }
    
    if (empty($data['kpi_category'])) {
        $errors['kpi_category'] = 'دسته‌بندی KPI الزامی است';
    }
    
    if (empty($data['calculation_formula'])) {
        $errors['calculation_formula'] = 'فرمول محاسبه الزامی است';
    }
    
    if (empty($data['update_frequency'])) {
        $errors['update_frequency'] = 'فرکانس به‌روزرسانی الزامی است';
    }
    
    return ['valid' => empty($errors), 'errors' => $errors];
}

function determineKPIStatus($kpiId, $value) {
    $kpi = Database::find('kpi_definitions', $kpiId);
    if (!$kpi) {
        return 'unknown';
    }
    
    if ($kpi['critical_threshold'] && $value <= $kpi['critical_threshold']) {
        return 'critical';
    } elseif ($kpi['warning_threshold'] && $value <= $kpi['warning_threshold']) {
        return 'warning';
    } else {
        return 'on_target';
    }
}

// Additional helper functions would be implemented here...
function getKPISummary() { return []; }
function getComplianceOverview() { return []; }
function getRiskTrends() { return []; }
function getPerformanceMetrics() { return []; }
function getWorkloadDistribution() { return []; }
function getPendingActions() { return []; }
function getResourceUtilization() { return []; }
function getOperationalMetrics() { return []; }
function getRiskMitigationStatus() { return []; }
function getRiskTrendsSummary() { return []; }
function getRecentActivities() { return []; }
function getActiveAlerts() { return []; }
function generateComplianceReport() { return []; }
function generatePerformanceReport() { return []; }
function generateRiskSummaryReport() { return []; }

?>
