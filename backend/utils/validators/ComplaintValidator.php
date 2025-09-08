<?php
/**
 * Complaint Validator v2
 * Comprehensive validation for citizen complaint forms
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

class ComplaintValidator {
    
    // Valid enum values
    const CATEGORIES = ['pricing', 'shortage', 'quality', 'staff_behavior', 'hygiene', 'other'];
    const SEVERITIES = ['low', 'medium', 'high'];
    const PRIORITIES = ['normal', 'urgent', 'critical'];
    const SUBMIT_TYPES = ['normal', 'urgent'];
    const IMPACT_TYPES = ['individual', 'public'];
    const STATUSES = ['draft', 'submitted', 'in_review', 'resolved', 'closed'];
    const NOTIFY_METHODS = ['sms', 'email', 'inapp'];
    
    private $errors = [];
    
    /**
     * Validate complaint data for creation
     * 
     * @param array $data Input data
     * @return array Validation result with 'valid' boolean and 'errors' array
     */
    public function validateCreate($data) {
        $this->errors = [];
        
        // Required fields
        $this->validateRequired($data, 'title', 'عنوان شکایت الزامی است');
        $this->validateRequired($data, 'category', 'دسته‌بندی شکایت الزامی است');
        $this->validateRequired($data, 'description', 'توضیحات شکایت الزامی است');
        $this->validateRequired($data, 'event_date', 'تاریخ رویداد الزامی است');
        
        // Validate individual fields
        $this->validateTitle($data);
        $this->validateCategory($data);
        $this->validateDescription($data);
        $this->validateEventDate($data);
        $this->validateEventTime($data);
        $this->validatePharmacyInfo($data);
        $this->validateSeverity($data);
        $this->validatePriority($data);
        $this->validateLocation($data);
        $this->validateContactInfo($data);
        $this->validateSubmitType($data);
        $this->validateDrugInfo($data);
        $this->validateImpactType($data);
        $this->validateNotifyVia($data);
        $this->validateStatus($data);
        
        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors
        ];
    }
    
    /**
     * Validate complaint data for update
     * 
     * @param array $data Input data
     * @return array Validation result
     */
    public function validateUpdate($data) {
        $this->errors = [];
        
        // For updates, only validate provided fields
        if (isset($data['title'])) $this->validateTitle($data);
        if (isset($data['category'])) $this->validateCategory($data);
        if (isset($data['description'])) $this->validateDescription($data);
        if (isset($data['event_date'])) $this->validateEventDate($data);
        if (isset($data['event_time'])) $this->validateEventTime($data);
        if (isset($data['pharmacy_id']) || isset($data['pharmacy_name'])) $this->validatePharmacyInfo($data);
        if (isset($data['severity'])) $this->validateSeverity($data);
        if (isset($data['priority'])) $this->validatePriority($data);
        if (isset($data['location_lat']) || isset($data['location_lng'])) $this->validateLocation($data);
        if (isset($data['contact_name']) || isset($data['contact_phone']) || isset($data['contact_email']) || isset($data['is_anonymous'])) {
            $this->validateContactInfo($data);
        }
        if (isset($data['submit_type'])) $this->validateSubmitType($data);
        if (isset($data['drug_name']) || isset($data['irc_code']) || isset($data['prescription_no'])) {
            $this->validateDrugInfo($data);
        }
        if (isset($data['impact_type'])) $this->validateImpactType($data);
        if (isset($data['notify_via'])) $this->validateNotifyVia($data);
        if (isset($data['status'])) $this->validateStatus($data);
        
        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors
        ];
    }
    
    /**
     * Validate draft complaint (minimal validation)
     * 
     * @param array $data Input data
     * @return array Validation result
     */
    public function validateDraft($data) {
        $this->errors = [];
        
        // Only title is required for draft
        $this->validateRequired($data, 'title', 'عنوان شکایت الزامی است');
        
        // Validate provided fields
        if (isset($data['title'])) $this->validateTitle($data);
        if (isset($data['category'])) $this->validateCategory($data);
        if (isset($data['description'])) $this->validateDescription($data);
        
        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors
        ];
    }
    
    /**
     * Validate required field
     */
    private function validateRequired($data, $field, $message) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $this->errors[$field] = $message;
        }
    }
    
    /**
     * Validate title
     */
    private function validateTitle($data) {
        if (isset($data['title'])) {
            $title = trim($data['title']);
            if (strlen($title) < 5) {
                $this->errors['title'] = 'عنوان شکایت باید حداقل 5 کاراکتر باشد';
            } elseif (strlen($title) > 255) {
                $this->errors['title'] = 'عنوان شکایت نباید بیش از 255 کاراکتر باشد';
            }
        }
    }
    
    /**
     * Validate category
     */
    private function validateCategory($data) {
        if (isset($data['category'])) {
            if (!in_array($data['category'], self::CATEGORIES)) {
                $this->errors['category'] = 'دسته‌بندی انتخاب شده معتبر نیست';
            }
        }
    }
    
    /**
     * Validate description
     */
    private function validateDescription($data) {
        if (isset($data['description'])) {
            $description = trim($data['description']);
            if (strlen($description) < 10) {
                $this->errors['description'] = 'توضیحات شکایت باید حداقل 10 کاراکتر باشد';
            } elseif (strlen($description) > 5000) {
                $this->errors['description'] = 'توضیحات شکایت نباید بیش از 5000 کاراکتر باشد';
            }
        }
    }
    
    /**
     * Validate event date
     */
    private function validateEventDate($data) {
        if (isset($data['event_date'])) {
            $date = $data['event_date'];
            
            // Check date format
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $this->errors['event_date'] = 'فرمت تاریخ رویداد صحیح نیست (YYYY-MM-DD)';
                return;
            }
            
            // Check if date is valid
            $dateTime = DateTime::createFromFormat('Y-m-d', $date);
            if (!$dateTime || $dateTime->format('Y-m-d') !== $date) {
                $this->errors['event_date'] = 'تاریخ رویداد معتبر نیست';
                return;
            }
            
            // Check if date is not in future
            $today = new DateTime();
            if ($dateTime > $today) {
                $this->errors['event_date'] = 'تاریخ رویداد نمی‌تواند در آینده باشد';
            }
            
            // Check if date is not too old (more than 2 years)
            $twoYearsAgo = new DateTime('-2 years');
            if ($dateTime < $twoYearsAgo) {
                $this->errors['event_date'] = 'تاریخ رویداد نمی‌تواند بیش از 2 سال قبل باشد';
            }
        }
    }
    
    /**
     * Validate event time
     */
    private function validateEventTime($data) {
        if (isset($data['event_time']) && !empty($data['event_time'])) {
            $time = $data['event_time'];
            
            // Check time format (HH:MM or HH:MM:SS)
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $time)) {
                $this->errors['event_time'] = 'فرمت زمان رویداد صحیح نیست (HH:MM)';
            }
        }
    }
    
    /**
     * Validate pharmacy information
     */
    private function validatePharmacyInfo($data) {
        if (isset($data['pharmacy_name'])) {
            $name = trim($data['pharmacy_name']);
            if (strlen($name) > 255) {
                $this->errors['pharmacy_name'] = 'نام داروخانه نباید بیش از 255 کاراکتر باشد';
            }
        }
        
        if (isset($data['pharmacy_id'])) {
            $id = trim($data['pharmacy_id']);
            if (strlen($id) > 64) {
                $this->errors['pharmacy_id'] = 'شناسه داروخانه نباید بیش از 64 کاراکتر باشد';
            }
        }
    }
    
    /**
     * Validate severity
     */
    private function validateSeverity($data) {
        if (isset($data['severity'])) {
            if (!in_array($data['severity'], self::SEVERITIES)) {
                $this->errors['severity'] = 'شدت انتخاب شده معتبر نیست';
            }
        }
    }
    
    /**
     * Validate priority
     */
    private function validatePriority($data) {
        if (isset($data['priority'])) {
            if (!in_array($data['priority'], self::PRIORITIES)) {
                $this->errors['priority'] = 'اولویت انتخاب شده معتبر نیست';
            }
        }
    }
    
    /**
     * Validate location coordinates
     */
    private function validateLocation($data) {
        $hasLat = isset($data['location_lat']) && !empty($data['location_lat']);
        $hasLng = isset($data['location_lng']) && !empty($data['location_lng']);
        
        // Both or neither must be provided
        if ($hasLat && !$hasLng) {
            $this->errors['location_lng'] = 'طول جغرافیایی الزامی است وقتی عرض جغرافیایی ارائه شده';
        } elseif ($hasLng && !$hasLat) {
            $this->errors['location_lat'] = 'عرض جغرافیایی الزامی است وقتی طول جغرافیایی ارائه شده';
        }
        
        if ($hasLat && $hasLng) {
            $lat = floatval($data['location_lat']);
            $lng = floatval($data['location_lng']);
            
            if ($lat < -90 || $lat > 90) {
                $this->errors['location_lat'] = 'عرض جغرافیایی باید بین -90 تا 90 باشد';
            }
            
            if ($lng < -180 || $lng > 180) {
                $this->errors['location_lng'] = 'طول جغرافیایی باید بین -180 تا 180 باشد';
            }
        }
    }
    
    /**
     * Validate contact information
     */
    private function validateContactInfo($data) {
        $isAnonymous = isset($data['is_anonymous']) && $data['is_anonymous'];
        
        if (!$isAnonymous) {
            // At least one contact method should be provided for non-anonymous complaints
            $hasContact = false;
            
            if (isset($data['contact_name']) && !empty(trim($data['contact_name']))) {
                $hasContact = true;
                if (strlen(trim($data['contact_name'])) > 255) {
                    $this->errors['contact_name'] = 'نام تماس نباید بیش از 255 کاراکتر باشد';
                }
            }
            
            if (isset($data['contact_phone']) && !empty(trim($data['contact_phone']))) {
                $hasContact = true;
                $phone = trim($data['contact_phone']);
                if (!preg_match('/^[0-9+\-\s()]+$/', $phone)) {
                    $this->errors['contact_phone'] = 'فرمت شماره تماس صحیح نیست';
                } elseif (strlen($phone) > 20) {
                    $this->errors['contact_phone'] = 'شماره تماس نباید بیش از 20 کاراکتر باشد';
                }
            }
            
            if (isset($data['contact_email']) && !empty(trim($data['contact_email']))) {
                $hasContact = true;
                $email = trim($data['contact_email']);
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $this->errors['contact_email'] = 'فرمت ایمیل صحیح نیست';
                } elseif (strlen($email) > 255) {
                    $this->errors['contact_email'] = 'ایمیل نباید بیش از 255 کاراکتر باشد';
                }
            }
            
            if (!$hasContact) {
                $this->errors['contact_info'] = 'حداقل یک روش تماس (نام، تلفن یا ایمیل) الزامی است';
            }
        }
    }
    
    /**
     * Validate submit type
     */
    private function validateSubmitType($data) {
        if (isset($data['submit_type'])) {
            if (!in_array($data['submit_type'], self::SUBMIT_TYPES)) {
                $this->errors['submit_type'] = 'نوع ارسال انتخاب شده معتبر نیست';
            }
        }
    }
    
    /**
     * Validate drug information
     */
    private function validateDrugInfo($data) {
        if (isset($data['drug_name']) && strlen(trim($data['drug_name'])) > 255) {
            $this->errors['drug_name'] = 'نام دارو نباید بیش از 255 کاراکتر باشد';
        }
        
        if (isset($data['irc_code']) && strlen(trim($data['irc_code'])) > 50) {
            $this->errors['irc_code'] = 'کد IRC نباید بیش از 50 کاراکتر باشد';
        }
        
        if (isset($data['prescription_no']) && strlen(trim($data['prescription_no'])) > 100) {
            $this->errors['prescription_no'] = 'شماره نسخه نباید بیش از 100 کاراکتر باشد';
        }
        
        if (isset($data['invoice_no']) && strlen(trim($data['invoice_no'])) > 100) {
            $this->errors['invoice_no'] = 'شماره فاکتور نباید بیش از 100 کاراکتر باشد';
        }
        
        if (isset($data['prescriber_name']) && strlen(trim($data['prescriber_name'])) > 255) {
            $this->errors['prescriber_name'] = 'نام پزشک تجویزکننده نباید بیش از 255 کاراکتر باشد';
        }
    }
    
    /**
     * Validate impact type
     */
    private function validateImpactType($data) {
        if (isset($data['impact_type'])) {
            if (!in_array($data['impact_type'], self::IMPACT_TYPES)) {
                $this->errors['impact_type'] = 'نوع اثر انتخاب شده معتبر نیست';
            }
        }
    }
    
    /**
     * Validate notification methods
     */
    private function validateNotifyVia($data) {
        if (isset($data['notify_via'])) {
            if (!is_array($data['notify_via'])) {
                $this->errors['notify_via'] = 'روش‌های اطلاع‌رسانی باید آرایه باشد';
                return;
            }
            
            if (empty($data['notify_via'])) {
                $this->errors['notify_via'] = 'حداقل یک روش اطلاع‌رسانی انتخاب کنید';
                return;
            }
            
            foreach ($data['notify_via'] as $method) {
                if (!in_array($method, self::NOTIFY_METHODS)) {
                    $this->errors['notify_via'] = 'روش اطلاع‌رسانی "' . $method . '" معتبر نیست';
                    break;
                }
            }
        }
    }
    
    /**
     * Validate status
     */
    private function validateStatus($data) {
        if (isset($data['status'])) {
            if (!in_array($data['status'], self::STATUSES)) {
                $this->errors['status'] = 'وضعیت انتخاب شده معتبر نیست';
            }
        }
    }
    
    /**
     * Get validation errors
     * 
     * @return array Array of validation errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Check if validation passed
     * 
     * @return bool True if no errors, false otherwise
     */
    public function isValid() {
        return empty($this->errors);
    }
    
    /**
     * Get first error message
     * 
     * @return string|null First error message or null if no errors
     */
    public function getFirstError() {
        return empty($this->errors) ? null : reset($this->errors);
    }
}