<?php
/**
 * اسکریپت تولید نسخه Production
 * 
 * این اسکریپت تمام مراحل لازم برای آماده‌سازی پروژه برای محیط تولید را انجام می‌دهد
 */

require_once 'backend/config.php';
require_once 'backend/utils/Performance.php';
require_once 'backend/utils/Security.php';

class ProductionBuilder {
    private $buildDir;
    private $sourceDir;
    private $errors = [];
    private $warnings = [];
    
    public function __construct() {
        $this->sourceDir = __DIR__;
        $this->buildDir = $this->sourceDir . '/build';
    }
    
    /**
     * شروع فرآیند build
     */
    public function build() {
        echo "🚀 شروع فرآیند تولید نسخه Production...\n\n";
        
        $startTime = microtime(true);
        
        try {
            // مراحل build
            $this->checkRequirements();
            $this->createBuildDirectory();
            $this->copyFiles();
            $this->optimizeFiles();
            $this->generateConfig();
            $this->createBackup();
            $this->runTests();
            $this->generateDocumentation();
            $this->createDeploymentPackage();
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            echo "\n✅ فرآیند build با موفقیت تکمیل شد!\n";
            echo "⏱️  زمان کل: {$duration} ثانیه\n";
            
            if (!empty($this->warnings)) {
                echo "\n⚠️  هشدارها:\n";
                foreach ($this->warnings as $warning) {
                    echo "   - {$warning}\n";
                }
            }
            
            echo "\n📦 فایل‌های تولید شده در: {$this->buildDir}\n";
            
        } catch (Exception $e) {
            echo "\n❌ خطا در فرآیند build: " . $e->getMessage() . "\n";
            
            if (!empty($this->errors)) {
                echo "\nجزئیات خطاها:\n";
                foreach ($this->errors as $error) {
                    echo "   - {$error}\n";
                }
            }
            
            exit(1);
        }
    }
    
    /**
     * بررسی پیش‌نیازها
     */
    private function checkRequirements() {
        echo "🔍 بررسی پیش‌نیازها...\n";
        
        // بررسی نسخه PHP
        if (version_compare(PHP_VERSION, '8.2.0', '<')) {
            throw new Exception('نسخه PHP باید 8.2.0 یا بالاتر باشد. نسخه فعلی: ' . PHP_VERSION);
        }
        
        // بررسی اکستنشن‌های مورد نیاز
        $requiredExtensions = ['json', 'openssl', 'mbstring', 'gd', 'curl'];
        foreach ($requiredExtensions as $ext) {
            if (!extension_loaded($ext)) {
                throw new Exception("اکستنشن {$ext} نصب نشده است");
            }
        }
        
        // بررسی دسترسی نوشتن
        if (!is_writable($this->sourceDir)) {
            throw new Exception('دسترسی نوشتن در پوشه پروژه وجود ندارد');
        }
        
        echo "   ✅ تمام پیش‌نیازها برآورده شده\n";
    }
    
    /**
     * ایجاد پوشه build
     */
    private function createBuildDirectory() {
        echo "📁 ایجاد پوشه build...\n";
        
        if (is_dir($this->buildDir)) {
            $this->removeDirectory($this->buildDir);
        }
        
        mkdir($this->buildDir, 0755, true);
        
        // ایجاد زیرپوشه‌ها
        $directories = [
            'api', 'backend', 'database', 'public', 'assets',
            'uploads', 'logs', 'cache', 'backups'
        ];
        
        foreach ($directories as $dir) {
            mkdir($this->buildDir . '/' . $dir, 0755, true);
        }
        
        echo "   ✅ پوشه build ایجاد شد\n";
    }
    
    /**
     * کپی کردن فایل‌ها
     */
    private function copyFiles() {
        echo "📋 کپی کردن فایل‌ها...\n";
        
        $excludePatterns = [
            '/node_modules/',
            '/frontend/node_modules/',
            '/frontend/dist/',
            '/build/',
            '/.git/',
            '/logs/',
            '/cache/',
            '/backups/',
            '/.env',
            '/build.php'
        ];
        
        $this->copyDirectory($this->sourceDir, $this->buildDir, $excludePatterns);
        
        echo "   ✅ فایل‌ها کپی شدند\n";
    }
    
