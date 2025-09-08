<?php
/**
 * FDA Audit System - Database Configuration
 * PostgreSQL connection and configuration settings
 * 
 * @author FDA Development Team
 * @version 2.0.0
 */

// Load environment variables
if (file_exists(__DIR__ . '/../../.env')) {
    $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        
        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv(sprintf('%s=%s', $name, $value));
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_PORT', $_ENV['DB_PORT'] ?? '5432');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'fda_audit');
define('DB_USER', $_ENV['DB_USER'] ?? 'fda_user');
define('DB_PASS', $_ENV['DB_PASS'] ?? 'fda_password');
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8');
define('DB_SCHEMA', $_ENV['DB_SCHEMA'] ?? 'public');

// Connection options
define('DB_TIMEOUT', $_ENV['DB_TIMEOUT'] ?? 30);
define('DB_SSL_MODE', $_ENV['DB_SSL_MODE'] ?? 'prefer');
define('DB_APPLICATION_NAME', $_ENV['DB_APPLICATION_NAME'] ?? 'FDA_Audit_System');

// Pool configuration
define('DB_POOL_MIN', $_ENV['DB_POOL_MIN'] ?? 5);
define('DB_POOL_MAX', $_ENV['DB_POOL_MAX'] ?? 20);
define('DB_POOL_IDLE_TIMEOUT', $_ENV['DB_POOL_IDLE_TIMEOUT'] ?? 300);

// Redis configuration
define('REDIS_HOST', $_ENV['REDIS_HOST'] ?? 'localhost');
define('REDIS_PORT', $_ENV['REDIS_PORT'] ?? '6379');
define('REDIS_PASSWORD', $_ENV['REDIS_PASSWORD'] ?? '');
define('REDIS_DB', $_ENV['REDIS_DB'] ?? 0);
define('REDIS_PREFIX', $_ENV['REDIS_PREFIX'] ?? 'fda:');

// Cache configuration
define('CACHE_TTL_SHORT', $_ENV['CACHE_TTL_SHORT'] ?? 300);    // 5 minutes
define('CACHE_TTL_MEDIUM', $_ENV['CACHE_TTL_MEDIUM'] ?? 3600);  // 1 hour
define('CACHE_TTL_LONG', $_ENV['CACHE_TTL_LONG'] ?? 86400);     // 24 hours

/**
 * Get database connection
 * 
 * @param array $options Additional PDO options
 * @return PDO Database connection
 * @throws Exception If connection fails
 */
function getDBConnection($options = []) {
    static $connection = null;
    
    if ($connection === null) {
        try {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;options=--search_path=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_SCHEMA
            );
            
            $defaultOptions = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
                PDO::ATTR_TIMEOUT => DB_TIMEOUT,
                PDO::ATTR_PERSISTENT => false
            ];
            
            $pdoOptions = array_merge($defaultOptions, $options);
            
            $connection = new PDO($dsn, DB_USER, DB_PASS, $pdoOptions);
            
            // Set application name for monitoring
            $connection->exec("SET application_name = '" . DB_APPLICATION_NAME . "'");
            
            // Set timezone
            $connection->exec("SET timezone = 'Asia/Tehran'");
            
            // Set search path
            $connection->exec("SET search_path = '" . DB_SCHEMA . "'");
            
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    return $connection;
}

/**
 * Get Redis connection
 * 
 * @return Redis Redis connection
 * @throws Exception If connection fails
 */
function getRedisConnection() {
    static $redis = null;
    
    if ($redis === null) {
        try {
            if (!extension_loaded('redis')) {
                throw new Exception('Redis extension not loaded');
            }
            
            $redis = new Redis();
            $redis->connect(REDIS_HOST, REDIS_PORT, 5.0); // 5 second timeout
            
            if (REDIS_PASSWORD) {
                $redis->auth(REDIS_PASSWORD);
            }
            
            $redis->select(REDIS_DB);
            $redis->setOption(Redis::OPT_PREFIX, REDIS_PREFIX);
            $redis->setOption(Redis::OPT_SERIALIZER, Redis::SERIALIZER_JSON);
            
        } catch (Exception $e) {
            error_log("Redis connection failed: " . $e->getMessage());
            throw new Exception("Redis connection failed: " . $e->getMessage());
        }
    }
    
    return $redis;
}

/**
 * Execute database transaction
 * 
 * @param callable $callback Function to execute within transaction
 * @param PDO $pdo Optional PDO connection
 * @return mixed Result of callback function
 * @throws Exception If transaction fails
 */
function executeTransaction(callable $callback, PDO $pdo = null) {
    if ($pdo === null) {
        $pdo = getDBConnection();
    }
    
    try {
        $pdo->beginTransaction();
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        throw $e;
    }
}

/**
 * Cache helper functions
 */
class CacheManager {
    private static $redis = null;
    
    private static function getRedis() {
        if (self::$redis === null) {
            self::$redis = getRedisConnection();
        }
        return self::$redis;
    }
    
    /**
     * Get cached value
     * 
     * @param string $key Cache key
     * @param mixed $default Default value if not found
     * @return mixed Cached value or default
     */
    public static function get($key, $default = null) {
        try {
            $redis = self::getRedis();
            $value = $redis->get($key);
            return $value !== false ? $value : $default;
        } catch (Exception $e) {
            error_log("Cache get failed: " . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * Set cached value
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $ttl Time to live in seconds
     * @return bool Success status
     */
    public static function set($key, $value, $ttl = CACHE_TTL_MEDIUM) {
        try {
            $redis = self::getRedis();
            return $redis->setex($key, $ttl, $value);
        } catch (Exception $e) {
            error_log("Cache set failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete cached value
     * 
     * @param string $key Cache key
     * @return bool Success status
     */
    public static function delete($key) {
        try {
            $redis = self::getRedis();
            return $redis->del($key) > 0;
        } catch (Exception $e) {
            error_log("Cache delete failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Clear cache by pattern
     * 
     * @param string $pattern Pattern to match
     * @return int Number of keys deleted
     */
    public static function clearByPattern($pattern) {
        try {
            $redis = self::getRedis();
            $keys = $redis->keys($pattern);
            if (!empty($keys)) {
                return $redis->del($keys);
            }
            return 0;
        } catch (Exception $e) {
            error_log("Cache clear failed: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get or set cached value
     * 
     * @param string $key Cache key
     * @param callable $callback Function to generate value if not cached
     * @param int $ttl Time to live in seconds
     * @return mixed Cached or generated value
     */
    public static function remember($key, callable $callback, $ttl = CACHE_TTL_MEDIUM) {
        $value = self::get($key);
        
        if ($value === null) {
            $value = $callback();
            self::set($key, $value, $ttl);
        }
        
        return $value;
    }
}

/**
 * Database health check
 * 
 * @return array Health status information
 */
function checkDatabaseHealth() {
    $health = [
        'database' => ['status' => 'unknown', 'message' => ''],
        'redis' => ['status' => 'unknown', 'message' => '']
    ];
    
    // Check PostgreSQL
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query('SELECT version(), current_timestamp');
        $result = $stmt->fetch();
        
        $health['database'] = [
            'status' => 'healthy',
            'message' => 'Connected successfully',
            'version' => $result['version'],
            'timestamp' => $result['current_timestamp']
        ];
    } catch (Exception $e) {
        $health['database'] = [
            'status' => 'unhealthy',
            'message' => $e->getMessage()
        ];
    }
    
    // Check Redis
    try {
        $redis = getRedisConnection();
        $redis->ping();
        
        $health['redis'] = [
            'status' => 'healthy',
            'message' => 'Connected successfully',
            'info' => $redis->info('server')
        ];
    } catch (Exception $e) {
        $health['redis'] = [
            'status' => 'unhealthy',
            'message' => $e->getMessage()
        ];
    }
    
    return $health;
}

/**
 * Migration helper functions
 */
class MigrationHelper {
    private $pdo;
    
    public function __construct(PDO $pdo = null) {
        $this->pdo = $pdo ?: getDBConnection();
    }
    
    /**
     * Check if migration table exists
     * 
     * @return bool
     */
    public function migrationTableExists() {
        $stmt = $this->pdo->prepare("
            SELECT EXISTS (
                SELECT FROM information_schema.tables 
                WHERE table_schema = ? AND table_name = 'migration_logs'
            )
        ");
        $stmt->execute([DB_SCHEMA]);
        return $stmt->fetchColumn();
    }
    
    /**
     * Get applied migrations
     * 
     * @return array List of applied migration files
     */
    public function getAppliedMigrations() {
        if (!$this->migrationTableExists()) {
            return [];
        }
        
        $stmt = $this->pdo->query("
            SELECT DISTINCT table_name 
            FROM migration_logs 
            WHERE status = 'completed'
            ORDER BY created_at
        ");
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Run pending migrations
     * 
     * @param string $migrationPath Path to migration files
     * @return array Results of migration execution
     */
    public function runPendingMigrations($migrationPath = null) {
        if ($migrationPath === null) {
            $migrationPath = __DIR__ . '/../../database/migrations';
        }
        
        $appliedMigrations = $this->getAppliedMigrations();
        $migrationFiles = glob($migrationPath . '/*.sql');
        sort($migrationFiles);
        
        $results = [];
        
        foreach ($migrationFiles as $file) {
            $filename = basename($file, '.sql');
            
            if (in_array($filename, $appliedMigrations)) {
                $results[] = [
                    'file' => $filename,
                    'status' => 'skipped',
                    'message' => 'Already applied'
                ];
                continue;
            }
            
            try {
                $sql = file_get_contents($file);
                $this->pdo->exec($sql);
                
                $results[] = [
                    'file' => $filename,
                    'status' => 'success',
                    'message' => 'Applied successfully'
                ];
            } catch (Exception $e) {
                $results[] = [
                    'file' => $filename,
                    'status' => 'error',
                    'message' => $e->getMessage()
                ];
                break; // Stop on first error
            }
        }
        
        return $results;
    }
}

// Initialize database connection on include
try {
    // Test connection
    getDBConnection();
} catch (Exception $e) {
    // Log error but don't fail the include
    error_log("Database initialization warning: " . $e->getMessage());
}