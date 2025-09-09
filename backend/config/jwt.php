<?php
/**
 * JWT Configuration with Key Rotation Support
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTManager {
    private static $keys = null;
    private static $activeKeyId = null;
    
    /**
     * Load JWT keys from environment
     */
    private static function loadKeys() {
        if (self::$keys !== null) {
            return;
        }
        
        $keysJson = $_ENV['JWT_KEYS_JSON'] ?? null;
        if ($keysJson) {
            $keys = json_decode($keysJson, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                self::$keys = $keys;
                // Find active key
                foreach ($keys as $key) {
                    if ($key['active'] ?? false) {
                        self::$activeKeyId = $key['kid'];
                        break;
                    }
                }
                return;
            }
        }
        
        // Fallback to single key from JWT_SECRET
        $secret = $_ENV['JWT_SECRET'] ?? JWT_SECRET;
        self::$keys = [
            [
                'kid' => 'default',
                'k' => base64_encode($secret),
                'alg' => 'HS256',
                'active' => true
            ]
        ];
        self::$activeKeyId = 'default';
    }
    
    /**
     * Get active signing key
     */
    public static function getActiveKey() {
        self::loadKeys();
        
        foreach (self::$keys as $key) {
            if ($key['kid'] === self::$activeKeyId) {
                return [
                    'kid' => $key['kid'],
                    'key' => base64_decode($key['k']),
                    'alg' => $key['alg']
                ];
            }
        }
        
        throw new Exception('No active JWT key found');
    }
    
    /**
     * Get key for verification by kid
     */
    public static function getKeyById($kid) {
        self::loadKeys();
        
        foreach (self::$keys as $key) {
            if ($key['kid'] === $kid) {
                return [
                    'kid' => $key['kid'],
                    'key' => base64_decode($key['k']),
                    'alg' => $key['alg']
                ];
            }
        }
        
        return null;
    }
    
    /**
     * Generate JWT token with key rotation support
     */
    public static function encode($payload, $ttl = 3600) {
        $activeKey = self::getActiveKey();
        
        $now = time();
        $payload['iat'] = $now;
        $payload['exp'] = $now + $ttl;
        $payload['kid'] = $activeKey['kid'];
        
        $token = JWT::encode($payload, $activeKey['key'], $activeKey['alg']);
        
        // Log token issuance (without PII)
        self::logTokenEvent('issued', [
            'kid' => $activeKey['kid'],
            'exp' => $payload['exp'],
            'user_id' => $payload['user_id'] ?? 'unknown'
        ]);
        
        return $token;
    }
    
    /**
     * Decode and verify JWT token with key rotation support
     */
    public static function decode($token, $leeway = 60) {
        try {
            // First decode without verification to get kid
            $tks = explode('.', $token);
            if (count($tks) !== 3) {
                throw new Exception('Invalid token format');
            }
            
            $header = json_decode(JWT::urlsafeB64Decode($tks[0]), true);
            $kid = $header['kid'] ?? 'default';
            
            // Get key for verification
            $keyData = self::getKeyById($kid);
            if (!$keyData) {
                throw new Exception('Invalid key ID');
            }
            
            // Set leeway for clock skew
            JWT::$leeway = $leeway;
            
            // Decode with verification
            $decoded = JWT::decode($token, new Key($keyData['key'], $keyData['alg']));
            
            return (array) $decoded;
            
        } catch (Exception $e) {
            // Log token validation failure (without PII)
            self::logTokenEvent('validation_failed', [
                'error' => $e->getMessage(),
                'kid' => $kid ?? 'unknown'
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Revoke token (add to blacklist)
     */
    public static function revoke($token) {
        try {
            $decoded = self::decode($token, 0); // No leeway for revocation
            $jti = $decoded['jti'] ?? hash('sha256', $token);
            
            // Store in blacklist (using file for simplicity, Redis recommended)
            $blacklistFile = __DIR__ . '/../cache/jwt_blacklist.json';
            $blacklist = [];
            
            if (file_exists($blacklistFile)) {
                $blacklist = json_decode(file_get_contents($blacklistFile), true) ?? [];
            }
            
            $blacklist[$jti] = [
                'revoked_at' => time(),
                'exp' => $decoded['exp']
            ];
            
            // Clean expired entries
            $now = time();
            $blacklist = array_filter($blacklist, function($entry) use ($now) {
                return $entry['exp'] > $now;
            });
            
            file_put_contents($blacklistFile, json_encode($blacklist, JSON_PRETTY_PRINT));
            
            // Log token revocation
            self::logTokenEvent('revoked', [
                'jti' => $jti,
                'user_id' => $decoded['user_id'] ?? 'unknown'
            ]);
            
            return true;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Check if token is blacklisted
     */
    public static function isBlacklisted($token) {
        try {
            $decoded = self::decode($token, 0);
            $jti = $decoded['jti'] ?? hash('sha256', $token);
            
            $blacklistFile = __DIR__ . '/../cache/jwt_blacklist.json';
            if (!file_exists($blacklistFile)) {
                return false;
            }
            
            $blacklist = json_decode(file_get_contents($blacklistFile), true) ?? [];
            return isset($blacklist[$jti]);
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Log token events without PII
     */
    private static function logTokenEvent($event, $data) {
        $logEntry = [
            'timestamp' => date('c'),
            'event' => $event,
            'data' => $data
        ];
        
        $logFile = __DIR__ . '/../logs/jwt.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
}

// JWT Configuration Constants
define('JWT_TTL', $_ENV['JWT_TTL'] ?? 3600); // 1 hour
define('JWT_LEEWAY', $_ENV['JWT_LEEWAY'] ?? 60); // 1 minute
define('JWT_REFRESH_TTL', $_ENV['JWT_REFRESH_TTL'] ?? 1209600); // 14 days