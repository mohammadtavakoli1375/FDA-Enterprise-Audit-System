<?php
/**
 * JWT Probe Script
 * اسکریپت تولید JWT برای تست SSE
 * 
 * @version 1.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../backend/config.php';

use Firebase\JWT\JWT;

// دریافت JWT secret از config
$secret = defined('JWT_SECRET') ? JWT_SECRET : ($_ENV['JWT_SECRET'] ?? 'your-super-secret-jwt-key-change-this-in-production');

echo "🔐 JWT Probe Script\n";
echo "==================\n\n";

echo "📋 Configuration:\n";
echo "Secret: " . substr($secret, 0, 10) . "...\n";
echo "Algorithm: HS256\n";
echo "Expiry: +2 hours\n\n";

// تولید JWT با exp=+2h
$payload = [
    'user_id' => 'admin_001',
    'username' => 'admin',
    'role' => 'admin',
    'iat' => time(),
    'nbf' => time(),
    'exp' => time() + (2 * 60 * 60) // 2 ساعت
];

try {
    $jwt = JWT::encode($payload, $secret, 'HS256');
    
    echo "✅ JWT Generated Successfully:\n";
    echo "Token: {$jwt}\n\n";
    
    echo "📊 Payload Details:\n";
    echo "User ID: {$payload['user_id']}\n";
    echo "Username: {$payload['username']}\n";
    echo "Role: {$payload['role']}\n";
    echo "Issued At: " . date('Y-m-d H:i:s', $payload['iat']) . "\n";
    echo "Not Before: " . date('Y-m-d H:i:s', $payload['nbf']) . "\n";
    echo "Expires At: " . date('Y-m-d H:i:s', $payload['exp']) . "\n\n";
    
    echo "🔗 Test URLs:\n";
    echo "SSE Endpoint: http://localhost:8000/api/v2/citizen/notifications/sse.php?token={$jwt}\n";
    echo "Frontend Test: http://localhost:3000/citizen/complaints/new-v2\n\n";
    
    // تست decode برای اطمینان
    echo "🧪 Verification Test:\n";
    $decoded = JWT::decode($jwt, new Firebase\JWT\Key($secret, 'HS256'));
    echo "✅ Token verification successful\n";
    echo "Decoded User ID: {$decoded->user_id}\n";
    echo "Decoded Role: {$decoded->role}\n\n";
    
    echo "💡 Usage Instructions:\n";
    echo "1. Copy the token above\n";
    echo "2. Use it in browser DevTools or curl\n";
    echo "3. Test SSE connection with this token\n";
    echo "4. Check logs/sse.log for connection details\n\n";
    
} catch (Exception $e) {
    echo "❌ Error generating JWT: " . $e->getMessage() . "\n";
    exit(1);
}

echo "🎯 Test completed successfully!\n";