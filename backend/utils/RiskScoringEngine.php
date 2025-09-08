<?php
/**
 * Risk Scoring Engine
 * موتور امتیازدهی ریسک برای ارزیابی خطرات
 */

class RiskScoringEngine {
    private $riskFactors;
    private $weights;
    private $thresholds;
    
    public function __construct() {
        $this->initializeRiskFactors();
        $this->initializeWeights();
        $this->initializeThresholds();
    }
    
    /**
     * Initialize risk factors and their scoring criteria
     */
    private function initializeRiskFactors() {
        $this->riskFactors = [
            // Pharmacy Risk Factors
            'pharmacy' => [
                'license_status' => [
                    'active' => 0,
                    'suspended' => 50,
                    'revoked' => 100,
                    'expired' => 30
                ],
                'inspection_history' => [
                    'no_violations' => 0,
                    'minor_violations' => 20,
                    'major_violations' => 60,
                    'critical_violations' => 100
                ],
                'complaint_frequency' => [
                    'none' => 0,
                    'low' => 15,
                    'medium' => 40,
                    'high' => 80,
                    'very_high' => 100
                ],
                'capa_compliance' => [
                    'excellent' => 0,
                    'good' => 10,
                    'fair' => 30,
                    'poor' => 70,
                    'very_poor' => 100
                ],
                'location_risk' => [
                    'low_risk_area' => 0,
                    'medium_risk_area' => 25,
                    'high_risk_area' => 60
                ]
            ],
            
            // CAPA Risk Factors
            'capa' => [
                'severity' => [
                    'low' => 10,
                    'medium' => 30,
                    'high' => 70,
                    'critical' => 100
                ],
                'overdue_status' => [
                    'on_time' => 0,
                    'approaching_due' => 20,
                    'overdue_1_7_days' => 40,
                    'overdue_8_30_days' => 70,
                    'overdue_over_30_days' => 100
                ],
                'complexity' => [
                    'simple' => 5,
                    'moderate' => 20,
                    'complex' => 50,
                    'very_complex' => 80
                ],
                'recurrence' => [
                    'first_occurrence' => 0,
                    'second_occurrence' => 30,
                    'third_occurrence' => 60,
                    'multiple_occurrences' => 100
                ]
            ],
            
            // Inspection Risk Factors
            'inspection' => [
                'findings_severity' => [
                    'no_findings' => 0,
                    'minor_findings' => 20,
                    'major_findings' => 60,
                    'critical_findings' => 100
                ],
                'follow_up_required' => [
                    'no' => 0,
                    'yes' => 40
                ],
                'inspector_confidence' => [
                    'high' => 0,
                    'medium' => 20,
                    'low' => 50
                ]
            ],
            
            // Complaint Risk Factors
            'complaint' => [
                'severity' => [
                    'minor' => 10,
                    'moderate' => 30,
                    'serious' => 70,
                    'life_threatening' => 100
                ],
                'verification_status' => [
                    'verified' => 0,
                    'partially_verified' => 30,
                    'unverified' => 60,
                    'false' => -20
                ],
                'media_attention' => [
                    'none' => 0,
                    'local' => 30,
                    'national' => 70,
                    'international' => 100
                ]
            ]
        ];
    }
    
    /**
     * Initialize weights for different risk categories
     */
    private function initializeWeights() {
        $this->weights = [
            'pharmacy' => [
                'license_status' => 0.25,
                'inspection_history' => 0.30,
                'complaint_frequency' => 0.20,
                'capa_compliance' => 0.15,
                'location_risk' => 0.10
            ],
            'capa' => [
                'severity' => 0.40,
                'overdue_status' => 0.30,
                'complexity' => 0.20,
                'recurrence' => 0.10
            ],
            'inspection' => [
                'findings_severity' => 0.60,
                'follow_up_required' => 0.25,
                'inspector_confidence' => 0.15
            ],
            'complaint' => [
                'severity' => 0.50,
                'verification_status' => 0.30,
                'media_attention' => 0.20
            ]
        ];
    }
    
    /**
     * Initialize risk thresholds
     */
    private function initializeThresholds() {
        $this->thresholds = [
            'low' => 25,
            'medium' => 50,
            'high' => 75,
            'critical' => 90
        ];
    }
    
