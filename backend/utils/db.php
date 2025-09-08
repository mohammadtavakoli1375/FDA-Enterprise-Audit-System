<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Database utility class for PostgreSQL operations
 */
class Database {
    private static $pdo = null;
    private static $redis = null;
    
    public static function init() {
        if (self::$pdo === null) {
            self::$pdo = getDbConnection();
        }
        if (self::$redis === null) {
            self::$redis = getRedisConnection();
        }
    }
    
    /**
     * Read all records from table
     */
    public static function read($table, $limit = null, $offset = 0) {
        self::init();
        
        // Check cache first
        $cacheKey = "table:{$table}:all";
        $cached = self::$redis->get($cacheKey);
        if ($cached) {
            $data = json_decode($cached, true);
            if ($limit) {
                return array_slice($data, $offset, $limit);
            }
            return $data;
        }
        
        $sql = "SELECT * FROM {$table} ORDER BY created_at DESC";
        if ($limit) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute();
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Cache for 5 minutes
        self::$redis->setex($cacheKey, 300, json_encode($data));
        
        return $data;
    }
    
    /**
     * Bulk insert/update data (for migration purposes)
     */
    public static function write($table, $data) {
        self::init();
        
        if (empty($data)) {
            return true;
        }
        
        return executeTransaction(function() use ($table, $data) {
            // Clear existing data
            $stmt = self::$pdo->prepare("DELETE FROM {$table}");
            $stmt->execute();
            
            // Insert new data
            $columns = array_keys($data[0]);
            $placeholders = ':' . implode(', :', $columns);
            $columnList = implode(', ', $columns);
            
            $sql = "INSERT INTO {$table} ({$columnList}) VALUES ({$placeholders})";
            $stmt = self::$pdo->prepare($sql);
            
            foreach ($data as $record) {
                $stmt->execute($record);
            }
            
            // Clear cache
            self::clearTableCache($table);
            
            return true;
        });
    }
    
    /**
     * Insert new record
     */
    public static function insert($table, $record) {
        self::init();
        
        // Generate UUID if not provided
        if (!isset($record['id'])) {
            $record['id'] = self::generateUUID();
        }
        
        // Add timestamps
        $record['created_at'] = date('Y-m-d H:i:s');
        $record['updated_at'] = date('Y-m-d H:i:s');
        
        $columns = array_keys($record);
        $placeholders = ':' . implode(', :', $columns);
        $columnList = implode(', ', $columns);
        
        $sql = "INSERT INTO {$table} ({$columnList}) VALUES ({$placeholders}) RETURNING *";
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute($record);
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Clear cache
        self::clearTableCache($table);
        
        return $result;
    }
    
    /**
     * Update existing record
     */
    public static function update($table, $id, $updates) {
        self::init();
        
        $updates['updated_at'] = date('Y-m-d H:i:s');
        
        $setParts = [];
        foreach ($updates as $column => $value) {
            $setParts[] = "{$column} = :{$column}";
        }
        $setClause = implode(', ', $setParts);
        
        $sql = "UPDATE {$table} SET {$setClause} WHERE id = :id RETURNING *";
        $stmt = self::$pdo->prepare($sql);
        
        $params = $updates;
        $params['id'] = $id;
        
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            throw new Exception("Record with ID $id not found in table $table");
        }
        
        // Clear cache
        self::clearTableCache($table);
        
