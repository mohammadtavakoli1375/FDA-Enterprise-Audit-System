<?php
/**
 * reCAPTCHA Validator v2
 * Google reCAPTCHA integration for bot protection
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

class RecaptchaValidator {
    private $secretKey;
    private $siteKey;
    private $enabled;
    
    // reCAPTCHA API endpoint
    const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';
    
    // Score thresholds for reCAPTCHA v3
    const SCORE_THRESHOLDS = [
        'high_security' => 0.9,
        'medium_security' => 0.7,
        'low_security' => 0.5,
        'minimal_security' => 0.3
    ];
    
    public function __construct() {
        $this->secretKey = $_ENV['RECAPTCHA_SECRET_KEY'] ?? '';
        $this->siteKey = $_ENV['RECAPTCHA_SITE_KEY'] ?? '';
        $this->enabled = !empty($this->secretKey) && !empty($this->siteKey) && 
                        ($_ENV['RECAPTCHA_ENABLED'] ?? 'false') === 'true';
    }
    
    /**
     * Verify reCAPTCHA response
     * 
     * @param string $response reCAPTCHA response token
     * @param string $remoteIp Client IP address
     * @param string $action Expected action (for v3)
     * @param float $minScore Minimum score required (for v3)
     * @return array Verification result
     */
    public function verify($response, $remoteIp = null, $action = null, $minScore = 0.5) {
        if (!$this->enabled) {
            return [
                'success' => true,
                'bypass' => true,
                'message' => 'reCAPTCHA is disabled'
            ];
        }
        
        if (empty($response)) {
            return [
                'success' => false,
                'error' => 'MISSING_RESPONSE',
                'message' => 'reCAPTCHA response is required'
            ];
        }
        
        try {
            $result = $this->makeVerificationRequest($response, $remoteIp);
            
            if (!$result['success']) {
                return [
                    'success' => false,
                    'error' => 'VERIFICATION_FAILED',
                    'message' => 'reCAPTCHA verification failed',
                    'error_codes' => $result['error-codes'] ?? []
                ];
            }
            
            // For reCAPTCHA v3, check score and action
            if (isset($result['score'])) {
                $score = floatval($result['score']);
                
                if ($score < $minScore) {
                    return [
                        'success' => false,
                        'error' => 'LOW_SCORE',
                        'message' => 'reCAPTCHA score too low',
                        'score' => $score,
                        'min_score' => $minScore
                    ];
                }
                
                // Verify action if provided
                if ($action && isset($result['action']) && $result['action'] !== $action) {
                    return [
                        'success' => false,
                        'error' => 'ACTION_MISMATCH',
                        'message' => 'reCAPTCHA action mismatch',
                        'expected' => $action,
                        'received' => $result['action']
                    ];
                }
                
                return [
                    'success' => true,
                    'score' => $score,
                    'action' => $result['action'] ?? null,
                    'challenge_ts' => $result['challenge_ts'] ?? null,
                    'hostname' => $result['hostname'] ?? null
                ];
            }
            
            // For reCAPTCHA v2
            return [
                'success' => true,
                'challenge_ts' => $result['challenge_ts'] ?? null,
                'hostname' => $result['hostname'] ?? null
            ];
            
        } catch (Exception $e) {
            error_log('reCAPTCHA verification error: ' . $e->getMessage());
            
            return [
                'success' => false,
                'error' => 'VERIFICATION_ERROR',
                'message' => 'reCAPTCHA verification error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Make verification request to Google
     */
    private function makeVerificationRequest($response, $remoteIp) {
        $postData = [
            'secret' => $this->secretKey,
            'response' => $response
        ];
        
        if ($remoteIp) {
            $postData['remoteip'] = $remoteIp;
        }
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/x-www-form-urlencoded',
                'content' => http_build_query($postData),
                'timeout' => 10
            ]
        ]);
        
        $response = file_get_contents(self::VERIFY_URL, false, $context);
        
        if ($response === false) {
            throw new Exception('Failed to connect to reCAPTCHA service');
        }
        
        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response from reCAPTCHA service');
        }
        
        return $result;
    }
    
    /**
     * Validate reCAPTCHA for complaint submission
     * 
     * @param string $response reCAPTCHA response
     * @param string $remoteIp Client IP
     * @return bool True if valid
     */
    public function validateComplaintSubmission($response, $remoteIp = null) {
        $result = $this->verify($response, $remoteIp, 'submit_complaint', self::SCORE_THRESHOLDS['medium_security']);
        
        if (!$result['success']) {
            $this->logFailedVerification('complaint_submission', $result, $remoteIp);
        }
        
        return $result['success'];
    }
    
    /**
     * Validate reCAPTCHA for login attempts
     * 
     * @param string $response reCAPTCHA response
     * @param string $remoteIp Client IP
     * @return bool True if valid
     */
    public function validateLogin($response, $remoteIp = null) {
        $result = $this->verify($response, $remoteIp, 'login', self::SCORE_THRESHOLDS['high_security']);
        
        if (!$result['success']) {
            $this->logFailedVerification('login', $result, $remoteIp);
        }
        
        return $result['success'];
    }
    
    /**
     * Validate reCAPTCHA for file uploads
     * 
     * @param string $response reCAPTCHA response
     * @param string $remoteIp Client IP
     * @return bool True if valid
     */
    public function validateFileUpload($response, $remoteIp = null) {
        $result = $this->verify($response, $remoteIp, 'file_upload', self::SCORE_THRESHOLDS['high_security']);
        
        if (!$result['success']) {
            $this->logFailedVerification('file_upload', $result, $remoteIp);
        }
        
        return $result['success'];
    }
    
    /**
     * Get reCAPTCHA site key for frontend
     * 
     * @return string Site key
     */
    public function getSiteKey() {
        return $this->siteKey;
    }
    
    /**
     * Check if reCAPTCHA is enabled
     * 
     * @return bool True if enabled
     */
    public function isEnabled() {
        return $this->enabled;
    }
    
    /**
     * Get reCAPTCHA configuration for frontend
     * 
     * @return array Configuration
     */
    public function getConfig() {
        return [
            'enabled' => $this->enabled,
            'site_key' => $this->siteKey,
            'version' => $_ENV['RECAPTCHA_VERSION'] ?? 'v3',
            'theme' => $_ENV['RECAPTCHA_THEME'] ?? 'light',
            'size' => $_ENV['RECAPTCHA_SIZE'] ?? 'normal'
        ];
    }
    
    /**
     * Generate reCAPTCHA HTML for v2
     * 
     * @param array $options Options for reCAPTCHA
     * @return string HTML code
     */
    public function generateHTML($options = []) {
        if (!$this->enabled) {
            return '<!-- reCAPTCHA is disabled -->';
        }
        
        $theme = $options['theme'] ?? 'light';
        $size = $options['size'] ?? 'normal';
        $callback = $options['callback'] ?? '';
        
        $html = '<div class="g-recaptcha" ';
        $html .= 'data-sitekey="' . htmlspecialchars($this->siteKey) . '" ';
        $html .= 'data-theme="' . htmlspecialchars($theme) . '" ';
        $html .= 'data-size="' . htmlspecialchars($size) . '"';
        
        if ($callback) {
            $html .= ' data-callback="' . htmlspecialchars($callback) . '"';
        }
        
        $html .= '></div>';
        
        return $html;
    }
    
    /**
     * Generate JavaScript for reCAPTCHA v3
     * 
     * @param string $action Action name
     * @param string $callback Callback function
     * @return string JavaScript code
     */
    public function generateV3Script($action, $callback = 'handleRecaptcha') {
        if (!$this->enabled) {
            return '// reCAPTCHA is disabled';
        }
        
        return "
        grecaptcha.ready(function() {
            grecaptcha.execute('{$this->siteKey}', {action: '{$action}'}).then(function(token) {
                {$callback}(token);
            });
        });
        ";
    }
    
    /**
     * Log failed verification attempts
     */
    private function logFailedVerification($context, $result, $remoteIp) {
        $logEntry = [
            'timestamp' => date('c'),
            'context' => $context,
            'ip' => $remoteIp ?: ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'error' => $result['error'] ?? 'unknown',
            'message' => $result['message'] ?? 'unknown',
            'score' => $result['score'] ?? null
        ];
        
        $logFile = __DIR__ . '/../../logs/recaptcha_failures.log';
        $logDir = dirname($logFile);
        
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        file_put_contents($logFile, json_encode($logEntry) . "\n", FILE_APPEND | LOCK_EX);
        
        // Also log to error log
        error_log('reCAPTCHA verification failed: ' . json_encode($logEntry));
    }
    
    /**
     * Get reCAPTCHA statistics
     * 
     * @param int $hours Hours to look back
     * @return array Statistics
     */
    public function getStatistics($hours = 24) {
        $logFile = __DIR__ . '/../../logs/recaptcha_failures.log';
        
        if (!file_exists($logFile)) {
            return [
                'total_failures' => 0,
                'failures_by_context' => [],
                'failures_by_error' => [],
                'failures_by_hour' => [],
                'top_failing_ips' => []
            ];
        }
        
        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $since = time() - ($hours * 3600);
        
        $stats = [
            'total_failures' => 0,
            'failures_by_context' => [],
            'failures_by_error' => [],
            'failures_by_hour' => [],
            'failures_by_ip' => []
        ];
        
        foreach ($lines as $line) {
            $entry = json_decode($line, true);
            if (!$entry || strtotime($entry['timestamp']) < $since) {
                continue;
            }
            
            $stats['total_failures']++;
            
            // By context
            $context = $entry['context'];
            $stats['failures_by_context'][$context] = ($stats['failures_by_context'][$context] ?? 0) + 1;
            
            // By error
            $error = $entry['error'];
            $stats['failures_by_error'][$error] = ($stats['failures_by_error'][$error] ?? 0) + 1;
            
            // By hour
            $hour = date('Y-m-d H:00', strtotime($entry['timestamp']));
            $stats['failures_by_hour'][$hour] = ($stats['failures_by_hour'][$hour] ?? 0) + 1;
            
            // By IP
            $ip = $entry['ip'];
            $stats['failures_by_ip'][$ip] = ($stats['failures_by_ip'][$ip] ?? 0) + 1;
        }
        
        // Sort top failing IPs
        arsort($stats['failures_by_ip']);
        $stats['top_failing_ips'] = array_slice($stats['failures_by_ip'], 0, 10, true);
        
        return $stats;
    }
    
    /**
     * Test reCAPTCHA configuration
     * 
     * @return array Test result
     */
    public function testConfiguration() {
        $result = [
            'enabled' => $this->enabled,
            'has_site_key' => !empty($this->siteKey),
            'has_secret_key' => !empty($this->secretKey),
            'connectivity' => false,
            'errors' => []
        ];
        
        if (!$this->enabled) {
            $result['errors'][] = 'reCAPTCHA is disabled';
            return $result;
        }
        
        if (empty($this->siteKey)) {
            $result['errors'][] = 'Site key is missing';
        }
        
        if (empty($this->secretKey)) {
            $result['errors'][] = 'Secret key is missing';
        }
        
        // Test connectivity
        try {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => 'Content-Type: application/x-www-form-urlencoded',
                    'content' => http_build_query([
                        'secret' => $this->secretKey,
                        'response' => 'test'
                    ]),
                    'timeout' => 5
                ]
            ]);
            
            $response = file_get_contents(self::VERIFY_URL, false, $context);
            
            if ($response !== false) {
                $result['connectivity'] = true;
                $decoded = json_decode($response, true);
                
                if (isset($decoded['error-codes']) && in_array('invalid-input-secret', $decoded['error-codes'])) {
                    $result['errors'][] = 'Invalid secret key';
                }
            } else {
                $result['errors'][] = 'Cannot connect to reCAPTCHA service';
            }
        } catch (Exception $e) {
            $result['errors'][] = 'Connectivity test failed: ' . $e->getMessage();
        }
        
        return $result;
    }
}