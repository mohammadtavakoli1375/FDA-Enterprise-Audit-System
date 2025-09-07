<?php
require_once __DIR__ . '/../utils/db.php';

class InspectionModel {
    private static $table = 'inspections';
    
    /**
     * Get all inspections
     */
    public static function getAll() {
        return Database::read(self::$table);
    }
    
    /**
     * Get inspection by ID
     */
    public static function getById($id) {
        return Database::find(self::$table, $id);
    }
    
    /**
     * Create new inspection
     */
    public static function create($data) {
        // Validate required fields
        $required = ['pharmacy_id', 'pharmacy_name', 'inspector_name', 'inspection_date'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                throw new Exception("Field $field is required");
            }
        }
        
        // Set default values
        $inspection = [
            'pharmacy_id' => $data['pharmacy_id'],
            'pharmacy_name' => $data['pharmacy_name'],
            'inspector_name' => $data['inspector_name'],
            'inspection_date' => $data['inspection_date'],
            'status' => $data['status'] ?? 'scheduled',
            'result' => $data['result'] ?? null,
            'score' => $data['score'] ?? null,
            'notes' => $data['notes'] ?? '',
            'form_data' => $data['form_data'] ?? null
        ];
        
        return Database::insert(self::$table, $inspection);
    }
    
    /**
     * Update inspection
     */
    public static function update($id, $data) {
        // Remove fields that shouldn't be updated directly
        unset($data['id'], $data['created_at']);
        
        return Database::update(self::$table, $id, $data);
    }
    
    /**
     * Delete inspection
     */
    public static function delete($id) {
        return Database::delete(self::$table, $id);
    }
    
    /**
     * Get inspections by pharmacy ID
     */
    public static function getByPharmacyId($pharmacyId) {
        return Database::where(self::$table, ['pharmacy_id' => $pharmacyId]);
    }
    
    /**
     * Get inspections by inspector name
     */
    public static function getByInspector($inspectorName) {
        return Database::where(self::$table, ['inspector_name' => $inspectorName]);
    }
    
    /**
     * Get inspections by status
     */
    public static function getByStatus($status) {
        return Database::where(self::$table, ['status' => $status]);
    }
    
    /**
     * Get inspections by date range
     */
    public static function getByDateRange($startDate, $endDate) {
        $inspections = Database::read(self::$table);
        
        return array_filter($inspections, function($inspection) use ($startDate, $endDate) {
            $inspectionDate = date('Y-m-d', strtotime($inspection['inspection_date']));
            return $inspectionDate >= $startDate && $inspectionDate <= $endDate;
        });
    }
    
    /**
     * Submit inspection form
     */
    public static function submitForm($id, $formData) {
        $inspection = self::getById($id);
        if (!$inspection) {
            throw new Exception("Inspection not found");
        }
        
        // Calculate score from form data
        $score = self::calculateScore($formData);
        $complianceStatus = self::determineComplianceStatus($score);
        
        $updates = [
            'form_data' => $formData,
            'score' => $score,
            'result' => $complianceStatus,
            'status' => 'completed'
        ];
        
        return Database::update(self::$table, $id, $updates);
    }
    
    /**
     * Calculate inspection score from form data
     */
    private static function calculateScore($formData) {
        $totalScore = 0;
        $maxScore = 0;
        
        // Facility conditions (25 points)
        if (isset($formData['facility_conditions'])) {
            $facilityScore = self::calculateFacilityScore($formData['facility_conditions']);
            $totalScore += $facilityScore;
            $maxScore += 25;
        }
        
        // Staff compliance (25 points)
        if (isset($formData['staff_compliance'])) {
            $staffScore = self::calculateStaffScore($formData['staff_compliance']);
            $totalScore += $staffScore;
            $maxScore += 25;
        }
        
        // Inventory management (25 points)
        if (isset($formData['inventory_management'])) {
            $inventoryScore = self::calculateInventoryScore($formData['inventory_management']);
            $totalScore += $inventoryScore;
            $maxScore += 25;
        }
        
        // Documentation (25 points)
        if (isset($formData['documentation'])) {
            $documentationScore = self::calculateDocumentationScore($formData['documentation']);
            $totalScore += $documentationScore;
            $maxScore += 25;
        }
        
        return $maxScore > 0 ? round(($totalScore / $maxScore) * 100) : 0;
    }
    
    private static function calculateFacilityScore($facility) {
        $score = 0;
        
        // Cleanliness (0-7 points)
        switch ($facility['cleanliness'] ?? '') {
            case 'excellent': $score += 7; break;
            case 'good': $score += 5; break;
            case 'fair': $score += 3; break;
            case 'poor': $score += 0; break;
        }
        
        // Temperature control (0-5 points)
        if (!empty($facility['temperature_control'])) $score += 5;
        
        // Lighting (0-4 points)
        if (($facility['lighting'] ?? '') === 'adequate') $score += 4;
        
        // Ventilation (0-4 points)
        if (($facility['ventilation'] ?? '') === 'adequate') $score += 4;
        
        // Security measures (0-5 points)
        if (!empty($facility['security_measures'])) $score += 5;
        
        return $score;
    }
    
    private static function calculateStaffScore($staff) {
        $score = 0;
        
        // Qualified pharmacist (0-8 points)
        if (!empty($staff['qualified_pharmacist'])) $score += 8;
        
        // Staff training (0-6 points)
        switch ($staff['staff_training'] ?? '') {
            case 'excellent': $score += 6; break;
            case 'good': $score += 4; break;
            case 'needs_improvement': $score += 2; break;
        }
        
        // Uniform compliance (0-5 points)
        if (!empty($staff['uniform_compliance'])) $score += 5;
        
        // Hygiene practices (0-6 points)
        switch ($staff['hygiene_practices'] ?? '') {
            case 'excellent': $score += 6; break;
            case 'good': $score += 4; break;
            case 'fair': $score += 2; break;
            case 'poor': $score += 0; break;
        }
        
        return $score;
    }
    
    private static function calculateInventoryScore($inventory) {
        $score = 0;
        
        // Proper storage (0-7 points)
        if (!empty($inventory['proper_storage'])) $score += 7;
        
        // Expiry date monitoring (0-6 points)
        if (!empty($inventory['expiry_date_monitoring'])) $score += 6;
        
        // Inventory records (0-6 points)
        switch ($inventory['inventory_records'] ?? '') {
            case 'complete': $score += 6; break;
            case 'incomplete': $score += 3; break;
            case 'missing': $score += 0; break;
        }
        
        // Controlled substances (0-6 points)
        if (!empty($inventory['controlled_substances'])) $score += 6;
        
        return $score;
    }
    
    private static function calculateDocumentationScore($documentation) {
        $score = 0;
        
        // Prescription records (0-8 points)
        if (!empty($documentation['prescription_records'])) $score += 8;
        
        // Dispensing logs (0-8 points)
        if (!empty($documentation['dispensing_logs'])) $score += 8;
        
        // Regulatory compliance (0-9 points)
        switch ($documentation['regulatory_compliance'] ?? '') {
            case 'compliant': $score += 9; break;
            case 'minor_issues': $score += 5; break;
            case 'major_issues': $score += 2; break;
        }
        
        return $score;
    }
    
    /**
     * Determine compliance status based on score
     */
    private static function determineComplianceStatus($score) {
        if ($score >= 80) return 'passed';
        if ($score >= 60) return 'conditional';
        return 'failed';
    }
    
    /**
     * Get inspection statistics
     */
    public static function getStats() {
        $inspections = Database::read(self::$table);
        
        $stats = [
            'total' => count($inspections),
            'scheduled' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'passed' => 0,
            'failed' => 0,
            'conditional' => 0,
            'average_score' => 0
        ];
        
        $totalScore = 0;
        $scoredInspections = 0;
        
        foreach ($inspections as $inspection) {
            // Count by status
            $status = $inspection['status'] ?? 'scheduled';
            if (isset($stats[$status])) {
                $stats[$status]++;
            }
            
            // Count by result
            $result = $inspection['result'] ?? null;
            if ($result && isset($stats[$result])) {
                $stats[$result]++;
            }
            
            // Calculate average score
            if (isset($inspection['score']) && is_numeric($inspection['score'])) {
                $totalScore += $inspection['score'];
                $scoredInspections++;
            }
        }
        
        if ($scoredInspections > 0) {
            $stats['average_score'] = round($totalScore / $scoredInspections, 2);
        }
        
        return $stats;
    }
}

?>