        return $result;
    }
    
    /**
     * Delete record
     */
    public static function delete($table, $id) {
        self::init();
        
        $sql = "DELETE FROM {$table} WHERE id = :id";
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception("Record with ID $id not found in table $table");
        }
        
        // Clear cache
        self::clearTableCache($table);
        
        return true;
    }
    
    /**
     * Find record by ID
     */
    public static function find($table, $id) {
        self::init();
        
        // Check cache first
        $cacheKey = "record:{$table}:{$id}";
        $cached = self::$redis->get($cacheKey);
        if ($cached) {
            return json_decode($cached, true);
        }
        
        $sql = "SELECT * FROM {$table} WHERE id = :id";
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            // Cache for 10 minutes
            self::$redis->setex($cacheKey, 600, json_encode($result));
        }
        
        return $result ?: null;
    }
    
    /**
     * Find records by criteria
     */
    public static function where($table, $criteria, $limit = null, $offset = 0) {
        self::init();
        
        $whereParts = [];
        $params = [];
        
        foreach ($criteria as $column => $value) {
            $whereParts[] = "{$column} = :{$column}";
            $params[$column] = $value;
        }
        
        $whereClause = implode(' AND ', $whereParts);
        $sql = "SELECT * FROM {$table} WHERE {$whereClause} ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Count records
     */
    public static function count($table, $criteria = []) {
        self::init();
        
        if (empty($criteria)) {
            $sql = "SELECT COUNT(*) FROM {$table}";
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute();
        } else {
            $whereParts = [];
            $params = [];
            
            foreach ($criteria as $column => $value) {
                $whereParts[] = "{$column} = :{$column}";
                $params[$column] = $value;
            }
            
            $whereClause = implode(' AND ', $whereParts);
            $sql = "SELECT COUNT(*) FROM {$table} WHERE {$whereClause}";
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
        }
        
        return (int) $stmt->fetchColumn();
    }
    
    /**
     * Generate UUID
     */
    private static function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
    
    /**
     * Clear table cache
     */
    private static function clearTableCache($table) {
        $keys = [
            "table:{$table}:all",
            "table:{$table}:*"
        ];
        
        foreach ($keys as $pattern) {
            if (strpos($pattern, '*') !== false) {
                // Use Redis SCAN for pattern matching
                $iterator = null;
                while ($keys = self::$redis->scan($iterator, $pattern)) {
                    if (!empty($keys)) {
                        self::$redis->del($keys);
                    }
                }
            } else {
                self::$redis->del($pattern);
            }
        }
    }
    
    /**
     * Get table statistics
     */
    public static function getStats($table) {
        self::init();
        
        $sql = "SELECT 
                    COUNT(*) as count,
                    pg_total_relation_size('{$table}') as table_size,
                    MAX(updated_at) as last_modified
                FROM {$table}";
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'count' => (int) $result['count'],
            'table_size' => (int) $result['table_size'],
            'last_modified' => $result['last_modified']
        ];
    }
    
    /**
     * Backup table
     */
    public static function backup($table, $backupPath = null) {
        self::init();
        
        $backupPath = $backupPath ?: __DIR__ . '/../../database/backups/';
        
        if (!is_dir($backupPath)) {
            mkdir($backupPath, 0755, true);
        }
        
        $backupFile = $backupPath . $table . '_backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        // Use pg_dump for proper PostgreSQL backup
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '5432';
        $database = $_ENV['DB_NAME'] ?? 'fda_audit';
        $username = $_ENV['DB_USER'] ?? 'postgres';
        
        $command = "pg_dump -h {$host} -p {$port} -U {$username} -d {$database} -t {$table} > {$backupFile}";
        
        exec($command, $output, $returnCode);
        
        return $returnCode === 0 ? $backupFile : false;
    }
    
    /**
     * Restore table from backup
     */
    public static function restore($table, $backupFile) {
        if (!file_exists($backupFile)) {
            throw new Exception("Backup file not found: $backupFile");
        }
        
        self::init();
        
        // Use psql for proper PostgreSQL restore
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '5432';
        $database = $_ENV['DB_NAME'] ?? 'fda_audit';
        $username = $_ENV['DB_USER'] ?? 'postgres';
        
        $command = "psql -h {$host} -p {$port} -U {$username} -d {$database} < {$backupFile}";
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            throw new Exception("Failed to restore backup: " . implode("\n", $output));
        }
        
        // Clear cache
        self::clearTableCache($table);
        
        return true;
    }
    
    /**
     * Execute raw SQL query
     */
    public static function query($sql, $params = []) {
        self::init();
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Execute raw SQL with single result
     */
    public static function queryOne($sql, $params = []) {
        self::init();
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Get last insert ID
     */
    public static function lastInsertId() {
        self::init();
        return self::$pdo->lastInsertId();
    }
    
    /**
     * Begin transaction
     */
    public static function beginTransaction() {
        self::init();
        return self::$pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public static function commit() {
        self::init();
        return self::$pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public static function rollback() {
        self::init();
        return self::$pdo->rollBack();
    }
    
    /**
     * Check if table exists
     */
    public static function tableExists($table) {
        self::init();
        
        $sql = "SELECT EXISTS (
                    SELECT FROM information_schema.tables 
                    WHERE table_schema = 'public' 
                    AND table_name = :table
                )";
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute(['table' => $table]);
        
        return (bool) $stmt->fetchColumn();
    }
    
    /**
     * Get table columns
     */
    public static function getTableColumns($table) {
        self::init();
        
        $sql = "SELECT column_name, data_type, is_nullable, column_default
                FROM information_schema.columns
                WHERE table_schema = 'public' AND table_name = :table
                ORDER BY ordinal_position";
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute(['table' => $table]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Search records with full-text search
     */
    public static function search($table, $searchTerm, $columns = [], $limit = 50) {
        self::init();
        
        if (empty($columns)) {
            $columns = ['*'];
        }
        
        $columnList = implode(', ', $columns);
        $searchColumns = array_filter($columns, function($col) {
            return $col !== '*' && !strpos($col, '(');
        });
        
        if (empty($searchColumns)) {
            // Fallback to LIKE search on all text columns
            $sql = "SELECT {$columnList} FROM {$table} 
                    WHERE CAST({$table} AS TEXT) ILIKE :search 
                    ORDER BY created_at DESC 
                    LIMIT :limit";
        } else {
            // Use specific columns for search
            $searchParts = [];
            foreach ($searchColumns as $col) {
                $searchParts[] = "{$col}::text ILIKE :search";
            }
            $searchClause = implode(' OR ', $searchParts);
            
            $sql = "SELECT {$columnList} FROM {$table} 
                    WHERE {$searchClause} 
                    ORDER BY created_at DESC 
                    LIMIT :limit";
        }
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute([
            'search' => '%' . $searchTerm . '%',
            'limit' => $limit
        ]);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Paginate results
     */
    public static function paginate($table, $page = 1, $perPage = 20, $criteria = [], $orderBy = 'created_at DESC') {
        self::init();
        
        $offset = ($page - 1) * $perPage;
        
        // Build WHERE clause
        $whereClause = '';
        $params = [];
        
        if (!empty($criteria)) {
            $whereParts = [];
            foreach ($criteria as $column => $value) {
                $whereParts[] = "{$column} = :{$column}";
                $params[$column] = $value;
            }
            $whereClause = 'WHERE ' . implode(' AND ', $whereParts);
        }
        
        // Get total count
        $countSql = "SELECT COUNT(*) FROM {$table} {$whereClause}";
        $countStmt = self::$pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        
        // Get data
        $dataSql = "SELECT * FROM {$table} {$whereClause} 
                    ORDER BY {$orderBy} 
                    LIMIT :limit OFFSET :offset";
        
        $params['limit'] = $perPage;
        $params['offset'] = $offset;
        
        $dataStmt = self::$pdo->prepare($dataSql);
        $dataStmt->execute($params);
        $data = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => ceil($total / $perPage),
            'has_next' => $page < ceil($total / $perPage),
            'has_prev' => $page > 1
        ];
    }
    
    /**
     * Bulk insert with conflict resolution
     */
    public static function bulkInsert($table, $data, $onConflict = 'IGNORE') {
        self::init();
        
        if (empty($data)) {
            return 0;
        }
        
        return executeTransaction(function() use ($table, $data, $onConflict) {
            $columns = array_keys($data[0]);
            $placeholders = ':' . implode(', :', $columns);
            $columnList = implode(', ', $columns);
            
            $conflictClause = '';
            if ($onConflict === 'UPDATE') {
                $updateParts = [];
                foreach ($columns as $col) {
                    if ($col !== 'id') {
                        $updateParts[] = "{$col} = EXCLUDED.{$col}";
                    }
                }
                $conflictClause = 'ON CONFLICT (id) DO UPDATE SET ' . implode(', ', $updateParts);
            } elseif ($onConflict === 'IGNORE') {
                $conflictClause = 'ON CONFLICT (id) DO NOTHING';
            }
            
            $sql = "INSERT INTO {$table} ({$columnList}) VALUES ({$placeholders}) {$conflictClause}";
            $stmt = self::$pdo->prepare($sql);
            
            $insertedCount = 0;
            foreach ($data as $record) {
                if ($stmt->execute($record)) {
                    $insertedCount++;
                }
            }
            
            // Clear cache
            self::clearTableCache($table);
            
            return $insertedCount;
        });
    }
    
    /**
     * Get database connection info
     */
    public static function getConnectionInfo() {
        self::init();
        
        $info = self::$pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS);
        $version = self::$pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        
        return [
            'status' => $info,
            'version' => $version,
            'driver' => self::$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
        ];
    }
}

?>