<?php
/**
 * کلاس مدیریت بکاپ دیتابیس JSON
 */
class Backup {
    private static $backupPath;
    private static $databasePath;
    private static $retentionDays;
    
    public static function init() {
        self::$backupPath = $_ENV['BACKUP_PATH'] ?? './backups/';
        self::$databasePath = $_ENV['DATABASE_PATH'] ?? './database/';
        self::$retentionDays = (int)($_ENV['BACKUP_RETENTION_DAYS'] ?? 30);
        
        // ایجاد پوشه بکاپ
        if (!is_dir(self::$backupPath)) {
            mkdir(self::$backupPath, 0755, true);
        }
    }
    
    /**
     * ایجاد بکاپ کامل
     */
    public static function createFullBackup() {
        self::init();
        
        $timestamp = date('Y-m-d_H-i-s');
        $backupDir = self::$backupPath . "backup_$timestamp/";
        
        if (!mkdir($backupDir, 0755, true)) {
            throw new Exception('نمی‌توان پوشه بکاپ ایجاد کرد');
        }
        
        // کپی فایل‌های JSON
        $jsonFiles = glob(self::$databasePath . '*.json');
        
        foreach ($jsonFiles as $file) {
            $filename = basename($file);
            $destination = $backupDir . $filename;
            
            if (!copy($file, $destination)) {
                throw new Exception("نمی‌توان فایل $filename را کپی کرد");
            }
        }
        
        // ایجاد فایل اطلاعات بکاپ
        $backupInfo = [
            'timestamp' => $timestamp,
            'date' => date('Y-m-d H:i:s'),
            'files_count' => count($jsonFiles),
            'total_size' => self::calculateDirectorySize(self::$databasePath),
            'version' => $_ENV['SYSTEM_VERSION'] ?? '1.0.0'
        ];
        
        file_put_contents($backupDir . 'backup_info.json', json_encode($backupInfo, JSON_PRETTY_PRINT));
        
        // پاک‌سازی بکاپ‌های قدیمی
        self::cleanOldBackups();
        
        return $backupDir;
    }
    
    /**
     * بازیابی از بکاپ
     */
    public static function restoreFromBackup($backupDir) {
        self::init();
        
        if (!is_dir($backupDir)) {
            throw new Exception('پوشه بکاپ یافت نشد');
        }
        
        // بکاپ فعلی قبل از بازیابی
        $currentBackup = self::createFullBackup();
        
        try {
            // کپی فایل‌های بکاپ
            $jsonFiles = glob($backupDir . '*.json');
            
            foreach ($jsonFiles as $file) {
                if (basename($file) === 'backup_info.json') {
                    continue;
                }
                
                $filename = basename($file);
                $destination = self::$databasePath . $filename;
                
                if (!copy($file, $destination)) {
                    throw new Exception("نمی‌توان فایل $filename را بازیابی کرد");
                }
            }
            
            return true;
            
        } catch (Exception $e) {
            // در صورت خطا، بازگشت به وضعیت قبلی
            self::restoreFromBackup($currentBackup);
            throw $e;
        }
    }
    
    /**
     * پاک‌سازی بکاپ‌های قدیمی
     */
    private static function cleanOldBackups() {
        $backupDirs = glob(self::$backupPath . 'backup_*', GLOB_ONLYDIR);
        $cutoffTime = time() - (self::$retentionDays * 24 * 60 * 60);
        
        foreach ($backupDirs as $dir) {
            if (filemtime($dir) < $cutoffTime) {
                self::deleteDirectory($dir);
            }
        }
    }
    
    /**
     * محاسبه اندازه پوشه
     */
    private static function calculateDirectorySize($directory) {
        $size = 0;
        $files = glob($directory . '*', GLOB_MARK);
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $size += filesize($file);
            }
        }
        
        return $size;
    }
    
    /**
     * حذف پوشه به صورت بازگشتی
     */
    private static function deleteDirectory($dir) {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            
            if (is_dir($path)) {
                self::deleteDirectory($path);
            } else {
                unlink($path);
            }
        }
        
        return rmdir($dir);
    }
    
    /**
     * لیست بکاپ‌های موجود
     */
    public static function listBackups() {
        self::init();
        
        $backupDirs = glob(self::$backupPath . 'backup_*', GLOB_ONLYDIR);
        $backups = [];
        
        foreach ($backupDirs as $dir) {
            $infoFile = $dir . '/backup_info.json';
            
            if (file_exists($infoFile)) {
                $info = json_decode(file_get_contents($infoFile), true);
                $info['path'] = $dir;
                $backups[] = $info;
            }
        }
        
        // مرتب‌سازی بر اساس تاریخ
        usort($backups, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return $backups;
    }
}

?>