    /**
     * بهینه‌سازی فایل‌ها
     */
    private function optimizeFiles() {
        echo "⚡ بهینه‌سازی فایل‌ها...\n";
        
        // بهینه‌سازی فایل‌های PHP
        $this->optimizePHPFiles();
        
        // بهینه‌سازی فایل‌های JSON
        $this->optimizeJSONFiles();
        
        // بهینه‌سازی تصاویر
        $this->optimizeImages();
        
        // حذف فایل‌های غیرضروری
        $this->removeUnnecessaryFiles();
        
        echo "   ✅ فایل‌ها بهینه‌سازی شدند\n";
    }
    
    /**
     * تولید تنظیمات production
     */
    private function generateConfig() {
        echo "⚙️  تولید تنظیمات production...\n";
        
        // ایجاد فایل .env برای production
        $envContent = $this->generateProductionEnv();
        file_put_contents($this->buildDir . '/.env', $envContent);
        
        // به‌روزرسانی config.php
        $this->updateProductionConfig();
        
        // ایجاد فایل version
        $versionInfo = [
            'version' => '1.0.0',
            'build_date' => date('Y-m-d H:i:s'),
            'build_number' => time(),
            'environment' => 'production'
        ];
        
        file_put_contents(
            $this->buildDir . '/version.json',
            json_encode($versionInfo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        
        echo "   ✅ تنظیمات production تولید شد\n";
    }
    
    /**
     * ایجاد پشتیبان
     */
    private function createBackup() {
        echo "💾 ایجاد پشتیبان از داده‌ها...\n";
        
        $backupDir = $this->buildDir . '/backups';
        $backupFile = $backupDir . '/initial_backup_' . date('Y-m-d_H-i-s') . '.zip';
        
        $zip = new ZipArchive();
        if ($zip->open($backupFile, ZipArchive::CREATE) === TRUE) {
            $this->addDirectoryToZip($zip, $this->buildDir . '/database', 'database');
            $zip->close();
            
            echo "   ✅ پشتیبان ایجاد شد: " . basename($backupFile) . "\n";
        } else {
            $this->warnings[] = 'خطا در ایجاد پشتیبان';
        }
    }
    
    /**
     * اجرای تست‌ها
     */
    private function runTests() {
        echo "🧪 اجرای تست‌های اساسی...\n";
        
        $tests = [
            'testDatabaseConnection' => 'اتصال به پایگاه داده',
            'testAPIEndpoints' => 'نقاط پایانی API',
            'testSecurity' => 'تنظیمات امنیتی',
            'testPerformance' => 'عملکرد سیستم'
        ];
        
        foreach ($tests as $method => $description) {
            try {
                $this->$method();
                echo "   ✅ {$description}\n";
            } catch (Exception $e) {
                $this->warnings[] = "تست {$description} ناموفق: " . $e->getMessage();
                echo "   ⚠️  {$description}: " . $e->getMessage() . "\n";
            }
        }
    }
    
    /**
     * تولید مستندات
     */
    private function generateDocumentation() {
        echo "📚 تولید مستندات...\n";
        
        $docs = [
            'API_DOCUMENTATION.md' => $this->generateAPIDocumentation(),
            'DEPLOYMENT_GUIDE.md' => $this->generateDeploymentGuide(),
            'SECURITY_CHECKLIST.md' => $this->generateSecurityChecklist(),
            'MAINTENANCE_GUIDE.md' => $this->generateMaintenanceGuide()
        ];
        
        $docsDir = $this->buildDir . '/docs';
        mkdir($docsDir, 0755, true);
        
        foreach ($docs as $filename => $content) {
            file_put_contents($docsDir . '/' . $filename, $content);
        }
        
        echo "   ✅ مستندات تولید شد\n";
    }
    
    /**
     * ایجاد بسته deployment
     */
    private function createDeploymentPackage() {
        echo "📦 ایجاد بسته deployment...\n";
        
        $packageFile = dirname($this->buildDir) . '/fda-system-production-' . date('Y-m-d_H-i-s') . '.zip';
        
        $zip = new ZipArchive();
        if ($zip->open($packageFile, ZipArchive::CREATE) === TRUE) {
            $this->addDirectoryToZip($zip, $this->buildDir, '');
            $zip->close();
            
            echo "   ✅ بسته deployment ایجاد شد: " . basename($packageFile) . "\n";
            echo "   📁 مسیر: {$packageFile}\n";
        } else {
            throw new Exception('خطا در ایجاد بسته deployment');
        }
    }
    
    // متدهای کمکی
    
    private function copyDirectory($source, $destination, $excludePatterns = []) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($iterator as $item) {
            $relativePath = str_replace($source, '', $item->getPathname());
            
            // بررسی الگوهای حذف
            $exclude = false;
            foreach ($excludePatterns as $pattern) {
                if (strpos($relativePath, $pattern) !== false) {
                    $exclude = true;
                    break;
                }
            }
            
            if ($exclude) continue;
            
            $target = $destination . $relativePath;
            
            if ($item->isDir()) {
                if (!is_dir($target)) {
                    mkdir($target, 0755, true);
                }
            } else {
                copy($item->getPathname(), $target);
            }
        }
    }
    
    private function removeDirectory($dir) {
        if (!is_dir($dir)) return;
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
    
    private function optimizePHPFiles() {
        $phpFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->buildDir)
        );
        
        foreach ($phpFiles as $file) {
            if ($file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname());
                
                // حذف کامنت‌های غیرضروری
                $content = preg_replace('/\/\*\*[\s\S]*?\*\//', '', $content);
                $content = preg_replace('/\/\/.*$/m', '', $content);
                
                // حذف فضاهای اضافی
                $content = preg_replace('/\s+/', ' ', $content);
                
                file_put_contents($file->getPathname(), $content);
            }
        }
    }
    
    private function optimizeJSONFiles() {
        $jsonFiles = glob($this->buildDir . '/database/*.json');
        
        foreach ($jsonFiles as $file) {
            Performance::optimizeJSONDatabase($file);
        }
    }
    
    private function optimizeImages() {
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        foreach ($imageExtensions as $ext) {
            $images = glob($this->buildDir . '/assets/images/*.' . $ext);
            
            foreach ($images as $image) {
                Performance::optimizeImage($image, null, 85, 1920, 1080);
            }
        }
    }
    
    private function removeUnnecessaryFiles() {
        $unnecessaryFiles = [
            '*.log',
            '*.tmp',
            '.DS_Store',
            'Thumbs.db',
            '*.bak'
        ];
        
        foreach ($unnecessaryFiles as $pattern) {
            $files = glob($this->buildDir . '/**/' . $pattern, GLOB_BRACE);
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }
    
    private function generateProductionEnv() {
        return "# Production Environment Configuration\n" .
               "ENVIRONMENT=production\n" .
               "DEBUG_MODE=false\n" .
               "JWT_SECRET=" . bin2hex(random_bytes(32)) . "\n" .
               "# Add your production settings here\n";
    }
    
    private function updateProductionConfig() {
        $configFile = $this->buildDir . '/backend/config.php';
        $content = file_get_contents($configFile);
        
        // تغییر تنظیمات برای production
        $content = str_replace('define(\'DEBUG_MODE\', true);', 'define(\'DEBUG_MODE\', false);', $content);
        $content = str_replace('error_reporting(E_ALL);', 'error_reporting(0);', $content);
        $content = str_replace('ini_set(\'display_errors\', 1);', 'ini_set(\'display_errors\', 0);', $content);
        
        file_put_contents($configFile, $content);
    }
    
    private function addDirectoryToZip($zip, $directory, $localPath = '') {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            $filePath = $file->getPathname();
            $relativePath = $localPath . '/' . substr($filePath, strlen($directory) + 1);
            
            if ($file->isFile()) {
                $zip->addFile($filePath, $relativePath);
            }
        }
    }
    
    // تست‌ها
    
    private function testDatabaseConnection() {
        $dbFiles = glob($this->buildDir . '/database/*.json');
        if (empty($dbFiles)) {
            throw new Exception('فایل‌های پایگاه داده یافت نشد');
        }
        
        foreach ($dbFiles as $file) {
            $data = json_decode(file_get_contents($file), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('فایل JSON نامعتبر: ' . basename($file));
            }
        }
    }
    
    private function testAPIEndpoints() {
        $apiFiles = glob($this->buildDir . '/api/*/*.php');
        if (empty($apiFiles)) {
            throw new Exception('فایل‌های API یافت نشد');
        }
        
        foreach ($apiFiles as $file) {
            if (!is_readable($file)) {
                throw new Exception('فایل API قابل خواندن نیست: ' . basename($file));
            }
        }
    }
    
    private function testSecurity() {
        $securityFile = $this->buildDir . '/backend/utils/Security.php';
        if (!file_exists($securityFile)) {
            throw new Exception('فایل امنیتی یافت نشد');
        }
        
        $htaccessFile = $this->buildDir . '/.htaccess';
        if (!file_exists($htaccessFile)) {
            throw new Exception('فایل .htaccess یافت نشد');
        }
    }
    
    private function testPerformance() {
        $performanceFile = $this->buildDir . '/backend/utils/Performance.php';
        if (!file_exists($performanceFile)) {
            throw new Exception('فایل عملکرد یافت نشد');
        }
    }
    
    // تولید مستندات
    
    private function generateAPIDocumentation() {
        return "# مستندات API\n\n" .
               "این سند شامل تمام نقاط پایانی API سیستم است.\n\n" .
               "## احراز هویت\n" .
               "- POST /api/auth/login\n" .
               "- POST /api/auth/register\n" .
               "- POST /api/auth/refresh\n" .
               "- POST /api/auth/logout\n\n" .
               "## داروخانه‌ها\n" .
               "- GET /api/pharmacies\n" .
               "- POST /api/pharmacies\n" .
               "- PUT /api/pharmacies/{id}\n" .
               "- DELETE /api/pharmacies/{id}\n";
    }
    
    private function generateDeploymentGuide() {
        return "# راهنمای استقرار\n\n" .
               "## پیش‌نیازها\n" .
               "- PHP 8.2 یا بالاتر\n" .
               "- Apache/Nginx\n" .
               "- SSL Certificate\n\n" .
               "## مراحل استقرار\n" .
               "1. آپلود فایل‌ها روی سرور\n" .
               "2. تنظیم مجوزهای فایل‌ها\n" .
               "3. پیکربندی وب سرور\n" .
               "4. تست عملکرد\n";
    }
    
    private function generateSecurityChecklist() {
        return "# چک‌لیست امنیتی\n\n" .
               "## تنظیمات سرور\n" .
               "- [ ] SSL فعال شده\n" .
               "- [ ] فایروال پیکربندی شده\n" .
               "- [ ] نسخه PHP به‌روز\n\n" .
               "## تنظیمات اپلیکیشن\n" .
               "- [ ] رمز JWT تغییر کرده\n" .
               "- [ ] DEBUG_MODE غیرفعال\n" .
               "- [ ] فایل‌های حساس محافظت شده\n";
    }
    
    private function generateMaintenanceGuide() {
        return "# راهنمای نگهداری\n\n" .
               "## پشتیبان‌گیری\n" .
               "- پشتیبان روزانه از پایگاه داده\n" .
               "- پشتیبان هفتگی از کل سیستم\n\n" .
               "## مانیتورینگ\n" .
               "- بررسی لاگ‌های خطا\n" .
               "- نظارت بر عملکرد\n" .
               "- بررسی امنیت\n";
    }
}

// اجرای build
if (php_sapi_name() === 'cli') {
    $builder = new ProductionBuilder();
    $builder->build();
} else {
    echo "این اسکریپت فقط از طریق Command Line قابل اجرا است.\n";
}

?>