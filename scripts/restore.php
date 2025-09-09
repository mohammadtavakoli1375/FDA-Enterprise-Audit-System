<?php
/**
 * FDA Database Restore Script
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

require_once __DIR__ . '/../backend/config.php';

class RestoreManager {
    private $backupDir;
    private $targetDir;
    private $logFile;
    private $dryRun;
    
    public function __construct($dryRun = false) {
        $this->backupDir = $_ENV['BACKUP_DIR'] ?? dirname(__DIR__) . '/backups';
        $this->targetDir = $_ENV['DB_PATH'] ?? dirname(__DIR__) . '/database_secure';
        $this->logFile = $this->backupDir . '/restore.log';
        $this->dryRun = $dryRun;
        
        // Create backup directory if not exists
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }
    
    /**
     * List available backups
     */
    public function listBackups() {
        $backups = [];
        $files = glob($this->backupDir . '/fda_backup_*');
        
        foreach ($files as $file) {
            $metadata = $this->getBackupMetadata($file);
            $backups[] = [
                'name' => basename($file),
                'path' => $file,
                'size' => $this->formatBytes(filesize($file)),
                'created' => date('Y-m-d H:i:s', filemtime($file)),
                'type' => $metadata['backup_type'] ?? 'unknown',
                'version' => $metadata['version'] ?? 'unknown',
                'files_count' => $metadata['files_count'] ?? 'unknown'
            ];
        }
        
        // Sort by creation time (newest first)
        usort($backups, function($a, $b) {
            return filemtime($b['path']) - filemtime($a['path']);
        });
        
        return $backups;
    }
    
    /**
     * Restore from backup
     */
    public function restore($backupPath, $options = []) {
        $this->log("Starting restore from: {$backupPath}");
        
        if ($this->dryRun) {
            $this->log("DRY RUN MODE - No actual changes will be made", 'INFO');
        }
        
        try {
            // Verify backup exists and is valid
            if (!file_exists($backupPath)) {
                throw new Exception("Backup file not found: {$backupPath}");
            }
            
            // Create restore point before proceeding
            $restorePoint = $this->createRestorePoint();
            $this->log("Created restore point: {$restorePoint}");
            
            // Extract backup
            $extractPath = $this->extractBackup($backupPath);
            
            // Verify extracted backup
            $this->verifyExtractedBackup($extractPath);
            
            // Restore database
            if ($options['database'] ?? true) {
                $this->restoreDatabase($extractPath);
            }
            
            // Restore configuration (optional)
            if ($options['config'] ?? false) {
                $this->restoreConfig($extractPath);
            }
            
            // Clean up extracted files
            $this->removeDirectory($extractPath);
            
            $this->log("Restore completed successfully");
            
            return [
                'success' => true,
                'restore_point' => $restorePoint,
                'message' => 'Restore completed successfully'
            ];
            
        } catch (Exception $e) {
            $this->log("Restore failed: " . $e->getMessage(), 'ERROR');
            
            // Clean up on failure
            if (isset($extractPath) && is_dir($extractPath)) {
                $this->removeDirectory($extractPath);
            }
            
            // Restore from restore point if available
            if (isset($restorePoint) && !$this->dryRun) {
                $this->log("Attempting to restore from restore point: {$restorePoint}");
                try {
                    $this->restoreFromRestorePoint($restorePoint);
                    $this->log("Successfully restored from restore point");
                } catch (Exception $restoreException) {
                    $this->log("Failed to restore from restore point: " . $restoreException->getMessage(), 'ERROR');
                }
            }
            
            throw $e;
        }
    }
    
    /**
     * Create restore point (backup current state)
     */
    private function createRestorePoint() {
        $timestamp = date('Y-m-d_H-i-s');
        $restorePointPath = $this->backupDir . "/restore_point_{$timestamp}";
        
        if ($this->dryRun) {
            $this->log("DRY RUN: Would create restore point at {$restorePointPath}");
            return $restorePointPath;
        }
        
        mkdir($restorePointPath, 0755, true);
        
        if (is_dir($this->targetDir)) {
            $this->copyDirectory($this->targetDir, $restorePointPath . '/database');
        }
        
        // Create metadata
        $metadata = [
            'created_at' => date('c'),
            'type' => 'restore_point',
            'original_target' => $this->targetDir
        ];
        
        file_put_contents(
            $restorePointPath . '/metadata.json',
            json_encode($metadata, JSON_PRETTY_PRINT)
        );
        
        return $restorePointPath;
    }
    
    /**
     * Extract backup archive
     */
    private function extractBackup($backupPath) {
        $timestamp = date('Y-m-d_H-i-s');
        $extractPath = sys_get_temp_dir() . "/fda_restore_{$timestamp}";
        
        if ($this->dryRun) {
            $this->log("DRY RUN: Would extract {$backupPath} to {$extractPath}");
            return $extractPath;
        }
        
        mkdir($extractPath, 0755, true);
        
        $extension = pathinfo($backupPath, PATHINFO_EXTENSION);
        
        if ($extension === 'gz') {
            // Extract tar.gz
            $command = sprintf(
                'cd %s && tar -xzf %s',
                escapeshellarg($extractPath),
                escapeshellarg($backupPath)
            );
            
            exec($command, $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new Exception('Failed to extract tar.gz: ' . implode('\n', $output));
            }
        } elseif ($extension === 'zip') {
            // Extract ZIP
            $zip = new ZipArchive();
            if ($zip->open($backupPath) !== TRUE) {
                throw new Exception('Failed to open ZIP archive');
            }
            
            $zip->extractTo($extractPath);
            $zip->close();
        } else {
            throw new Exception('Unsupported backup format: ' . $extension);
        }
        
        $this->log("Backup extracted to: {$extractPath}");
        return $extractPath;
    }
    
    /**
     * Verify extracted backup
     */
    private function verifyExtractedBackup($extractPath) {
        if ($this->dryRun) {
            $this->log("DRY RUN: Would verify extracted backup at {$extractPath}");
            return;
        }
        
        // Find the actual backup directory (may be nested)
        $backupDirs = glob($extractPath . '/fda_backup_*');
        if (empty($backupDirs)) {
            throw new Exception('No backup directory found in extracted archive');
        }
        
        $backupDir = $backupDirs[0];
        
        // Check for required components
        $requiredPaths = [
            $backupDir . '/database',
            $backupDir . '/metadata.json'
        ];
        
        foreach ($requiredPaths as $path) {
            if (!file_exists($path)) {
                throw new Exception("Required backup component missing: {$path}");
            }
        }
        
        // Verify metadata
        $metadata = json_decode(file_get_contents($backupDir . '/metadata.json'), true);
        if (!$metadata) {
            throw new Exception('Invalid or corrupted metadata');
        }
        
        $this->log("Backup verification passed. Type: {$metadata['backup_type']}, Version: {$metadata['version']}");
    }
    
    /**
     * Restore database files
     */
    private function restoreDatabase($extractPath) {
        // Find the backup directory
        $backupDirs = glob($extractPath . '/fda_backup_*');
        $backupDir = $backupDirs[0];
        $databaseBackupPath = $backupDir . '/database';
        
        if (!is_dir($databaseBackupPath)) {
            throw new Exception('Database backup not found in archive');
        }
        
        if ($this->dryRun) {
            $this->log("DRY RUN: Would restore database from {$databaseBackupPath} to {$this->targetDir}");
            return;
        }
        
        // Remove existing database (if exists)
        if (is_dir($this->targetDir)) {
            $this->log("Removing existing database directory: {$this->targetDir}");
            $this->removeDirectory($this->targetDir);
        }
        
        // Create target directory
        mkdir($this->targetDir, 0755, true);
        
        // Copy database files
        $this->copyDirectory($databaseBackupPath, $this->targetDir);
        
        // Set proper permissions
        chmod($this->targetDir, 0700);
        
        $this->log("Database restored to: {$this->targetDir}");
    }
    
    /**
     * Restore configuration files
     */
    private function restoreConfig($extractPath) {
        $backupDirs = glob($extractPath . '/fda_backup_*');
        $backupDir = $backupDirs[0];
        $configBackupPath = $backupDir . '/config';
        
        if (!is_dir($configBackupPath)) {
            $this->log("No configuration backup found, skipping", 'WARNING');
            return;
        }
        
        if ($this->dryRun) {
            $this->log("DRY RUN: Would restore configuration from {$configBackupPath}");
            return;
        }
        
        $configFiles = glob($configBackupPath . '/*');
        $projectRoot = dirname(__DIR__);
        
        foreach ($configFiles as $file) {
            $filename = basename($file);
            $targetPath = $projectRoot . '/' . $filename;
            
            // Skip .env file for security
            if ($filename === '.env') {
                $this->log("Skipping .env file for security reasons", 'WARNING');
                continue;
            }
            
            // Create backup of existing file
            if (file_exists($targetPath)) {
                copy($targetPath, $targetPath . '.backup.' . date('Y-m-d_H-i-s'));
            }
            
            copy($file, $targetPath);
            $this->log("Restored config file: {$filename}");
        }
    }
    
    /**
     * Restore from restore point
     */
    private function restoreFromRestorePoint($restorePointPath) {
        if (!is_dir($restorePointPath)) {
            throw new Exception("Restore point not found: {$restorePointPath}");
        }
        
        $databaseRestorePoint = $restorePointPath . '/database';
        
        if (is_dir($databaseRestorePoint)) {
            // Remove current database
            if (is_dir($this->targetDir)) {
                $this->removeDirectory($this->targetDir);
            }
            
            // Restore from restore point
            mkdir($this->targetDir, 0755, true);
            $this->copyDirectory($databaseRestorePoint, $this->targetDir);
            chmod($this->targetDir, 0700);
        }
    }
    
    /**
     * Get backup metadata
     */
    private function getBackupMetadata($backupPath) {
        try {
            $tempDir = sys_get_temp_dir() . '/metadata_check_' . uniqid();
            mkdir($tempDir, 0755, true);
            
            $extension = pathinfo($backupPath, PATHINFO_EXTENSION);
            
            if ($extension === 'gz') {
                // Extract only metadata.json
                $command = sprintf(
                    'cd %s && tar -xzf %s --wildcards "*/metadata.json"',
                    escapeshellarg($tempDir),
                    escapeshellarg($backupPath)
                );
                exec($command, $output, $returnCode);
            } elseif ($extension === 'zip') {
                $zip = new ZipArchive();
                if ($zip->open($backupPath) === TRUE) {
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $filename = $zip->getNameIndex($i);
                        if (strpos($filename, 'metadata.json') !== false) {
                            $zip->extractTo($tempDir, $filename);
                            break;
                        }
                    }
                    $zip->close();
                }
            }
            
            // Find and read metadata
            $metadataFiles = glob($tempDir . '/*/metadata.json');
            if (!empty($metadataFiles)) {
                $metadata = json_decode(file_get_contents($metadataFiles[0]), true);
                $this->removeDirectory($tempDir);
                return $metadata ?: [];
            }
            
            $this->removeDirectory($tempDir);
            return [];
            
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Copy directory recursively
     */
    private function copyDirectory($source, $destination) {
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $item) {
            $destPath = $destination . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
            
            if ($item->isDir()) {
                mkdir($destPath, 0755, true);
            } else {
                copy($item->getRealPath(), $destPath);
            }
        }
    }
    
    /**
     * Remove directory recursively
     */
    private function removeDirectory($dir) {
        if (!is_dir($dir)) {
            return;
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getRealPath());
            } else {
                unlink($item->getRealPath());
            }
        }
        
        rmdir($dir);
    }
    
    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Log message
     */
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        if (php_sapi_name() === 'cli') {
            echo $logEntry;
        }
    }
    
    /**
     * Perform restore drill (test restore without applying changes)
     */
    public function restoreDrill($backupPath) {
        $this->log("Starting restore drill for: {$backupPath}");
        
        $originalDryRun = $this->dryRun;
        $this->dryRun = true;
        
        try {
            $result = $this->restore($backupPath);
            $this->log("Restore drill completed successfully");
            
            $this->dryRun = $originalDryRun;
            return [
                'success' => true,
                'message' => 'Restore drill completed successfully - backup is valid and restorable'
            ];
            
        } catch (Exception $e) {
            $this->log("Restore drill failed: " . $e->getMessage(), 'ERROR');
            $this->dryRun = $originalDryRun;
            
            return [
                'success' => false,
                'message' => 'Restore drill failed: ' . $e->getMessage()
            ];
        }
    }
}

