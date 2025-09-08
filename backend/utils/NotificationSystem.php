<?php
/**
 * Notification System
 * سیستم اعلانات و پیام‌رسانی بلادرنگ
 */

require_once __DIR__ . '/../config/database.php';

class NotificationSystem {
    private $redis;
    private $channels;
    
    public function __construct() {
        $this->redis = getRedisConnection();
        $this->channels = [
            'notifications' => 'fda:notifications',
            'alerts' => 'fda:alerts',
            'system' => 'fda:system',
            'capa' => 'fda:capa',
            'inspections' => 'fda:inspections'
        ];
    }
    
    /**
     * Send notification to user(s)
     */
    public function sendNotification($notification) {
        try {
            // Validate notification data
            $validation = $this->validateNotification($notification);
            if (!$validation['valid']) {
                throw new Exception('Invalid notification data: ' . implode(', ', $validation['errors']));
            }
            
            // Generate notification ID
            $notificationId = $this->generateNotificationId();
            
            // Prepare notification data
            $notificationData = [
                'id' => $notificationId,
                'type' => $notification['type'],
                'title' => $notification['title'],
                'message' => $notification['message'],
                'data' => $notification['data'] ?? [],
                'priority' => $notification['priority'] ?? 'normal',
                'sender_id' => $notification['sender_id'] ?? null,
                'created_at' => date('Y-m-d H:i:s'),
                'expires_at' => $notification['expires_at'] ?? null,
                'action_url' => $notification['action_url'] ?? null,
                'icon' => $notification['icon'] ?? null,
                'sound' => $notification['sound'] ?? null
            ];
            
            // Store notification in database
            $this->storeNotification($notificationData, $notification['recipients']);
            
            // Send real-time notifications
            $this->sendRealTimeNotifications($notificationData, $notification['recipients']);
            
            // Queue for additional processing (email, SMS, push)
            $this->queueAdditionalNotifications($notificationData, $notification['recipients']);
            
            return [
                'success' => true,
                'notification_id' => $notificationId,
                'recipients_count' => count($notification['recipients'])
            ];
            
        } catch (Exception $e) {
            error_log("Notification error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send system alert
     */
    public function sendAlert($alert) {
        $alertData = [
            'type' => 'system_alert',
            'title' => $alert['title'],
            'message' => $alert['message'],
            'priority' => $alert['priority'] ?? 'high',
            'data' => array_merge($alert['data'] ?? [], [
                'alert_type' => $alert['alert_type'] ?? 'general',
                'severity' => $alert['severity'] ?? 'warning'
            ]),
            'recipients' => $alert['recipients'] ?? $this->getSystemAdmins(),
            'icon' => 'alert-triangle',
            'sound' => 'alert'
        ];
        
        return $this->sendNotification($alertData);
    }
    
    /**
     * Send CAPA notification
     */
    public function sendCAPANotification($capaId, $action, $userId, $additionalData = []) {
        $capa = Database::find('capas', $capaId);
        if (!$capa) {
            return ['success' => false, 'error' => 'CAPA not found'];
        }
        
        $user = Database::find('users', $userId);
        $userName = $user ? ($user['first_name'] . ' ' . $user['last_name']) : 'کاربر';
        
        // Determine notification content based on action
        $notificationContent = $this->getCAPANotificationContent($action, $capa, $userName);
        
        // Determine recipients
        $recipients = $this->getCAPANotificationRecipients($capa, $action, $userId);
        
        $notification = [
            'type' => 'capa_update',
            'title' => $notificationContent['title'],
            'message' => $notificationContent['message'],
            'priority' => $this->getCAPAPriority($capa['priority']),
            'sender_id' => $userId,
            'recipients' => $recipients,
            'data' => array_merge([
                'capa_id' => $capaId,
                'capa_title' => $capa['title'],
                'action' => $action,
                'old_status' => $additionalData['old_status'] ?? null,
                'new_status' => $additionalData['new_status'] ?? $capa['status']
            ], $additionalData),
            'action_url' => '/capa/' . $capaId,
            'icon' => 'clipboard-check'
        ];
        
        return $this->sendNotification($notification);
    }
    
    /**
     * Send inspection notification
     */
    public function sendInspectionNotification($inspectionId, $action, $userId, $additionalData = []) {
        $inspection = Database::find('inspections', $inspectionId);
        if (!$inspection) {
            return ['success' => false, 'error' => 'Inspection not found'];
        }
        
        $user = Database::find('users', $userId);
        $userName = $user ? ($user['first_name'] . ' ' . $user['last_name']) : 'کاربر';
        
        $notificationContent = $this->getInspectionNotificationContent($action, $inspection, $userName);
        $recipients = $this->getInspectionNotificationRecipients($inspection, $action, $userId);
        
        $notification = [
            'type' => 'inspection_update',
            'title' => $notificationContent['title'],
            'message' => $notificationContent['message'],
            'priority' => 'normal',
            'sender_id' => $userId,
            'recipients' => $recipients,
            'data' => array_merge([
                'inspection_id' => $inspectionId,
                'pharmacy_id' => $inspection['pharmacy_id'],
                'action' => $action
            ], $additionalData),
            'action_url' => '/inspections/' . $inspectionId,
            'icon' => 'search'
        ];
        
        return $this->sendNotification($notification);
    }
    
    /**
     * Get user notifications
     */
    public function getUserNotifications($userId, $options = []) {
        $limit = $options['limit'] ?? 50;
        $offset = $options['offset'] ?? 0;
        $unreadOnly = $options['unread_only'] ?? false;
        
        $criteria = ['user_id' => $userId];
        if ($unreadOnly) {
            $criteria['is_read'] = false;
        }
        
        $notifications = Database::where('user_notifications', $criteria, $limit, $offset);
        
        // Decode JSON data
        foreach ($notifications as &$notification) {
            $notification['data'] = json_decode($notification['data'] ?? '{}', true);
        }
        
        return $notifications;
    }
    
    /**
     * Mark notification as read
     */
    public function markAsRead($notificationId, $userId) {
        return Database::update('user_notifications', $notificationId, [
            'is_read' => true,
            'read_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Mark all notifications as read for user
     */
    public function markAllAsRead($userId) {
        $notifications = Database::where('user_notifications', [
            'user_id' => $userId,
            'is_read' => false
        ]);
        
        $count = 0;
        foreach ($notifications as $notification) {
            if ($this->markAsRead($notification['id'], $userId)) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /**
     * Get unread count for user
     */
    public function getUnreadCount($userId) {
        return Database::count('user_notifications', [
            'user_id' => $userId,
            'is_read' => false
        ]);
    }
    
    /**
     * Subscribe user to real-time notifications
     */
    public function subscribeUser($userId, $connectionId) {
        $subscriptionData = [
            'user_id' => $userId,
            'connection_id' => $connectionId,
            'subscribed_at' => date('Y-m-d H:i:s'),
            'last_ping' => date('Y-m-d H:i:s'),
            'is_active' => true
        ];
        
        // Store in Redis for quick access
        $this->redis->hset('user_connections', $userId, json_encode($subscriptionData));
        $this->redis->hset('connection_users', $connectionId, $userId);
        
        // Set expiration (30 minutes)
        $this->redis->expire('user_connections', 1800);
        $this->redis->expire('connection_users', 1800);
        
        return true;
    }
    
    /**
     * Unsubscribe user from real-time notifications
     */
    public function unsubscribeUser($userId, $connectionId = null) {
        if ($connectionId) {
            $this->redis->hdel('connection_users', $connectionId);
        }
        
        $this->redis->hdel('user_connections', $userId);
        
        return true;
    }
    
    /**
     * Send real-time notification via Server-Sent Events
     */
    public function sendSSENotification($userId, $data) {
        $connectionData = $this->redis->hget('user_connections', $userId);
        if (!$connectionData) {
            return false;
        }
        
        $connection = json_decode($connectionData, true);
        if (!$connection['is_active']) {
            return false;
        }
        
        // Publish to Redis channel for SSE handler
        $message = [
            'user_id' => $userId,
            'connection_id' => $connection['connection_id'],
            'data' => $data,
            'timestamp' => time()
        ];
        
        $this->redis->publish($this->channels['notifications'], json_encode($message));
        
        return true;
    }
    
    /**
     * Process notification queue
     */
    public function processNotificationQueue() {
        $queueKey = 'notification_queue';
        
        while (true) {
            // Get notification from queue (blocking)
            $item = $this->redis->blpop($queueKey, 5); // 5 second timeout
            
            if (!$item) {
                continue; // Timeout, continue loop
            }
            
            $notificationData = json_decode($item[1], true);
            
            try {
                $this->processQueuedNotification($notificationData);
            } catch (Exception $e) {
                error_log("Queue processing error: " . $e->getMessage());
                
                // Re-queue with retry count
                $notificationData['retry_count'] = ($notificationData['retry_count'] ?? 0) + 1;
                
                if ($notificationData['retry_count'] < 3) {
                    $this->redis->rpush($queueKey, json_encode($notificationData));
                }
            }
        }
    }
    
    /**
     * Private helper methods
     */
    
    private function validateNotification($notification) {
        $errors = [];
        
        if (empty($notification['type'])) {
            $errors[] = 'Notification type is required';
        }
        
        if (empty($notification['title'])) {
            $errors[] = 'Notification title is required';
        }
        
        if (empty($notification['message'])) {
            $errors[] = 'Notification message is required';
        }
        
        if (empty($notification['recipients']) || !is_array($notification['recipients'])) {
            $errors[] = 'Recipients list is required and must be an array';
        }
        
        return ['valid' => empty($errors), 'errors' => $errors];
    }
    
    private function generateNotificationId() {
        return 'NOTIF-' . date('Ymd') . '-' . strtoupper(uniqid());
    }
    
    private function storeNotification($notificationData, $recipients) {
        // Store main notification
        $notification = Database::insert('notifications', [
            'id' => $notificationData['id'],
            'type' => $notificationData['type'],
            'title' => $notificationData['title'],
            'message' => $notificationData['message'],
            'data' => json_encode($notificationData['data']),
            'priority' => $notificationData['priority'],
            'sender_id' => $notificationData['sender_id'],
            'action_url' => $notificationData['action_url'],
            'icon' => $notificationData['icon'],
            'sound' => $notificationData['sound'],
            'expires_at' => $notificationData['expires_at']
        ]);
        
        // Store user notifications
        foreach ($recipients as $userId) {
            Database::insert('user_notifications', [
                'notification_id' => $notificationData['id'],
                'user_id' => $userId,
                'is_read' => false,
                'delivered_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        return $notification;
    }
    
    private function sendRealTimeNotifications($notificationData, $recipients) {
        foreach ($recipients as $userId) {
            $this->sendSSENotification($userId, [
                'type' => 'notification',
                'notification' => $notificationData
            ]);
        }
    }
    
    private function queueAdditionalNotifications($notificationData, $recipients) {
        $queueData = [
            'notification' => $notificationData,
            'recipients' => $recipients,
            'queued_at' => date('Y-m-d H:i:s')
        ];
        
        $this->redis->rpush('notification_queue', json_encode($queueData));
    }
    
    private function processQueuedNotification($queueData) {
        $notification = $queueData['notification'];
        $recipients = $queueData['recipients'];
        
        // Process email notifications
        if ($notification['priority'] === 'high' || $notification['priority'] === 'critical') {
            $this->sendEmailNotifications($notification, $recipients);
        }
        
        // Process SMS notifications for critical alerts
        if ($notification['priority'] === 'critical') {
            $this->sendSMSNotifications($notification, $recipients);
        }
        
        // Process push notifications
        $this->sendPushNotifications($notification, $recipients);
    }
    
    private function sendEmailNotifications($notification, $recipients) {
        // Email notification implementation
        // This would integrate with an email service like SendGrid, Mailgun, etc.
        foreach ($recipients as $userId) {
            $user = Database::find('users', $userId);
            if ($user && $user['email']) {
                // Queue email for sending
                $this->redis->rpush('email_queue', json_encode([
                    'to' => $user['email'],
                    'subject' => $notification['title'],
                    'body' => $notification['message'],
                    'template' => 'notification',
                    'data' => $notification['data']
                ]));
            }
        }
    }
    
    private function sendSMSNotifications($notification, $recipients) {
        // SMS notification implementation
        // This would integrate with an SMS service
        foreach ($recipients as $userId) {
            $user = Database::find('users', $userId);
            if ($user && $user['phone']) {
                $this->redis->rpush('sms_queue', json_encode([
                    'to' => $user['phone'],
                    'message' => $notification['title'] . ': ' . $notification['message']
                ]));
            }
        }
    }
    
    private function sendPushNotifications($notification, $recipients) {
        // Push notification implementation
        // This would integrate with Firebase Cloud Messaging or similar
        foreach ($recipients as $userId) {
            $this->redis->rpush('push_queue', json_encode([
                'user_id' => $userId,
                'title' => $notification['title'],
                'body' => $notification['message'],
                'data' => $notification['data'],
                'icon' => $notification['icon'],
                'sound' => $notification['sound']
            ]));
        }
    }
    
    private function getCAPANotificationContent($action, $capa, $userName) {
        $contents = [
            'created' => [
                'title' => 'CAPA جدید ایجاد شد',
                'message' => "CAPA جدید '{$capa['title']}' توسط {$userName} ایجاد شد"
            ],
            'status_changed' => [
                'title' => 'وضعیت CAPA تغییر یافت',
                'message' => "وضعیت CAPA '{$capa['title']}' توسط {$userName} تغییر یافت"
            ],
            'assigned' => [
                'title' => 'CAPA جدید به شما واگذار شد',
                'message' => "CAPA '{$capa['title']}' به شما واگذار شده است"
            ],
            'due_soon' => [
                'title' => 'CAPA نزدیک به سررسید',
                'message' => "CAPA '{$capa['title']}' تا {$capa['due_date']} باید تکمیل شود"
            ],
            'overdue' => [
                'title' => 'CAPA سررسید گذشته',
                'message' => "CAPA '{$capa['title']}' از سررسید گذشته است"
            ]
        ];
        
        return $contents[$action] ?? [
            'title' => 'به‌روزرسانی CAPA',
            'message' => "CAPA '{$capa['title']}' به‌روزرسانی شد"
        ];
    }
    
    private function getCAPANotificationRecipients($capa, $action, $userId) {
        $recipients = [];
        
        // Always notify assigned user (unless they are the sender)
        if ($capa['assigned_to'] !== $userId) {
            $recipients[] = $capa['assigned_to'];
        }
        
        // Notify creator (unless they are the sender)
        if ($capa['created_by'] !== $userId && !in_array($capa['created_by'], $recipients)) {
            $recipients[] = $capa['created_by'];
        }
        
        // For critical actions, notify supervisors
        if (in_array($action, ['created', 'status_changed', 'overdue'])) {
            $supervisors = $this->getPharmacySupervisors($capa['pharmacy_id']);
            foreach ($supervisors as $supervisor) {
                if (!in_array($supervisor, $recipients) && $supervisor !== $userId) {
                    $recipients[] = $supervisor;
                }
            }
        }
        
        return $recipients;
    }
    
    private function getInspectionNotificationContent($action, $inspection, $userName) {
        $contents = [
            'created' => [
                'title' => 'بازرسی جدید ایجاد شد',
                'message' => "بازرسی جدید توسط {$userName} ایجاد شد"
            ],
            'completed' => [
                'title' => 'بازرسی تکمیل شد',
                'message' => "بازرسی توسط {$userName} تکمیل شد"
            ],
            'scheduled' => [
                'title' => 'بازرسی زمان‌بندی شد',
                'message' => "بازرسی برای تاریخ {$inspection['scheduled_date']} زمان‌بندی شد"
            ]
        ];
        
        return $contents[$action] ?? [
            'title' => 'به‌روزرسانی بازرسی',
            'message' => 'بازرسی به‌روزرسانی شد'
        ];
    }
    
    private function getInspectionNotificationRecipients($inspection, $action, $userId) {
        $recipients = [];
        
        // Notify pharmacy operators
        $pharmacyUsers = Database::where('users', [
            'role' => 'pharmacy_operator',
            'status' => 'active'
        ]);
        
        foreach ($pharmacyUsers as $user) {
            if ($user['id'] !== $userId) {
                $recipients[] = $user['id'];
            }
        }
        
        // Notify inspectors
        if ($action === 'scheduled') {
            $inspectors = Database::where('users', [
                'role' => 'inspector',
                'status' => 'active'
            ]);
            
            foreach ($inspectors as $inspector) {
                if (!in_array($inspector['id'], $recipients) && $inspector['id'] !== $userId) {
                    $recipients[] = $inspector['id'];
                }
            }
        }
        
        return $recipients;
    }
    
    private function getCAPAPriority($capaPriority) {
        $priorityMap = [
            'low' => 'normal',
            'medium' => 'normal',
            'high' => 'high',
            'critical' => 'critical'
        ];
        
        return $priorityMap[$capaPriority] ?? 'normal';
    }
    
    private function getSystemAdmins() {
        $admins = Database::where('users', [
            'role' => 'admin',
            'status' => 'active'
        ]);
        
        return array_column($admins, 'id');
    }
    
    private function getPharmacySupervisors($pharmacyId) {
        // This would depend on your pharmacy-supervisor relationship structure
        // For now, return inspectors and admins
        $supervisors = Database::where('users', [
            'role' => 'inspector',
            'status' => 'active'
        ]);
        
        $admins = Database::where('users', [
            'role' => 'admin',
            'status' => 'active'
        ]);
        
        return array_merge(array_column($supervisors, 'id'), array_column($admins, 'id'));
    }
}

?>