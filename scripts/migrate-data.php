<?php
/**
 * FDA Audit System - Data Migration Script
 * Migrates data from JSON files to PostgreSQL database
 * 
 * Usage: php scripts/migrate-data.php [--dry-run] [--table=tablename] [--batch-size=1000]
 * 
 * @author FDA Development Team
 * @version 2.0.0
 */

require_once __DIR__ . '/../backend/config.php';
require_once __DIR__ . '/../backend/utils/db.php';

class DataMigrator {
    private $pdo;
    private $jsonPath;
    private $dryRun = false;
    private $batchSize = 1000;
    private $logId;
    
    // Mapping of JSON files to database tables
    private $tableMappings = [
        'users.json' => 'users',
        'pharmacies.json' => 'pharmacies', 
        'inspections.json' => 'inspections',
        'complaints.json' => 'complaints',
        'violations.json' => 'violations',
        'alerts.json' => 'alerts'
    ];
    
    public function __construct($options = []) {
        $this->jsonPath = __DIR__ . '/../database/';
        $this->dryRun = $options['dry-run'] ?? false;
        $this->batchSize = $options['batch-size'] ?? 1000;
        
        try {
            $this->pdo = getDBConnection();
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) {
            $this->log("Database connection failed: " . $e->getMessage(), 'ERROR');
            exit(1);
        }
    }
    
