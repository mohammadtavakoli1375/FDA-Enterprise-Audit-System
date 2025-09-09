<?php
/**
 * FDA Database Backup Script
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

require_once __DIR__ . '/../backend/config.php';

class BackupManager {
    private $backupDir;
    private $sourceDir;
    private $retentionDays;
    private $logFile;
    
    public function __construct() {
        $this->backupDir = $_ENV['BACKUP_DIR'] ?? dirname(__DIR__) . '/backups';
        $this->sourceDir = $_ENV['DB_PATH'] ?? dirname(__DIR__) . '/database_secure';
        $this->retentionDays = (int)($_ENV['BACKUP_RETENTION_DAYS'] ?? 30);
        $this->logFile = $this->backupDir . '/backup.log';
        
        // Create backup directory if not exists
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }
    
    /**
     * Create full backup
     */
    public function createBackup($type = 'daily') {
        $timestamp = date('Y-m-d_H-i-s');
        $backupName = "fda_backup_{$type}_{$timestamp}";
        $backupPath = $this->backupDir . '/' . $backupName;
        
        $this->log("Starting {$type} backup: {$backupName}");
        
        try {
            // Create backup directory
            mkdir($backupPath, 0755, true);
            
            // Backup database files
            $this->backupDatabase($backupPath);
            
            // Backup configuration files
            $this->backupConfig($backupPath);
            
            // Backup logs (last 7 days)
            $this->backupLogs($backupPath);
            
            // Create metadata
            $this->createMetadata($backupPath, $type);
            
            // Compress backup
            $archivePath = $this->compressBackup($backupPath, $backupName);
            
            // Remove uncompressed backup
            $this->removeDirectory($backupPath);
            
            // Verify backup
            if ($this->verifyBackup($archivePath)) {
                $this->log("Backup completed successfully: {$archivePath}");
                
                // Clean old backups
                $this->cleanOldBackups($type);
                
                return $archivePath;
            } else {
                throw new Exception('Backup verification failed');
            }
            
        } catch (Exception $e) {
            $this->log("Backup failed: " . $e->getMessage(), 'ERROR');
            
            // Clean up failed backup
            if (is_dir($backupPath)) {
                $this->removeDirectory($backupPath);
            }
            
            throw $e;
        }
    }
    
    /**
     * Backup database files
     */
    private function backupDatabase($backupPath) {
        $dbBackupPath = $backupPath . '/database';
        mkdir($dbBackupPath, 0755, true);
        
        if (!is_dir($this->sourceDir)) {
            throw new Exception("Source database directory not found: {$this->sourceDir}");
        }
        
        $this->copyDirectory($this->sourceDir, $dbBackupPath);
        $this->log("Database files backed up to: {$dbBackupPath}");
    }
    
    /**
     * Backup configuration files
     */
    private function backupConfig($backupPath) {
        $configBackupPath = $backupPath . '/config';
        mkdir($configBackupPath, 0755, true);
        
        $configFiles = [
            dirname(__DIR__) . '/.env.example',
            dirname(__DIR__) . '/backend/config.php',
            dirname(__DIR__) . '/composer.json',
            dirname(__DIR__) . '/phpunit.xml',
            dirname(__DIR__) . '/.htaccess'
        ];
        
        foreach ($configFiles as $file) {
            if (file_exists($file)) {
                copy($file, $configBackupPath . '/' . basename($file));
            }
        }
        
        $this->log("Configuration files backed up to: {$configBackupPath}");
    }
    
    /**
     * Backup recent logs
     */
    private function backupLogs($backupPath) {
        $logsBackupPath = $backupPath . '/logs';
        $logsSourcePath = dirname(__DIR__) . '/backend/logs';
        
        if (!is_dir($logsSourcePath)) {
            $this->log("Logs directory not found, skipping: {$logsSourcePath}", 'WARNING');
            return;
        }
        
        mkdir($logsBackupPath, 0755, true);
        
        // Only backup logs from last 7 days
        $cutoffTime = time() - (7 * 24 * 60 * 60);
        $files = glob($logsSourcePath . '/*.log*');
        
        foreach ($files as $file) {
            if (filemtime($file) > $cutoffTime) {
                copy($file, $logsBackupPath . '/' . basename($file));
            }
        }
        
        $this->log("Recent logs backed up to: {$logsBackupPath}");
    }
    
    /**
     * Create backup metadata
     */
    private function createMetadata($backupPath, $type) {
        $metadata = [
            'backup_type' => $type,
            'created_at' => date('c'),
            'version' => defined('APP_VERSION') ? APP_VERSION : '2.1.0',
            'environment' => defined('APP_ENV') ? APP_ENV : 'unknown',
            'php_version' => PHP_VERSION,
            'backup_size' => $this->getDirectorySize($backupPath),
            'files_count' => $this->countFiles($backupPath),
            'checksum' => $this->calculateChecksum($backupPath)
        ];
        
        file_put_contents(
            $backupPath . '/metadata.json',
            json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        
        $this->log("Metadata created: " . json_encode($metadata, JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Compress backup directory
     */
    private function compressBackup($backupPath, $backupName) {
        $archivePath = $this->backupDir . '/' . $backupName . '.tar.gz';
        
        // Use tar command if available (Unix/Linux)
        if (PHP_OS_FAMILY !== 'Windows' && shell_exec('which tar')) {
            $command = sprintf(
                'cd %s && tar -czf %s %s',
                escapeshellarg(dirname($backupPath)),
                escapeshellarg($archivePath),
                escapeshellarg(basename($backupPath))
            );
            
            exec($command, $output, $returnCode);
            
            if ($returnCode !== 0) {
                throw new Exception('Tar compression failed: ' . implode('\n', $output));
            }
        } else {
            // Fallback to PHP ZipArchive
            $this->createZipArchive($backupPath, $backupName . '.zip');
            $archivePath = $this->backupDir . '/' . $backupName . '.zip';
        }
        
        $this->log("Backup compressed: {$archivePath}");
        return $archivePath;
    }
    
    /**
     * Create ZIP archive (Windows fallback)
     */
    private function createZipArchive($sourcePath, $archiveName) {
        if (!class_exists('ZipArchive')) {
            throw new Exception('ZipArchive class not available');
        }
        
        $zip = new ZipArchive();
        $archivePath = $this->backupDir . '/' . $archiveName;
        
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            throw new Exception('Cannot create ZIP archive: ' . $archivePath);
        }
        
        $this->addDirectoryToZip($zip, $sourcePath, basename($sourcePath));
        $zip->close();
    }
    
    /**
     * Add directory to ZIP recursively
     */
    private function addDirectoryToZip($zip, $sourcePath, $localPath = '') {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourcePath),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                $zip->addEmptyDir($localPath . '/' . $iterator->getSubPathName());
            } elseif ($file->isFile()) {
                $zip->addFile($file->getRealPath(), $localPath . '/' . $iterator->getSubPathName());
            }
        }
    }
    
    /**
     * Verify backup integrity
     */
    private function verifyBackup($archivePath) {
        if (!file_exists($archivePath)) {
            return false;
        }
        
        $fileSize = filesize($archivePath);
        if ($fileSize < 1024) { // Less than 1KB is suspicious
            return false;
        }
        
        // Additional verification based on file type
        $extension = pathinfo($archivePath, PATHINFO_EXTENSION);
        
        if ($extension === 'gz') {
            // Test tar.gz file
            $command = sprintf('tar -tzf %s > /dev/null 2>&1', escapeshellarg($archivePath));
            exec($command, $output, $returnCode);
            return $returnCode === 0;
        } elseif ($extension === 'zip') {
            // Test ZIP file
            $zip = new ZipArchive();
            return $zip->open($archivePath, ZipArchive::CHECKCONS) === TRUE;
        }
        
        return true; // Default to true if we can't verify
    }
    
    /**
     * Clean old backups based on retention policy
     */
    private function cleanOldBackups($type) {
        $retentionDays = $this->getRetentionDays($type);
        $cutoffTime = time() - ($retentionDays * 24 * 60 * 60);
        
        $pattern = $this->backupDir . "/fda_backup_{$type}_*";
        $files = glob($pattern);
        
        $deletedCount = 0;
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
                $deletedCount++;
                $this->log("Deleted old backup: " . basename($file));
            }
        }
        
        if ($deletedCount > 0) {
            $this->log("Cleaned {$deletedCount} old {$type} backups");
        }
    }
    
    /**
     * Get retention days for backup type
     */
    private function getRetentionDays($type) {
        switch ($type) {
            case 'daily':
                return 7;  // Keep daily backups for 7 days
            case 'weekly':
                return 30; // Keep weekly backups for 30 days
            case 'monthly':
                return 365; // Keep monthly backups for 1 year
            default:
                return $this->retentionDays;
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
     * Get directory size in bytes
     */
    private function getDirectorySize($dir) {
        $size = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }
        
        return $size;
    }
    
    /**
     * Count files in directory
     */
    private function countFiles($dir) {
        $count = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Calculate directory checksum
     */
    private function calculateChecksum($dir) {
        $hashes = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $hashes[] = hash_file('md5', $file->getRealPath());
            }
        }
        
        sort($hashes);
        return hash('md5', implode('', $hashes));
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
     * List available backups
     */
    public function listBackups() {
        $backups = [];
        $files = glob($this->backupDir . '/fda_backup_*');
        
        foreach ($files as $file) {
            $backups[] = [
                'name' => basename($file),
                'path' => $file,
                'size' => filesize($file),
                'created' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }
        
        // Sort by creation time (newest first)
        usort($backups, function($a, $b) {
            return filemtime($b['path']) - filemtime($a['path']);
        });
        
        return $backups;
    }
}

// CLI usage
if (php_sapi_name() === 'cli') {
    $backupType = $argv[1] ?? 'daily';
    
    try {
        $backup = new BackupManager();
        $archivePath = $backup->createBackup($backupType);
        
        echo "Backup completed successfully: {$archivePath}" . PHP_EOL;
        exit(0);
        
    } catch (Exception $e) {
        echo "Backup failed: " . $e->getMessage() . PHP_EOL;
        exit(1);
    }
}