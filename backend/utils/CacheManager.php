<?php
/**
 * Unified Cache Manager with Redis/APCu Support
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

class CacheManager {
    private static $useRedis = false;
    private static $redis = null;
    private static $isProduction = false;
    
    /**
     * Initialize cache system
     */
    public static function init() {
        self::$isProduction = (defined('APP_ENV') && APP_ENV === 'production');
        
        // Try Redis first (required for production)
        if (self::$isProduction || (class_exists('Redis') && extension_loaded('redis'))) {
            try {
                self::$redis = new Redis();
                self::$redis->connect(
                    $_ENV['REDIS_HOST'] ?? '127.0.0.1',
                    $_ENV['REDIS_PORT'] ?? 6379,
                    $_ENV['REDIS_TIMEOUT'] ?? 2.5
                );
                
                if (!empty($_ENV['REDIS_PASSWORD'])) {
                    self::$redis->auth($_ENV['REDIS_PASSWORD']);
                }
                
                self::$redis->select($_ENV['REDIS_CACHE_DB'] ?? 1); // Different DB for cache
                self::$useRedis = true;
                
                // Test connection
                self::$redis->ping();
                
            } catch (Exception $e) {
                if (self::$isProduction) {
                    throw new Exception('Redis is required in production: ' . $e->getMessage());
                }
                
                error_log('Redis connection failed, falling back to APCu: ' . $e->getMessage());
                self::$useRedis = false;
            }
        }
        
        // Fallback to APCu for development
        if (!self::$useRedis) {
            if (!extension_loaded('apcu') || !apcu_enabled()) {
                throw new Exception('Neither Redis nor APCu is available for caching');
            }
        }
    }
    
    /**
     * Get cached value
     */
    public static function get($key, $default = null) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                $value = self::$redis->get(self::prefixKey($key));
                if ($value === false) {
                    return $default;
                }
                return json_decode($value, true);
            } else {
                $value = apcu_fetch(self::prefixKey($key));
                return $value === false ? $default : $value;
            }
        } catch (Exception $e) {
            error_log('Cache get error: ' . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * Set cached value
     */
    public static function set($key, $value, $ttl = 3600) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                return self::$redis->setex(
                    self::prefixKey($key),
                    $ttl,
                    json_encode($value, JSON_UNESCAPED_UNICODE)
                );
            } else {
                return apcu_store(self::prefixKey($key), $value, $ttl);
            }
        } catch (Exception $e) {
            error_log('Cache set error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete cached value
     */
    public static function delete($key) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                return self::$redis->del(self::prefixKey($key)) > 0;
            } else {
                return apcu_delete(self::prefixKey($key));
            }
        } catch (Exception $e) {
            error_log('Cache delete error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Check if key exists
     */
    public static function exists($key) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                return self::$redis->exists(self::prefixKey($key)) > 0;
            } else {
                return apcu_exists(self::prefixKey($key));
            }
        } catch (Exception $e) {
            error_log('Cache exists error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Increment value
     */
    public static function increment($key, $step = 1) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                return self::$redis->incrBy(self::prefixKey($key), $step);
            } else {
                $current = apcu_fetch(self::prefixKey($key));
                $new = ($current === false ? 0 : (int)$current) + $step;
                apcu_store(self::prefixKey($key), $new);
                return $new;
            }
        } catch (Exception $e) {
            error_log('Cache increment error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Set with expiration if not exists
     */
    public static function setNX($key, $value, $ttl = 3600) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                return self::$redis->set(
                    self::prefixKey($key),
                    json_encode($value, JSON_UNESCAPED_UNICODE),
                    ['NX', 'EX' => $ttl]
                );
            } else {
                if (!apcu_exists(self::prefixKey($key))) {
                    return apcu_store(self::prefixKey($key), $value, $ttl);
                }
                return false;
            }
        } catch (Exception $e) {
            error_log('Cache setNX error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear all cache
     */
    public static function flush() {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                return self::$redis->flushDB();
            } else {
                return apcu_clear_cache();
            }
        } catch (Exception $e) {
            error_log('Cache flush error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get cache statistics
     */
    public static function getStats() {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                $info = self::$redis->info('memory');
                return [
                    'type' => 'redis',
                    'memory_used' => $info['used_memory_human'] ?? 'unknown',
                    'keys' => self::$redis->dbSize(),
                    'connected' => self::$redis->ping() === '+PONG'
                ];
            } else {
                $info = apcu_cache_info();
                return [
                    'type' => 'apcu',
                    'memory_used' => isset($info['memory_usage']) ? 
                        round($info['memory_usage'] / 1024 / 1024, 2) . 'MB' : 'unknown',
                    'keys' => $info['num_entries'] ?? 0,
                    'hit_rate' => isset($info['num_hits'], $info['num_misses']) ?
                        round($info['num_hits'] / ($info['num_hits'] + $info['num_misses']) * 100, 2) . '%' : 'unknown'
                ];
            }
        } catch (Exception $e) {
            return [
                'type' => self::$useRedis ? 'redis' : 'apcu',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Cache with callback (get or set pattern)
     */
    public static function remember($key, $callback, $ttl = 3600) {
        $value = self::get($key);
        
        if ($value !== null) {
            return $value;
        }
        
        $value = $callback();
        self::set($key, $value, $ttl);
        
        return $value;
    }
    
    /**
     * Cache database queries
     */
    public static function cacheQuery($table, $conditions = [], $ttl = 1800) {
        $key = 'db:' . $table . ':' . md5(serialize($conditions));
        
        return self::remember($key, function() use ($table, $conditions) {
            require_once __DIR__ . '/../models/JsonDatabase.php';
            $db = new JsonDatabase();
            $data = $db->read($table);
            
            // Apply conditions if provided
            if (!empty($conditions)) {
                $data = array_filter($data, function($item) use ($conditions) {
                    foreach ($conditions as $field => $value) {
                        if (!isset($item[$field]) || $item[$field] !== $value) {
                            return false;
                        }
                    }
                    return true;
                });
            }
            
            return $data;
        }, $ttl);
    }
    
    /**
     * Invalidate cache by pattern
     */
    public static function invalidatePattern($pattern) {
        if (self::$redis === null) {
            self::init();
        }
        
        try {
            if (self::$useRedis) {
                $keys = self::$redis->keys(self::prefixKey($pattern));
                if (!empty($keys)) {
                    return self::$redis->del($keys);
                }
                return 0;
            } else {
                // APCu doesn't support pattern deletion, so we clear all
                return apcu_clear_cache();
            }
        } catch (Exception $e) {
            error_log('Cache invalidate pattern error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Add cache key prefix
     */
    private static function prefixKey($key) {
        $prefix = $_ENV['CACHE_PREFIX'] ?? 'fda';
        return $prefix . ':' . $key;
    }
    
    /**
     * Get current cache type
     */
    public static function getCacheType() {
        if (self::$redis === null) {
            self::init();
        }
        
        return self::$useRedis ? 'redis' : 'apcu';
    }
    
    /**
     * Health check
     */
    public static function healthCheck() {
        try {
            if (self::$redis === null) {
                self::init();
            }
            
            if (self::$useRedis) {
                $result = self::$redis->ping();
                return $result === '+PONG';
            } else {
                // Test APCu with a simple operation
                $testKey = 'health_check_' . time();
                $stored = apcu_store($testKey, 'test', 1);
                $retrieved = apcu_fetch($testKey);
                apcu_delete($testKey);
                
                return $stored && $retrieved === 'test';
            }
        } catch (Exception $e) {
            error_log('Cache health check failed: ' . $e->getMessage());
            return false;
        }
    }
}