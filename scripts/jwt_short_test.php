<?php
/**
 * JWT Short Test Script
 * تولید JWT کوتاه‌مدت برای تست refresh
 * 
 * @version 1.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../backend/config.php';

use Firebase\JWT\JWT;

echo "🔐 JWT Short Test Script\n";
echo "=========================\n\n";

// تولید JWT با exp=30 ثانیه برای تست
$now = time();
$payload = [
    'user_id' => 'admin_001',
    'username' => 'admin',
    'role' => 'admin',
    'iat' => $now,
    'nbf' => $now,
    'exp' => $now + 30 // 30 ثانیه
];

$secret = defined('JWT_SECRET') ? JWT_SECRET : 'your-super-secret-jwt-key-change-this-in-production';
$shortToken = JWT::encode($payload, $secret, 'HS256');

echo "✅ Short JWT Generated (30s expiry):\n";
echo "Token: {$shortToken}\n\n";

echo "📊 Payload Details:\n";
echo "User ID: {$payload['user_id']}\n";
echo "Username: {$payload['username']}\n";
echo "Role: {$payload['role']}\n";
echo "Issued At: " . date('Y-m-d H:i:s', $payload['iat']) . "\n";
echo "Expires At: " . date('Y-m-d H:i:s', $payload['exp']) . "\n\n";

echo "🔗 Test Instructions:\n";
echo "1. Use this token to login\n";
echo "2. Connect to SSE endpoint\n";
echo "3. Wait 30+ seconds\n";
echo "4. Check for auth_refreshed event\n";
echo "5. Verify connection stays alive\n\n";

echo "💡 Manual Cookie Set (for browser testing):\n";
echo "document.cookie = 'token={$shortToken}; path=/';\n";
echo "document.cookie = 'refresh_token=REFRESH_TOKEN_HERE; path=/';\n\n";

echo "🎯 Test completed!\n";