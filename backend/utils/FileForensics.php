<?php
/**
 * File Forensics Utility
 * ابزارهای تحلیل قانونی فایل‌ها و تضمین یکپارچگی
 */

class FileForensics {
    private $uploadPath;
    private $allowedTypes;
    private $maxFileSize;
    
    public function __construct() {
        $this->uploadPath = __DIR__ . '/../../uploads/';
        $this->allowedTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain', 'text/csv'
        ];
        $this->maxFileSize = 50 * 1024 * 1024; // 50MB
        
        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
    }
    
    /**
     * Upload and process file with forensic analysis
     */
    public function uploadFile($file, $userId, $relatedType = null, $relatedId = null) {
        try {
            // Validate file
            $validation = $this->validateFile($file);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }
            
            // Generate secure filename
            $fileInfo = $this->generateSecureFilename($file['name']);
            $filePath = $this->uploadPath . $fileInfo['filename'];
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filePath)) {
                return ['success' => false, 'errors' => ['upload' => 'خطا در آپلود فایل']];
            }
            
            // Perform forensic analysis
            $forensicData = $this->performForensicAnalysis($filePath, $file);
            
            // Store file metadata
            $metadata = [
                'original_name' => $file['name'],
                'stored_name' => $fileInfo['filename'],
                'file_path' => 'uploads/' . $fileInfo['filename'],
                'file_size' => $file['size'],
                'file_type' => $file['type'],
                'upload_date' => date('c'),
                'user_id' => $userId,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
                'forensic_data' => $forensicData
            ];
            
            return [
                'success' => true,
                'data' => $metadata
            ];
            
        } catch (Exception $e) {
            error_log('FileForensics upload error: ' . $e->getMessage());
            return ['success' => false, 'errors' => ['system' => 'خطای سیستم در آپلود فایل']];
        }
    }
    
    /**
     * Process file with forensic analysis (for API v2)
     */
    public function processFile($tmpPath, $originalName, $context = []) {
        try {
            // Generate file hash
            $hash = hash_file('sha256', $tmpPath);
            
            // Get file info
            $fileInfo = [
                'size' => filesize($tmpPath),
                'type' => mime_content_type($tmpPath),
                'hash' => $hash,
                'original_name' => $originalName
            ];
            
            // Perform security checks
            $securityCheck = $this->performSecurityCheck($tmpPath, $fileInfo);
            
            // Generate forensic signature
            $signature = $this->generateForensicSignature($fileInfo, $context);
            
            return [
                'hash' => $hash,
                'signature' => $signature,
                'security_check' => $securityCheck,
                'file_info' => $fileInfo,
                'qr_code' => $this->generateQRCode($hash),
                'watermark' => $this->generateWatermark($context)
            ];
            
        } catch (Exception $e) {
            error_log('FileForensics process error: ' . $e->getMessage());
            throw new Exception('File processing failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Perform security check on file
     */
    private function performSecurityCheck($filePath, $fileInfo) {
        $checks = [
            'virus_scan' => $this->performVirusScan($filePath),
            'content_validation' => $this->validateFileContent($filePath, $fileInfo['type']),
            'size_check' => $fileInfo['size'] <= $this->maxFileSize,
            'type_check' => in_array($fileInfo['type'], $this->allowedTypes)
        ];
        
        $checks['passed'] = array_reduce($checks, function($carry, $check) {
            return $carry && $check;
        }, true);
        
        return $checks;
    }
    
    /**
     * Generate forensic signature
     */
    private function generateForensicSignature($fileInfo, $context) {
        $data = [
            'hash' => $fileInfo['hash'],
            'size' => $fileInfo['size'],
            'type' => $fileInfo['type'],
            'timestamp' => time(),
            'context' => $context
        ];
        
        return hash('sha256', json_encode($data));
    }
    
    /**
     * Generate QR code for file tracking
     */
    private function generateQRCode($hash) {
        // Simple QR code data - in production, use proper QR library
        return 'QR:' . substr($hash, 0, 16);
    }
    
    /**
     * Generate watermark data
     */
    private function generateWatermark($context) {
        return [
            'timestamp' => date('c'),
            'source' => 'FDA-System-v2',
            'context' => $context['complaint_id'] ?? 'unknown'
        ];
    }
    
    /**
     * Perform virus scan (placeholder)
     */
    private function performVirusScan($filePath) {
        // In production, integrate with actual antivirus
        return true;
    }
    
    /**
     * Validate file content
     */
    private function validateFileContent($filePath, $mimeType) {
        // Basic content validation
        if (strpos($mimeType, 'image/') === 0) {
            return $this->validateImageFile($filePath);
        }
        
        return true;
    }
    
    /**
     * Validate image file
     */
    private function validateImageFile($filePath) {
        $imageInfo = getimagesize($filePath);
        return $imageInfo !== false;
    }
    
    /**
     * Perform forensic analysis
     */
    private function performForensicAnalysis($filePath, $fileData) {
            $forensicData = $this->performForensicAnalysis($filePath, $file);
            
            // Generate digital signature
            $signature = $this->generateDigitalSignature($filePath, $userId);
            
            // Create watermark for images
            $watermarkPath = null;
            if ($this->isImage($file['type'])) {
                $watermarkPath = $this->addWatermark($filePath, $userId);
            }
            
            // Store file metadata in database
            $fileRecord = [
                'id' => $this->generateFileId(),
                'original_name' => $file['name'],
                'filename' => $fileInfo['filename'],
                'file_path' => $filePath,
                'watermark_path' => $watermarkPath,
                'file_size' => $file['size'],
                'mime_type' => $file['type'],
                'file_hash' => $forensicData['sha256_hash'],
                'md5_hash' => $forensicData['md5_hash'],
                'digital_signature' => $signature,
                'forensic_data' => json_encode($forensicData),
                'uploaded_by' => $userId,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
                'upload_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'is_verified' => true,
                'verification_date' => date('Y-m-d H:i:s')
            ];
            
            $savedFile = Database::insert('file_uploads', $fileRecord);
            
            // Log the upload
            $this->logFileActivity($savedFile['id'], 'uploaded', 'فایل آپلود شد', $userId);
            
            return [
                'success' => true,
                'file' => $savedFile,
                'forensic_data' => $forensicData
            ];
            
        } catch (Exception $e) {
            error_log("File upload error: " . $e->getMessage());
            return ['success' => false, 'errors' => ['general' => 'خطا در پردازش فایل']];
        }
    }
    
    /**
     * Validate uploaded file
     */
    private function validateFile($file) {
        $errors = [];
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    $errors['size'] = 'فایل بیش از حد مجاز بزرگ است';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $errors['upload'] = 'فایل به طور کامل آپلود نشد';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $errors['file'] = 'هیچ فایلی انتخاب نشده است';
                    break;
                default:
                    $errors['upload'] = 'خطا در آپلود فایل';
                    break;
            }
            return ['valid' => false, 'errors' => $errors];
        }
        
        // Check file size
        if ($file['size'] > $this->maxFileSize) {
            $errors['size'] = 'حجم فایل نباید بیش از ' . ($this->maxFileSize / 1024 / 1024) . ' مگابایت باشد';
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $this->allowedTypes)) {
            $errors['type'] = 'نوع فایل مجاز نیست';
        }
        
        // Check for malicious content
        if ($this->containsMaliciousContent($file['tmp_name'])) {
            $errors['security'] = 'فایل حاوی محتوای مشکوک است';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    /**
     * Generate secure filename
     */
    private function generateSecureFilename($originalName) {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $timestamp = date('Y/m/d');
        $uniqueId = uniqid('', true);
        
        // Create directory structure
        $directory = $this->uploadPath . $timestamp . '/';
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        $filename = $timestamp . '/' . $uniqueId . '.' . $extension;
        
        return [
            'filename' => $filename,
            'directory' => $directory,
            'extension' => $extension
        ];
    }
    
    /**
     * Perform comprehensive forensic analysis
     */
    private function performForensicAnalysis($filePath, $fileInfo) {
        $forensicData = [
            'analysis_timestamp' => date('Y-m-d H:i:s'),
            'file_size' => filesize($filePath),
            'sha256_hash' => hash_file('sha256', $filePath),
            'md5_hash' => hash_file('md5', $filePath),
            'sha1_hash' => hash_file('sha1', $filePath),
            'crc32' => hash_file('crc32', $filePath)
        ];
        
        // Get file metadata
        $stat = stat($filePath);
        $forensicData['file_permissions'] = substr(sprintf('%o', $stat['mode']), -4);
        $forensicData['creation_time'] = date('Y-m-d H:i:s', $stat['ctime']);
        $forensicData['modification_time'] = date('Y-m-d H:i:s', $stat['mtime']);
        $forensicData['access_time'] = date('Y-m-d H:i:s', $stat['atime']);
        
        // MIME type verification
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $forensicData['detected_mime_type'] = finfo_file($finfo, $filePath);
        finfo_close($finfo);
        
        // File signature analysis
        $forensicData['file_signature'] = $this->getFileSignature($filePath);
        $forensicData['signature_match'] = $this->verifyFileSignature($filePath, $forensicData['detected_mime_type']);
        
        // Entropy analysis (for detecting encrypted/compressed content)
        $forensicData['entropy'] = $this->calculateEntropy($filePath);
        
        // Extract EXIF data for images
        if ($this->isImage($forensicData['detected_mime_type'])) {
            $forensicData['exif_data'] = $this->extractExifData($filePath);
        }
        
        // Extract metadata for documents
        if ($this->isDocument($forensicData['detected_mime_type'])) {
            $forensicData['document_metadata'] = $this->extractDocumentMetadata($filePath);
        }
        
        // Virus scan (if available)
        $forensicData['virus_scan'] = $this->performVirusScan($filePath);
        
        return $forensicData;
    }
    
    /**
     * Generate digital signature for file
     */
    private function generateDigitalSignature($filePath, $userId) {
        $fileHash = hash_file('sha256', $filePath);
        $timestamp = time();
        $userInfo = Database::find('users', $userId);
        
        $signatureData = [
            'file_hash' => $fileHash,
            'timestamp' => $timestamp,
            'user_id' => $userId,
            'user_email' => $userInfo['email'] ?? '',
            'system_info' => php_uname(),
            'php_version' => PHP_VERSION
        ];
        
        $signatureString = json_encode($signatureData, JSON_UNESCAPED_UNICODE);
        
        // Create HMAC signature
        $secretKey = $_ENV['FILE_SIGNATURE_KEY'] ?? 'default_secret_key_change_in_production';
        $signature = hash_hmac('sha256', $signatureString, $secretKey);
        
        return [
            'signature' => $signature,
            'data' => $signatureData,
            'algorithm' => 'HMAC-SHA256'
        ];
    }
    
    /**
     * Verify digital signature
     */
    public function verifyDigitalSignature($filePath, $storedSignature) {
        $currentHash = hash_file('sha256', $filePath);
        $storedData = $storedSignature['data'];
        
        // Check if file hash matches
        if ($currentHash !== $storedData['file_hash']) {
            return [
                'valid' => false,
                'reason' => 'File has been modified',
                'current_hash' => $currentHash,
                'original_hash' => $storedData['file_hash']
            ];
        }
        
        // Recreate signature
        $signatureString = json_encode($storedData, JSON_UNESCAPED_UNICODE);
        $secretKey = $_ENV['FILE_SIGNATURE_KEY'] ?? 'default_secret_key_change_in_production';
        $expectedSignature = hash_hmac('sha256', $signatureString, $secretKey);
        
        $isValid = hash_equals($expectedSignature, $storedSignature['signature']);
        
        return [
            'valid' => $isValid,
            'reason' => $isValid ? 'Signature is valid' : 'Signature verification failed',
            'timestamp' => $storedData['timestamp'],
            'signed_by' => $storedData['user_id']
        ];
    }
    
    /**
     * Add watermark to image files
     */
    private function addWatermark($imagePath, $userId) {
        try {
            $imageInfo = getimagesize($imagePath);
            if (!$imageInfo) {
                return null;
            }
            
            // Create image resource based on type
            switch ($imageInfo[2]) {
                case IMAGETYPE_JPEG:
                    $image = imagecreatefromjpeg($imagePath);
                    break;
                case IMAGETYPE_PNG:
                    $image = imagecreatefrompng($imagePath);
                    break;
                case IMAGETYPE_GIF:
                    $image = imagecreatefromgif($imagePath);
                    break;
                default:
                    return null;
            }
            
            if (!$image) {
                return null;
            }
            
            // Get image dimensions
            $width = imagesx($image);
            $height = imagesy($image);
            
            // Create watermark text
            $userInfo = Database::find('users', $userId);
            $watermarkText = "FDA Audit System\n" . 
                           ($userInfo['first_name'] . ' ' . $userInfo['last_name']) . "\n" . 
                           date('Y-m-d H:i:s');
            
            // Set watermark properties
            $fontSize = max(12, min($width / 50, 24));
            $textColor = imagecolorallocatealpha($image, 255, 255, 255, 50); // Semi-transparent white
            $backgroundColor = imagecolorallocatealpha($image, 0, 0, 0, 80); // Semi-transparent black
            
            // Calculate text position (bottom-right corner)
            $textLines = explode("\n", $watermarkText);
            $lineHeight = $fontSize + 5;
            $totalHeight = count($textLines) * $lineHeight;
            
            $x = $width - 250;
            $y = $height - $totalHeight - 20;
            
            // Add background rectangle
            imagefilledrectangle($image, $x - 10, $y - 10, $x + 240, $y + $totalHeight + 10, $backgroundColor);
            
            // Add text lines
            foreach ($textLines as $index => $line) {
                $lineY = $y + ($index * $lineHeight) + $fontSize;
                imagestring($image, 3, $x, $lineY, $line, $textColor);
            }
            
            // Generate watermarked filename
            $pathInfo = pathinfo($imagePath);
            $watermarkPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_watermarked.' . $pathInfo['extension'];
            
            // Save watermarked image
            switch ($imageInfo[2]) {
                case IMAGETYPE_JPEG:
                    imagejpeg($image, $watermarkPath, 90);
                    break;
                case IMAGETYPE_PNG:
                    imagepng($image, $watermarkPath, 8);
                    break;
                case IMAGETYPE_GIF:
                    imagegif($image, $watermarkPath);
                    break;
            }
            
            imagedestroy($image);
            
            return $watermarkPath;
            
        } catch (Exception $e) {
            error_log("Watermark error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Generate QR code for file verification
     */
    public function generateVerificationQR($fileId) {
        $fileRecord = Database::find('file_uploads', $fileId);
        if (!$fileRecord) {
            return null;
        }
        
        // Create verification URL
        $baseUrl = $_ENV['APP_URL'] ?? 'http://localhost';
        $verificationUrl = $baseUrl . '/verify-file/' . $fileId;
        
        // QR code data
        $qrData = [
            'file_id' => $fileId,
            'file_hash' => $fileRecord['file_hash'],
            'upload_date' => $fileRecord['created_at'],
            'verification_url' => $verificationUrl
        ];
        
        // For now, return the data - QR generation would require a library like endroid/qr-code
        return [
            'qr_data' => json_encode($qrData),
            'verification_url' => $verificationUrl,
            'file_hash' => $fileRecord['file_hash']
        ];
    }
    
    /**
     * Verify file integrity
     */
    public function verifyFileIntegrity($fileId) {
        $fileRecord = Database::find('file_uploads', $fileId);
        if (!$fileRecord) {
            return ['valid' => false, 'reason' => 'File record not found'];
        }
        
        $filePath = $fileRecord['file_path'];
        if (!file_exists($filePath)) {
            return ['valid' => false, 'reason' => 'Physical file not found'];
        }
        
        // Verify file hash
        $currentHash = hash_file('sha256', $filePath);
        if ($currentHash !== $fileRecord['file_hash']) {
            return [
                'valid' => false,
                'reason' => 'File has been modified',
                'original_hash' => $fileRecord['file_hash'],
                'current_hash' => $currentHash
            ];
        }
        
        // Verify digital signature
        $signatureVerification = $this->verifyDigitalSignature(
            $filePath, 
            json_decode($fileRecord['digital_signature'], true)
        );
        
        if (!$signatureVerification['valid']) {
            return [
                'valid' => false,
                'reason' => 'Digital signature verification failed',
                'signature_details' => $signatureVerification
            ];
        }
        
        return [
            'valid' => true,
            'reason' => 'File integrity verified',
            'verification_date' => date('Y-m-d H:i:s'),
            'file_hash' => $currentHash,
            'signature_valid' => true
        ];
    }
    
    /**
     * Helper methods
     */
    
    private function generateFileId() {
        return 'FILE-' . date('Ymd') . '-' . strtoupper(uniqid());
    }
    
    private function isImage($mimeType) {
        return strpos($mimeType, 'image/') === 0;
    }
    
    private function isDocument($mimeType) {
        $documentTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        return in_array($mimeType, $documentTypes);
    }
    
    private function getFileSignature($filePath) {
        $handle = fopen($filePath, 'rb');
        $signature = fread($handle, 16);
        fclose($handle);
        return bin2hex($signature);
    }
    
    private function verifyFileSignature($filePath, $mimeType) {
        $signature = $this->getFileSignature($filePath);
        
        $knownSignatures = [
            'image/jpeg' => ['ffd8ff'],
            'image/png' => ['89504e47'],
            'application/pdf' => ['25504446'],
            'image/gif' => ['474946383761', '474946383961']
        ];
        
        if (!isset($knownSignatures[$mimeType])) {
            return false;
        }
        
        foreach ($knownSignatures[$mimeType] as $knownSig) {
            if (strpos($signature, $knownSig) === 0) {
                return true;
            }
        }
        
        return false;
    }
    
    private function calculateEntropy($filePath) {
        $data = file_get_contents($filePath, false, null, 0, 8192); // First 8KB
        $entropy = 0;
        $counts = array_count_values(str_split($data));
        $length = strlen($data);
        
        foreach ($counts as $count) {
            $p = $count / $length;
            $entropy -= $p * log($p, 2);
        }
        
        return round($entropy, 4);
    }
    
    private function extractExifData($imagePath) {
        if (function_exists('exif_read_data')) {
            $exif = @exif_read_data($imagePath);
            return $exif ?: [];
        }
        return [];
    }
    
    private function extractDocumentMetadata($filePath) {
        // Basic metadata extraction - would need specific libraries for full extraction
        return [
            'file_size' => filesize($filePath),
            'mime_type' => mime_content_type($filePath)
        ];
    }
    
    private function performVirusScan($filePath) {
        // Placeholder for virus scanning - would integrate with ClamAV or similar
        return [
            'scanned' => false,
            'clean' => true,
            'scanner' => 'none',
            'scan_date' => date('Y-m-d H:i:s')
        ];
    }
    
    private function containsMaliciousContent($filePath) {
        // Basic malicious content detection
        $content = file_get_contents($filePath, false, null, 0, 8192);
        
        $maliciousPatterns = [
            '/<script[^>]*>.*?<\/script>/is',
            '/javascript:/i',
            '/vbscript:/i',
            '/onload=/i',
            '/onerror=/i'
        ];
        
        foreach ($maliciousPatterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function logFileActivity($fileId, $action, $description, $userId) {
        $activityData = [
            'file_id' => $fileId,
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ];
        
        Database::insert('file_activities', $activityData);
    }
}

?>