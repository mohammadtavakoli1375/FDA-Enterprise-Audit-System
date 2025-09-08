<?php

class RateLimiter
{
    private static $arrayStore = [];
    private $driver;
    private $window;
    private $maxAttempts;
    
    public function __construct()
    {
        $this->driver = $_ENV['RATE_LIMIT_DRIVER'] ?? 'redis';
        $this->window = (int)($_ENV['RATE_LIMIT_WINDOW'] ?? 60);
        $this->maxAttempts = (int)($_ENV['RATE_LIMIT_MAX'] ?? 60);
    }
    
    /**
     * Check if request is allowed
     */
    public function allow(string $key, int $max = null, int $window = null): bool
    {
        $max = $max ?? $this->maxAttempts;
        $window = $window ?? $this->window;
        
        if ($this->driver === 'array') {
            return $this->allowArray($key, $max, $window);
        }
        
        // Default Redis implementation (placeholder)
        return $this->allowRedis($key, $max, $window);
    }
    
    /**
     * Array-based rate limiting for testing
     */
    private function allowArray(string $key, int $max, int $window): bool
    {
        $now = time();
        
        // Initialize if not exists
        if (!isset(self::$arrayStore[$key])) {
            self::$arrayStore[$key] = [
                'count' => 0,
                'reset_time' => $now + $window
            ];
        }
        
        $data = &self::$arrayStore[$key];
        
        // Reset if window expired
        if ($now >= $data['reset_time']) {
            $data['count'] = 0;
            $data['reset_time'] = $now + $window;
        }
        
        // Check if limit exceeded
        if ($data['count'] >= $max) {
            return false;
        }
        
        // Increment counter
        $data['count']++;
        
        return true;
    }
    
    /**
     * Redis-based rate limiting (placeholder)
     */
    private function allowRedis(string $key, int $max, int $window): bool
    {
        // TODO: Implement Redis rate limiting
        return true;
    }
    
    /**
     * Get remaining attempts
     */
    public function remaining(string $key): int
    {
        if ($this->driver === 'array') {
            if (!isset(self::$arrayStore[$key])) {
                return $this->maxAttempts;
            }
            
            $data = self::$arrayStore[$key];
            $now = time();
            
            // Reset if window expired
            if ($now >= $data['reset_time']) {
                return $this->maxAttempts;
            }
            
            return max(0, $this->maxAttempts - $data['count']);
        }
        
        return $this->maxAttempts;
    }
    
    /**
     * Get time until reset
     */
    public function resetTime(string $key): int
    {
        if ($this->driver === 'array' && isset(self::$arrayStore[$key])) {
            return max(0, self::$arrayStore[$key]['reset_time'] - time());
        }
        
        return 0;
    }
    
    /**
     * Clear rate limit for key (useful for testing)
     */
    public function clear(string $key): void
    {
        if ($this->driver === 'array') {
            unset(self::$arrayStore[$key]);
        }
    }
    
    /**
     * Clear all rate limits (useful for testing)
     */
    public static function clearAll(): void
    {
        self::$arrayStore = [];
    }
    
    /**
     * Generate rate limit key
     */
    public static function key(string $route, string $identifier = null): string
    {
        $identifier = $identifier ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return "rate_limit:{$route}:{$identifier}";
    }
}