    public function migrate($specificTable = null) {
        $this->log("Starting data migration" . ($this->dryRun ? ' (DRY RUN)' : ''));
        
        try {
            // Start transaction
            if (!$this->dryRun) {
                $this->pdo->beginTransaction();
            }
            
            $tables = $specificTable ? [$specificTable] : array_keys($this->tableMappings);
            
            foreach ($tables as $jsonFile) {
                if (!isset($this->tableMappings[$jsonFile])) {
                    $this->log("Unknown table: $jsonFile", 'WARNING');
                    continue;
                }
                
                $tableName = $this->tableMappings[$jsonFile];
                $this->migrateTable($jsonFile, $tableName);
            }
            
            // Commit transaction
            if (!$this->dryRun) {
                $this->pdo->commit();
                $this->log("Migration completed successfully");
            } else {
                $this->log("Dry run completed - no data was actually migrated");
            }
            
        } catch (Exception $e) {
            if (!$this->dryRun && $this->pdo->inTransaction()) {
                $this->pdo->rollback();
            }
            $this->log("Migration failed: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }
    
    private function migrateTable($jsonFile, $tableName) {
        $filePath = $this->jsonPath . $jsonFile;
        
        if (!file_exists($filePath)) {
            $this->log("JSON file not found: $filePath", 'WARNING');
            return;
        }
        
        $this->log("Migrating $jsonFile to $tableName table");
        
        // Start migration log
        if (!$this->dryRun) {
            $stmt = $this->pdo->prepare("SELECT log_migration_start(?, ?)");
            $stmt->execute([$tableName, 'data_migration']);
            $this->logId = $stmt->fetchColumn();
        }
        
        $jsonContent = file_get_contents($filePath);
        $data = json_decode($jsonContent, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON in $jsonFile: " . json_last_error_msg());
        }
        
        if (!is_array($data)) {
            $this->log("No data found in $jsonFile", 'WARNING');
            return;
        }
        
        $totalRecords = count($data);
        $successCount = 0;
        $failureCount = 0;
        $processed = 0;
        
        $this->log("Found $totalRecords records in $jsonFile");
        
        // Create backup before migration
        if (!$this->dryRun) {
            $this->createBackup($tableName);
        }
        
        // Process in batches
        $batches = array_chunk($data, $this->batchSize);
        
        foreach ($batches as $batchIndex => $batch) {
            $this->log("Processing batch " . ($batchIndex + 1) . "/" . count($batches));
            
            foreach ($batch as $record) {
                try {
                    if ($this->migrateRecord($record, $tableName)) {
                        $successCount++;
                    } else {
                        $failureCount++;
                    }
                    $processed++;
                    
                    // Update progress every 100 records
                    if ($processed % 100 === 0 && !$this->dryRun) {
                        $this->updateProgress($processed, $successCount, $failureCount);
                    }
                    
                } catch (Exception $e) {
                    $failureCount++;
                    $processed++;
                    $this->log("Failed to migrate record: " . $e->getMessage(), 'ERROR');
                }
            }
        }
        
        // Final progress update
        if (!$this->dryRun) {
            $this->updateProgress($processed, $successCount, $failureCount);
            $this->completeLog('completed');
        }
        
        $this->log("Migration completed for $tableName: $successCount success, $failureCount failures");
    }
    
    private function migrateRecord($record, $tableName) {
        switch ($tableName) {
            case 'users':
                return $this->migrateUser($record);
            case 'pharmacies':
                return $this->migratePharmacy($record);
            case 'inspections':
                return $this->migrateInspection($record);
            case 'complaints':
                return $this->migrateComplaint($record);
            case 'violations':
                return $this->migrateViolation($record);
            case 'alerts':
                return $this->migrateAlert($record);
            default:
                throw new Exception("Unknown table: $tableName");
        }
    }
    
    private function migrateUser($record) {
        $sql = "
            INSERT INTO users (
                id, username, email, password_hash, role, status,
                first_name, last_name, phone, avatar_url, department, employee_id,
                permissions, preferences, last_login, login_attempts, 
                password_changed_at, two_factor_enabled, created_at, updated_at
            ) VALUES (
                :id, :username, :email, :password_hash, :role, :status,
                :first_name, :last_name, :phone, :avatar_url, :department, :employee_id,
                :permissions, :preferences, :last_login, :login_attempts,
                :password_changed_at, :two_factor_enabled, :created_at, :updated_at
            ) ON CONFLICT (id) DO NOTHING
        ";
        
        $params = [
            'id' => $record['id'] ?? $this->generateUUID(),
            'username' => $record['username'] ?? null,
            'email' => $record['email'] ?? null,
            'password_hash' => $record['password'] ?? $record['password_hash'] ?? null,
            'role' => $this->mapUserRole($record['role'] ?? 'user'),
            'status' => $this->mapUserStatus($record['status'] ?? 'active'),
            'first_name' => $record['firstName'] ?? $record['first_name'] ?? null,
            'last_name' => $record['lastName'] ?? $record['last_name'] ?? null,
            'phone' => $record['phone'] ?? null,
            'avatar_url' => $record['avatar'] ?? $record['avatar_url'] ?? null,
            'department' => $record['department'] ?? null,
            'employee_id' => $record['employeeId'] ?? $record['employee_id'] ?? null,
            'permissions' => json_encode($record['permissions'] ?? []),
            'preferences' => json_encode($record['preferences'] ?? [
                'language' => 'fa',
                'theme' => 'light',
                'notifications' => ['email' => true, 'push' => true, 'sms' => false]
            ]),
            'last_login' => $this->parseDateTime($record['lastLogin'] ?? $record['last_login'] ?? null),
            'login_attempts' => $record['loginAttempts'] ?? $record['login_attempts'] ?? 0,
            'password_changed_at' => $this->parseDateTime($record['passwordChangedAt'] ?? null) ?? date('Y-m-d H:i:s'),
            'two_factor_enabled' => $record['twoFactorEnabled'] ?? false,
            'created_at' => $this->parseDateTime($record['createdAt'] ?? $record['created_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'updated_at' => $this->parseDateTime($record['updatedAt'] ?? $record['updated_at'] ?? null) ?? date('Y-m-d H:i:s')
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    private function migratePharmacy($record) {
        $sql = "
            INSERT INTO pharmacies (
                id, name, name_en, license_number, national_code,
                street_address, city, province, postal_code, latitude, longitude,
                phone, mobile, email, fax, website,
                owner_name, manager_name, pharmacist_name, pharmacist_license,
                license_issue_date, license_expiry_date, license_status, issuing_authority, license_type,
                opening_hours, services, specializations, insurance_accepted,
                total_inspections, last_inspection_date, last_inspection_score,
                violation_count, complaint_count, compliance_rating, status, notes,
                created_at, updated_at
            ) VALUES (
                :id, :name, :name_en, :license_number, :national_code,
                :street_address, :city, :province, :postal_code, :latitude, :longitude,
                :phone, :mobile, :email, :fax, :website,
                :owner_name, :manager_name, :pharmacist_name, :pharmacist_license,
                :license_issue_date, :license_expiry_date, :license_status, :issuing_authority, :license_type,
                :opening_hours, :services, :specializations, :insurance_accepted,
                :total_inspections, :last_inspection_date, :last_inspection_score,
                :violation_count, :complaint_count, :compliance_rating, :status, :notes,
                :created_at, :updated_at
            ) ON CONFLICT (id) DO NOTHING
        ";
        
        $params = [
            'id' => $record['id'] ?? $this->generateUUID(),
            'name' => $record['name'] ?? null,
            'name_en' => $record['nameEn'] ?? $record['name_en'] ?? null,
            'license_number' => $record['licenseNumber'] ?? $record['license_number'] ?? null,
            'national_code' => $record['nationalCode'] ?? $record['national_code'] ?? null,
            'street_address' => $record['address'] ?? $record['street_address'] ?? null,
            'city' => $record['city'] ?? null,
            'province' => $record['province'] ?? null,
            'postal_code' => $record['postalCode'] ?? $record['postal_code'] ?? null,
            'latitude' => $record['latitude'] ?? null,
            'longitude' => $record['longitude'] ?? null,
            'phone' => $record['phone'] ?? null,
            'mobile' => $record['mobile'] ?? null,
            'email' => $record['email'] ?? null,
            'fax' => $record['fax'] ?? null,
            'website' => $record['website'] ?? null,
            'owner_name' => $record['ownerName'] ?? $record['owner_name'] ?? null,
            'manager_name' => $record['managerName'] ?? $record['manager_name'] ?? null,
            'pharmacist_name' => $record['pharmacistName'] ?? $record['pharmacist_name'] ?? null,
            'pharmacist_license' => $record['pharmacistLicense'] ?? $record['pharmacist_license'] ?? null,
            'license_issue_date' => $this->parseDate($record['licenseIssueDate'] ?? $record['license_issue_date'] ?? null),
            'license_expiry_date' => $this->parseDate($record['licenseExpiryDate'] ?? $record['license_expiry_date'] ?? null),
            'license_status' => $this->mapLicenseStatus($record['licenseStatus'] ?? $record['license_status'] ?? 'active'),
            'issuing_authority' => $record['issuingAuthority'] ?? $record['issuing_authority'] ?? null,
            'license_type' => $record['licenseType'] ?? $record['license_type'] ?? null,
            'opening_hours' => json_encode($record['openingHours'] ?? $record['opening_hours'] ?? []),
            'services' => $this->arrayToPostgresArray($record['services'] ?? []),
            'specializations' => $this->arrayToPostgresArray($record['specializations'] ?? []),
            'insurance_accepted' => $this->arrayToPostgresArray($record['insuranceAccepted'] ?? $record['insurance_accepted'] ?? []),
            'total_inspections' => $record['totalInspections'] ?? $record['total_inspections'] ?? 0,
            'last_inspection_date' => $this->parseDate($record['lastInspectionDate'] ?? $record['last_inspection_date'] ?? null),
            'last_inspection_score' => $record['lastInspectionScore'] ?? $record['last_inspection_score'] ?? null,
            'violation_count' => $record['violationCount'] ?? $record['violation_count'] ?? 0,
            'complaint_count' => $record['complaintCount'] ?? $record['complaint_count'] ?? 0,
            'compliance_rating' => $record['complianceRating'] ?? $record['compliance_rating'] ?? null,
            'status' => $this->mapPharmacyStatus($record['status'] ?? 'active'),
            'notes' => $record['notes'] ?? null,
            'created_at' => $this->parseDateTime($record['createdAt'] ?? $record['created_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'updated_at' => $this->parseDateTime($record['updatedAt'] ?? $record['updated_at'] ?? null) ?? date('Y-m-d H:i:s')
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    private function migrateInspection($record) {
        $sql = "
            INSERT INTO inspections (
                id, inspection_number, pharmacy_id, inspector_id,
                type, status, priority, scheduled_date, started_at, completed_at, duration_minutes,
                total_score, max_possible_score, percentage, grade,
                inspector_notes, pharmacy_response, recommendations,
                follow_up_required, follow_up_date, report_generated, report_url,
                created_at, updated_at
            ) VALUES (
                :id, :inspection_number, :pharmacy_id, :inspector_id,
                :type, :status, :priority, :scheduled_date, :started_at, :completed_at, :duration_minutes,
                :total_score, :max_possible_score, :percentage, :grade,
                :inspector_notes, :pharmacy_response, :recommendations,
                :follow_up_required, :follow_up_date, :report_generated, :report_url,
                :created_at, :updated_at
            ) ON CONFLICT (id) DO NOTHING
        ";
        
        $params = [
            'id' => $record['id'] ?? $this->generateUUID(),
            'inspection_number' => $record['inspectionNumber'] ?? $record['inspection_number'] ?? null,
            'pharmacy_id' => $record['pharmacyId'] ?? $record['pharmacy_id'] ?? null,
            'inspector_id' => $record['inspectorId'] ?? $record['inspector_id'] ?? null,
            'type' => $this->mapInspectionType($record['type'] ?? 'routine'),
            'status' => $this->mapInspectionStatus($record['status'] ?? 'scheduled'),
            'priority' => $this->mapPriority($record['priority'] ?? 'medium'),
            'scheduled_date' => $this->parseDateTime($record['scheduledDate'] ?? $record['scheduled_date'] ?? null),
            'started_at' => $this->parseDateTime($record['startedAt'] ?? $record['started_at'] ?? null),
            'completed_at' => $this->parseDateTime($record['completedAt'] ?? $record['completed_at'] ?? null),
            'duration_minutes' => $record['durationMinutes'] ?? $record['duration_minutes'] ?? null,
            'total_score' => $record['totalScore'] ?? $record['total_score'] ?? null,
            'max_possible_score' => $record['maxPossibleScore'] ?? $record['max_possible_score'] ?? null,
            'percentage' => $record['percentage'] ?? null,
            'grade' => $record['grade'] ?? null,
            'inspector_notes' => $record['inspectorNotes'] ?? $record['inspector_notes'] ?? null,
            'pharmacy_response' => $record['pharmacyResponse'] ?? $record['pharmacy_response'] ?? null,
            'recommendations' => $record['recommendations'] ?? null,
            'follow_up_required' => $record['followUpRequired'] ?? $record['follow_up_required'] ?? false,
            'follow_up_date' => $this->parseDate($record['followUpDate'] ?? $record['follow_up_date'] ?? null),
            'report_generated' => $record['reportGenerated'] ?? $record['report_generated'] ?? false,
            'report_url' => $record['reportUrl'] ?? $record['report_url'] ?? null,
            'created_at' => $this->parseDateTime($record['createdAt'] ?? $record['created_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'updated_at' => $this->parseDateTime($record['updatedAt'] ?? $record['updated_at'] ?? null) ?? date('Y-m-d H:i:s')
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    private function migrateComplaint($record) {
        $sql = "
            INSERT INTO complaints (
                id, tracking_number, pharmacy_id, complainant_name, complainant_phone, complainant_email,
                complainant_address, complainant_national_id, anonymous, subject, description,
                category, subcategory, incident_date, severity, status, priority, assigned_to,
                investigation_started_at, investigation_notes, actions_taken, findings, resolution,
                inspection_scheduled, inspection_id, resolved_at, resolution_type,
                complainant_satisfied, follow_up_required, created_at, updated_at
            ) VALUES (
                :id, :tracking_number, :pharmacy_id, :complainant_name, :complainant_phone, :complainant_email,
                :complainant_address, :complainant_national_id, :anonymous, :subject, :description,
                :category, :subcategory, :incident_date, :severity, :status, :priority, :assigned_to,
                :investigation_started_at, :investigation_notes, :actions_taken, :findings, :resolution,
                :inspection_scheduled, :inspection_id, :resolved_at, :resolution_type,
                :complainant_satisfied, :follow_up_required, :created_at, :updated_at
            ) ON CONFLICT (id) DO NOTHING
        ";
        
        $params = [
            'id' => $record['id'] ?? $this->generateUUID(),
            'tracking_number' => $record['trackingNumber'] ?? $record['tracking_number'] ?? null,
            'pharmacy_id' => $record['pharmacyId'] ?? $record['pharmacy_id'] ?? null,
            'complainant_name' => $record['complainantName'] ?? $record['complainant_name'] ?? null,
            'complainant_phone' => $record['complainantPhone'] ?? $record['complainant_phone'] ?? null,
            'complainant_email' => $record['complainantEmail'] ?? $record['complainant_email'] ?? null,
            'complainant_address' => $record['complainantAddress'] ?? $record['complainant_address'] ?? null,
            'complainant_national_id' => $record['complainantNationalId'] ?? $record['complainant_national_id'] ?? null,
            'anonymous' => $record['anonymous'] ?? false,
            'subject' => $record['subject'] ?? null,
            'description' => $record['description'] ?? null,
            'category' => $record['category'] ?? null,
            'subcategory' => $record['subcategory'] ?? null,
            'incident_date' => $this->parseDate($record['incidentDate'] ?? $record['incident_date'] ?? null),
            'severity' => $this->mapPriority($record['severity'] ?? 'medium'),
            'status' => $this->mapComplaintStatus($record['status'] ?? 'new'),
            'priority' => $this->mapPriority($record['priority'] ?? 'medium'),
            'assigned_to' => $record['assignedTo'] ?? $record['assigned_to'] ?? null,
            'investigation_started_at' => $this->parseDateTime($record['investigationStartedAt'] ?? $record['investigation_started_at'] ?? null),
            'investigation_notes' => $record['investigationNotes'] ?? $record['investigation_notes'] ?? null,
            'actions_taken' => $this->arrayToPostgresArray($record['actionsTaken'] ?? $record['actions_taken'] ?? []),
            'findings' => $record['findings'] ?? null,
            'resolution' => $record['resolution'] ?? null,
            'inspection_scheduled' => $record['inspectionScheduled'] ?? $record['inspection_scheduled'] ?? false,
            'inspection_id' => $record['inspectionId'] ?? $record['inspection_id'] ?? null,
            'resolved_at' => $this->parseDateTime($record['resolvedAt'] ?? $record['resolved_at'] ?? null),
            'resolution_type' => $record['resolutionType'] ?? $record['resolution_type'] ?? null,
            'complainant_satisfied' => $record['complainantSatisfied'] ?? $record['complainant_satisfied'] ?? null,
            'follow_up_required' => $record['followUpRequired'] ?? $record['follow_up_required'] ?? false,
            'created_at' => $this->parseDateTime($record['createdAt'] ?? $record['created_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'updated_at' => $this->parseDateTime($record['updatedAt'] ?? $record['updated_at'] ?? null) ?? date('Y-m-d H:i:s')
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    private function migrateViolation($record) {
        $sql = "
            INSERT INTO violations (
                id, violation_number, pharmacy_id, inspection_id, complaint_id,
                category, subcategory, description, regulation_reference, severity, risk_level, status,
                fine_amount, fine_currency, payment_status, payment_date, payment_reference,
                corrective_action_required, corrective_action_description, corrective_action_deadline,
                corrective_action_status, corrective_action_completion_date,
                verification_required, verified_by, verified_at,
                appealed, appeal_date, appeal_reason, appeal_status, appeal_decision,
                appeal_decided_by, appeal_decided_at, created_at, updated_at, created_by
            ) VALUES (
                :id, :violation_number, :pharmacy_id, :inspection_id, :complaint_id,
                :category, :subcategory, :description, :regulation_reference, :severity, :risk_level, :status,
                :fine_amount, :fine_currency, :payment_status, :payment_date, :payment_reference,
                :corrective_action_required, :corrective_action_description, :corrective_action_deadline,
                :corrective_action_status, :corrective_action_completion_date,
                :verification_required, :verified_by, :verified_at,
                :appealed, :appeal_date, :appeal_reason, :appeal_status, :appeal_decision,
                :appeal_decided_by, :appeal_decided_at, :created_at, :updated_at, :created_by
            ) ON CONFLICT (id) DO NOTHING
        ";
        
        $params = [
            'id' => $record['id'] ?? $this->generateUUID(),
            'violation_number' => $record['violationNumber'] ?? $record['violation_number'] ?? null,
            'pharmacy_id' => $record['pharmacyId'] ?? $record['pharmacy_id'] ?? null,
            'inspection_id' => $record['inspectionId'] ?? $record['inspection_id'] ?? null,
            'complaint_id' => $record['complaintId'] ?? $record['complaint_id'] ?? null,
            'category' => $record['category'] ?? null,
            'subcategory' => $record['subcategory'] ?? null,
            'description' => $record['description'] ?? null,
            'regulation_reference' => $record['regulationReference'] ?? $record['regulation_reference'] ?? null,
            'severity' => $this->mapViolationSeverity($record['severity'] ?? 'minor'),
            'risk_level' => $this->mapPriority($record['riskLevel'] ?? $record['risk_level'] ?? 'medium'),
            'status' => $this->mapViolationStatus($record['status'] ?? 'open'),
            'fine_amount' => $record['fineAmount'] ?? $record['fine_amount'] ?? null,
            'fine_currency' => $record['fineCurrency'] ?? $record['fine_currency'] ?? 'IRR',
            'payment_status' => $this->mapPaymentStatus($record['paymentStatus'] ?? $record['payment_status'] ?? 'pending'),
            'payment_date' => $this->parseDate($record['paymentDate'] ?? $record['payment_date'] ?? null),
            'payment_reference' => $record['paymentReference'] ?? $record['payment_reference'] ?? null,
            'corrective_action_required' => $record['correctiveActionRequired'] ?? $record['corrective_action_required'] ?? true,
            'corrective_action_description' => $record['correctiveActionDescription'] ?? $record['corrective_action_description'] ?? null,
            'corrective_action_deadline' => $this->parseDate($record['correctiveActionDeadline'] ?? $record['corrective_action_deadline'] ?? null),
            'corrective_action_status' => $record['correctiveActionStatus'] ?? $record['corrective_action_status'] ?? 'pending',
            'corrective_action_completion_date' => $this->parseDate($record['correctiveActionCompletionDate'] ?? $record['corrective_action_completion_date'] ?? null),
            'verification_required' => $record['verificationRequired'] ?? $record['verification_required'] ?? false,
            'verified_by' => $record['verifiedBy'] ?? $record['verified_by'] ?? null,
            'verified_at' => $this->parseDateTime($record['verifiedAt'] ?? $record['verified_at'] ?? null),
            'appealed' => $record['appealed'] ?? false,
            'appeal_date' => $this->parseDate($record['appealDate'] ?? $record['appeal_date'] ?? null),
            'appeal_reason' => $record['appealReason'] ?? $record['appeal_reason'] ?? null,
            'appeal_status' => $record['appealStatus'] ?? $record['appeal_status'] ?? null,
            'appeal_decision' => $record['appealDecision'] ?? $record['appeal_decision'] ?? null,
            'appeal_decided_by' => $record['appealDecidedBy'] ?? $record['appeal_decided_by'] ?? null,
            'appeal_decided_at' => $this->parseDateTime($record['appealDecidedAt'] ?? $record['appeal_decided_at'] ?? null),
            'created_at' => $this->parseDateTime($record['createdAt'] ?? $record['created_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'updated_at' => $this->parseDateTime($record['updatedAt'] ?? $record['updated_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'created_by' => $record['createdBy'] ?? $record['created_by'] ?? null
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    private function migrateAlert($record) {
        $sql = "
            INSERT INTO alerts (
                id, type, severity, title, message, target_type, target_id,
                related_entity_type, related_entity_id, status, auto_resolve, resolve_condition,
                actions, delivery_email, delivery_push, delivery_sms, delivery_in_app,
                trigger_date, expiry_date, recurring, recurrence_pattern,
                created_at, updated_at, acknowledged_at, acknowledged_by
            ) VALUES (
                :id, :type, :severity, :title, :message, :target_type, :target_id,
                :related_entity_type, :related_entity_id, :status, :auto_resolve, :resolve_condition,
                :actions, :delivery_email, :delivery_push, :delivery_sms, :delivery_in_app,
                :trigger_date, :expiry_date, :recurring, :recurrence_pattern,
                :created_at, :updated_at, :acknowledged_at, :acknowledged_by
            ) ON CONFLICT (id) DO NOTHING
        ";
        
        $params = [
            'id' => $record['id'] ?? $this->generateUUID(),
            'type' => $this->mapAlertType($record['type'] ?? 'system'),
            'severity' => $this->mapAlertSeverity($record['severity'] ?? 'info'),
            'title' => $record['title'] ?? null,
            'message' => $record['message'] ?? null,
            'target_type' => $record['targetType'] ?? $record['target_type'] ?? 'all',
            'target_id' => $record['targetId'] ?? $record['target_id'] ?? null,
            'related_entity_type' => $record['relatedEntityType'] ?? $record['related_entity_type'] ?? null,
            'related_entity_id' => $record['relatedEntityId'] ?? $record['related_entity_id'] ?? null,
            'status' => $record['status'] ?? 'active',
            'auto_resolve' => $record['autoResolve'] ?? $record['auto_resolve'] ?? false,
            'resolve_condition' => $record['resolveCondition'] ?? $record['resolve_condition'] ?? null,
            'actions' => json_encode($record['actions'] ?? []),
            'delivery_email' => $record['deliveryEmail'] ?? $record['delivery_email'] ?? true,
            'delivery_push' => $record['deliveryPush'] ?? $record['delivery_push'] ?? true,
            'delivery_sms' => $record['deliverySms'] ?? $record['delivery_sms'] ?? false,
            'delivery_in_app' => $record['deliveryInApp'] ?? $record['delivery_in_app'] ?? true,
            'trigger_date' => $this->parseDateTime($record['triggerDate'] ?? $record['trigger_date'] ?? null) ?? date('Y-m-d H:i:s'),
            'expiry_date' => $this->parseDateTime($record['expiryDate'] ?? $record['expiry_date'] ?? null),
            'recurring' => $record['recurring'] ?? false,
            'recurrence_pattern' => $record['recurrencePattern'] ?? $record['recurrence_pattern'] ?? null,
            'created_at' => $this->parseDateTime($record['createdAt'] ?? $record['created_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'updated_at' => $this->parseDateTime($record['updatedAt'] ?? $record['updated_at'] ?? null) ?? date('Y-m-d H:i:s'),
            'acknowledged_at' => $this->parseDateTime($record['acknowledgedAt'] ?? $record['acknowledged_at'] ?? null),
            'acknowledged_by' => $record['acknowledgedBy'] ?? $record['acknowledged_by'] ?? null
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    private function executeQuery($sql, $params) {
        if ($this->dryRun) {
            $this->log("DRY RUN: Would execute query with params: " . json_encode($params));
            return true;
        }
        
        try {
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            $this->log("SQL Error: " . $e->getMessage(), 'ERROR');
            throw $e;
        }
    }
    
    private function createBackup($tableName) {
        $backupTable = $tableName . '_backup';
        $sql = "INSERT INTO $backupTable SELECT * FROM $tableName";
        
        try {
            $this->pdo->exec("DELETE FROM $backupTable");
            $this->pdo->exec($sql);
            $this->log("Created backup for $tableName");
        } catch (PDOException $e) {
            $this->log("Failed to create backup for $tableName: " . $e->getMessage(), 'WARNING');
        }
    }
    
    private function updateProgress($processed, $success, $failed) {
        if ($this->logId) {
            $stmt = $this->pdo->prepare("SELECT log_migration_progress(?, ?, ?, ?)");
            $stmt->execute([$this->logId, $processed, $success, $failed]);
        }
    }
    
    private function completeLog($status) {
        if ($this->logId) {
            $stmt = $this->pdo->prepare("SELECT log_migration_complete(?, ?)");
            $stmt->execute([$this->logId, $status]);
        }
    }
    
    // Utility methods for data transformation
    private function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
    
    private function parseDateTime($dateString) {
        if (!$dateString) return null;
        
        try {
            $date = new DateTime($dateString);
            return $date->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }
    
    private function parseDate($dateString) {
        if (!$dateString) return null;
        
        try {
            $date = new DateTime($dateString);
            return $date->format('Y-m-d');
        } catch (Exception $e) {
            return null;
        }
    }
    
    private function arrayToPostgresArray($array) {
        if (!is_array($array) || empty($array)) {
            return '{}';
        }
        
        $escaped = array_map(function($item) {
            return '"' . str_replace('"', '\\"', $item) . '"';
        }, $array);
        
        return '{' . implode(',', $escaped) . '}';
    }
    
    // Mapping methods for enum values
    private function mapUserRole($role) {
        $mapping = [
            'administrator' => 'admin',
            'admin' => 'admin',
            'inspector' => 'inspector',
            'user' => 'user'
        ];
        return $mapping[strtolower($role)] ?? 'user';
    }
    
    private function mapUserStatus($status) {
        $mapping = [
            'active' => 'active',
            'inactive' => 'inactive',
            'suspended' => 'suspended',
            'disabled' => 'inactive'
        ];
        return $mapping[strtolower($status)] ?? 'active';
    }
    
    private function mapPharmacyStatus($status) {
        $mapping = [
            'active' => 'active',
            'inactive' => 'inactive',
            'closed' => 'closed',
            'suspended' => 'inactive'
        ];
        return $mapping[strtolower($status)] ?? 'active';
    }
    
    private function mapLicenseStatus($status) {
        $mapping = [
            'active' => 'active',
            'expired' => 'expired',
            'suspended' => 'suspended',
            'revoked' => 'revoked',
            'valid' => 'active'
        ];
        return $mapping[strtolower($status)] ?? 'active';
    }
    
    private function mapInspectionType($type) {
        $mapping = [
            'routine' => 'routine',
            'complaint' => 'complaint',
            'follow_up' => 'follow_up',
            'followup' => 'follow_up',
            'random' => 'random',
            'license_renewal' => 'license_renewal'
        ];
        return $mapping[strtolower($type)] ?? 'routine';
    }
    
    private function mapInspectionStatus($status) {
        $mapping = [
            'scheduled' => 'scheduled',
            'in_progress' => 'in_progress',
            'inprogress' => 'in_progress',
            'completed' => 'completed',
            'cancelled' => 'cancelled',
            'canceled' => 'cancelled'
        ];
        return $mapping[strtolower($status)] ?? 'scheduled';
    }
    
    private function mapPriority($priority) {
        $mapping = [
            'low' => 'low',
            'medium' => 'medium',
            'high' => 'high',
            'urgent' => 'urgent',
            'critical' => 'urgent'
        ];
        return $mapping[strtolower($priority)] ?? 'medium';
    }
    
    private function mapComplaintStatus($status) {
        $mapping = [
            'new' => 'new',
            'acknowledged' => 'acknowledged',
            'investigating' => 'investigating',
            'resolved' => 'resolved',
            'closed' => 'closed',
            'rejected' => 'rejected'
        ];
        return $mapping[strtolower($status)] ?? 'new';
    }
    
    private function mapViolationSeverity($severity) {
        $mapping = [
            'minor' => 'minor',
            'major' => 'major',
            'critical' => 'critical',
            'low' => 'minor',
            'medium' => 'major',
            'high' => 'critical'
        ];
        return $mapping[strtolower($severity)] ?? 'minor';
    }
    
    private function mapViolationStatus($status) {
        $mapping = [
            'open' => 'open',
            'acknowledged' => 'acknowledged',
            'corrected' => 'corrected',
            'pending_verification' => 'pending_verification',
            'closed' => 'closed'
        ];
        return $mapping[strtolower($status)] ?? 'open';
    }
    
    private function mapPaymentStatus($status) {
        $mapping = [
            'pending' => 'pending',
            'paid' => 'paid',
            'waived' => 'waived',
            'appealed' => 'appealed'
        ];
        return $mapping[strtolower($status)] ?? 'pending';
    }
    
    private function mapAlertType($type) {
        $mapping = [
            'license_expiry' => 'license_expiry',
            'inspection_due' => 'inspection_due',
            'violation_deadline' => 'violation_deadline',
            'complaint_escalation' => 'complaint_escalation',
            'system' => 'system'
        ];
        return $mapping[strtolower($type)] ?? 'system';
    }
    
    private function mapAlertSeverity($severity) {
        $mapping = [
            'info' => 'info',
            'warning' => 'warning',
            'error' => 'error',
            'critical' => 'critical'
        ];
        return $mapping[strtolower($severity)] ?? 'info';
    }
    
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        echo "[$timestamp] [$level] $message" . PHP_EOL;
    }
    
    public function validateMigration() {
        $this->log("Validating migrated data...");
        
        try {
            $stmt = $this->pdo->query("SELECT * FROM validate_migration_data()");
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($results as $result) {
                $status = $result['validation_status'] === 'PASS' ? 'PASS' : 'FAIL';
                $this->log("Validation {$result['table_name']}: $status ({$result['total_records']} records)");
                
                if ($result['issues']) {
                    $this->log("Issues: {$result['issues']}", 'WARNING');
                }
            }
            
        } catch (Exception $e) {
            $this->log("Validation failed: " . $e->getMessage(), 'ERROR');
        }
    }
    
    public function getMigrationSummary() {
        try {
            $stmt = $this->pdo->query("SELECT * FROM get_migration_summary()");
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $this->log("Migration Summary:");
            $this->log(str_repeat('-', 80));
            
            foreach ($results as $result) {
                $this->log(sprintf(
                    "%-15s %-15s %8d %8d %8d %6.1f%% %10s %s",
                    $result['table_name'],
                    $result['operation'],
                    $result['records_processed'],
                    $result['records_success'],
                    $result['records_failed'],
                    $result['success_rate'],
                    $result['duration'] ?? 'N/A',
                    $result['status']
                ));
            }
            
        } catch (Exception $e) {
            $this->log("Failed to get migration summary: " . $e->getMessage(), 'ERROR');
        }
    }
}

// Command line interface
if (php_sapi_name() === 'cli') {
    $options = [];
    $specificTable = null;
    
    // Parse command line arguments
    for ($i = 1; $i < $argc; $i++) {
        $arg = $argv[$i];
        
        if ($arg === '--dry-run') {
            $options['dry-run'] = true;
        } elseif (strpos($arg, '--table=') === 0) {
            $specificTable = substr($arg, 8);
        } elseif (strpos($arg, '--batch-size=') === 0) {
            $options['batch-size'] = (int)substr($arg, 13);
        } elseif ($arg === '--help' || $arg === '-h') {
            echo "Usage: php migrate-data.php [options]\n";
            echo "Options:\n";
            echo "  --dry-run              Run without making changes\n";
            echo "  --table=tablename      Migrate specific table only\n";
            echo "  --batch-size=1000      Set batch size (default: 1000)\n";
            echo "  --help, -h             Show this help\n";
            exit(0);
        }
    }
    
    try {
        $migrator = new DataMigrator($options);
        $migrator->migrate($specificTable);
        $migrator->validateMigration();
        $migrator->getMigrationSummary();
        
        echo "\nMigration completed successfully!\n";
        
    } catch (Exception $e) {
        echo "Migration failed: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    echo "This script must be run from command line.\n";
    exit(1);
}