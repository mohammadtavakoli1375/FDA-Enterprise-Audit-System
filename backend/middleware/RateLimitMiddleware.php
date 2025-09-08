<?php
/**
 * Rate Limiting Middleware v2
 * Advanced rate limiting with Redis support and IP-based throttling
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/JsonDatabase.php';

class RateLimitMiddleware {
    private $db;
    private $redisEnabled;
    private $redis;
    
    // Rate limit configurations
    const LIMITS = [
        'api_general' => ['requests' => 100, 'window' => 3600], // 100 requests per hour
        'api_auth' => ['requests' => 10, 'window' => 900], // 10 login attempts per 15 minutes
        'api_complaints' => ['requests' => 20, 'window' => 3600], // 20 complaints per hour
        'api_upload' => ['requests' => 5, 'window' => 3600], // 5 file uploads per hour
        'api_citizen_v2' => ['requests' => 50, 'window' => 3600] // 50 v2 API calls per hour
    ];
    
    public function __construct() {
        $this->db = new JsonDatabase();
        $this->redisEnabled = extension_loaded('redis') && isset($_ENV['REDIS_ENABLED']) && $_ENV['REDIS_ENABLED'] === 'true';
        
        if ($this->redisEnabled) {
            try {
                $this->redis = new Redis();
                $this->redis->connect('127.0.0.1', 6379);
            } catch (Exception $e) {
                $this->redisEnabled = false;
                error_log('Redis connection failed: ' . $e->getMessage());
            }
        }
    }
    
    /**
     * Check rate limit for request
     * 
     * @param string $identifier User ID or IP address
     * @param string $limitType Type of limit to apply
     * @return array Rate limit result
     */
    public function checkRateLimit($identifier, $limitType = 'api_general') {
        try {
            if (!isset(self::LIMITS[$limitType])) {
                throw new Exception('Invalid rate limit type: ' . $limitType);
            }
            
            $limit = self::LIMITS[$limitType];
            $key = 'rate_limit:' . $limitType . ':' . $identifier;
            $now = time();
            $windowStart = $now - $limit['window'];
            
            if ($this->redisEnabled) {
                return $this->checkRateLimitRedis($key, $limit, $now, $windowStart);
            } else {
                return $this->checkRateLimitFile($key, $limit, $now, $windowStart);
            }
            
        } catch (Exception $e) {
            error_log('Rate limit check error: ' . $e->getMessage());
            // On error, allow request but log it
            return [
                'allowed' => true,
                'remaining' => 0,
                'reset_time' => time() + 3600,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check rate limit using Redis
     */
    private function checkRateLimitRedis($key, $limit, $now, $windowStart) {
        // Use Redis sorted set for sliding window
        $this->redis->zRemRangeByScore($key, 0, $windowStart);
        $currentCount = $this->redis->zCard($key);
        
        if ($currentCount >= $limit['requests']) {
            $oldestRequest = $this->redis->zRange($key, 0, 0, true);
            $resetTime = !empty($oldestRequest) ? array_values($oldestRequest)[0] + $limit['window'] : $now + $limit['window'];
            
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_time' => $resetTime,
                'current_count' => $currentCount,
                'limit' => $limit['requests']
            ];
        }
        
        // Add current request
        $this->redis->zAdd($key, $now, uniqid());
        $this->redis->expire($key, $limit['window']);
        
        return [
            'allowed' => true,
            'remaining' => $limit['requests'] - $currentCount - 1,
            'reset_time' => $now + $limit['window'],
            'current_count' => $currentCount + 1,
            'limit' => $limit['requests']
        ];
    }
    
    /**
     * Check rate limit using file storage
     */
    private function checkRateLimitFile($key, $limit, $now, $windowStart) {
        $rateLimits = $this->db->read('rate_limits');
        
        // Clean old entries
        if (isset($rateLimits[$key])) {
            $rateLimits[$key] = array_filter($rateLimits[$key], function($timestamp) use ($windowStart) {
                return $timestamp > $windowStart;
            });
        } else {
            $rateLimits[$key] = [];
        }
        
        $currentCount = count($rateLimits[$key]);
        
        if ($currentCount >= $limit['requests']) {
            $oldestRequest = min($rateLimits[$key]);
            $resetTime = $oldestRequest + $limit['window'];
            
            return [
                'allowed' => false,
                'remaining' => 0,
                'reset_time' => $resetTime,
                'current_count' => $currentCount,
                'limit' => $limit['requests']
            ];
        }
        
        // Add current request
        $rateLimits[$key][] = $now;
        $this->db->write('rate_limits', $rateLimits);
        
        return [
            'allowed' => true,
            'remaining' => $limit['requests'] - $currentCount - 1,
            'reset_time' => $now + $limit['window'],
            'current_count' => $currentCount + 1,
            'limit' => $limit['requests']
        ];
    }
    
    /**
     * Apply rate limiting to request
     * 
     * @param string $limitType Type of limit
     * @param string $customIdentifier Custom identifier (optional)
     * @return bool True if request is allowed
     */
    public static function apply($limitType = 'api_general', $customIdentifier = null) {
        $middleware = new self();
        
        // Determine identifier
        $identifier = $customIdentifier ?: self::getClientIdentifier();
        
        // Check rate limit
        $result = $middleware->checkRateLimit($identifier, $limitType);
        
        // Set response headers
        header('X-RateLimit-Limit: ' . $result['limit']);
        header('X-RateLimit-Remaining: ' . $result['remaining']);
        header('X-RateLimit-Reset: ' . $result['reset_time']);
        
        if (!$result['allowed']) {
            // Log rate limit violation
            $middleware->logViolation($identifier, $limitType, $result);
            
            http_response_code(429);
            header('Retry-After: ' . ($result['reset_time'] - time()));
            echo json_encode([
                'ok' => false,
                'error' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Rate limit exceeded. Please try again later.',
                'retry_after' => $result['reset_time'] - time(),
                'limit' => $result['limit'],
                'window' => self::LIMITS[$limitType]['window']
            ]);
            exit;
        }
        
        return true;
    }
    
    /**
     * Get client identifier (IP + User Agent hash)
     */
    private static function getClientIdentifier() {
        $ip = self::getClientIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        return $ip . ':' . substr(md5($userAgent), 0, 8);
    }
    
    /**
     * Get real client IP address
     */
    private static function getClientIP() {
        $headers = [
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_CLIENT_IP',            // Proxy
            'HTTP_X_FORWARDED_FOR',      // Load balancer/proxy
            'HTTP_X_FORWARDED',          // Proxy
            'HTTP_X_CLUSTER_CLIENT_IP',  // Cluster
            'HTTP_FORWARDED_FOR',        // Proxy
            'HTTP_FORWARDED',            // Proxy
            'REMOTE_ADDR'                // Standard
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                $ip = trim($ips[0]);
                
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }
    
    /**
     * Log rate limit violation
     */
    private function logViolation($identifier, $limitType, $result) {
        $violation = [
            'timestamp' => date('c'),
            'identifier' => $identifier,
            'limit_type' => $limitType,
            'current_count' => $result['current_count'],
            'limit' => $result['limit'],
            'ip' => self::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown'
        ];
        
        // Store violation
        $violations = $this->db->read('rate_limit_violations');
        $violations[] = $violation;
        
        // Keep only last 1000 violations
        if (count($violations) > 1000) {
            $violations = array_slice($violations, -1000);
        }
        
        $this->db->write('rate_limit_violations', $violations);
        
        // Log to file
        error_log('Rate limit violation: ' . json_encode($violation));
    }
    
    /**
     * Get rate limit statistics
     */
    public function getStatistics($hours = 24) {
        $violations = $this->db->read('rate_limit_violations');
        $since = time() - ($hours * 3600);
        
        $stats = [
            'total_violations' => 0,
            'violations_by_type' => [],
            'violations_by_ip' => [],
            'violations_by_hour' => [],
            'top_violators' => []
        ];
        
        foreach ($violations as $violation) {
            $timestamp = strtotime($violation['timestamp']);
            if ($timestamp < $since) continue;
            
            $stats['total_violations']++;
            
            // By type
            $type = $violation['limit_type'];
            $stats['violations_by_type'][$type] = ($stats['violations_by_type'][$type] ?? 0) + 1;
            
            // By IP
            $ip = $violation['ip'];
            $stats['violations_by_ip'][$ip] = ($stats['violations_by_ip'][$ip] ?? 0) + 1;
            
            // By hour
            $hour = date('Y-m-d H:00', $timestamp);
            $stats['violations_by_hour'][$hour] = ($stats['violations_by_hour'][$hour] ?? 0) + 1;
        }
        
        // Sort top violators
        arsort($stats['violations_by_ip']);
        $stats['top_violators'] = array_slice($stats['violations_by_ip'], 0, 10, true);
        
        return $stats;
    }
    
    /**
     * Whitelist IP address
     */
    public function whitelistIP($ip, $reason = '') {
        $whitelist = $this->db->read('rate_limit_whitelist');
        $whitelist[$ip] = [
            'added_at' => date('c'),
            'reason' => $reason
        ];
        $this->db->write('rate_limit_whitelist', $whitelist);
    }
    
    /**
     * Check if IP is whitelisted
     */
    public function isWhitelisted($ip) {
        $whitelist = $this->db->read('rate_limit_whitelist');
        return isset($whitelist[$ip]);
    }
    
    /**
     * Blacklist IP address
     */
    public function blacklistIP($ip, $reason = '', $duration = 3600) {
        $blacklist = $this->db->read('rate_limit_blacklist');
        $blacklist[$ip] = [
            'added_at' => date('c'),
            'expires_at' => date('c', time() + $duration),
            'reason' => $reason
        ];
        $this->db->write('rate_limit_blacklist', $blacklist);
    }
    
    /**
     * Check if IP is blacklisted
     */
    public function isBlacklisted($ip) {
        $blacklist = $this->db->read('rate_limit_blacklist');
        
        if (!isset($blacklist[$ip])) {
            return false;
        }
        
        $entry = $blacklist[$ip];
        $expiresAt = strtotime($entry['expires_at']);
        
        if ($expiresAt < time()) {
            // Remove expired entry
            unset($blacklist[$ip]);
            $this->db->write('rate_limit_blacklist', $blacklist);
            return false;
        }
        
        return true;
    }
    
    /**
     * Clean up old rate limit data
     */
    public function cleanup() {
        // Clean rate limits older than 24 hours
        $rateLimits = $this->db->read('rate_limits');
        $cutoff = time() - 86400;
        
        foreach ($rateLimits as $key => $timestamps) {
            $rateLimits[$key] = array_filter($timestamps, function($timestamp) use ($cutoff) {
                return $timestamp > $cutoff;
            });
            
            if (empty($rateLimits[$key])) {
                unset($rateLimits[$key]);
            }
        }
        
        $this->db->write('rate_limits', $rateLimits);
        
        // Clean old violations (keep last 30 days)
        $violations = $this->db->read('rate_limit_violations');
        $cutoff = time() - (30 * 86400);
        
        $violations = array_filter($violations, function($violation) use ($cutoff) {
            return strtotime($violation['timestamp']) > $cutoff;
        });
        
        $this->db->write('rate_limit_violations', array_values($violations));
        
        return [
            'cleaned_rate_limits' => true,
            'cleaned_violations' => true,
            'timestamp' => date('c')
        ];
    }
}