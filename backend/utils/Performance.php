<?php
require_once __DIR__ . '/../config.php';

/**
 * کلاس بهینه‌سازی عملکرد
 */
class Performance {
    
    private static $startTime;
    private static $memoryStart;
    private static $queryCount = 0;
    private static $cacheHits = 0;
    private static $cacheMisses = 0;
    
    /**
     * شروع اندازه‌گیری عملکرد
     */
    public static function start() {
        self::$startTime = microtime(true);
        self::$memoryStart = memory_get_usage();
        self::$queryCount = 0;
        self::$cacheHits = 0;
        self::$cacheMisses = 0;
    }
    
    /**
     * پایان اندازه‌گیری و دریافت آمار
     */
    public static function end() {
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        return [
            'execution_time' => round(($endTime - self::$startTime) * 1000, 2), // میلی‌ثانیه
            'memory_usage' => self::formatBytes($endMemory - self::$memoryStart),
            'peak_memory' => self::formatBytes(memory_get_peak_usage()),
            'query_count' => self::$queryCount,
            'cache_hits' => self::$cacheHits,
            'cache_misses' => self::$cacheMisses,
            'cache_hit_ratio' => self::$cacheHits + self::$cacheMisses > 0 ? 
                round((self::$cacheHits / (self::$cacheHits + self::$cacheMisses)) * 100, 2) : 0
        ];
    }
    
    /**
     * افزایش شمارنده کوئری‌ها
     */
    public static function incrementQueryCount() {
        self::$queryCount++;
    }
    
    /**
     * افزایش شمارنده cache hit
     */
    public static function incrementCacheHit() {
        self::$cacheHits++;
    }
    
    /**
     * افزایش شمارنده cache miss
     */
    public static function incrementCacheMiss() {
        self::$cacheMisses++;
    }
    
    /**
     * فشرده‌سازی خروجی
     */
    public static function enableCompression() {
        if (!ob_get_level()) {
            ob_start('ob_gzhandler');
        }
    }
    
