<?php
/**
 * PII Masking Utility v2
 * Personal Identifiable Information masking and anonymization
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

class PIIMasking {
    
    // PII patterns for detection
    const PATTERNS = [
        'phone' => '/\b(?:\+98|0)?9\d{9}\b/', // Iranian mobile numbers
        'national_id' => '/\b\d{10}\b/', // Iranian national ID
        'email' => '/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/',
        'credit_card' => '/\b(?:\d{4}[\s-]?){3}\d{4}\b/',
        'iban' => '/\bIR\d{24}\b/',
        'postal_code' => '/\b\d{10}\b/' // Iranian postal codes
    ];
    
    // Sensitive field names
    const SENSITIVE_FIELDS = [
        'password', 'token', 'secret', 'key', 'auth',
        'contact_name', 'contact_phone', 'contact_email',
        'complainant_name', 'complainant_phone', 'complainant_email',
        'prescriber_name', 'patient_name', 'customer_name',
        'national_id', 'passport', 'license', 'ssn'
    ];
    
    /**
     * Mask PII in text content
     * 
     * @param string $text Input text
     * @param array $options Masking options
     * @return string Masked text
     */
    public static function maskText($text, $options = []) {
        if (empty($text) || !is_string($text)) {
            return $text;
        }
        
        $maskChar = $options['mask_char'] ?? '*';
        $preserveLength = $options['preserve_length'] ?? true;
        $patterns = $options['patterns'] ?? self::PATTERNS;
        
        foreach ($patterns as $type => $pattern) {
            $text = preg_replace_callback($pattern, function($matches) use ($maskChar, $preserveLength, $type) {
                return self::maskMatch($matches[0], $type, $maskChar, $preserveLength);
            }, $text);
        }
        
        return $text;
    }
    
    /**
     * Mask PII in array data
     * 
     * @param array $data Input data
     * @param array $options Masking options
     * @return array Masked data
     */
    public static function maskArray($data, $options = []) {
        if (!is_array($data)) {
            return $data;
        }
        
        $sensitiveFields = $options['sensitive_fields'] ?? self::SENSITIVE_FIELDS;
        $maskChar = $options['mask_char'] ?? '*';
        $preserveStructure = $options['preserve_structure'] ?? true;
        
        $masked = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $masked[$key] = self::maskArray($value, $options);
            } elseif (is_string($value)) {
                if (self::isSensitiveField($key, $sensitiveFields)) {
                    $masked[$key] = self::maskSensitiveValue($value, $key, $maskChar);
                } else {
                    $masked[$key] = self::maskText($value, $options);
                }
            } else {
                $masked[$key] = $value;
            }
        }
        
        return $masked;
    }
    
    /**
     * Mask complaint data specifically
     * 
     * @param array $complaint Complaint data
     * @param bool $fullMask Whether to fully mask or partially mask
     * @return array Masked complaint
     */
    public static function maskComplaint($complaint, $fullMask = false) {
        if (!is_array($complaint)) {
            return $complaint;
        }
        
        $masked = $complaint;
        
        // Always mask these fields completely
        $alwaysMask = [
            'contact_phone', 'contact_email', 'complainant_phone', 
            'complainant_email', 'prescriber_name'
        ];
        
        // Partially mask these fields (show first/last chars)
        $partialMask = [
            'contact_name', 'complainant_name', 'pharmacy_name'
        ];
        
        foreach ($alwaysMask as $field) {
            if (isset($masked[$field])) {
                $masked[$field] = self::maskSensitiveValue($masked[$field], $field, '*');
            }
        }
        
        if ($fullMask) {
            foreach ($partialMask as $field) {
                if (isset($masked[$field])) {
                    $masked[$field] = self::maskSensitiveValue($masked[$field], $field, '*');
                }
            }
        } else {
            foreach ($partialMask as $field) {
                if (isset($masked[$field])) {
                    $masked[$field] = self::partialMask($masked[$field]);
                }
            }
        }
        
        // Mask PII in description and other text fields
        $textFields = ['description', 'title', 'notes', 'comments'];
        foreach ($textFields as $field) {
            if (isset($masked[$field])) {
                $masked[$field] = self::maskText($masked[$field]);
            }
        }
        
        return $masked;
    }
    
    /**
     * Check if field name is sensitive
     */
    private static function isSensitiveField($fieldName, $sensitiveFields) {
        $fieldName = strtolower($fieldName);
        
        foreach ($sensitiveFields as $sensitive) {
            if (strpos($fieldName, strtolower($sensitive)) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Mask sensitive field value based on field type
     */
    private static function maskSensitiveValue($value, $fieldName, $maskChar) {
        if (empty($value)) {
            return $value;
        }
        
        $fieldName = strtolower($fieldName);
        
        // Phone numbers
        if (strpos($fieldName, 'phone') !== false) {
            return self::maskPhone($value, $maskChar);
        }
        
        // Email addresses
        if (strpos($fieldName, 'email') !== false) {
            return self::maskEmail($value, $maskChar);
        }
        
        // Names
        if (strpos($fieldName, 'name') !== false) {
            return self::maskName($value, $maskChar);
        }
        
        // Default masking
        return self::defaultMask($value, $maskChar);
    }
    
    /**
     * Mask phone number
     */
    private static function maskPhone($phone, $maskChar = '*') {
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        
        if (strlen($phone) >= 10) {
            // Show first 3 and last 2 digits
            $start = substr($phone, 0, 3);
            $end = substr($phone, -2);
            $middle = str_repeat($maskChar, strlen($phone) - 5);
            return $start . $middle . $end;
        }
        
        return str_repeat($maskChar, strlen($phone));
    }
    
    /**
     * Mask email address
     */
    private static function maskEmail($email, $maskChar = '*') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return str_repeat($maskChar, strlen($email));
        }
        
        list($username, $domain) = explode('@', $email);
        
        // Mask username (show first and last char if long enough)
        if (strlen($username) > 2) {
            $maskedUsername = $username[0] . str_repeat($maskChar, strlen($username) - 2) . substr($username, -1);
        } else {
            $maskedUsername = str_repeat($maskChar, strlen($username));
        }
        
        // Partially mask domain
        $domainParts = explode('.', $domain);
        if (count($domainParts) > 1) {
            $domainName = $domainParts[0];
            $extension = implode('.', array_slice($domainParts, 1));
            
            if (strlen($domainName) > 2) {
                $maskedDomain = $domainName[0] . str_repeat($maskChar, strlen($domainName) - 2) . substr($domainName, -1) . '.' . $extension;
            } else {
                $maskedDomain = str_repeat($maskChar, strlen($domainName)) . '.' . $extension;
            }
        } else {
            $maskedDomain = str_repeat($maskChar, strlen($domain));
        }
        
        return $maskedUsername . '@' . $maskedDomain;
    }
    
    /**
     * Mask name
     */
    private static function maskName($name, $maskChar = '*') {
        $words = explode(' ', trim($name));
        $maskedWords = [];
        
        foreach ($words as $word) {
            if (strlen($word) <= 2) {
                $maskedWords[] = str_repeat($maskChar, strlen($word));
            } else {
                $maskedWords[] = $word[0] . str_repeat($maskChar, strlen($word) - 2) . substr($word, -1);
            }
        }
        
        return implode(' ', $maskedWords);
    }
    
    /**
     * Partial mask (show first and last characters)
     */
    private static function partialMask($value, $maskChar = '*') {
        if (strlen($value) <= 4) {
            return str_repeat($maskChar, strlen($value));
        }
        
        $start = substr($value, 0, 2);
        $end = substr($value, -2);
        $middle = str_repeat($maskChar, strlen($value) - 4);
        
        return $start . $middle . $end;
    }
    
    /**
     * Default masking
     */
    private static function defaultMask($value, $maskChar = '*') {
        if (strlen($value) <= 3) {
            return str_repeat($maskChar, strlen($value));
        }
        
        return $value[0] . str_repeat($maskChar, strlen($value) - 2) . substr($value, -1);
    }
    
    /**
     * Mask match based on type
     */
    private static function maskMatch($match, $type, $maskChar, $preserveLength) {
        switch ($type) {
            case 'phone':
                return self::maskPhone($match, $maskChar);
            case 'email':
                return self::maskEmail($match, $maskChar);
            case 'national_id':
            case 'credit_card':
            case 'iban':
                return self::partialMask($match, $maskChar);
            default:
                return $preserveLength ? str_repeat($maskChar, strlen($match)) : $maskChar . $maskChar . $maskChar;
        }
    }
    
    /**
     * Generate anonymized ID
     * 
     * @param string $originalId Original identifier
     * @param string $salt Salt for hashing
     * @return string Anonymized ID
     */
    public static function anonymizeId($originalId, $salt = '') {
        $salt = $salt ?: ($_ENV['APP_KEY'] ?? 'default_salt');
        return 'anon_' . substr(hash('sha256', $originalId . $salt), 0, 12);
    }
    
    /**
     * Create anonymized complaint for public display
     * 
     * @param array $complaint Original complaint
     * @return array Anonymized complaint
     */
    public static function anonymizeComplaint($complaint) {
        $anonymized = [
            'id' => self::anonymizeId($complaint['id'] ?? ''),
            'tracking_code' => $complaint['tracking_code'] ?? '',
            'category' => $complaint['category'] ?? '',
            'severity' => $complaint['severity'] ?? '',
            'status' => $complaint['status'] ?? '',
            'created_at' => $complaint['created_at'] ?? '',
            'updated_at' => $complaint['updated_at'] ?? ''
        ];
        
        // Anonymize description (remove PII but keep general content)
        if (isset($complaint['description'])) {
            $anonymized['description'] = self::maskText($complaint['description']);
        }
        
        // Anonymize title
        if (isset($complaint['title'])) {
            $anonymized['title'] = self::maskText($complaint['title']);
        }
        
        // Add anonymized location (city level only)
        if (isset($complaint['location_lat']) && isset($complaint['location_lng'])) {
            // Round coordinates to city level (approximately 10km accuracy)
            $anonymized['location'] = [
                'lat' => round($complaint['location_lat'], 1),
                'lng' => round($complaint['location_lng'], 1)
            ];
        }
        
        return $anonymized;
    }
    
    /**
     * Validate that data is properly masked
     * 
     * @param array $data Data to validate
     * @return array Validation result
     */
    public static function validateMasking($data) {
        $issues = [];
        
        // Check for common PII patterns
        $dataString = json_encode($data);
        
        foreach (self::PATTERNS as $type => $pattern) {
            if (preg_match($pattern, $dataString)) {
                $issues[] = "Potential unmasked {$type} detected";
            }
        }
        
        // Check for sensitive field names with unmasked values
        $flatData = self::flattenArray($data);
        foreach ($flatData as $key => $value) {
            if (self::isSensitiveField($key, self::SENSITIVE_FIELDS)) {
                if (is_string($value) && !self::appearsMasked($value)) {
                    $issues[] = "Sensitive field '{$key}' may not be properly masked";
                }
            }
        }
        
        return [
            'is_valid' => empty($issues),
            'issues' => $issues,
            'checked_at' => date('c')
        ];
    }
    
    /**
     * Check if value appears to be masked
     */
    private static function appearsMasked($value) {
        // Check if value contains masking characters
        $maskChars = ['*', 'X', '#', '•'];
        foreach ($maskChars as $char) {
            if (strpos($value, $char) !== false) {
                return true;
            }
        }
        
        // Check if value is very short (likely masked)
        if (strlen($value) <= 3) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Flatten multidimensional array
     */
    private static function flattenArray($array, $prefix = '') {
        $result = [];
        
        foreach ($array as $key => $value) {
            $newKey = $prefix ? $prefix . '.' . $key : $key;
            
            if (is_array($value)) {
                $result = array_merge($result, self::flattenArray($value, $newKey));
            } else {
                $result[$newKey] = $value;
            }
        }
        
        return $result;
    }
    
    /**
     * Create audit log entry for PII access
     * 
     * @param string $action Action performed
     * @param array $data Data accessed
     * @param string $userId User ID
     * @return array Log entry
     */
    public static function auditPIIAccess($action, $data, $userId) {
        $logEntry = [
            'timestamp' => date('c'),
            'action' => $action,
            'user_id' => $userId,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'data_hash' => hash('sha256', json_encode($data)),
            'pii_fields' => self::identifyPIIFields($data)
        ];
        
        // Log to file (in production, use proper audit logging system)
        $logFile = __DIR__ . '/../../logs/pii_audit.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
        
        return $logEntry;
    }
    
    /**
     * Identify PII fields in data
     */
    private static function identifyPIIFields($data) {
        $piiFields = [];
        $flatData = self::flattenArray($data);
        
        foreach ($flatData as $key => $value) {
            if (self::isSensitiveField($key, self::SENSITIVE_FIELDS)) {
                $piiFields[] = $key;
            }
        }
        
        return $piiFields;
    }
}