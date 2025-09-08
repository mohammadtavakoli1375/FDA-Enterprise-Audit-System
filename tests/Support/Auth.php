<?php

namespace FDA\Tests\Support;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth
{
    /**
     * Create a JWT token for testing
     */
    public static function makeJwt(array $claims = []): string
    {
        $defaultClaims = [
            'iss' => 'fda-test',
            'aud' => 'fda-test',
            'iat' => time(),
            'exp' => time() + 3600,
            'user_id' => 1,
            'username' => 'testuser',
            'role' => 'admin'
        ];
        
        $payload = array_merge($defaultClaims, $claims);
        $secret = $_ENV['JWT_SECRET'] ?? 'testing_super_secret_change_me';
        
        return JWT::encode($payload, $secret, 'HS256');
    }
    
    /**
     * Get authorization header for testing
     */
    public static function authHeader(array $claims = []): array
    {
        $token = self::makeJwt($claims);
        return ['Authorization' => 'Bearer ' . $token];
    }
    
    /**
     * Create a test user JWT with specific role
     */
    public static function userToken(string $role = 'user', int $userId = 1): string
    {
        return self::makeJwt([
            'user_id' => $userId,
            'username' => 'test_' . $role,
            'role' => $role
        ]);
    }
    
    /**
     * Create admin JWT token
     */
    public static function adminToken(): string
    {
        return self::userToken('admin', 1);
    }
    
    /**
     * Create inspector JWT token
     */
    public static function inspectorToken(): string
    {
        return self::userToken('inspector', 2);
    }
    
    /**
     * Verify JWT token (for testing)
     */
    public static function verifyToken(string $token): array
    {
        $secret = $_ENV['JWT_SECRET'] ?? 'testing_super_secret_change_me';
        
        try {
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            throw new \Exception('Invalid token: ' . $e->getMessage());
        }
    }
}