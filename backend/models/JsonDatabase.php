<?php
/**
 * کلاس مدیریت پایگاه داده JSON
 */

class JsonDatabase {
    private $basePath;
    
    public function __construct($basePath = null) {
        $this->basePath = $basePath ?: DB_PATH;
        $this->ensureDirectoryExists($this->basePath);
    }
    
    /**
     * خواندن داده از فایل JSON
     */
    public function read($table, $id = null) {
        $filePath = $this->getFilePath($table);
        
        if (!file_exists($filePath)) {
            return $id ? null : [];
        }
        
        $data = json_decode(file_get_contents($filePath), true);
        
        if ($id) {
            return isset($data[$id]) ? $data[$id] : null;
        }
        
        return $data ?: [];
    }
    
    /**
     * نوشتن داده در فایل JSON
     */
    public function write($table, $data, $id = null) {
        $filePath = $this->getFilePath($table);
        $existingData = $this->read($table);
        
        if ($id) {
            $existingData[$id] = $data;
        } else {
            $existingData = $data;
        }
        
        $this->ensureDirectoryExists(dirname($filePath));
        
        $result = file_put_contents(
            $filePath, 
            json_encode($existingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        
        return $result !== false;
    }
    
    /**
     * اضافه کردن رکورد جدید
     */
    public function insert($table, $data) {
        $existingData = $this->read($table);
        $id = $this->generateId();
        
        $data['id'] = $id;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $existingData[$id] = $data;
        
        if ($this->write($table, $existingData)) {
            return $data;
        }
        
        return false;
    }
    
    /**
     * به‌روزرسانی رکورد
     */
    public function update($table, $id, $data) {
        $existingData = $this->read($table);
        
        if (!isset($existingData[$id])) {
            return false;
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        $existingData[$id] = array_merge($existingData[$id], $data);
        
        return $this->write($table, $existingData);
    }
    
    /**
     * حذف رکورد
     */
    public function delete($table, $id) {
        $existingData = $this->read($table);
        
        if (!isset($existingData[$id])) {
            return false;
        }
        
        unset($existingData[$id]);
        
        return $this->write($table, $existingData);
    }
    
    /**
     * پیدا کردن کاربر بر اساس login (email یا username)
     */
    public function getUserByLogin(string $login): ?array {
        $login = strtolower($login);
        
        // استفاده از index برای جستجوی سریع
        $indexPath = $this->basePath . '/_index_users.json';
        if (file_exists($indexPath)) {
            $index = json_decode(file_get_contents($indexPath), true);
            if (isset($index[$login])) {
                $userId = $index[$login];
                return $this->readWithLock('users', $userId);
            }
        }
        
        // Fallback: جستجوی کامل
        $users = $this->read('users');
        foreach ($users as $user) {
            if (strtolower($user['email'] ?? '') === $login || 
                strtolower($user['username'] ?? '') === $login) {
                return $user;
            }
        }
        
        return null;
    }
    
    /**
     * خواندن با قفل فایل برای عملکرد بهتر
     */
    private function readWithLock($table, $id) {
        $filePath = $this->getFilePath($table);
        
        if (!file_exists($filePath)) {
            return null;
        }
        
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            return null;
        }
        
        if (flock($handle, LOCK_SH)) {
            $data = json_decode(fread($handle, filesize($filePath)), true);
            flock($handle, LOCK_UN);
            fclose($handle);
            
            return isset($data[$id]) ? $data[$id] : null;
        }
        
        fclose($handle);
        return null;
    }
    
    /**
     * جستجو در داده‌ها
     */
    public function search($table, $criteria) {
        $data = $this->read($table);
        $results = [];
        
        foreach ($data as $id => $record) {
            $match = true;
            
            foreach ($criteria as $field => $value) {
                if (!isset($record[$field]) || $record[$field] != $value) {
                    $match = false;
                    break;
                }
            }
            
            if ($match) {
                $results[$id] = $record;
            }
        }
        
        return $results;
    }
    
    /**
     * فیلتر کردن داده‌ها
     */
    public function filter($table, $callback) {
        $data = $this->read($table);
        return array_filter($data, $callback, ARRAY_FILTER_USE_BOTH);
    }
    
    /**
     * مرتب‌سازی داده‌ها
     */
    public function sort($table, $field, $direction = 'ASC') {
        $data = $this->read($table);
        
        uasort($data, function($a, $b) use ($field, $direction) {
            if ($direction === 'DESC') {
                return $b[$field] <=> $a[$field];
            }
            return $a[$field] <=> $b[$field];
        });
        
        return $data;
    }
    
    /**
     * شمارش رکوردها
     */
    public function count($table, $criteria = null) {
        if ($criteria) {
            return count($this->search($table, $criteria));
        }
        
        return count($this->read($table));
    }
    
    /**
     * تولید ID یکتا
     */
    private function generateId() {
        return uniqid() . '_' . time();
    }
    
    /**
     * دریافت مسیر فایل
     */
    private function getFilePath($table) {
        return $this->basePath . $table . '.json';
    }
    
    /**
     * اطمینان از وجود دایرکتوری
     */
    private function ensureDirectoryExists($path) {
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }
    
    /**
     * پشتیبان‌گیری از داده‌ها
     */
    public function backup($table) {
        $data = $this->read($table);
        $backupPath = $this->basePath . 'backups/';
        $this->ensureDirectoryExists($backupPath);
        
        $filename = $table . '_backup_' . date('Y-m-d_H-i-s') . '.json';
        
        return file_put_contents(
            $backupPath . $filename,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        ) !== false;
    }
}

?>