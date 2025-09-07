<?php
/**
 * Database utility class for JSON file operations
 */
class Database {
    private static $dataPath;
    
    public static function init($dataPath = null) {
        self::$dataPath = $dataPath ?: __DIR__ . '/../../database/';
        
        // Ensure data directory exists
        if (!is_dir(self::$dataPath)) {
            mkdir(self::$dataPath, 0755, true);
        }
    }
    
    /**
     * Read data from JSON file
     */
    public static function read($table) {
        self::init();
        
        $filePath = self::$dataPath . $table . '.json';
        
        if (!file_exists($filePath)) {
            return [];
        }
        
        $content = file_get_contents($filePath);
        $data = json_decode($content, true);
        
        return $data ?: [];
    }
    
    /**
     * Write data to JSON file
     */
    public static function write($table, $data) {
        self::init();
        
        $filePath = self::$dataPath . $table . '.json';
        
        // Create backup before writing
        if (file_exists($filePath)) {
            $backupPath = $filePath . '.backup.' . date('Y-m-d_H-i-s');
            copy($filePath, $backupPath);
            
            // Clean old backups (keep only last 5)
            self::cleanOldBackups($table);
        }
        
        $jsonData = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        if (file_put_contents($filePath, $jsonData, LOCK_EX) === false) {
            throw new Exception("Failed to write to file: $filePath");
        }
        
        return true;
    }
    
    /**
     * Insert new record
     */
    public static function insert($table, $record) {
        $data = self::read($table);
        
        // Generate ID if not provided
        if (!isset($record['id'])) {
            $record['id'] = self::generateId();
        }
        
        // Add timestamps
        $record['created_at'] = date('Y-m-d H:i:s');
        $record['updated_at'] = date('Y-m-d H:i:s');
        
        $data[] = $record;
        
        self::write($table, $data);
        
        return $record;
    }
    
    /**
     * Update existing record
     */
    public static function update($table, $id, $updates) {
        $data = self::read($table);
        
        foreach ($data as &$record) {
            if ($record['id'] === $id) {
                $record = array_merge($record, $updates);
                $record['updated_at'] = date('Y-m-d H:i:s');
                
                self::write($table, $data);
                
                return $record;
            }
        }
        
        throw new Exception("Record with ID $id not found in table $table");
    }
    
    /**
     * Delete record
     */
    public static function delete($table, $id) {
        $data = self::read($table);
        
        $originalCount = count($data);
        $data = array_filter($data, function($record) use ($id) {
            return $record['id'] !== $id;
        });
        
        if (count($data) === $originalCount) {
            throw new Exception("Record with ID $id not found in table $table");
        }
        
        // Re-index array
        $data = array_values($data);
        
        self::write($table, $data);
        
        return true;
    }
    
    /**
     * Find record by ID
     */
    public static function find($table, $id) {
        $data = self::read($table);
        
        foreach ($data as $record) {
            if ($record['id'] === $id) {
                return $record;
            }
        }
        
        return null;
    }
    
    /**
     * Find records by criteria
     */
    public static function where($table, $criteria) {
        $data = self::read($table);
        
        return array_filter($data, function($record) use ($criteria) {
            foreach ($criteria as $key => $value) {
                if (!isset($record[$key]) || $record[$key] !== $value) {
                    return false;
                }
            }
            return true;
        });
    }
    
    /**
     * Count records
     */
    public static function count($table, $criteria = []) {
        if (empty($criteria)) {
            return count(self::read($table));
        }
        
        return count(self::where($table, $criteria));
    }
    
    /**
     * Generate unique ID
     */
    private static function generateId() {
        return uniqid('', true);
    }
    
    /**
     * Clean old backup files
     */
    private static function cleanOldBackups($table) {
        $pattern = self::$dataPath . $table . '.json.backup.*';
        $backupFiles = glob($pattern);
        
        if (count($backupFiles) > 5) {
            // Sort by modification time
            usort($backupFiles, function($a, $b) {
                return filemtime($a) - filemtime($b);
            });
            
            // Remove oldest files
            $filesToRemove = array_slice($backupFiles, 0, count($backupFiles) - 5);
            foreach ($filesToRemove as $file) {
                unlink($file);
            }
        }
    }
    
    /**
     * Get table statistics
     */
    public static function getStats($table) {
        $data = self::read($table);
        $filePath = self::$dataPath . $table . '.json';
        
        return [
            'count' => count($data),
            'file_size' => file_exists($filePath) ? filesize($filePath) : 0,
            'last_modified' => file_exists($filePath) ? filemtime($filePath) : null
        ];
    }
    
    /**
     * Backup table
     */
    public static function backup($table, $backupPath = null) {
        $data = self::read($table);
        $backupPath = $backupPath ?: self::$dataPath . 'backups/';
        
        if (!is_dir($backupPath)) {
            mkdir($backupPath, 0755, true);
        }
        
        $backupFile = $backupPath . $table . '_backup_' . date('Y-m-d_H-i-s') . '.json';
        
        return file_put_contents($backupFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Restore table from backup
     */
    public static function restore($table, $backupFile) {
        if (!file_exists($backupFile)) {
            throw new Exception("Backup file not found: $backupFile");
        }
        
        $content = file_get_contents($backupFile);
        $data = json_decode($content, true);
        
        if ($data === null) {
            throw new Exception("Invalid backup file format");
        }
        
        return self::write($table, $data);
    }
}

?>