// CLI usage
if (php_sapi_name() === 'cli') {
    $action = $argv[1] ?? 'list';
    
    $restore = new RestoreManager();
    
    switch ($action) {
        case 'list':
            $backups = $restore->listBackups();
            echo "Available backups:\n";
            foreach ($backups as $backup) {
                echo "- {$backup['name']} ({$backup['size']}) - {$backup['created']}\n";
            }
            break;
            
        case 'restore':
            $backupPath = $argv[2] ?? null;
            if (!$backupPath) {
                echo "Usage: php restore.php restore <backup_path>\n";
                exit(1);
            }
            
            try {
                $result = $restore->restore($backupPath);
                echo "Restore completed successfully\n";
                exit(0);
            } catch (Exception $e) {
                echo "Restore failed: " . $e->getMessage() . "\n";
                exit(1);
            }
            break;
            
        case 'drill':
            $backupPath = $argv[2] ?? null;
            if (!$backupPath) {
                echo "Usage: php restore.php drill <backup_path>\n";
                exit(1);
            }
            
            $result = $restore->restoreDrill($backupPath);
            echo $result['message'] . "\n";
            exit($result['success'] ? 0 : 1);
            break;
            
        default:
            echo "Usage: php restore.php [list|restore|drill] [backup_path]\n";
            exit(1);
    }
}