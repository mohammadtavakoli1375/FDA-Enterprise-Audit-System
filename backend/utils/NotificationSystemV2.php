<?php
/**
 * Notification System v2
 * Enhanced notification system with SSE and Redis queue support
 * 
 * @version 2.0
 * @author FDA System
 * @date 2025-01-09
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/JsonDatabase.php';

class NotificationSystemV2 {
    private $db;
    private $redisEnabled;
    
    // Notification types
    const TYPES = [
        'complaint_created' => 'شکایت جدید ثبت شد',
        'complaint_updated' => 'شکایت بروزرسانی شد',
        'complaint_status_changed' => 'وضعیت شکایت تغییر کرد',
        'file_uploaded' => 'فایل جدید آپلود شد',
        'system_message' => 'پیام سیستم'
    ];
    
    // Notification channels
    const CHANNELS = ['sms', 'email', 'inapp', 'sse'];
    
    public function __construct() {
        $this->db = new JsonDatabase();
        $this->redisEnabled = extension_loaded('redis') && isset($_ENV['REDIS_ENABLED']) && $_ENV['REDIS_ENABLED'] === 'true';
    }
    
    /**
     * Send notification to user(s)
     * 
     * @param array $recipients Array of user IDs or 'all' for broadcast
     * @param string $type Notification type
     * @param string $title Notification title
     * @param string $message Notification message
     * @param array $data Additional data
     * @param array $channels Delivery channels
     * @return bool Success status
     */
    public function send($recipients, $type, $title, $message, $data = [], $channels = ['inapp']) {
        try {
            // Validate notification type
            if (!array_key_exists($type, self::TYPES)) {
                throw new Exception('Invalid notification type: ' . $type);
            }
            
            // Validate channels
            foreach ($channels as $channel) {
                if (!in_array($channel, self::CHANNELS)) {
                    throw new Exception('Invalid notification channel: ' . $channel);
                }
            }
            
            // Prepare notification data
            $notification = [
                'id' => 'notif_v2_' . time() . '_' . rand(1000, 9999),
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $data,
                'channels' => $channels,
                'created_at' => date('c'),
                'status' => 'pending'
            ];
            
            // Handle recipients
            if ($recipients === 'all') {
                $notification['recipients'] = 'all';
                $notification['broadcast'] = true;
            } else {
                $notification['recipients'] = is_array($recipients) ? $recipients : [$recipients];
                $notification['broadcast'] = false;
            }
            
            // Store notification
            $this->storeNotification($notification);
            
            // Process delivery channels
            foreach ($channels as $channel) {
                switch ($channel) {
                    case 'inapp':
                        $this->deliverInApp($notification);
                        break;
                    case 'sse':
                        $this->deliverSSE($notification);
                        break;
                    case 'email':
                        $this->queueEmail($notification);
                        break;
                    case 'sms':
                        $this->queueSMS($notification);
                        break;
                }
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log('NotificationSystemV2 Error: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send complaint-related notification
     * 
     * @param array $complaint Complaint data
     * @param string $action Action type (created, updated, status_changed)
     * @param array $additionalRecipients Additional recipients (inspectors, admins)
     * @return bool Success status
     */
    public function sendComplaintNotification($complaint, $action, $additionalRecipients = []) {
        $recipients = [$complaint['user_id']];
        
        // Add admins and inspectors for new complaints
        if ($action === 'created') {
            $adminInspectorUsers = $this->getUsersByRole(['admin', 'inspector']);
            $recipients = array_merge($recipients, $adminInspectorUsers);
        }
        
        // Add additional recipients (inspectors, admins)
        if (!empty($additionalRecipients)) {
            $recipients = array_merge($recipients, $additionalRecipients);
        }
        
        // Determine notification details based on action
        switch ($action) {
            case 'created':
                $type = 'complaint_created';
                $title = 'شکایت جدید ثبت شد';
                $message = 'شکایت شما با کد رهگیری ' . $complaint['tracking_code'] . ' ثبت شد.';
                break;
                
            case 'updated':
                $type = 'complaint_updated';
                $title = 'شکایت بروزرسانی شد';
                $message = 'شکایت شما با کد رهگیری ' . $complaint['tracking_code'] . ' بروزرسانی شد.';
                break;
                
            case 'status_changed':
                $type = 'complaint_status_changed';
                $title = 'وضعیت شکایت تغییر کرد';
                $message = 'وضعیت شکایت ' . $complaint['tracking_code'] . ' به "' . $this->getStatusLabel($complaint['status']) . '" تغییر کرد.';
                break;
                
            default:
                return false;
        }
        
        // Get user notification preferences
        $userChannels = $this->getUserNotificationChannels($complaint['user_id']);
        $channels = array_intersect($complaint['notify_via'] ?? ['inapp'], $userChannels);
        
        // Always include SSE for real-time updates
        if (!in_array('sse', $channels)) {
            $channels[] = 'sse';
        }
        
        return $this->send($recipients, $type, $title, $message, [
            'complaint_id' => $complaint['id'],
            'tracking_code' => $complaint['tracking_code'],
            'status' => $complaint['status'],
            'action' => $action
        ], $channels);
    }
    
    /**
     * Get users by role
     * 
     * @param array $roles Array of roles to search for
     * @return array Array of user IDs
     */
    private function getUsersByRole($roles) {
        $users = $this->db->read('users');
        $userIds = [];
        
        foreach ($users as $user) {
            if (in_array($user['role'], $roles)) {
                $userIds[] = $user['id'];
            }
        }
        
        return $userIds;
    }
    
    /**
     * Get notifications for user
     * 
     * @param string $userId User ID
     * @param int $limit Limit number of notifications
     * @param bool $unreadOnly Only unread notifications
     * @return array Notifications
     */
    public function getUserNotifications($userId, $limit = 20, $unreadOnly = false) {
        $notifications = $this->db->read('notifications_v2');
        $userNotifications = [];
        
        foreach ($notifications as $notification) {
            // Check if notification is for this user
            if ($notification['broadcast'] || 
                (is_array($notification['recipients']) && in_array($userId, $notification['recipients']))) {
                
                // Filter unread only if requested
                if ($unreadOnly && isset($notification['read_by'][$userId])) {
                    continue;
                }
                
                // Add read status for this user
                $notification['is_read'] = isset($notification['read_by'][$userId]);
                $userNotifications[] = $notification;
            }
        }
        
        // Sort by created_at descending
        usort($userNotifications, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        // Apply limit
        return array_slice($userNotifications, 0, $limit);
    }
    
    /**
     * Get SSE events for user
     * 
     * @param string $userId User ID
     * @param int $lastEventId Last event ID received
     * @return array SSE events
     */
    public function getSSEEvents($userId, $lastEventId = 0) {
        $notifications = $this->db->read('notifications_v2');
        $events = [];
        
        foreach ($notifications as $notification) {
            // Check if notification is for this user
            if ($notification['broadcast'] || 
                (is_array($notification['recipients']) && in_array($userId, $notification['recipients']))) {
                
                // Convert notification to SSE event format
                $eventId = intval(str_replace('notif_v2_', '', explode('_', $notification['id'])[2]));
                
                if ($eventId > $lastEventId) {
                    $events[] = [
                        'id' => $eventId,
                        'event' => 'notification',
                        'data' => json_encode([
                            'id' => $notification['id'],
                            'type' => $notification['type'],
                            'title' => $notification['title'],
                            'message' => $notification['message'],
                            'data' => $notification['data'],
                            'created_at' => $notification['created_at']
                        ])
                    ];
                }
            }
        }
        
        // Sort by event ID
        usort($events, function($a, $b) {
            return $a['id'] - $b['id'];
        });
        
        return $events;
    }
    
    /**
     * Mark notification as read
     * 
     * @param string $notificationId Notification ID
     * @param string $userId User ID
     * @return bool Success status
     */
    public function markAsRead($notificationId, $userId) {
        $notifications = $this->db->read('notifications_v2');
        
        foreach ($notifications as &$notification) {
            if ($notification['id'] === $notificationId) {
                if (!isset($notification['read_by'])) {
                    $notification['read_by'] = [];
                }
                $notification['read_by'][$userId] = date('c');
                
                $this->db->write('notifications_v2', $notifications);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Store notification in database
     * 
     * @param array $notification Notification data
     */
    private function storeNotification($notification) {
        $notifications = $this->db->read('notifications_v2');
        $notifications[] = $notification;
        
        // Keep only last 1000 notifications to prevent database bloat
        if (count($notifications) > 1000) {
            $notifications = array_slice($notifications, -1000);
        }
        
        $this->db->write('notifications_v2', $notifications);
    }
    
    /**
     * Deliver in-app notification
     * 
     * @param array $notification Notification data
     */
    private function deliverInApp($notification) {
        // In-app notifications are stored in database and retrieved via API
        // This method can be extended to trigger real-time UI updates
        
        // Log delivery
        error_log('In-app notification delivered: ' . $notification['id']);
    }
    
    /**
     * Deliver SSE notification
     * 
     * @param array $notification Notification data
     */
    private function deliverSSE($notification) {
        if ($this->redisEnabled) {
            try {
                $redis = new Redis();
                $redis->connect('127.0.0.1', 6379);
                
                // Publish to Redis channel for SSE
                $sseData = [
                    'type' => 'notification',
                    'data' => $notification
                ];
                
                if ($notification['broadcast']) {
                    $redis->publish('sse_broadcast', json_encode($sseData));
                } else {
                    foreach ($notification['recipients'] as $userId) {
                        $redis->publish('sse_user_' . $userId, json_encode($sseData));
                    }
                }
                
                $redis->close();
                
            } catch (Exception $e) {
                error_log('SSE delivery failed: ' . $e->getMessage());
            }
        } else {
            // Fallback: store in SSE queue file
            $sseQueue = $this->db->read('sse_queue');
            $sseQueue[] = [
                'notification' => $notification,
                'timestamp' => time()
            ];
            
            // Keep only last 100 SSE messages
            if (count($sseQueue) > 100) {
                $sseQueue = array_slice($sseQueue, -100);
            }
            
            $this->db->write('sse_queue', $sseQueue);
        }
    }
    
    /**
     * Queue email notification
     * 
     * @param array $notification Notification data
     */
    private function queueEmail($notification) {
        $emailQueue = $this->db->read('email_queue');
        
        $emailQueue[] = [
            'notification_id' => $notification['id'],
            'recipients' => $notification['recipients'],
            'subject' => $notification['title'],
            'body' => $notification['message'],
            'data' => $notification['data'],
            'queued_at' => date('c'),
            'status' => 'pending'
        ];
        
        $this->db->write('email_queue', $emailQueue);
    }
    
    /**
     * Queue SMS notification
     * 
     * @param array $notification Notification data
     */
    private function queueSMS($notification) {
        $smsQueue = $this->db->read('sms_queue');
        
        $smsQueue[] = [
            'notification_id' => $notification['id'],
            'recipients' => $notification['recipients'],
            'message' => $notification['message'],
            'data' => $notification['data'],
            'queued_at' => date('c'),
            'status' => 'pending'
        ];
        
        $this->db->write('sms_queue', $smsQueue);
    }
    
    /**
     * Get user notification channel preferences
     * 
     * @param string $userId User ID
     * @return array Enabled channels
     */
    private function getUserNotificationChannels($userId) {
        // Default channels for all users
        $defaultChannels = ['inapp', 'sse'];
        
        // This can be extended to read user preferences from database
        // For now, return default channels
        return $defaultChannels;
    }
    
    /**
     * Get status label in Persian
     * 
     * @param string $status Status code
     * @return string Persian label
     */
    private function getStatusLabel($status) {
        $labels = [
            'draft' => 'پیش‌نویس',
            'submitted' => 'ارسال شده',
            'in_review' => 'در حال بررسی',
            'resolved' => 'حل شده',
            'closed' => 'بسته شده'
        ];
        
        return $labels[$status] ?? $status;
    }
    
}