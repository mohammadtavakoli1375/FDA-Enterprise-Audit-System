<?php

/**
 * کلاس تشخیص ناهنجاری و الگوهای مشکوک
 * Anomaly Detection for FDA System
 */
class AnomalyDetection {
    
    private $db;
    private $alertThresholds;
    private $patterns;
    
    public function __construct() {
        require_once __DIR__ . '/../models/JsonDatabase.php';
        $this->db = new JsonDatabase();
        
        // تنظیم آستانه‌های هشدار
        $this->alertThresholds = [
            'inspection_score_drop' => 20, // کاهش 20 امتیازی در نمره بازرسی
            'complaint_frequency' => 5,    // بیش از 5 شکایت در ماه
            'violation_pattern' => 3,      // 3 تخلف مشابه در 6 ماه
            'license_expiry_days' => 30,   // انقضای مجوز در 30 روز آینده
            'inspection_overdue_days' => 90, // عدم بازرسی بیش از 90 روز
            'price_deviation' => 15,       // انحراف قیمت بیش از 15 درصد
            'stock_shortage_frequency' => 10 // کمبود دارو بیش از 10 بار در ماه
        ];
        
        // الگوهای مشکوک
        $this->patterns = [
            'suspicious_timing' => [
                'late_night_activities' => [22, 6], // فعالیت بین 22 تا 6
                'weekend_operations' => ['friday', 'saturday']
            ],
            'behavioral_anomalies' => [
                'rapid_license_changes',
                'frequent_staff_turnover',
                'unusual_drug_requests'
            ],
            'financial_irregularities' => [
                'price_manipulation',
                'insurance_fraud_indicators',
                'tax_evasion_patterns'
            ]
        ];
    }
    
