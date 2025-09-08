<?php
/**
 * Tracking Helper
 * تولید کد رهگیری یکتا برای شکایات
 */

class Tracking {
    
    /**
     * Generate unique tracking code in format FD-XXXXXXXX
     * 
     * @return string Tracking code in format FD-XXXXXXXX (hex upper)
     */
    public static function generate() {
        // Generate 8 random hex characters (uppercase)
        $hexCode = strtoupper(bin2hex(random_bytes(4)));
        
        return 'FD-' . $hexCode;
    }
    
    /**
     * Validate tracking code format
     * 
     * @param string $trackingCode
     * @return bool
     */
    public static function isValid($trackingCode) {
        return preg_match('/^FD-[A-F0-9]{8}$/', $trackingCode) === 1;
    }
    
    /**
     * Generate unique tracking code with collision check
     * 
     * @param callable $existsCallback Function to check if code already exists
     * @param int $maxAttempts Maximum attempts to generate unique code
     * @return string Unique tracking code
     * @throws Exception If unable to generate unique code after max attempts
     */
    public static function generateUnique($existsCallback = null, $maxAttempts = 10) {
        $attempts = 0;
        
        do {
            $trackingCode = self::generate();
            $attempts++;
            
            // If no callback provided, assume it's unique
            if ($existsCallback === null) {
                return $trackingCode;
            }
            
            // Check if code already exists
            if (!$existsCallback($trackingCode)) {
                return $trackingCode;
            }
            
        } while ($attempts < $maxAttempts);
        
        throw new Exception('Unable to generate unique tracking code after ' . $maxAttempts . ' attempts');
    }
    
    /**
     * Extract hex part from tracking code
     * 
     * @param string $trackingCode
     * @return string|null Hex part or null if invalid format
     */
    public static function getHexPart($trackingCode) {
        if (!self::isValid($trackingCode)) {
            return null;
        }
        
        return substr($trackingCode, 3); // Remove 'FD-' prefix
    }
    
    /**
     * Generate tracking code with timestamp prefix (for sorting)
     * 
     * @return string Tracking code with timestamp info
     */
    public static function generateWithTimestamp() {
        // Use first 2 bytes for timestamp (year + day of year)
        $year = date('y'); // 2-digit year
        $dayOfYear = date('z'); // Day of year (0-365)
        
        // Convert to hex
        $yearHex = str_pad(dechex($year), 2, '0', STR_PAD_LEFT);
        $dayHex = str_pad(dechex($dayOfYear), 3, '0', STR_PAD_LEFT);
        
        // Generate 3 random hex characters
        $randomHex = strtoupper(bin2hex(random_bytes(2)));
        $randomHex = substr($randomHex, 0, 3);
        
        $hexCode = strtoupper($yearHex . $dayHex . $randomHex);
        
        return 'FD-' . $hexCode;
    }
}