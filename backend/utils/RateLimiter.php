<?php
/**
 * Rate Limiter with Redis/APCu Support
 * 
 * @author FDA Security Team
 * @version 2.0.0
 */

class RateLimiter {
    private static $useRedis = false;
    private static $redis = null;
    
    /**
     * Initialize rate limiter using CacheManager
     */
    public static function init() {
        require_once __DIR__ . '/CacheManager.php';
        
        try {
            CacheManager::init();
            $cacheType = CacheManager::getCacheType();
            
            if ($cacheType === 'redis') {
                self::$useRedis = true;
                // Get Redis instance from CacheManager if needed
            } else {
                self::$useRedis = false;
            }
            
        } catch (Exception $e) {
            throw new Exception('Cache system initialization failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Check rate limit for a key
     * 
     * @param string $key Rate limit key (e.g., 'login:192.168.1.1:admin')
     * @param int $limit Maximum requests allowed
     * @param int $window Time window in seconds
     * @return array ['allowed' => bool, 'remaining' => int, 'reset_time' => int]
     */
    public static function check($key, $limit = 10, $window = 900) {
        if (self::$redis === null) {
            self::init();
        }
        
        $now = time();
        $windowStart = $now - $window;
        
        if (self::$useRedis) {
            return self::checkRedis($key, $limit, $window, $now, $windowStart);
        } else {
            return self::checkAPCu($key, $limit, $window, $now, $windowStart);
        }
    }
    
    /**
     * Redis-based rate limiting using sliding window
     */
    private static function checkRedis($key, $limit, $window, $now, $windowStart) {
        $redisKey = "rate_limit:{$key}";
        
        // Use Redis pipeline for atomic operations
        $pipe = self::$redis->multi(Redis::PIPELINE);
        
        // Remove old entries
        $pipe->zRemRangeByScore($redisKey, 0, $windowStart);
        
        // Count current entries
        $pipe->zCard($redisKey);
        
        // Add current request
        $pipe->zAdd($redisKey, $now, uniqid());
        
        // Set expiration
        $pipe->expire($redisKey, $window);
        
        $results = $pipe->exec();
        
        $currentCount = $results[1] ?? 0;
        $allowed = $currentCount < $limit;
        
        if (!$allowed) {
            // Remove the request we just added since it's not allowed
            self::$redis->zRemRangeByScore($redisKey, $now, $now);
        }
        
        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - $currentCount - ($allowed ? 1 : 0)),
            'reset_time' => $now + $window,
            'current_count' => $currentCount
        ];
    }
    
    /**
     * APCu-based rate limiting (fallback)
     */
    private static function checkAPCu($key, $limit, $window, $now, $windowStart) {
        $cacheKey = "rate_limit_{$key}";
        
        // Get current data
        $data = apcu_fetch($cacheKey);
        if ($data === false) {
            $data = ['requests' => [], 'count' => 0];
        }
        
        // Remove old requests
        $data['requests'] = array_filter($data['requests'], function($timestamp) use ($windowStart) {
            return $timestamp > $windowStart;
        });
        
        $currentCount = count($data['requests']);
        $allowed = $currentCount < $limit;
        
        if ($allowed) {
            // Add current request
            $data['requests'][] = $now;
            $data['count'] = count($data['requests']);
            
            // Store back to cache
            apcu_store($cacheKey, $data, $window);
        }
        
        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - $currentCount - ($allowed ? 1 : 0)),
            'reset_time' => $now + $window,
            'current_count' => $currentCount
        ];
    }
    
    /**
     * Generate rate limit key for login attempts
     */
    public static function getLoginKey($ip, $username = null) {
        $key = "login:{$ip}";
        if ($username) {
            $key .= ":{$username}";
        }
        return $key;
    }
    
    /**
     * Generate rate limit key for API endpoints
     */
    public static function getApiKey($endpoint, $ip, $userId = null) {
        $key = "api:{$endpoint}:{$ip}";
        if ($userId) {
            $key .= ":{$userId}";
        }
        return $key;
    }
    
    /**
     * Enforce rate limit and send appropriate headers
     */
    public static function enforce($key, $limit = 10, $window = 900, $errorMessage = 'Rate limit exceeded') {
        $result = self::check($key, $limit, $window);
        
        // Send rate limit headers
        header("X-RateLimit-Limit: {$limit}");
        header("X-RateLimit-Remaining: {$result['remaining']}");
        header("X-RateLimit-Reset: {$result['reset_time']}");
        
        if (!$result['allowed']) {
            // Log rate limit violation
            self::logViolation($key, $result);
            
            http_response_code(429);
            header('Retry-After: ' . ($result['reset_time'] - time()));
            
            echo json_encode([
                'ok' => false,
                'error' => 'RATE_LIMIT_EXCEEDED',
                'message' => $errorMessage,
                'retry_after' => $result['reset_time'] - time()
            ]);
            
            exit;
        }
        
        return $result;
    }
    
    /**
     * Log rate limit violations
     */
    private static function logViolation($key, $result) {
        $logEntry = [
            'timestamp' => date('c'),
            'event' => 'rate_limit_exceeded',
            'key' => $key,
            'current_count' => $result['current_count'],
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        $logFile = __DIR__ . '/../logs/rate_limit.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Clear rate limit for a key (admin function)
     */
    public static function clear($key) {
        if (self::$redis === null) {
            self::init();
        }
        
        if (self::$useRedis) {
            return self::$redis->del("rate_limit:{$key}");
        } else {
            return apcu_delete("rate_limit_{$key}");
        }
    }
    
    /**
     * Get current status for a key
     */
    public static function getStatus($key, $limit = 10, $window = 900) {
        if (self::$redis === null) {
            self::init();
        }
        
        $now = time();
        $windowStart = $now - $window;
        
        if (self::$useRedis) {
            $redisKey = "rate_limit:{$key}";
            $count = self::$redis->zCount($redisKey, $windowStart, $now);
        } else {
            $cacheKey = "rate_limit_{$key}";
            $data = apcu_fetch($cacheKey);
            if ($data === false) {
                $count = 0;
            } else {
                $validRequests = array_filter($data['requests'], function($timestamp) use ($windowStart) {
                    return $timestamp > $windowStart;
                });
                $count = count($validRequests);
            }
        }
        
        return [
            'current_count' => $count,
            'limit' => $limit,
            'remaining' => max(0, $limit - $count),
            'window' => $window,
            'reset_time' => $now + $window
        ];
    }
}