    /**
     * Calculate pharmacy risk score
     */
    public function calculatePharmacyRisk($pharmacyId) {
        $pharmacy = Database::find('pharmacies', $pharmacyId);
        if (!$pharmacy) {
            throw new Exception('Pharmacy not found');
        }
        
        $riskData = $this->gatherPharmacyRiskData($pharmacyId);
        $score = $this->calculateWeightedScore('pharmacy', $riskData);
        
        $riskLevel = $this->determineRiskLevel($score);
        
        // Store risk assessment
        $this->storeRiskAssessment('pharmacy', $pharmacyId, $score, $riskLevel, $riskData);
        
        return [
            'pharmacy_id' => $pharmacyId,
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'risk_factors' => $riskData,
            'recommendations' => $this->generateRecommendations('pharmacy', $riskLevel, $riskData),
            'calculated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Calculate CAPA risk score
     */
    public function calculateCAPARisk($capaId) {
        $capa = Database::find('capas', $capaId);
        if (!$capa) {
            throw new Exception('CAPA not found');
        }
        
        $riskData = $this->gatherCAPARiskData($capaId);
        $score = $this->calculateWeightedScore('capa', $riskData);
        
        $riskLevel = $this->determineRiskLevel($score);
        
        // Store risk assessment
        $this->storeRiskAssessment('capa', $capaId, $score, $riskLevel, $riskData);
        
        return [
            'capa_id' => $capaId,
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'risk_factors' => $riskData,
            'recommendations' => $this->generateRecommendations('capa', $riskLevel, $riskData),
            'calculated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Calculate inspection risk score
     */
    public function calculateInspectionRisk($inspectionId) {
        $inspection = Database::find('inspections', $inspectionId);
        if (!$inspection) {
            throw new Exception('Inspection not found');
        }
        
        $riskData = $this->gatherInspectionRiskData($inspectionId);
        $score = $this->calculateWeightedScore('inspection', $riskData);
        
        $riskLevel = $this->determineRiskLevel($score);
        
        // Store risk assessment
        $this->storeRiskAssessment('inspection', $inspectionId, $score, $riskLevel, $riskData);
        
        return [
            'inspection_id' => $inspectionId,
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'risk_factors' => $riskData,
            'recommendations' => $this->generateRecommendations('inspection', $riskLevel, $riskData),
            'calculated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Calculate complaint risk score
     */
    public function calculateComplaintRisk($complaintId) {
        $complaint = Database::find('complaints', $complaintId);
        if (!$complaint) {
            throw new Exception('Complaint not found');
        }
        
        $riskData = $this->gatherComplaintRiskData($complaintId);
        $score = $this->calculateWeightedScore('complaint', $riskData);
        
        $riskLevel = $this->determineRiskLevel($score);
        
        // Store risk assessment
        $this->storeRiskAssessment('complaint', $complaintId, $score, $riskLevel, $riskData);
        
        return [
            'complaint_id' => $complaintId,
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'risk_factors' => $riskData,
            'recommendations' => $this->generateRecommendations('complaint', $riskLevel, $riskData),
            'calculated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Gather pharmacy risk data
     */
    private function gatherPharmacyRiskData($pharmacyId) {
        $pharmacy = Database::find('pharmacies', $pharmacyId);
        
        // License status
        $licenseStatus = $this->evaluateLicenseStatus($pharmacy);
        
        // Inspection history
        $inspectionHistory = $this->evaluateInspectionHistory($pharmacyId);
        
        // Complaint frequency
        $complaintFrequency = $this->evaluateComplaintFrequency($pharmacyId);
        
        // CAPA compliance
        $capaCompliance = $this->evaluateCAPACompliance($pharmacyId);
        
        // Location risk
        $locationRisk = $this->evaluateLocationRisk($pharmacy);
        
        return [
            'license_status' => $licenseStatus,
            'inspection_history' => $inspectionHistory,
            'complaint_frequency' => $complaintFrequency,
            'capa_compliance' => $capaCompliance,
            'location_risk' => $locationRisk
        ];
    }
    
    /**
     * Gather CAPA risk data
     */
    private function gatherCAPARiskData($capaId) {
        $capa = Database::find('capas', $capaId);
        
        // Severity
        $severity = $capa['priority'] ?? 'medium';
        
        // Overdue status
        $overdueStatus = $this->evaluateOverdueStatus($capa);
        
        // Complexity
        $complexity = $this->evaluateComplexity($capa);
        
        // Recurrence
        $recurrence = $this->evaluateRecurrence($capa);
        
        return [
            'severity' => $severity,
            'overdue_status' => $overdueStatus,
            'complexity' => $complexity,
            'recurrence' => $recurrence
        ];
    }
    
    /**
     * Gather inspection risk data
     */
    private function gatherInspectionRiskData($inspectionId) {
        $inspection = Database::find('inspections', $inspectionId);
        
        // Findings severity
        $findingsSeverity = $this->evaluateFindingsSeverity($inspectionId);
        
        // Follow-up required
        $followUpRequired = $inspection['follow_up_required'] ? 'yes' : 'no';
        
        // Inspector confidence
        $inspectorConfidence = $inspection['inspector_confidence'] ?? 'medium';
        
        return [
            'findings_severity' => $findingsSeverity,
            'follow_up_required' => $followUpRequired,
            'inspector_confidence' => $inspectorConfidence
        ];
    }
    
    /**
     * Gather complaint risk data
     */
    private function gatherComplaintRiskData($complaintId) {
        $complaint = Database::find('complaints', $complaintId);
        
        // Severity
        $severity = $complaint['severity'] ?? 'minor';
        
        // Verification status
        $verificationStatus = $complaint['verification_status'] ?? 'unverified';
        
        // Media attention
        $mediaAttention = $this->evaluateMediaAttention($complaintId);
        
        return [
            'severity' => $severity,
            'verification_status' => $verificationStatus,
            'media_attention' => $mediaAttention
        ];
    }
    
    /**
     * Calculate weighted score
     */
    private function calculateWeightedScore($category, $riskData) {
        $totalScore = 0;
        $totalWeight = 0;
        
        foreach ($riskData as $factor => $value) {
            if (isset($this->riskFactors[$category][$factor][$value])) {
                $factorScore = $this->riskFactors[$category][$factor][$value];
                $weight = $this->weights[$category][$factor];
                
                $totalScore += $factorScore * $weight;
                $totalWeight += $weight;
            }
        }
        
        return $totalWeight > 0 ? round($totalScore / $totalWeight, 2) : 0;
    }
    
    /**
     * Determine risk level based on score
     */
    private function determineRiskLevel($score) {
        if ($score >= $this->thresholds['critical']) {
            return 'critical';
        } elseif ($score >= $this->thresholds['high']) {
            return 'high';
        } elseif ($score >= $this->thresholds['medium']) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Store risk assessment in database
     */
    private function storeRiskAssessment($entityType, $entityId, $score, $riskLevel, $riskData) {
        $assessmentData = [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'risk_factors' => json_encode($riskData),
            'calculated_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+30 days')) // Risk assessments expire after 30 days
        ];
        
        // Check if assessment already exists
        $existing = Database::queryOne("
            SELECT id FROM risk_assessments 
            WHERE entity_type = :entity_type AND entity_id = :entity_id
            ORDER BY calculated_at DESC LIMIT 1
        ", [
            'entity_type' => $entityType,
            'entity_id' => $entityId
        ]);
        
        if ($existing) {
            return Database::update('risk_assessments', $existing['id'], $assessmentData);
        } else {
            return Database::insert('risk_assessments', $assessmentData);
        }
    }
    
    /**
     * Generate recommendations based on risk assessment
     */
    private function generateRecommendations($entityType, $riskLevel, $riskData) {
        $recommendations = [];
        
        switch ($entityType) {
            case 'pharmacy':
                $recommendations = $this->generatePharmacyRecommendations($riskLevel, $riskData);
                break;
            case 'capa':
                $recommendations = $this->generateCAPARecommendations($riskLevel, $riskData);
                break;
            case 'inspection':
                $recommendations = $this->generateInspectionRecommendations($riskLevel, $riskData);
                break;
            case 'complaint':
                $recommendations = $this->generateComplaintRecommendations($riskLevel, $riskData);
                break;
        }
        
        return $recommendations;
    }
    
    /**
     * Generate pharmacy-specific recommendations
     */
    private function generatePharmacyRecommendations($riskLevel, $riskData) {
        $recommendations = [];
        
        if ($riskLevel === 'critical' || $riskLevel === 'high') {
            $recommendations[] = 'برنامه‌ریزی بازرسی فوری';
            $recommendations[] = 'بررسی وضعیت مجوزها';
        }
        
        if ($riskData['inspection_history'] === 'critical_violations') {
            $recommendations[] = 'پیگیری اقدامات اصلاحی قبلی';
        }
        
        if ($riskData['complaint_frequency'] === 'high' || $riskData['complaint_frequency'] === 'very_high') {
            $recommendations[] = 'تحلیل عمیق شکایات';
            $recommendations[] = 'برنامه آموزشی برای پرسنل';
        }
        
        if ($riskData['capa_compliance'] === 'poor' || $riskData['capa_compliance'] === 'very_poor') {
            $recommendations[] = 'بازنگری فرآیند CAPA';
            $recommendations[] = 'تعیین مهلت‌های جدید برای اقدامات';
        }
        
        return $recommendations;
    }
    
    /**
     * Generate CAPA-specific recommendations
     */
    private function generateCAPARecommendations($riskLevel, $riskData) {
        $recommendations = [];
        
        if ($riskData['overdue_status'] !== 'on_time') {
            $recommendations[] = 'تسریع در اجرای اقدامات';
            $recommendations[] = 'بازنگری منابع تخصیص یافته';
        }
        
        if ($riskData['severity'] === 'critical' || $riskData['severity'] === 'high') {
            $recommendations[] = 'نظارت مستمر بر پیشرفت';
            $recommendations[] = 'گزارش‌دهی هفتگی';
        }
        
        if ($riskData['recurrence'] === 'multiple_occurrences') {
            $recommendations[] = 'تحلیل ریشه‌ای عمیق‌تر';
            $recommendations[] = 'بازنگری فرآیندهای پیشگیری';
        }
        
        return $recommendations;
    }
    
    /**
     * Generate inspection-specific recommendations
     */
    private function generateInspectionRecommendations($riskLevel, $riskData) {
        $recommendations = [];
        
        if ($riskData['findings_severity'] === 'critical_findings') {
            $recommendations[] = 'اقدام فوری برای رفع نواقص';
            $recommendations[] = 'بازرسی مجدد در کوتاه‌ترین زمان';
        }
        
        if ($riskData['follow_up_required'] === 'yes') {
            $recommendations[] = 'برنامه‌ریزی بازرسی پیگیری';
        }
        
        if ($riskData['inspector_confidence'] === 'low') {
            $recommendations[] = 'بررسی مجدد توسط بازرس ارشد';
            $recommendations[] = 'جمع‌آوری مدارک بیشتر';
        }
        
        return $recommendations;
    }
    
    /**
     * Generate complaint-specific recommendations
     */
    private function generateComplaintRecommendations($riskLevel, $riskData) {
        $recommendations = [];
        
        if ($riskData['severity'] === 'life_threatening') {
            $recommendations[] = 'بررسی فوری و اقدام اضطراری';
            $recommendations[] = 'هماهنگی با مراجع بهداشتی';
        }
        
        if ($riskData['verification_status'] === 'unverified') {
            $recommendations[] = 'تحقیق و بررسی دقیق';
            $recommendations[] = 'جمع‌آوری شواهد';
        }
        
        if ($riskData['media_attention'] !== 'none') {
            $recommendations[] = 'آماده‌سازی بیانیه رسمی';
            $recommendations[] = 'هماهنگی با روابط عمومی';
        }
        
        return $recommendations;
    }
    
    /**
     * Get risk trends for entity
     */
    public function getRiskTrends($entityType, $entityId, $days = 90) {
        $trends = Database::query("
            SELECT 
                risk_score,
                risk_level,
                calculated_at,
                DATE(calculated_at) as assessment_date
            FROM risk_assessments 
            WHERE entity_type = :entity_type 
              AND entity_id = :entity_id
              AND calculated_at >= :since
            ORDER BY calculated_at ASC
        ", [
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'since' => date('Y-m-d H:i:s', strtotime("-{$days} days"))
        ]);
        
        return $trends;
    }
    
    /**
     * Get high-risk entities
     */
    public function getHighRiskEntities($entityType = null, $limit = 50) {
        $conditions = [];
        $params = ['limit' => $limit];
        
        if ($entityType) {
            $conditions[] = 'entity_type = :entity_type';
            $params['entity_type'] = $entityType;
        }
        
        $conditions[] = 'risk_level IN (\'high\', \'critical\')';
        $conditions[] = 'expires_at > CURRENT_TIMESTAMP';
        
        $whereClause = 'WHERE ' . implode(' AND ', $conditions);
        
        return Database::query("
            SELECT 
                ra.*,
                CASE ra.entity_type
                    WHEN 'pharmacy' THEN p.name
                    WHEN 'capa' THEN c.title
                    WHEN 'inspection' THEN 'Inspection #' || i.id
                    WHEN 'complaint' THEN 'Complaint #' || comp.id
                END as entity_name
            FROM risk_assessments ra
            LEFT JOIN pharmacies p ON ra.entity_type = 'pharmacy' AND ra.entity_id = p.id
            LEFT JOIN capas c ON ra.entity_type = 'capa' AND ra.entity_id = c.id
            LEFT JOIN inspections i ON ra.entity_type = 'inspection' AND ra.entity_id = i.id
            LEFT JOIN complaints comp ON ra.entity_type = 'complaint' AND ra.entity_id = comp.id
            {$whereClause}
            ORDER BY 
                CASE ra.risk_level
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END,
                ra.risk_score DESC,
                ra.calculated_at DESC
            LIMIT :limit
        ", $params);
    }
    
    /**
     * Get risk statistics
     */
    public function getRiskStatistics($entityType = null) {
        $conditions = [];
        $params = [];
        
        if ($entityType) {
            $conditions[] = 'entity_type = :entity_type';
            $params['entity_type'] = $entityType;
        }
        
        $conditions[] = 'expires_at > CURRENT_TIMESTAMP';
        
        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
        
        return Database::queryOne("
            SELECT 
                COUNT(*) as total_assessments,
                AVG(risk_score) as average_score,
                COUNT(*) FILTER (WHERE risk_level = 'low') as low_risk_count,
                COUNT(*) FILTER (WHERE risk_level = 'medium') as medium_risk_count,
                COUNT(*) FILTER (WHERE risk_level = 'high') as high_risk_count,
                COUNT(*) FILTER (WHERE risk_level = 'critical') as critical_risk_count,
                MAX(calculated_at) as last_assessment
            FROM risk_assessments
            {$whereClause}
        ", $params);
    }
    
    /**
     * Helper methods for risk evaluation
     */
    
    private function evaluateLicenseStatus($pharmacy) {
        $licenseExpiry = $pharmacy['license_expiry'] ?? null;
        
        if (!$licenseExpiry) {
            return 'expired';
        }
        
        $expiryDate = strtotime($licenseExpiry);
        $now = time();
        
        if ($expiryDate < $now) {
            return 'expired';
        } elseif ($expiryDate < strtotime('+30 days')) {
            return 'expiring_soon';
        } else {
            return 'active';
        }
    }
    
    private function evaluateInspectionHistory($pharmacyId) {
        $recentInspections = Database::query("
            SELECT severity FROM violations v
            JOIN inspections i ON v.inspection_id = i.id
            WHERE i.pharmacy_id = :pharmacy_id
              AND i.inspection_date >= :since
            ORDER BY i.inspection_date DESC
        ", [
            'pharmacy_id' => $pharmacyId,
            'since' => date('Y-m-d', strtotime('-2 years'))
        ]);
        
        if (empty($recentInspections)) {
            return 'no_violations';
        }
        
        $criticalCount = 0;
        $majorCount = 0;
        
        foreach ($recentInspections as $inspection) {
            if ($inspection['severity'] === 'critical') {
                $criticalCount++;
            } elseif ($inspection['severity'] === 'major') {
                $majorCount++;
            }
        }
        
        if ($criticalCount > 0) {
            return 'critical_violations';
        } elseif ($majorCount > 2) {
            return 'major_violations';
        } elseif ($majorCount > 0) {
            return 'minor_violations';
        } else {
            return 'no_violations';
        }
    }
    
    private function evaluateComplaintFrequency($pharmacyId) {
        $complaintCount = Database::count('complaints', [
            'pharmacy_id' => $pharmacyId,
            'created_at >=' => date('Y-m-d', strtotime('-1 year'))
        ]);
        
        if ($complaintCount === 0) {
            return 'none';
        } elseif ($complaintCount <= 2) {
            return 'low';
        } elseif ($complaintCount <= 5) {
            return 'medium';
        } elseif ($complaintCount <= 10) {
            return 'high';
        } else {
            return 'very_high';
        }
    }
    
    private function evaluateCAPACompliance($pharmacyId) {
        $capas = Database::query("
            SELECT status, due_date FROM capas
            WHERE pharmacy_id = :pharmacy_id
              AND created_at >= :since
        ", [
            'pharmacy_id' => $pharmacyId,
            'since' => date('Y-m-d', strtotime('-1 year'))
        ]);
        
        if (empty($capas)) {
            return 'excellent';
        }
        
        $totalCapas = count($capas);
        $completedOnTime = 0;
        $overdue = 0;
        
        foreach ($capas as $capa) {
            if ($capa['status'] === 'closed') {
                $completedOnTime++;
            } elseif ($capa['due_date'] && strtotime($capa['due_date']) < time()) {
                $overdue++;
            }
        }
        
        $complianceRate = $completedOnTime / $totalCapas;
        
        if ($complianceRate >= 0.9) {
            return 'excellent';
        } elseif ($complianceRate >= 0.7) {
            return 'good';
        } elseif ($complianceRate >= 0.5) {
            return 'fair';
        } elseif ($complianceRate >= 0.3) {
            return 'poor';
        } else {
            return 'very_poor';
        }
    }
    
    private function evaluateLocationRisk($pharmacy) {
        // This would typically integrate with external data sources
        // For now, return a default value
        return 'low_risk_area';
    }
    
    private function evaluateOverdueStatus($capa) {
        if ($capa['status'] === 'closed') {
            return 'on_time';
        }
        
        $dueDate = $capa['due_date'] ?? null;
        if (!$dueDate) {
            return 'on_time';
        }
        
        $dueDateTimestamp = strtotime($dueDate);
        $now = time();
        $daysDiff = ($now - $dueDateTimestamp) / (24 * 3600);
        
        if ($daysDiff < -7) {
            return 'on_time';
        } elseif ($daysDiff < 0) {
            return 'approaching_due';
        } elseif ($daysDiff <= 7) {
            return 'overdue_1_7_days';
        } elseif ($daysDiff <= 30) {
            return 'overdue_8_30_days';
        } else {
            return 'overdue_over_30_days';
        }
    }
    
    private function evaluateComplexity($capa) {
        // Evaluate based on description length, number of activities, etc.
        $description = $capa['description'] ?? '';
        $descriptionLength = strlen($description);
        
        if ($descriptionLength < 100) {
            return 'simple';
        } elseif ($descriptionLength < 300) {
            return 'moderate';
        } elseif ($descriptionLength < 600) {
            return 'complex';
        } else {
            return 'very_complex';
        }
    }
    
    private function evaluateRecurrence($capa) {
        // Check for similar CAPAs in the same pharmacy
        $similarCapas = Database::count('capas', [
            'pharmacy_id' => $capa['pharmacy_id'],
            'type' => $capa['type'],
            'created_at <' => $capa['created_at']
        ]);
        
        if ($similarCapas === 0) {
            return 'first_occurrence';
        } elseif ($similarCapas === 1) {
            return 'second_occurrence';
        } elseif ($similarCapas === 2) {
            return 'third_occurrence';
        } else {
            return 'multiple_occurrences';
        }
    }
    
    private function evaluateFindingsSeverity($inspectionId) {
        $violations = Database::query("
            SELECT severity FROM violations
            WHERE inspection_id = :inspection_id
        ", ['inspection_id' => $inspectionId]);
        
        if (empty($violations)) {
            return 'no_findings';
        }
        
        $hasCritical = false;
        $hasMajor = false;
        
        foreach ($violations as $violation) {
            if ($violation['severity'] === 'critical') {
                $hasCritical = true;
            } elseif ($violation['severity'] === 'major') {
                $hasMajor = true;
            }
        }
        
        if ($hasCritical) {
            return 'critical_findings';
        } elseif ($hasMajor) {
            return 'major_findings';
        } else {
            return 'minor_findings';
        }
    }
    
    private function evaluateMediaAttention($complaintId) {
        // This would typically check news sources, social media, etc.
        // For now, return a default value
        return 'none';
    }
}

?>