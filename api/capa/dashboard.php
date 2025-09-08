<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/models/CAPA.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * CAPA Dashboard API
 * ارائه آمار و داده‌های داشبورد CAPA
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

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
        'message' => 'فقط درخواست‌های GET مجاز هستند',
        'error_code' => 'METHOD_NOT_ALLOWED'
    ]);
    exit();
}

try {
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
    
    // Initialize CAPA model
    $capaModel = new CAPA();
    
    // Parse request parameters
    $pharmacyId = $_GET['pharmacy_id'] ?? null;
    $dateFrom = $_GET['date_from'] ?? null;
    $dateTo = $_GET['date_to'] ?? null;
    $dashboardType = $_GET['type'] ?? 'overview';
    
    // Validate date parameters
    if ($dateFrom && !validateDate($dateFrom)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'فرمت تاریخ شروع نامعتبر است (YYYY-MM-DD)',
            'error_code' => 'INVALID_DATE_FROM'
        ]);
        exit();
    }
    
    if ($dateTo && !validateDate($dateTo)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'فرمت تاریخ پایان نامعتبر است (YYYY-MM-DD)',
            'error_code' => 'INVALID_DATE_TO'
        ]);
        exit();
    }
    
    // Build filters
    $filters = [];
    if ($pharmacyId) {
        $filters['pharmacy_id'] = $pharmacyId;
    }
    if ($dateFrom) {
        $filters['date_from'] = $dateFrom;
    }
    if ($dateTo) {
        $filters['date_to'] = $dateTo;
    }
    
    // Generate dashboard data based on type
    switch ($dashboardType) {
        case 'overview':
            $dashboardData = getOverviewDashboard($capaModel, $filters, $user);
            break;
            
        case 'analytics':
            $dashboardData = getAnalyticsDashboard($capaModel, $filters, $user);
            break;
            
        case 'performance':
            $dashboardData = getPerformanceDashboard($capaModel, $filters, $user);
            break;
            
        case 'trends':
            $dashboardData = getTrendsDashboard($capaModel, $filters, $user);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'نوع داشبورد نامعتبر است',
                'error_code' => 'INVALID_DASHBOARD_TYPE'
            ]);
            exit();
    }
    
    echo json_encode([
        'success' => true,
        'data' => $dashboardData,
        'filters' => $filters,
        'generated_at' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("CAPA Dashboard API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error_code' => 'INTERNAL_SERVER_ERROR',
        'debug' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

/**
 * Generate overview dashboard data
 */
function getOverviewDashboard($capaModel, $filters, $user) {
    // Get basic statistics
    $stats = $capaModel->getStats($filters);
    
    // Get recent CAPAs
    $recentCAPAs = $capaModel->getCAPAs($filters, 1, 10);
    
    // Get overdue and due soon CAPAs
    $overdueCAPAs = Database::query("
        SELECT c.*, p.name as pharmacy_name, u.first_name || ' ' || u.last_name as assigned_to_name
        FROM capas c
        LEFT JOIN pharmacies p ON c.pharmacy_id = p.id
        LEFT JOIN users u ON c.assigned_to = u.id
        WHERE c.due_date < CURRENT_DATE 
          AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled')
        ORDER BY c.due_date ASC
        LIMIT 10
    ");
    
    $dueSoonCAPAs = Database::query("
        SELECT c.*, p.name as pharmacy_name, u.first_name || ' ' || u.last_name as assigned_to_name
        FROM capas c
        LEFT JOIN pharmacies p ON c.pharmacy_id = p.id
        LEFT JOIN users u ON c.assigned_to = u.id
        WHERE c.due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days'
          AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled')
        ORDER BY c.due_date ASC
        LIMIT 10
    ");
    
    // Get user's assigned CAPAs
    $myFilters = array_merge($filters, ['assigned_to' => $user['id']]);
    $myCAPAs = $capaModel->getCAPAs($myFilters, 1, 5);
    
    return [
        'summary' => [
            'total_capas' => $stats['total'],
            'active_capas' => $stats['by_status']['draft'] + $stats['by_status']['submitted'] + 
                             $stats['by_status']['under_review'] + $stats['by_status']['approved'] + 
                             $stats['by_status']['in_progress'],
            'completed_capas' => $stats['by_status']['completed'] + $stats['by_status']['verified'] + 
                                $stats['by_status']['closed'],
            'overdue_capas' => $stats['overdue'],
            'due_soon_capas' => $stats['due_soon']
        ],
        'status_breakdown' => $stats['by_status'],
        'type_breakdown' => $stats['by_type'],
        'priority_breakdown' => $stats['by_priority'],
        'recent_capas' => $recentCAPAs['data'],
        'overdue_capas' => $overdueCAPAs,
        'due_soon_capas' => $dueSoonCAPAs,
        'my_capas' => $myCAPAs['data']
    ];
}

/**
 * Generate analytics dashboard data
 */
function getAnalyticsDashboard($capaModel, $filters, $user) {
    // Monthly CAPA creation trend
    $monthlyTrend = Database::query("
        SELECT 
            DATE_TRUNC('month', created_at) as month,
            COUNT(*) as total_count,
            COUNT(*) FILTER (WHERE type = 'corrective') as corrective_count,
            COUNT(*) FILTER (WHERE type = 'preventive') as preventive_count,
            COUNT(*) FILTER (WHERE type = 'both') as both_count
        FROM capas
        WHERE created_at >= CURRENT_DATE - INTERVAL '12 months'
        GROUP BY DATE_TRUNC('month', created_at)
        ORDER BY month DESC
        LIMIT 12
    ");
    
    // CAPA completion rate by month
    $completionRate = Database::query("
        SELECT 
            DATE_TRUNC('month', created_at) as month,
            COUNT(*) as total_created,
            COUNT(*) FILTER (WHERE status IN ('completed', 'verified', 'closed')) as completed_count,
            ROUND(
                (COUNT(*) FILTER (WHERE status IN ('completed', 'verified', 'closed')) * 100.0 / COUNT(*)), 2
            ) as completion_rate
        FROM capas
        WHERE created_at >= CURRENT_DATE - INTERVAL '12 months'
        GROUP BY DATE_TRUNC('month', created_at)
        ORDER BY month DESC
        LIMIT 12
    ");
    
    // Average resolution time
    $avgResolutionTime = Database::queryOne("
        SELECT 
            AVG(EXTRACT(EPOCH FROM (completed_at - created_at))/86400) as avg_days_to_complete,
            AVG(EXTRACT(EPOCH FROM (verified_at - created_at))/86400) as avg_days_to_verify
        FROM capas
        WHERE completed_at IS NOT NULL
          AND created_at >= CURRENT_DATE - INTERVAL '6 months'
    ");
    
    // Top pharmacies by CAPA count
    $topPharmacies = Database::query("
        SELECT 
            p.name as pharmacy_name,
            p.license_number,
            COUNT(c.id) as capa_count,
            COUNT(*) FILTER (WHERE c.status IN ('completed', 'verified', 'closed')) as completed_count,
            COUNT(*) FILTER (WHERE c.due_date < CURRENT_DATE AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled')) as overdue_count
        FROM pharmacies p
        LEFT JOIN capas c ON p.id = c.pharmacy_id
        WHERE c.created_at >= CURRENT_DATE - INTERVAL '6 months'
        GROUP BY p.id, p.name, p.license_number
        ORDER BY capa_count DESC
        LIMIT 10
    ");
    
    // CAPA source analysis
    $sourceAnalysis = Database::query("
        SELECT 
            source,
            COUNT(*) as count,
            ROUND((COUNT(*) * 100.0 / SUM(COUNT(*)) OVER()), 2) as percentage
        FROM capas
        WHERE source IS NOT NULL
          AND created_at >= CURRENT_DATE - INTERVAL '6 months'
        GROUP BY source
        ORDER BY count DESC
    ");
    
    return [
        'monthly_trend' => array_reverse($monthlyTrend),
        'completion_rate' => array_reverse($completionRate),
        'avg_resolution_time' => [
            'days_to_complete' => round($avgResolutionTime['avg_days_to_complete'] ?? 0, 1),
            'days_to_verify' => round($avgResolutionTime['avg_days_to_verify'] ?? 0, 1)
        ],
        'top_pharmacies' => $topPharmacies,
        'source_analysis' => $sourceAnalysis
    ];
}

/**
 * Generate performance dashboard data
 */
function getPerformanceDashboard($capaModel, $filters, $user) {
    // User performance metrics
    $userPerformance = Database::query("
        SELECT 
            u.first_name || ' ' || u.last_name as user_name,
            u.role,
            COUNT(c.id) as assigned_count,
            COUNT(*) FILTER (WHERE c.status IN ('completed', 'verified', 'closed')) as completed_count,
            COUNT(*) FILTER (WHERE c.due_date < CURRENT_DATE AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled')) as overdue_count,
            AVG(EXTRACT(EPOCH FROM (c.completed_at - c.created_at))/86400) as avg_completion_days
        FROM users u
        LEFT JOIN capas c ON u.id = c.assigned_to
        WHERE u.role IN ('inspector', 'pharmacy_operator')
          AND c.created_at >= CURRENT_DATE - INTERVAL '3 months'
        GROUP BY u.id, u.first_name, u.last_name, u.role
        HAVING COUNT(c.id) > 0
        ORDER BY completed_count DESC, overdue_count ASC
        LIMIT 20
    ");
    
    // SLA compliance
    $slaCompliance = Database::query("
        SELECT 
            priority,
            COUNT(*) as total_count,
            COUNT(*) FILTER (WHERE 
                (priority = 'critical' AND completed_at <= created_at + INTERVAL '3 days') OR
                (priority = 'high' AND completed_at <= created_at + INTERVAL '7 days') OR
                (priority = 'medium' AND completed_at <= created_at + INTERVAL '14 days') OR
                (priority = 'low' AND completed_at <= created_at + INTERVAL '30 days')
            ) as sla_met_count,
            ROUND(
                (COUNT(*) FILTER (WHERE 
                    (priority = 'critical' AND completed_at <= created_at + INTERVAL '3 days') OR
                    (priority = 'high' AND completed_at <= created_at + INTERVAL '7 days') OR
                    (priority = 'medium' AND completed_at <= created_at + INTERVAL '14 days') OR
                    (priority = 'low' AND completed_at <= created_at + INTERVAL '30 days')
                ) * 100.0 / COUNT(*)), 2
            ) as sla_compliance_rate
        FROM capas
        WHERE completed_at IS NOT NULL
          AND created_at >= CURRENT_DATE - INTERVAL '3 months'
        GROUP BY priority
        ORDER BY 
            CASE priority
                WHEN 'critical' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END
    ");
    
    // Effectiveness reviews
    $effectivenessStats = Database::queryOne("
        SELECT 
            COUNT(*) as total_reviews,
            AVG(effectiveness_score) as avg_effectiveness_score,
            COUNT(*) FILTER (WHERE effectiveness_score >= 4) as high_effectiveness_count,
            COUNT(*) FILTER (WHERE follow_up_required = true) as follow_up_required_count
        FROM capa_effectiveness_reviews
        WHERE review_date >= CURRENT_DATE - INTERVAL '6 months'
    ");
    
    return [
        'user_performance' => $userPerformance,
        'sla_compliance' => $slaCompliance,
        'effectiveness_stats' => [
            'total_reviews' => (int)($effectivenessStats['total_reviews'] ?? 0),
            'avg_score' => round($effectivenessStats['avg_effectiveness_score'] ?? 0, 2),
            'high_effectiveness_rate' => $effectivenessStats['total_reviews'] > 0 ? 
                round(($effectivenessStats['high_effectiveness_count'] / $effectivenessStats['total_reviews']) * 100, 2) : 0,
            'follow_up_required_count' => (int)($effectivenessStats['follow_up_required_count'] ?? 0)
        ]
    ];
}

/**
 * Generate trends dashboard data
 */
function getTrendsDashboard($capaModel, $filters, $user) {
    // Weekly CAPA creation trend (last 12 weeks)
    $weeklyTrend = Database::query("
        SELECT 
            DATE_TRUNC('week', created_at) as week,
            COUNT(*) as total_count,
            COUNT(*) FILTER (WHERE priority IN ('critical', 'high')) as high_priority_count
        FROM capas
        WHERE created_at >= CURRENT_DATE - INTERVAL '12 weeks'
        GROUP BY DATE_TRUNC('week', created_at)
        ORDER BY week ASC
    ");
    
    // Status transition analysis
    $statusTransitions = Database::query("
        SELECT 
            action,
            COUNT(*) as count,
            DATE_TRUNC('week', created_at) as week
        FROM capa_activities
        WHERE action = 'status_changed'
          AND created_at >= CURRENT_DATE - INTERVAL '8 weeks'
        GROUP BY action, DATE_TRUNC('week', created_at)
        ORDER BY week ASC
    ");
    
    // Recurring issues analysis
    $recurringIssues = Database::query("
        SELECT 
            LOWER(TRIM(unnest(string_to_array(title, ' ')))) as keyword,
            COUNT(*) as frequency
        FROM capas
        WHERE created_at >= CURRENT_DATE - INTERVAL '6 months'
          AND LENGTH(TRIM(unnest(string_to_array(title, ' ')))) > 3
        GROUP BY LOWER(TRIM(unnest(string_to_array(title, ' '))))
        HAVING COUNT(*) > 2
        ORDER BY frequency DESC
        LIMIT 20
    ");
    
    // Seasonal patterns
    $seasonalPatterns = Database::query("
        SELECT 
            EXTRACT(MONTH FROM created_at) as month,
            COUNT(*) as count,
            AVG(COUNT(*)) OVER() as avg_count
        FROM capas
        WHERE created_at >= CURRENT_DATE - INTERVAL '2 years'
        GROUP BY EXTRACT(MONTH FROM created_at)
        ORDER BY month
    ");
    
    return [
        'weekly_trend' => $weeklyTrend,
        'status_transitions' => $statusTransitions,
        'recurring_issues' => $recurringIssues,
        'seasonal_patterns' => $seasonalPatterns
    ];
}

/**
 * Validate date format (YYYY-MM-DD)
 */
function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

?>
