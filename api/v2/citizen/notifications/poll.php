<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Credentials: true');
header('Vary: Origin');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../../../backend/config.php';
require_once __DIR__ . '/../../../../backend/models/JsonDatabase.php';
require_once __DIR__ . '/../../../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

try {
    // Get token from cookie
    $token = $_COOKIE['token'] ?? null;
    $refreshAttempted = false;
    
    if (!$token) {
        http_response_code(401);
        echo json_encode([
            'ok' => false,
            'error' => 'AUTH_FAILED',
            'message' => 'No token provided'
        ]);
        exit;
    }
    
    // JWT secret
    $secret = defined('JWT_SECRET') ? JWT_SECRET : ($_ENV['JWT_SECRET'] ?? 'your-super-secret-jwt-key-change-this-in-production');
    \Firebase\JWT\JWT::$leeway = 120;
    
    $user = null;
    
    // Try to decode token
    try {
        $claims = JWT::decode($token, new Key($secret, 'HS256'));
        
        // Load user data
        $db = new JsonDatabase(DB_PATH);
        $user = $db->getUserById($claims->user_id);
        
        if (!$user) {
            throw new Exception('User not found');
        }
        
    } catch (\Firebase\JWT\ExpiredException $e) {
        // Token expired, try refresh once
        if (!$refreshAttempted) {
            $refreshToken = $_COOKIE['refresh_token'] ?? null;
            
            if ($refreshToken) {
                try {
                    $refreshPayload = JWT::decode($refreshToken, new Key($secret, 'HS256'));
                    
                    if (isset($refreshPayload->type) && $refreshPayload->type === 'refresh') {
                        $db = new JsonDatabase(DB_PATH);
                        $user = $db->getUserById($refreshPayload->user_id);
                        
                        if ($user) {
                            // Generate new access token
                            $now = time();
                            $accessPayload = [
                                'user_id' => $user['id'],
                                'username' => $user['username'],
                                'role' => $user['role'],
                                'iat' => $now,
                                'exp' => $now + (int)($_ENV['JWT_EXPIRE'] ?? 3600)
                            ];
                            
                            $newAccessToken = JWT::encode($accessPayload, $secret, 'HS256');
                            
                            // Set new cookie
                            $cookieOptions = [
                                'expires' => $now + (int)($_ENV['JWT_EXPIRE'] ?? 3600),
                                'path' => '/',
                                'domain' => '',
                                'secure' => false,
                                'httponly' => true,
                                'samesite' => 'Lax'
                            ];
                            
                            setcookie('token', $newAccessToken, $cookieOptions);
                            $refreshAttempted = true;
                        }
                    }
                } catch (Exception $refreshError) {
                    // Refresh failed
                    http_response_code(401);
                    echo json_encode([
                        'ok' => false,
                        'error' => 'TOKEN_EXPIRED',
                        'message' => 'Token expired and refresh failed'
                    ]);
                    exit;
                }
            }
            
            if (!$user) {
                http_response_code(401);
                echo json_encode([
                    'ok' => false,
                    'error' => 'TOKEN_EXPIRED',
                    'message' => 'Token expired and no refresh token'
                ]);
                exit;
            }
        }
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode([
            'ok' => false,
            'error' => 'AUTH_FAILED',
            'message' => 'Invalid token: ' . $e->getMessage()
        ]);
        exit;
    }
    
    // Get since parameter
    $since = $_GET['since'] ?? null;
    $sinceTimestamp = null;
    
    if ($since) {
        // Try to parse as timestamp or ISO date
        if (is_numeric($since)) {
            $sinceTimestamp = (int)$since;
        } else {
            $sinceTimestamp = strtotime($since);
        }
    }
    
    // Mock notifications data (replace with actual database query)
    $notifications = [];
    $nextSince = time();
    
    // In a real implementation, you would query your notifications database
    // For now, return empty array with current timestamp as next_since
    
    // Example of how you might filter by timestamp:
    // if ($sinceTimestamp) {
    //     $notifications = $db->getNotificationsSince($user['id'], $sinceTimestamp);
    // } else {
    //     $notifications = $db->getRecentNotifications($user['id'], 10);
    // }
    
    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'items' => $notifications,
        'next_since' => $nextSince,
        'count' => count($notifications),
        'user_id' => $user['id']
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log('Polling error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'SERVER_ERROR',
        'message' => 'Internal server error'
    ]);
}
?>