<?php
/**
 * Input Validation Middleware
 * 
 * @author FDA Security Team
 * @version 1.0.0
 */

class InputValidator {
    
    /**
     * Validation schemas for different endpoints
     */
    private static $schemas = [
        'auth.login' => [
            'login' => ['required', 'string', 'min:3', 'max:50'],
            'password' => ['required', 'string', 'min:6', 'max:255']
        ],
        'auth.register' => [
            'username' => ['required', 'string', 'min:3', 'max:50', 'alphanumeric'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'strong_password'],
            'first_name' => ['required', 'string', 'min:2', 'max:50'],
            'last_name' => ['required', 'string', 'min:2', 'max:50'],
            'phone' => ['optional', 'phone'],
            'national_id' => ['optional', 'string', 'min:10', 'max:10']
        ],
        'complaints.create' => [
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'category' => ['required', 'string', 'in:expired_medicine,hygiene_violation,wrong_pricing,medicine_shortage,inappropriate_hours,staff_behavior,prescription_violation,delivery_delay,other'],
            'pharmacy_id' => ['required', 'string', 'exists:pharmacies'],
            'complainant_name' => ['required', 'string', 'min:2', 'max:100'],
            'complainant_phone' => ['required', 'phone'],
            'complainant_email' => ['optional', 'email'],
            'priority' => ['optional', 'string', 'in:low,medium,high']
        ],
        'complaints.update' => [
            'title' => ['optional', 'string', 'min:5', 'max:200'],
            'description' => ['optional', 'string', 'min:10', 'max:2000'],
            'status' => ['optional', 'string', 'in:submitted,in_review,resolved,closed'],
            'priority' => ['optional', 'string', 'in:low,medium,high'],
            'assigned_to' => ['optional', 'string', 'exists:users']
        ]
    ];
    
