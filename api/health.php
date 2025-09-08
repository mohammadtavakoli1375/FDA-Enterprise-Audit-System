<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'METHOD_NOT_ALLOWED']);
    exit;
}

try {
    // Check database connection
    $dbPath = 'D:/FDA/database/';
    $usersFile = $dbPath . 'users.json';
    
    $dbStatus = file_exists($usersFile) && is_readable($usersFile);
    
    echo json_encode([
        'ok' => true,
        'service' => 'FDA Auth API',
        'time' => date('Y-m-d H:i:s'),
        'database' => $dbStatus ? 'connected' : 'disconnected',
        'version' => '1.0.0'
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'HEALTH_CHECK_FAILED',
        'message' => $e->getMessage()
    ]);
}
?>