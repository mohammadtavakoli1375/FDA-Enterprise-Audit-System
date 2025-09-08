<?php
/**
 * Complaint Model v2
 * Enhanced complaint management with comprehensive fields
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/JsonDatabase.php';
require_once __DIR__ . '/../utils/Tracking.php';
require_once __DIR__ . '/../utils/NotificationSystemV2.php';

class ComplaintV2 {
    private $db;
    
    // Valid values for enum fields
    const CATEGORIES = ['pricing', 'shortage', 'quality', 'staff_behavior', 'hygiene', 'other'];
    const SEVERITIES = ['low', 'medium', 'high'];
    const PRIORITIES = ['normal', 'urgent', 'critical'];
    const SUBMIT_TYPES = ['normal', 'urgent'];
    const IMPACT_TYPES = ['individual', 'public'];
    const STATUSES = ['draft', 'submitted', 'in_review', 'resolved', 'closed'];
    const NOTIFY_METHODS = ['sms', 'email', 'inapp'];
    
    public function __construct() {
        $this->db = new JsonDatabase();
    }
    
    /**
     * Create a new complaint
     * 
     * @param array $data Complaint data
     * @return array Result with complaint ID and tracking code
     * @throws Exception If validation fails or creation fails
     */
    public function create($data) {
        // Validate required fields
        $this->validateComplaintData($data);
        
        // Generate unique ID and tracking code
        $complaintId = 'complaint_v2_' . time() . '_' . rand(1000, 9999);
        $trackingCode = Tracking::generateUnique([$this, 'trackingCodeExists']);
        
        // Prepare complaint data
        $complaint = [
            'id' => $complaintId,
            'user_id' => $data['user_id'],
            'tracking_code' => $trackingCode,
            'version' => 'v2',
            
            // Basic information
            'title' => trim($data['title']),
            'category' => $data['category'],
            'description' => trim($data['description']),
            
            // Event details
            'event_date' => $data['event_date'] ?? null,
            'event_time' => $data['event_time'] ?? null,
            
            // Pharmacy information
            'pharmacy_id' => $data['pharmacy_id'] ?? null,
            'pharmacy_name' => $data['pharmacy_name'] ?? null,
            
            // Severity and priority
            'severity' => $data['severity'] ?? 'medium',
            'priority' => $data['priority'] ?? 'normal',
            
            // Location
            'location_lat' => $data['location_lat'] ?? null,
            'location_lng' => $data['location_lng'] ?? null,
            
            // Attachments
            'attachments' => $data['attachments'] ?? [],
            
            // Contact information (handle anonymous)
            'contact_name' => $data['is_anonymous'] ? null : ($data['contact_name'] ?? null),
            'contact_phone' => $data['is_anonymous'] ? null : ($data['contact_phone'] ?? null),
            'contact_email' => $data['is_anonymous'] ? null : ($data['contact_email'] ?? null),
            'is_anonymous' => $data['is_anonymous'] ?? false,
            
            // Submission details
            'submit_type' => $data['submit_type'] ?? 'normal',
            
            // Drug information
            'drug_name' => $data['drug_name'] ?? null,
            'irc_code' => $data['irc_code'] ?? null,
            'prescription_no' => $data['prescription_no'] ?? null,
            'invoice_no' => $data['invoice_no'] ?? null,
            'prescriber_name' => $data['prescriber_name'] ?? null,
            
            // Additional fields
            'topic' => $data['topic'] ?? null,
            'impact_type' => $data['impact_type'] ?? 'individual',
            'notify_via' => $data['notify_via'] ?? ['inapp'],
            'ai_suggested_category' => $data['ai_suggested_category'] ?? null,
            
            // Status
            'status' => $data['status'] ?? 'submitted',
            
            // Timestamps
            'created_at' => date('c'),
            'updated_at' => date('c')
        ];
        
        // Save to database (use separate collection for v2)
        $complaints = $this->db->read('complaints_v2');
        $complaints[] = $complaint;
        $this->db->write('complaints_v2', $complaints);
        
        // Send notification
        try {
            $notificationSystem = new NotificationSystemV2();
            $notificationSystem->sendComplaintNotification($complaint, 'created');
        } catch (Exception $e) {
            error_log('Failed to send complaint notification: ' . $e->getMessage());
        }
        
        return [
            'id' => $complaintId,
            'tracking_code' => $trackingCode,
            'status' => $complaint['status']
        ];
    }
    
    /**
     * Update an existing complaint
     * 
     * @param string $id Complaint ID
     * @param array $data Updated data
     * @param string $userId User ID (for ownership check)
     * @return bool Success status
     * @throws Exception If complaint not found or access denied
     */
    public function update($id, $data, $userId) {
        $complaints = $this->db->read('complaints_v2');
        $complaintIndex = null;
        
        // Find complaint
        foreach ($complaints as $index => $complaint) {
            if ($complaint['id'] === $id) {
                // Check ownership
                if ($complaint['user_id'] !== $userId) {
                    throw new Exception('Access denied: You can only update your own complaints');
                }
                
                // Check if complaint can be updated
                if (!in_array($complaint['status'], ['draft', 'submitted'])) {
                    throw new Exception('Complaint cannot be updated in current status: ' . $complaint['status']);
                }
                
                $complaintIndex = $index;
                break;
            }
        }
        
        if ($complaintIndex === null) {
            throw new Exception('Complaint not found');
        }
        
        // Validate updated data
        $this->validateComplaintData($data, true);
        
        // Update fields
        $complaint = &$complaints[$complaintIndex];
        
        // Update allowed fields
        $allowedFields = [
            'title', 'category', 'description', 'event_date', 'event_time',
            'pharmacy_id', 'pharmacy_name', 'severity', 'priority',
            'location_lat', 'location_lng', 'contact_name', 'contact_phone',
            'contact_email', 'is_anonymous', 'submit_type', 'drug_name',
            'irc_code', 'prescription_no', 'invoice_no', 'prescriber_name',
            'topic', 'impact_type', 'notify_via', 'status'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $complaint[$field] = $data[$field];
            }
        }
        
        // Handle anonymous contact info
        if (isset($data['is_anonymous']) && $data['is_anonymous']) {
            $complaint['contact_name'] = null;
            $complaint['contact_phone'] = null;
            $complaint['contact_email'] = null;
        }
        
        $complaint['updated_at'] = date('c');
        
        // Save changes
        $this->db->write('complaints_v2', $complaints);
        
        // Send notification
        try {
            $notificationSystem = new NotificationSystemV2();
            $notificationSystem->sendComplaintNotification($complaint, 'updated');
        } catch (Exception $e) {
            error_log('Failed to send complaint update notification: ' . $e->getMessage());
        }
        
        return true;
    }
    
    /**
     * Find complaint by ID for specific user
     * 
     * @param string $id Complaint ID
     * @param string $userId User ID
     * @return array|null Complaint data or null if not found
     */
    public function findByIdForUser($id, $userId) {
        $complaints = $this->db->read('complaints_v2');
        
        foreach ($complaints as $complaint) {
            if ($complaint['id'] === $id && $complaint['user_id'] === $userId) {
                return $complaint;
            }
        }
        
        return null;
    }
    
    /**
     * Find complaint by tracking code for specific user
     * 
     * @param string $trackingCode Tracking code
     * @param string $userId User ID
     * @return array|null Complaint data or null if not found
     */
    public function findByTrackingCodeForUser($trackingCode, $userId) {
        $complaints = $this->db->read('complaints_v2');
        
        foreach ($complaints as $complaint) {
            if ($complaint['tracking_code'] === $trackingCode && $complaint['user_id'] === $userId) {
                return $complaint;
            }
        }
        
        return null;
    }
    
    /**
     * List complaints for specific user
     * 
     * @param string $userId User ID
     * @param array $filters Optional filters
     * @param int $limit Optional limit
     * @param int $offset Optional offset
     * @return array List of complaints
     */
    public function listByUser($userId, $filters = [], $limit = null, $offset = 0) {
        $complaints = $this->db->read('complaints_v2');
        $userComplaints = [];
        
        // Filter by user
        foreach ($complaints as $complaint) {
            if ($complaint['user_id'] === $userId) {
                $userComplaints[] = $complaint;
            }
        }
        
        // Apply additional filters
        if (!empty($filters)) {
            $userComplaints = array_filter($userComplaints, function($complaint) use ($filters) {
                foreach ($filters as $field => $value) {
                    if (isset($complaint[$field]) && $complaint[$field] !== $value) {
                        return false;
                    }
                }
                return true;
            });
        }
        
        // Sort by created_at descending
        usort($userComplaints, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        // Apply pagination
        if ($limit !== null) {
            $userComplaints = array_slice($userComplaints, $offset, $limit);
        }
        
        return $userComplaints;
    }
    
    /**
     * Attach files to complaint
     * 
     * @param string $id Complaint ID
     * @param array $fileMetadata File metadata from FileForensics
     * @param string $userId User ID for ownership check
     * @return bool Success status
     */
    public function attachFiles($id, $fileMetadata, $userId) {
        $complaints = $this->db->read('complaints_v2');
        
        foreach ($complaints as &$complaint) {
            if ($complaint['id'] === $id && $complaint['user_id'] === $userId) {
                if (!isset($complaint['attachments'])) {
                    $complaint['attachments'] = [];
                }
                
                // Add new files to attachments
                $complaint['attachments'] = array_merge($complaint['attachments'], $fileMetadata);
                $complaint['updated_at'] = date('c');
                
                $this->db->write('complaints_v2', $complaints);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Check if tracking code exists
     * 
     * @param string $trackingCode Tracking code to check
     * @return bool True if exists, false otherwise
     */
    public function trackingCodeExists($trackingCode) {
        $complaints = $this->db->read('complaints_v2');
        
        foreach ($complaints as $complaint) {
            if ($complaint['tracking_code'] === $trackingCode) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Validate complaint data
     * 
     * @param array $data Data to validate
     * @param bool $isUpdate Whether this is an update operation
     * @throws Exception If validation fails
     */
    private function validateComplaintData($data, $isUpdate = false) {
        // Required fields for creation
        if (!$isUpdate) {
            $requiredFields = ['title', 'category', 'description', 'user_id'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Field '{$field}' is required");
                }
            }
        }
        
        // Validate category
        if (isset($data['category']) && !in_array($data['category'], self::CATEGORIES)) {
            throw new Exception('Invalid category. Must be one of: ' . implode(', ', self::CATEGORIES));
        }
        
        // Validate severity
        if (isset($data['severity']) && !in_array($data['severity'], self::SEVERITIES)) {
            throw new Exception('Invalid severity. Must be one of: ' . implode(', ', self::SEVERITIES));
        }
        
        // Validate priority
        if (isset($data['priority']) && !in_array($data['priority'], self::PRIORITIES)) {
            throw new Exception('Invalid priority. Must be one of: ' . implode(', ', self::PRIORITIES));
        }
        
        // Validate submit_type
        if (isset($data['submit_type']) && !in_array($data['submit_type'], self::SUBMIT_TYPES)) {
            throw new Exception('Invalid submit_type. Must be one of: ' . implode(', ', self::SUBMIT_TYPES));
        }
        
        // Validate impact_type
        if (isset($data['impact_type']) && !in_array($data['impact_type'], self::IMPACT_TYPES)) {
            throw new Exception('Invalid impact_type. Must be one of: ' . implode(', ', self::IMPACT_TYPES));
        }
        
        // Validate status
        if (isset($data['status']) && !in_array($data['status'], self::STATUSES)) {
            throw new Exception('Invalid status. Must be one of: ' . implode(', ', self::STATUSES));
        }
        
        // Validate notify_via
        if (isset($data['notify_via'])) {
            if (!is_array($data['notify_via'])) {
                throw new Exception('notify_via must be an array');
            }
            foreach ($data['notify_via'] as $method) {
                if (!in_array($method, self::NOTIFY_METHODS)) {
                    throw new Exception('Invalid notify method: ' . $method . '. Must be one of: ' . implode(', ', self::NOTIFY_METHODS));
                }
            }
        }
        
        // Validate location coordinates
        if (isset($data['location_lat']) || isset($data['location_lng'])) {
            if (isset($data['location_lat']) && !isset($data['location_lng'])) {
                throw new Exception('Both location_lat and location_lng must be provided together');
            }
            if (isset($data['location_lng']) && !isset($data['location_lat'])) {
                throw new Exception('Both location_lat and location_lng must be provided together');
            }
            
            if (isset($data['location_lat'])) {
                $lat = floatval($data['location_lat']);
                $lng = floatval($data['location_lng']);
                
                if ($lat < -90 || $lat > 90) {
                    throw new Exception('Invalid latitude. Must be between -90 and 90');
                }
                if ($lng < -180 || $lng > 180) {
                    throw new Exception('Invalid longitude. Must be between -180 and 180');
                }
            }
        }
        
        // Validate email format
        if (isset($data['contact_email']) && !empty($data['contact_email'])) {
            if (!filter_var($data['contact_email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Invalid email format');
            }
        }
        
        // Validate phone format (basic)
        if (isset($data['contact_phone']) && !empty($data['contact_phone'])) {
            if (!preg_match('/^[0-9+\-\s()]+$/', $data['contact_phone'])) {
                throw new Exception('Invalid phone number format');
            }
        }
    }
}