    /**
     * Validate input data against schema
     */
    public static function validate($data, $schemaName) {
        if (!isset(self::$schemas[$schemaName])) {
            throw new Exception("Validation schema '{$schemaName}' not found");
        }
        
        $schema = self::$schemas[$schemaName];
        $errors = [];
        
        // Check required fields
        foreach ($schema as $field => $rules) {
            if (in_array('required', $rules) && (!isset($data[$field]) || $data[$field] === '')) {
                $errors[$field][] = "Field '{$field}' is required";
                continue;
            }
            
            // Skip validation if field is optional and not provided
            if (in_array('optional', $rules) && (!isset($data[$field]) || $data[$field] === '')) {
                continue;
            }
            
            // Validate field if present
            if (isset($data[$field])) {
                $fieldErrors = self::validateField($field, $data[$field], $rules);
                if (!empty($fieldErrors)) {
                    $errors[$field] = $fieldErrors;
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Validate a single field
     */
    private static function validateField($fieldName, $value, $rules) {
        $errors = [];
        
        foreach ($rules as $rule) {
            if ($rule === 'required' || $rule === 'optional') {
                continue; // Already handled
            }
            
            $error = self::applyRule($fieldName, $value, $rule);
            if ($error) {
                $errors[] = $error;
            }
        }
        
        return $errors;
    }
    
    /**
     * Apply a validation rule
     */
    private static function applyRule($fieldName, $value, $rule) {
        if (strpos($rule, ':') !== false) {
            list($ruleName, $parameter) = explode(':', $rule, 2);
        } else {
            $ruleName = $rule;
            $parameter = null;
        }
        
        switch ($ruleName) {
            case 'string':
                if (!is_string($value)) {
                    return "Field '{$fieldName}' must be a string";
                }
                break;
                
            case 'integer':
                if (!is_int($value) && !ctype_digit($value)) {
                    return "Field '{$fieldName}' must be an integer";
                }
                break;
                
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return "Field '{$fieldName}' must be a valid email address";
                }
                break;
                
            case 'phone':
                if (!preg_match('/^[+]?[0-9\s\-\(\)]{10,15}$/', $value)) {
                    return "Field '{$fieldName}' must be a valid phone number";
                }
                break;
                
            case 'min':
                if (strlen($value) < (int)$parameter) {
                    return "Field '{$fieldName}' must be at least {$parameter} characters";
                }
                break;
                
            case 'max':
                if (strlen($value) > (int)$parameter) {
                    return "Field '{$fieldName}' must not exceed {$parameter} characters";
                }
                break;
                
            case 'alphanumeric':
                if (!ctype_alnum($value)) {
                    return "Field '{$fieldName}' must contain only letters and numbers";
                }
                break;
                
            case 'strong_password':
                if (!self::isStrongPassword($value)) {
                    return "Field '{$fieldName}' must contain at least 8 characters with uppercase, lowercase, number and special character";
                }
                break;
                
            case 'in':
                $allowedValues = explode(',', $parameter);
                if (!in_array($value, $allowedValues)) {
                    return "Field '{$fieldName}' must be one of: " . implode(', ', $allowedValues);
                }
                break;
                
            case 'exists':
                if (!self::recordExists($parameter, $value)) {
                    return "Field '{$fieldName}' references a non-existent {$parameter}";
                }
                break;
        }
        
        return null;
    }
    
    /**
     * Check if password is strong
     */
    private static function isStrongPassword($password) {
        // At least 8 characters, 1 uppercase, 1 lowercase, 1 number, 1 special char
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password);
    }
    
    /**
     * Check if record exists in database
     */
    private static function recordExists($table, $id) {
        try {
            require_once __DIR__ . '/../models/JsonDatabase.php';
            $db = new JsonDatabase();
            
            switch ($table) {
                case 'users':
                    $users = $db->read('users');
                    return isset($users[$id]);
                    
                case 'pharmacies':
                    $pharmacies = $db->read('pharmacies');
                    return isset($pharmacies[$id]);
                    
                default:
                    return false;
            }
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Sanitize input data
     */
    public static function sanitize($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }
        
        if (is_string($data)) {
            // Remove null bytes
            $data = str_replace("\0", '', $data);
            
            // Trim whitespace
            $data = trim($data);
            
            // Convert HTML entities
            $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            
            return $data;
        }
        
        return $data;
    }
    
    /**
     * Validate and sanitize middleware
     */
    public static function middleware($schemaName) {
        try {
            // Get input data
            $rawInput = file_get_contents('php://input');
            $data = json_decode($rawInput, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode([
                    'ok' => false,
                    'error' => 'INVALID_JSON',
                    'message' => 'Invalid JSON format'
                ]);
                exit;
            }
            
            // Sanitize input
            $data = self::sanitize($data);
            
            // Validate input
            $errors = self::validate($data, $schemaName);
            
            if (!empty($errors)) {
                http_response_code(422);
                echo json_encode([
                    'ok' => false,
                    'error' => 'VALIDATION_FAILED',
                    'message' => 'Input validation failed',
                    'errors' => $errors
                ]);
                exit;
            }
            
            // Store validated data for use in endpoint
            $GLOBALS['validated_input'] = $data;
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'ok' => false,
                'error' => 'VALIDATION_ERROR',
                'message' => 'Validation system error'
            ]);
            exit;
        }
    }
    
    /**
     * Get validated input data
     */
    public static function getValidatedInput() {
        return $GLOBALS['validated_input'] ?? [];
    }
    
    /**
     * Add custom validation schema
     */
    public static function addSchema($name, $schema) {
        self::$schemas[$name] = $schema;
    }
    
    /**
     * Log validation failures
     */
    private static function logValidationFailure($schemaName, $errors, $data) {
        $logEntry = [
            'timestamp' => date('c'),
            'event' => 'validation_failed',
            'schema' => $schemaName,
            'errors' => $errors,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            // Note: Not logging actual data to avoid PII in logs
        ];
        
        $logFile = __DIR__ . '/../logs/validation.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
    }
}