    /**
     * تنظیم هدرهای کش
     */
    public static function setCacheHeaders($maxAge = 3600, $public = true) {
        $cacheControl = $public ? 'public' : 'private';
        $cacheControl .= ', max-age=' . $maxAge;
        
        header('Cache-Control: ' . $cacheControl);
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime(__FILE__)) . ' GMT');
        
        // ETag برای validation
        $etag = md5_file(__FILE__);
        header('ETag: "' . $etag . '"');
        
        // بررسی If-None-Match
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && 
            trim($_SERVER['HTTP_IF_NONE_MATCH'], '"') === $etag) {
            http_response_code(304);
            exit;
        }
    }
    
    /**
     * کش ساده فایل‌محور
     */
    public static function cache($key, $data = null, $ttl = 3600) {
        $cacheDir = CACHE_PATH;
        $cacheFile = $cacheDir . md5($key) . '.cache';
        
        // ایجاد پوشه کش
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        // خواندن از کش
        if ($data === null) {
            if (file_exists($cacheFile)) {
                $cacheData = json_decode(file_get_contents($cacheFile), true);
                
                if ($cacheData && $cacheData['expires'] > time()) {
                    self::incrementCacheHit();
                    return $cacheData['data'];
                } else {
                    // کش منقضی شده
                    unlink($cacheFile);
                }
            }
            
            self::incrementCacheMiss();
            return null;
        }
        
        // نوشتن در کش
        $cacheData = [
            'data' => $data,
            'expires' => time() + $ttl,
            'created' => time()
        ];
        
        file_put_contents($cacheFile, json_encode($cacheData), LOCK_EX);
        return $data;
    }
    
    /**
     * پاکسازی کش
     */
    public static function clearCache($pattern = '*') {
        $cacheDir = defined('CACHE_PATH') ? CACHE_PATH : sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR;
        $files = glob($cacheDir . $pattern . '.cache');
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        
        return count($files);
    }
    
    /**
     * پاکسازی کش منقضی شده
     */
    public static function cleanExpiredCache() {
        $cacheDir = CACHE_PATH;
        $files = glob($cacheDir . '*.cache');
        $cleaned = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $cacheData = json_decode(file_get_contents($file), true);
                
                if (!$cacheData || $cacheData['expires'] <= time()) {
                    unlink($file);
                    $cleaned++;
                }
            }
        }
        
        return $cleaned;
    }
    
    /**
     * بهینه‌سازی تصاویر
     */
    public static function optimizeImage($sourcePath, $destinationPath = null, $quality = 85, $maxWidth = 1920, $maxHeight = 1080) {
        if (!file_exists($sourcePath)) {
            return false;
        }
        
        $imageInfo = getimagesize($sourcePath);
        if (!$imageInfo) {
            return false;
        }
        
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $type = $imageInfo[2];
        
        // محاسبه ابعاد جدید
        if ($width > $maxWidth || $height > $maxHeight) {
            $ratio = min($maxWidth / $width, $maxHeight / $height);
            $newWidth = round($width * $ratio);
            $newHeight = round($height * $ratio);
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }
        
        // ایجاد تصویر منبع
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($sourcePath);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($sourcePath);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($sourcePath);
                break;
            default:
                return false;
        }
        
        // ایجاد تصویر جدید
        $destination = imagecreatetruecolor($newWidth, $newHeight);
        
        // حفظ شفافیت برای PNG
        if ($type === IMAGETYPE_PNG) {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
            $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
            imagefilledrectangle($destination, 0, 0, $newWidth, $newHeight, $transparent);
        }
        
        // تغییر اندازه
        imagecopyresampled($destination, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        // ذخیره تصویر
        $outputPath = $destinationPath ?: $sourcePath;
        
        switch ($type) {
            case IMAGETYPE_JPEG:
                $result = imagejpeg($destination, $outputPath, $quality);
                break;
            case IMAGETYPE_PNG:
                $result = imagepng($destination, $outputPath, round(9 * (100 - $quality) / 100));
                break;
            case IMAGETYPE_GIF:
                $result = imagegif($destination, $outputPath);
                break;
            default:
                $result = false;
        }
        
        // آزادسازی حافظه
        imagedestroy($source);
        imagedestroy($destination);
        
        return $result;
    }
    
    /**
     * فشرده‌سازی CSS
     */
    public static function minifyCSS($css) {
        // حذف کامنت‌ها
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
        
        // حذف فضاهای اضافی
        $css = str_replace(["\r\n", "\r", "\n", "\t", '  ', '    ', '    '], '', $css);
        
        // حذف فضاهای اطراف علائم
        $css = str_replace(['; ', ' ;', ' {', '{ ', '} ', ' }', ': ', ' :', ', ', ' ,'], [';', ';', '{', '{', '}', '}', ':', ':', ',', ','], $css);
        
        return trim($css);
    }
    
    /**
     * فشرده‌سازی JavaScript
     */
    public static function minifyJS($js) {
        // حذف کامنت‌های تک خطی
        $js = preg_replace('/\/\/.*$/m', '', $js);
        
        // حذف کامنت‌های چند خطی
        $js = preg_replace('/\/\*[\s\S]*?\*\//', '', $js);
        
        // حذف فضاهای اضافی
        $js = preg_replace('/\s+/', ' ', $js);
        
        // حذف فضاهای اطراف علائم
        $js = str_replace([' = ', ' + ', ' - ', ' * ', ' / ', ' == ', ' != ', ' < ', ' > ', ' <= ', ' >= '], ['=', '+', '-', '*', '/', '==', '!=', '<', '>', '<=', '>='], $js);
        
        return trim($js);
    }
    
    /**
     * فشرده‌سازی HTML
     */
    public static function minifyHTML($html) {
        // حذف کامنت‌های HTML
        $html = preg_replace('/<!--[\s\S]*?-->/', '', $html);
        
        // حذف فضاهای اضافی
        $html = preg_replace('/\s+/', ' ', $html);
        
        // حذف فضاهای اطراف تگ‌ها
        $html = preg_replace('/\s*<\s*/', '<', $html);
        $html = preg_replace('/\s*>\s*/', '>', $html);
        
        return trim($html);
    }
    
    /**
     * بهینه‌سازی پایگاه داده JSON
     */
    public static function optimizeJSONDatabase($filePath) {
        if (!file_exists($filePath)) {
            return false;
        }
        
        $data = json_decode(file_get_contents($filePath), true);
        if (!$data) {
            return false;
        }
        
        // حذف رکوردهای خالی یا نامعتبر
        $data = array_filter($data, function($record) {
            return !empty($record) && is_array($record);
        });
        
        // مرتب‌سازی بر اساس کلید
        ksort($data);
        
        // ذخیره با فرمت بهینه
        $result = file_put_contents($filePath, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        
        return $result !== false;
    }
    
    /**
     * مانیتورینگ منابع سیستم
     */
    public static function getSystemStats() {
        $stats = [
            'memory' => [
                'current' => memory_get_usage(),
                'peak' => memory_get_peak_usage(),
                'limit' => ini_get('memory_limit')
            ],
            'disk' => [
                'free' => disk_free_space('.'),
                'total' => disk_total_space('.')
            ],
            'server' => [
                'load' => sys_getloadavg(),
                'uptime' => self::getServerUptime()
            ]
        ];
        
        return $stats;
    }
    
    /**
     * دریافت uptime سرور
     */
    private static function getServerUptime() {
        if (PHP_OS_FAMILY === 'Windows') {
            // برای ویندوز
            $uptime = shell_exec('net stats srv | find "Statistics since"');
            return $uptime ? trim($uptime) : 'نامشخص';
        } else {
            // برای لینوکس/یونیکس
            $uptime = file_get_contents('/proc/uptime');
            if ($uptime) {
                $seconds = floatval($uptime);
                $days = floor($seconds / 86400);
                $hours = floor(($seconds % 86400) / 3600);
                $minutes = floor(($seconds % 3600) / 60);
                
                return "{$days} روز، {$hours} ساعت، {$minutes} دقیقه";
            }
        }
        
        return 'نامشخص';
    }
    
    /**
     * فرمت کردن بایت‌ها
     */
    private static function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * پروفایلر عملکرد
     */
    public static function profile($callback, $iterations = 1) {
        $times = [];
        $memories = [];
        
        for ($i = 0; $i < $iterations; $i++) {
            $startTime = microtime(true);
            $startMemory = memory_get_usage();
            
            $result = call_user_func($callback);
            
            $endTime = microtime(true);
            $endMemory = memory_get_usage();
            
            $times[] = ($endTime - $startTime) * 1000; // میلی‌ثانیه
            $memories[] = $endMemory - $startMemory;
        }
        
        return [
            'result' => $result ?? null,
            'iterations' => $iterations,
            'time' => [
                'average' => round(array_sum($times) / count($times), 2),
                'min' => round(min($times), 2),
                'max' => round(max($times), 2),
                'total' => round(array_sum($times), 2)
            ],
            'memory' => [
                'average' => self::formatBytes(array_sum($memories) / count($memories)),
                'min' => self::formatBytes(min($memories)),
                'max' => self::formatBytes(max($memories)),
                'total' => self::formatBytes(array_sum($memories))
            ]
        ];
    }
    
    /**
     * بهینه‌سازی خودکار
     */
    public static function autoOptimize() {
        $results = [];
        
        // پاکسازی کش منقضی شده
        $results['cache_cleaned'] = self::cleanExpiredCache();
        
        // بهینه‌سازی فایل‌های JSON
        $jsonFiles = glob((defined('DATABASE_PATH') ? DATABASE_PATH : __DIR__ . '/../database/') . '*.json');
        $results['json_optimized'] = 0;
        
        foreach ($jsonFiles as $file) {
            if (self::optimizeJSONDatabase($file)) {
                $results['json_optimized']++;
            }
        }
        
        // پاکسازی فایل‌های موقت
        $tempDir = sys_get_temp_dir();
        $tempFiles = glob($tempDir . '/fda_*');
        $results['temp_cleaned'] = 0;
        
        foreach ($tempFiles as $file) {
            if (is_file($file) && (time() - filemtime($file)) > 3600) {
                unlink($file);
                $results['temp_cleaned']++;
            }
        }
        
        return $results;
    }
}

?>