    /**
     * تحلیل کلی سیستم برای یافتن ناهنجاری‌ها
     */
    public function analyzeSystemAnomalies() {
        $anomalies = [];
        
        // تحلیل داروخانه‌ها
        $pharmacyAnomalies = $this->analyzePharmacyAnomalies();
        if (!empty($pharmacyAnomalies)) {
            $anomalies['pharmacies'] = $pharmacyAnomalies;
        }
        
        // تحلیل بازرسی‌ها
        $inspectionAnomalies = $this->analyzeInspectionAnomalies();
        if (!empty($inspectionAnomalies)) {
            $anomalies['inspections'] = $inspectionAnomalies;
        }
        
        // تحلیل شکایات
        $complaintAnomalies = $this->analyzeComplaintAnomalies();
        if (!empty($complaintAnomalies)) {
            $anomalies['complaints'] = $complaintAnomalies;
        }
        
        // تحلیل الگوهای زمانی
        $temporalAnomalies = $this->analyzeTemporalPatterns();
        if (!empty($temporalAnomalies)) {
            $anomalies['temporal_patterns'] = $temporalAnomalies;
        }
        
        // محاسبه امتیاز ریسک کلی
        $riskScore = $this->calculateOverallRiskScore($anomalies);
        
        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'overall_risk_score' => $riskScore,
            'risk_level' => $this->getRiskLevel($riskScore),
            'anomalies' => $anomalies,
            'recommendations' => $this->generateRecommendations($anomalies)
        ];
    }
    
    /**
     * تحلیل ناهنجاری‌های داروخانه‌ها
     */
    private function analyzePharmacyAnomalies() {
        $pharmacies = $this->db->read('pharmacies');
        $anomalies = [];
        
        foreach ($pharmacies as $pharmacy) {
            $pharmacyAnomalies = [];
            
            // بررسی کاهش نمره بازرسی
            $scoreAnomaly = $this->checkInspectionScoreDrop($pharmacy['id']);
            if ($scoreAnomaly) {
                $pharmacyAnomalies[] = $scoreAnomaly;
            }
            
            // بررسی فراوانی شکایات
            $complaintAnomaly = $this->checkComplaintFrequency($pharmacy['id']);
            if ($complaintAnomaly) {
                $pharmacyAnomalies[] = $complaintAnomaly;
            }
            
            // بررسی انقضای مجوز
            $licenseAnomaly = $this->checkLicenseExpiry($pharmacy);
            if ($licenseAnomaly) {
                $pharmacyAnomalies[] = $licenseAnomaly;
            }
            
            // بررسی عدم بازرسی طولانی مدت
            $overdueAnomaly = $this->checkOverdueInspection($pharmacy);
            if ($overdueAnomaly) {
                $pharmacyAnomalies[] = $overdueAnomaly;
            }
            
            if (!empty($pharmacyAnomalies)) {
                $anomalies[$pharmacy['id']] = [
                    'pharmacy_name' => $pharmacy['name'],
                    'anomalies' => $pharmacyAnomalies,
                    'risk_score' => $this->calculatePharmacyRiskScore($pharmacyAnomalies)
                ];
            }
        }
        
        return $anomalies;
    }
    
    /**
     * بررسی کاهش نمره بازرسی
     */
    private function checkInspectionScoreDrop($pharmacyId) {
        $inspections = $this->db->read('inspections');
        $pharmacyInspections = array_filter($inspections, function($inspection) use ($pharmacyId) {
            return $inspection['pharmacy_id'] === $pharmacyId;
        });
        
        // مرتب‌سازی بر اساس تاریخ
        usort($pharmacyInspections, function($a, $b) {
            return strtotime($b['inspection_date']) - strtotime($a['inspection_date']);
        });
        
        if (count($pharmacyInspections) >= 2) {
            $latest = $pharmacyInspections[0];
            $previous = $pharmacyInspections[1];
            
            $scoreDrop = $previous['score'] - $latest['score'];
            
            if ($scoreDrop >= $this->alertThresholds['inspection_score_drop']) {
                return [
                    'type' => 'inspection_score_drop',
                    'severity' => $this->getSeverityLevel($scoreDrop, 20, 40),
                    'description' => "کاهش {$scoreDrop} امتیازی در نمره بازرسی",
                    'details' => [
                        'previous_score' => $previous['score'],
                        'current_score' => $latest['score'],
                        'drop_amount' => $scoreDrop,
                        'previous_date' => $previous['inspection_date'],
                        'current_date' => $latest['inspection_date']
                    ]
                ];
            }
        }
        
        return null;
    }
    
    /**
     * بررسی فراوانی شکایات
     */
    private function checkComplaintFrequency($pharmacyId) {
        $complaints = $this->db->read('complaints');
        $oneMonthAgo = date('Y-m-d', strtotime('-1 month'));
        
        $recentComplaints = array_filter($complaints, function($complaint) use ($pharmacyId, $oneMonthAgo) {
            return $complaint['pharmacy_id'] === $pharmacyId && 
                   $complaint['created_at'] >= $oneMonthAgo;
        });
        
        $complaintCount = count($recentComplaints);
        
        if ($complaintCount >= $this->alertThresholds['complaint_frequency']) {
            return [
                'type' => 'high_complaint_frequency',
                'severity' => $this->getSeverityLevel($complaintCount, 5, 10),
                'description' => "{$complaintCount} شکایت در ماه گذشته",
                'details' => [
                    'complaint_count' => $complaintCount,
                    'period' => '30 روز گذشته',
                    'complaint_types' => $this->categorizeComplaints($recentComplaints)
                ]
            ];
        }
        
        return null;
    }
    
    /**
     * بررسی انقضای مجوز
     */
    private function checkLicenseExpiry($pharmacy) {
        if (!isset($pharmacy['license_expiry'])) {
            return null;
        }
        
        $expiryDate = strtotime($pharmacy['license_expiry']);
        $today = time();
        $daysUntilExpiry = ($expiryDate - $today) / (24 * 60 * 60);
        
        if ($daysUntilExpiry <= $this->alertThresholds['license_expiry_days'] && $daysUntilExpiry > 0) {
            return [
                'type' => 'license_expiry_warning',
                'severity' => $this->getSeverityLevel(30 - $daysUntilExpiry, 15, 25),
                'description' => "انقضای مجوز در {$daysUntilExpiry} روز آینده",
                'details' => [
                    'expiry_date' => $pharmacy['license_expiry'],
                    'days_remaining' => round($daysUntilExpiry),
                    'license_number' => $pharmacy['license_number'] ?? 'نامشخص'
                ]
            ];
        } elseif ($daysUntilExpiry <= 0) {
            return [
                'type' => 'license_expired',
                'severity' => 'critical',
                'description' => "مجوز منقضی شده (" . abs(round($daysUntilExpiry)) . " روز پیش)",
                'details' => [
                    'expiry_date' => $pharmacy['license_expiry'],
                    'days_expired' => abs(round($daysUntilExpiry)),
                    'license_number' => $pharmacy['license_number'] ?? 'نامشخص'
                ]
            ];
        }
        
        return null;
    }
    
    /**
     * بررسی عدم بازرسی طولانی مدت
     */
    private function checkOverdueInspection($pharmacy) {
        if (!isset($pharmacy['last_inspection'])) {
            return [
                'type' => 'no_inspection_record',
                'severity' => 'high',
                'description' => 'هیچ سابقه بازرسی موجود نیست',
                'details' => [
                    'establishment_date' => $pharmacy['established_date'] ?? 'نامشخص'
                ]
            ];
        }
        
        $lastInspection = strtotime($pharmacy['last_inspection']);
        $today = time();
        $daysSinceInspection = ($today - $lastInspection) / (24 * 60 * 60);
        
        if ($daysSinceInspection > $this->alertThresholds['inspection_overdue_days']) {
            return [
                'type' => 'overdue_inspection',
                'severity' => $this->getSeverityLevel($daysSinceInspection, 90, 180),
                'description' => "عدم بازرسی به مدت {$daysSinceInspection} روز",
                'details' => [
                    'last_inspection_date' => $pharmacy['last_inspection'],
                    'days_overdue' => round($daysSinceInspection),
                    'recommended_action' => 'برنامه‌ریزی فوری بازرسی'
                ]
            ];
        }
        
        return null;
    }
    
    /**
     * تحلیل ناهنجاری‌های بازرسی
     */
    private function analyzeInspectionAnomalies() {
        $inspections = $this->db->read('inspections');
        $anomalies = [];
        
        // تحلیل الگوهای زمانی بازرسی‌ها
        $timingAnomalies = $this->analyzeInspectionTiming($inspections);
        if (!empty($timingAnomalies)) {
            $anomalies['timing_patterns'] = $timingAnomalies;
        }
        
        // تحلیل نتایج غیرعادی
        $resultAnomalies = $this->analyzeInspectionResults($inspections);
        if (!empty($resultAnomalies)) {
            $anomalies['result_patterns'] = $resultAnomalies;
        }
        
        return $anomalies;
    }
    
    /**
     * تحلیل الگوهای زمانی بازرسی‌ها
     */
    private function analyzeInspectionTiming($inspections) {
        $anomalies = [];
        $timePatterns = [];
        
        foreach ($inspections as $inspection) {
            $datetime = new DateTime($inspection['inspection_date']);
            $hour = (int)$datetime->format('H');
            $dayOfWeek = $datetime->format('l');
            
            // بررسی فعالیت در ساعات غیرعادی
            if ($hour >= 22 || $hour <= 6) {
                $timePatterns['late_night'][] = $inspection;
            }
            
            // بررسی فعالیت در تعطیلات
            if (in_array(strtolower($dayOfWeek), ['friday', 'saturday'])) {
                $timePatterns['weekend'][] = $inspection;
            }
        }
        
        if (!empty($timePatterns['late_night'])) {
            $anomalies[] = [
                'type' => 'late_night_inspections',
                'severity' => 'medium',
                'description' => count($timePatterns['late_night']) . ' بازرسی در ساعات غیرعادی',
                'details' => $timePatterns['late_night']
            ];
        }
        
        if (!empty($timePatterns['weekend'])) {
            $anomalies[] = [
                'type' => 'weekend_inspections',
                'severity' => 'low',
                'description' => count($timePatterns['weekend']) . ' بازرسی در تعطیلات',
                'details' => $timePatterns['weekend']
            ];
        }
        
        return $anomalies;
    }
    
    /**
     * تحلیل نتایج بازرسی
     */
    private function analyzeInspectionResults($inspections) {
        $anomalies = [];
        $scores = array_column($inspections, 'score');
        
        if (empty($scores)) {
            return $anomalies;
        }
        
        $avgScore = array_sum($scores) / count($scores);
        $stdDev = $this->calculateStandardDeviation($scores);
        
        // یافتن نمرات غیرعادی (خارج از 2 انحراف معیار)
        foreach ($inspections as $inspection) {
            if (abs($inspection['score'] - $avgScore) > 2 * $stdDev) {
                $anomalies[] = [
                    'type' => 'unusual_inspection_score',
                    'severity' => 'medium',
                    'description' => "نمره غیرعادی: {$inspection['score']} (میانگین: " . round($avgScore, 1) . ")",
                    'details' => [
                        'inspection_id' => $inspection['id'],
                        'pharmacy_name' => $inspection['pharmacy_name'],
                        'score' => $inspection['score'],
                        'average_score' => round($avgScore, 1),
                        'deviation' => round(abs($inspection['score'] - $avgScore), 1)
                    ]
                ];
            }
        }
        
        return $anomalies;
    }
    
    /**
     * تحلیل ناهنجاری‌های شکایات
     */
    private function analyzeComplaintAnomalies() {
        $complaints = $this->db->read('complaints');
        $anomalies = [];
        
        // تحلیل الگوهای شکایت
        $patternAnomalies = $this->analyzeComplaintPatterns($complaints);
        if (!empty($patternAnomalies)) {
            $anomalies['patterns'] = $patternAnomalies;
        }
        
        return $anomalies;
    }
    
    /**
     * تحلیل الگوهای شکایت
     */
    private function analyzeComplaintPatterns($complaints) {
        $anomalies = [];
        $categories = [];
        
        // دسته‌بندی شکایات
        foreach ($complaints as $complaint) {
            $category = $complaint['category'] ?? 'other';
            if (!isset($categories[$category])) {
                $categories[$category] = [];
            }
            $categories[$category][] = $complaint;
        }
        
        // یافتن دسته‌های با فراوانی بالا
        foreach ($categories as $category => $categoryComplaints) {
            if (count($categoryComplaints) >= 5) {
                $anomalies[] = [
                    'type' => 'high_category_complaints',
                    'severity' => 'medium',
                    'description' => "فراوانی بالای شکایات در دسته '{$category}': " . count($categoryComplaints),
                    'details' => [
                        'category' => $category,
                        'count' => count($categoryComplaints),
                        'recent_complaints' => array_slice($categoryComplaints, 0, 5)
                    ]
                ];
            }
        }
        
        return $anomalies;
    }
    
    /**
     * تحلیل الگوهای زمانی
     */
    private function analyzeTemporalPatterns() {
        $anomalies = [];
        
        // تحلیل روند شکایات
        $complaintTrend = $this->analyzeComplaintTrend();
        if ($complaintTrend) {
            $anomalies[] = $complaintTrend;
        }
        
        // تحلیل روند نمرات بازرسی
        $scoreTrend = $this->analyzeScoreTrend();
        if ($scoreTrend) {
            $anomalies[] = $scoreTrend;
        }
        
        return $anomalies;
    }
    
    /**
     * تحلیل روند شکایات
     */
    private function analyzeComplaintTrend() {
        $complaints = $this->db->read('complaints');
        $monthlyComplaints = [];
        
        foreach ($complaints as $complaint) {
            $month = date('Y-m', strtotime($complaint['created_at']));
            if (!isset($monthlyComplaints[$month])) {
                $monthlyComplaints[$month] = 0;
            }
            $monthlyComplaints[$month]++;
        }
        
        ksort($monthlyComplaints);
        $months = array_keys($monthlyComplaints);
        $counts = array_values($monthlyComplaints);
        
        if (count($counts) >= 3) {
            // محاسبه روند (slope)
            $trend = $this->calculateTrend($counts);
            
            if ($trend > 2) { // افزایش بیش از 2 شکایت در ماه
                return [
                    'type' => 'increasing_complaint_trend',
                    'severity' => 'high',
                    'description' => "روند افزایشی شکایات: +{$trend} شکایت در ماه",
                    'details' => [
                        'trend_slope' => $trend,
                        'monthly_data' => $monthlyComplaints,
                        'period' => count($months) . ' ماه گذشته'
                    ]
                ];
            }
        }
        
        return null;
    }
    
    /**
     * تحلیل روند نمرات بازرسی
     */
    private function analyzeScoreTrend() {
        $inspections = $this->db->read('inspections');
        
        // مرتب‌سازی بر اساس تاریخ
        usort($inspections, function($a, $b) {
            return strtotime($a['inspection_date']) - strtotime($b['inspection_date']);
        });
        
        $scores = array_column($inspections, 'score');
        
        if (count($scores) >= 5) {
            $trend = $this->calculateTrend($scores);
            
            if ($trend < -2) { // کاهش بیش از 2 امتیاز در هر بازرسی
                return [
                    'type' => 'declining_score_trend',
                    'severity' => 'high',
                    'description' => "روند نزولی نمرات بازرسی: {$trend} امتیاز در هر بازرسی",
                    'details' => [
                        'trend_slope' => $trend,
                        'recent_scores' => array_slice($scores, -10),
                        'inspection_count' => count($scores)
                    ]
                ];
            }
        }
        
        return null;
    }
    
    /**
     * محاسبه امتیاز ریسک کلی
     */
    private function calculateOverallRiskScore($anomalies) {
        $totalScore = 0;
        $weights = [
            'critical' => 10,
            'high' => 7,
            'medium' => 4,
            'low' => 2
        ];
        
        foreach ($anomalies as $category => $categoryAnomalies) {
            if (is_array($categoryAnomalies)) {
                foreach ($categoryAnomalies as $anomaly) {
                    if (isset($anomaly['anomalies'])) {
                        // داروخانه‌ها
                        foreach ($anomaly['anomalies'] as $subAnomaly) {
                            $severity = $subAnomaly['severity'] ?? 'low';
                            $totalScore += $weights[$severity] ?? 1;
                        }
                    } else {
                        // سایر موارد
                        $severity = $anomaly['severity'] ?? 'low';
                        $totalScore += $weights[$severity] ?? 1;
                    }
                }
            }
        }
        
        return min($totalScore, 100); // حداکثر 100
    }
    
    /**
     * تعیین سطح ریسک
     */
    private function getRiskLevel($score) {
        if ($score >= 70) return 'بحرانی';
        if ($score >= 50) return 'بالا';
        if ($score >= 30) return 'متوسط';
        if ($score >= 10) return 'پایین';
        return 'عادی';
    }
    
    /**
     * تولید توصیه‌ها
     */
    private function generateRecommendations($anomalies) {
        $recommendations = [];
        
        foreach ($anomalies as $category => $categoryAnomalies) {
            switch ($category) {
                case 'pharmacies':
                    $recommendations[] = 'بازرسی فوری داروخانه‌های پرریسک';
                    $recommendations[] = 'بررسی مجوزهای منقضی شده';
                    break;
                    
                case 'inspections':
                    $recommendations[] = 'بازنگری در فرآیند بازرسی';
                    $recommendations[] = 'آموزش مجدد بازرسان';
                    break;
                    
                case 'complaints':
                    $recommendations[] = 'تحقیق در علل افزایش شکایات';
                    $recommendations[] = 'بهبود فرآیند رسیدگی به شکایات';
                    break;
                    
                case 'temporal_patterns':
                    $recommendations[] = 'نظارت مستمر بر روندها';
                    $recommendations[] = 'تنظیم استراتژی پیشگیری';
                    break;
            }
        }
        
        return array_unique($recommendations);
    }
    
    /**
     * محاسبه امتیاز ریسک داروخانه
     */
    private function calculatePharmacyRiskScore($anomalies) {
        $score = 0;
        $weights = ['critical' => 25, 'high' => 15, 'medium' => 10, 'low' => 5];
        
        foreach ($anomalies as $anomaly) {
            $severity = $anomaly['severity'] ?? 'low';
            $score += $weights[$severity] ?? 1;
        }
        
        return min($score, 100);
    }
    
    /**
     * تعیین سطح شدت
     */
    private function getSeverityLevel($value, $mediumThreshold, $highThreshold) {
        if ($value >= $highThreshold) return 'critical';
        if ($value >= $mediumThreshold) return 'high';
        return 'medium';
    }
    
    /**
     * دسته‌بندی شکایات
     */
    private function categorizeComplaints($complaints) {
        $categories = [];
        foreach ($complaints as $complaint) {
            $category = $complaint['category'] ?? 'other';
            if (!isset($categories[$category])) {
                $categories[$category] = 0;
            }
            $categories[$category]++;
        }
        return $categories;
    }
    
    /**
     * محاسبه انحراف معیار
     */
    private function calculateStandardDeviation($values) {
        $mean = array_sum($values) / count($values);
        $variance = array_sum(array_map(function($x) use ($mean) {
            return pow($x - $mean, 2);
        }, $values)) / count($values);
        return sqrt($variance);
    }
    
    /**
     * محاسبه روند (slope)
     */
    private function calculateTrend($values) {
        $n = count($values);
        if ($n < 2) return 0;
        
        $x = range(1, $n);
        $sumX = array_sum($x);
        $sumY = array_sum($values);
        $sumXY = 0;
        $sumX2 = 0;
        
        for ($i = 0; $i < $n; $i++) {
            $sumXY += $x[$i] * $values[$i];
            $sumX2 += $x[$i] * $x[$i];
        }
        
        $slope = ($n * $sumXY - $sumX * $sumY) / ($n * $sumX2 - $sumX * $sumX);
        return round($slope, 2);
    }
    
    /**
     * ذخیره گزارش ناهنجاری
     */
    public function saveAnomalyReport($report) {
        $reports = $this->db->read('anomaly_reports') ?: [];
        $report['id'] = 'anomaly_' . time() . '_' . rand(1000, 9999);
        $reports[] = $report;
        
        // نگه‌داری آخرین 100 گزارش
        if (count($reports) > 100) {
            $reports = array_slice($reports, -100);
        }
        
        return $this->db->write('anomaly_reports', $reports);
    }
    
    /**
     * دریافت گزارش‌های ناهنجاری
     */
    public function getAnomalyReports($limit = 10) {
        $reports = $this->db->read('anomaly_reports') ?: [];
        return array_slice(array_reverse($reports), 0, $limit);
    }
}