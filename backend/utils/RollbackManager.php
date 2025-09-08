<?php
/**
 * Rollback Manager v2
 * Emergency rollback system for citizen form v2
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/JsonDatabase.php';

class RollbackManager {
    private $db;
    private $backupPath;
    private $logFile;
    
    public function __construct() {
        $this->db = new JsonDatabase();
        $this->backupPath = __DIR__ . '/../../backups/';
        $this->logFile = __DIR__ . '/../../logs/rollback.log';
        
        // Ensure backup directory exists
        if (!is_dir($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
        
        // Ensure logs directory exists
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Create system backup before deployment
     * 
     * @param string $version Version identifier
     * @return array Backup result
     */
    public function createBackup($version = 'v2') {
        try {
            $timestamp = date('Y-m-d_H-i-s');
            $backupId = 'backup_' . $version . '_' . $timestamp;
            $backupDir = $this->backupPath . $backupId . '/';
            
            mkdir($backupDir, 0755, true);
            
            $backup = [
                'id' => $backupId,
                'version' => $version,
                'timestamp' => date('c'),
                'files' => [],
                'databases' => [],
                'config' => []
            ];
            
            // Backup database files
            $dbFiles = [
                'complaints_v2.json',
                'notifications_v2.json',
                'users.json'
            ];
            
            foreach ($dbFiles as $file) {
                $sourcePath = __DIR__ . '/../../database/' . $file;
                $backupPath = $backupDir . 'database_' . $file;
                
                if (file_exists($sourcePath)) {
                    copy($sourcePath, $backupPath);
                    $backup['databases'][] = [
                        'file' => $file,
                        'size' => filesize($sourcePath),
                        'backup_path' => $backupPath
                    ];
                }
            }
            
            // Backup configuration files
            $configFiles = [
                '.env',
                'backend/config.php'
            ];
            
            foreach ($configFiles as $file) {
                $sourcePath = __DIR__ . '/../../' . $file;
                $backupPath = $backupDir . 'config_' . basename($file);
                
                if (file_exists($sourcePath)) {
                    copy($sourcePath, $backupPath);
                    $backup['config'][] = [
                        'file' => $file,
                        'size' => filesize($sourcePath),
                        'backup_path' => $backupPath
                    ];
                }
            }
            
            // Backup critical API files
            $apiFiles = [
                'api/v2/citizen/complaints/index.php',
                'api/v2/citizen/notifications/index.php',
                'api/v2/citizen/notifications/sse.php',
                'api/v2/citizen/complaints/files.php'
            ];
            
            foreach ($apiFiles as $file) {
                $sourcePath = __DIR__ . '/../../' . $file;
                $backupPath = $backupDir . 'api_' . str_replace('/', '_', $file);
                
                if (file_exists($sourcePath)) {
                    copy($sourcePath, $backupPath);
                    $backup['files'][] = [
                        'file' => $file,
                        'size' => filesize($sourcePath),
                        'backup_path' => $backupPath
                    ];
                }
            }
            
            // Save backup metadata
            $metadataPath = $backupDir . 'backup_metadata.json';
            file_put_contents($metadataPath, json_encode($backup, JSON_PRETTY_PRINT));
            
            // Log backup creation
            $this->log('BACKUP_CREATED', 'Backup created successfully', $backup);
            
            return [
                'success' => true,
                'backup_id' => $backupId,
                'backup_path' => $backupDir,
                'metadata' => $backup
            ];
            
        } catch (Exception $e) {
            $this->log('BACKUP_FAILED', 'Backup creation failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Emergency rollback to previous version
     * 
     * @param string $backupId Backup ID to restore
     * @return array Rollback result
     */
    public function emergencyRollback($backupId = null) {
        try {
            // If no backup ID provided, use the latest backup
            if (!$backupId) {
                $backupId = $this->getLatestBackup();
                if (!$backupId) {
                    throw new Exception('No backup available for rollback');
                }
            }
            
            $backupDir = $this->backupPath . $backupId . '/';
            $metadataPath = $backupDir . 'backup_metadata.json';
            
            if (!file_exists($metadataPath)) {
                throw new Exception('Backup metadata not found: ' . $backupId);
            }
            
            $metadata = json_decode(file_get_contents($metadataPath), true);
            
            $rollback = [
                'id' => 'rollback_' . time(),
                'backup_id' => $backupId,
                'timestamp' => date('c'),
                'restored_files' => [],
                'restored_databases' => [],
                'restored_config' => []
            ];
            
            // Disable feature flag immediately
            $this->disableFeatureFlags();
            
            // Restore database files
            foreach ($metadata['databases'] as $dbFile) {
                $backupPath = $dbFile['backup_path'];
                $targetPath = __DIR__ . '/../../database/' . $dbFile['file'];
                
                if (file_exists($backupPath)) {
                    copy($backupPath, $targetPath);
                    $rollback['restored_databases'][] = $dbFile['file'];
                }
            }
            
            // Restore configuration files
            foreach ($metadata['config'] as $configFile) {
                $backupPath = $configFile['backup_path'];
                $targetPath = __DIR__ . '/../../' . $configFile['file'];
                
                if (file_exists($backupPath)) {
                    copy($backupPath, $targetPath);
                    $rollback['restored_config'][] = $configFile['file'];
                }
            }
            
            // Restore API files
            foreach ($metadata['files'] as $apiFile) {
                $backupPath = $apiFile['backup_path'];
                $targetPath = __DIR__ . '/../../' . $apiFile['file'];
                
                if (file_exists($backupPath)) {
                    copy($backupPath, $targetPath);
                    $rollback['restored_files'][] = $apiFile['file'];
                }
            }
            
            // Log rollback
            $this->log('ROLLBACK_COMPLETED', 'Emergency rollback completed successfully', $rollback);
            
            return [
                'success' => true,
                'rollback_id' => $rollback['id'],
                'backup_id' => $backupId,
                'restored' => $rollback
            ];
            
        } catch (Exception $e) {
            $this->log('ROLLBACK_FAILED', 'Emergency rollback failed: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Disable feature flags for emergency rollback
     */
    private function disableFeatureFlags() {
        try {
            $envPath = __DIR__ . '/../../.env';
            
            if (file_exists($envPath)) {
                $envContent = file_get_contents($envPath);
                
                // Disable citizen form v2
                $envContent = preg_replace(
                    '/FEATURE_CITIZEN_FORM_V2=true/',
                    'FEATURE_CITIZEN_FORM_V2=false',
                    $envContent
                );
                
                // Set canary to 0
                $envContent = preg_replace(
                    '/FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT=\d+/',
                    'FEATURE_CITIZEN_FORM_V2_CANARY_PERCENT=0',
                    $envContent
                );
                
                // Revert API version
                $envContent = preg_replace(
                    '/API_VERSION_CITIZEN=v2/',
                    'API_VERSION_CITIZEN=v1',
                    $envContent
                );
                
                file_put_contents($envPath, $envContent);
                
                $this->log('FEATURE_FLAGS_DISABLED', 'Feature flags disabled for rollback');
            }
        } catch (Exception $e) {
            $this->log('FEATURE_FLAGS_ERROR', 'Failed to disable feature flags: ' . $e->getMessage());
        }
    }
    
    /**
     * Get latest backup ID
     * 
     * @return string|null Latest backup ID
     */
    private function getLatestBackup() {
        $backups = glob($this->backupPath . 'backup_*', GLOB_ONLYDIR);
        
        if (empty($backups)) {
            return null;
        }
        
        // Sort by modification time (newest first)
        usort($backups, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        
        return basename($backups[0]);
    }
    
    /**
     * List available backups
     * 
     * @return array List of backups
     */
    public function listBackups() {
        $backups = [];
        $backupDirs = glob($this->backupPath . 'backup_*', GLOB_ONLYDIR);
        
        foreach ($backupDirs as $dir) {
            $metadataPath = $dir . '/backup_metadata.json';
            
            if (file_exists($metadataPath)) {
                $metadata = json_decode(file_get_contents($metadataPath), true);
                $backups[] = [
                    'id' => basename($dir),
                    'version' => $metadata['version'],
                    'timestamp' => $metadata['timestamp'],
                    'size' => $this->getDirectorySize($dir),
                    'files_count' => count($metadata['files']) + count($metadata['databases']) + count($metadata['config'])
                ];
            }
        }
        
        // Sort by timestamp (newest first)
        usort($backups, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });
        
        return $backups;
    }
    
    /**
     * Get directory size
     * 
     * @param string $directory Directory path
     * @return int Size in bytes
     */
    private function getDirectorySize($directory) {
        $size = 0;
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($files as $file) {
            $size += $file->getSize();
        }
        
        return $size;
    }
    
    /**
     * Clean old backups (keep last 10)
     */
    public function cleanOldBackups($keepCount = 10) {
        $backups = $this->listBackups();
        
        if (count($backups) <= $keepCount) {
            return ['cleaned' => 0, 'kept' => count($backups)];
        }
        
        $toDelete = array_slice($backups, $keepCount);
        $cleaned = 0;
        
        foreach ($toDelete as $backup) {
            $backupDir = $this->backupPath . $backup['id'];
            
            if (is_dir($backupDir)) {
                $this->deleteDirectory($backupDir);
                $cleaned++;
                $this->log('BACKUP_CLEANED', 'Old backup deleted: ' . $backup['id']);
            }
        }
        
        return ['cleaned' => $cleaned, 'kept' => count($backups) - $cleaned];
    }
    
    /**
     * Delete directory recursively
     * 
     * @param string $dir Directory path
     */
    private function deleteDirectory($dir) {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($files as $fileinfo) {
            if ($fileinfo->isDir()) {
                rmdir($fileinfo->getRealPath());
            } else {
                unlink($fileinfo->getRealPath());
            }
        }
        
        rmdir($dir);
    }
    
    /**
     * Log rollback operations
     * 
     * @param string $action Action type
     * @param string $message Log message
     * @param array $data Additional data
     */
    private function log($action, $message, $data = []) {
        $logEntry = [
            'timestamp' => date('c'),
            'action' => $action,
            'message' => $message,
            'data' => $data,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'localhost'
        ];
        
        $logLine = json_encode($logEntry) . "\n";
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get rollback logs
     * 
     * @param int $limit Number of logs to retrieve
     * @return array Log entries
     */
    public function getLogs($limit = 100) {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $logs = [];
        
        // Get last N lines
        $lines = array_slice($lines, -$limit);
        
        foreach ($lines as $line) {
            $log = json_decode($line, true);
            if ($log) {
                $logs[] = $log;
            }
        }
        
        // Sort by timestamp (newest first)
        usort($logs, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });
        
        return $logs;
    }
}