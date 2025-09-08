<?php
/**
 * JSON Database Utility
 * Simple JSON file-based database for development and testing
 * 
 * @version 1.0
 * @author FDA System
 * @date 2025-01-09
 */

class JsonDatabase {
    private $basePath;
    
    public function __construct($basePath = null) {
        $this->basePath = $basePath ?: __DIR__ . '/../../database/';
        
        // Ensure base path exists
        if (!is_dir($this->basePath)) {
            mkdir($this->basePath, 0755, true);
        }
    }
    
    /**
     * Read data from JSON file
     * 
     * @param string $collection Collection name (file name without .json)
     * @return array Data array
     */
    public function read($collection) {
        $filePath = $this->getFilePath($collection);
        
        if (!file_exists($filePath)) {
            return [];
        }
        
        $content = file_get_contents($filePath);
        if ($content === false) {
            return [];
        }
        
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('JSON decode error in ' . $collection . ': ' . json_last_error_msg());
            return [];
        }
        
        // Handle both array and object formats
        if (isset($data[$collection])) {
            return $data[$collection];
        }
        
        return is_array($data) ? $data : [];
    }
    
    /**
     * Write data to JSON file
     * 
     * @param string $collection Collection name
     * @param array $data Data to write
     * @return bool Success status
     */
    public function write($collection, $data) {
        $filePath = $this->getFilePath($collection);
        
        // Ensure directory exists
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        // Read existing data to preserve structure
        $existingData = [];
        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            if ($content !== false) {
                $existingData = json_decode($content, true) ?: [];
            }
        }
        
        // Update the specific collection
        $existingData[$collection] = $data;
        
        $jsonData = json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($jsonData === false) {
            error_log('JSON encode error in ' . $collection . ': ' . json_last_error_msg());
            return false;
        }
        
        $result = file_put_contents($filePath, $jsonData, LOCK_EX);
        return $result !== false;
    }
    
    /**
     * Append data to collection
     * 
     * @param string $collection Collection name
     * @param mixed $item Item to append
     * @return bool Success status
     */
    public function append($collection, $item) {
        $data = $this->read($collection);
        $data[] = $item;
        return $this->write($collection, $data);
    }
    
    /**
     * Find item in collection
     * 
     * @param string $collection Collection name
     * @param callable $callback Filter callback
     * @return mixed Found item or null
     */
    public function find($collection, $callback) {
        $data = $this->read($collection);
        
        foreach ($data as $item) {
            if ($callback($item)) {
                return $item;
            }
        }
        
        return null;
    }
    
    /**
     * Filter items in collection
     * 
     * @param string $collection Collection name
     * @param callable $callback Filter callback
     * @return array Filtered items
     */
    public function filter($collection, $callback) {
        $data = $this->read($collection);
        return array_filter($data, $callback);
    }
    
    /**
     * Update item in collection
     * 
     * @param string $collection Collection name
     * @param callable $finder Finder callback
     * @param callable $updater Updater callback
     * @return bool Success status
     */
    public function update($collection, $finder, $updater) {
        $data = $this->read($collection);
        $updated = false;
        
        foreach ($data as &$item) {
            if ($finder($item)) {
                $item = $updater($item);
                $updated = true;
            }
        }
        
        if ($updated) {
            return $this->write($collection, $data);
        }
        
        return false;
    }
    
    /**
     * Delete item from collection
     * 
     * @param string $collection Collection name
     * @param callable $callback Filter callback
     * @return bool Success status
     */
    public function delete($collection, $callback) {
        $data = $this->read($collection);
        $originalCount = count($data);
        
        $data = array_filter($data, function($item) use ($callback) {
            return !$callback($item);
        });
        
        // Re-index array
        $data = array_values($data);
        
        if (count($data) !== $originalCount) {
            return $this->write($collection, $data);
        }
        
        return false;
    }
    
    /**
     * Check if collection exists
     * 
     * @param string $collection Collection name
     * @return bool Exists status
     */
    public function exists($collection) {
        return file_exists($this->getFilePath($collection));
    }
    
    /**
     * Get collection count
     * 
     * @param string $collection Collection name
     * @return int Item count
     */
    public function count($collection) {
        return count($this->read($collection));
    }
    
    /**
     * Clear collection
     * 
     * @param string $collection Collection name
     * @return bool Success status
     */
    public function clear($collection) {
        return $this->write($collection, []);
    }
    
    /**
     * Get file path for collection
     * 
     * @param string $collection Collection name
     * @return string File path
     */
    private function getFilePath($collection) {
        // Handle special collections with custom file names
        $customFiles = [
            'notifications_v2' => 'notifications_v2.json',
            'sse_queue' => 'notifications_v2.json',
            'email_queue' => 'notifications_v2.json',
            'sms_queue' => 'notifications_v2.json',
            'complaints_v2' => 'complaints_v2.json'
        ];
        
        if (isset($customFiles[$collection])) {
            return $this->basePath . $customFiles[$collection];
        }
        
        return $this->basePath . $collection . '.json';
    }
    
    /**
     * Backup collection
     * 
     * @param string $collection Collection name
     * @return bool Success status
     */
    public function backup($collection) {
        $filePath = $this->getFilePath($collection);
        $backupPath = $filePath . '.backup.' . date('Y-m-d-H-i-s');
        
        if (file_exists($filePath)) {
            return copy($filePath, $backupPath);
        }
        
        return false;
    }
    
    /**
     * Get database statistics
     * 
     * @return array Statistics
     */
    public function getStats() {
        $stats = [
            'base_path' => $this->basePath,
            'collections' => [],
            'total_size' => 0
        ];
        
        $files = glob($this->basePath . '*.json');
        foreach ($files as $file) {
            $collection = basename($file, '.json');
            $size = filesize($file);
            $count = $this->count($collection);
            
            $stats['collections'][$collection] = [
                'file' => $file,
                'size' => $size,
                'count' => $count,
                'modified' => filemtime($file)
            ];
            
            $stats['total_size'] += $size;
        }
        
        return $stats;
    }
}