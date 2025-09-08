-- Migration 005: Notifications and Real-time Communication Tables
-- Creates tables for notification system, real-time messaging, and user subscriptions

-- Main notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id VARCHAR(50) PRIMARY KEY,
    type VARCHAR(50) NOT NULL, -- 'system_alert', 'capa_update', 'inspection_update', 'user_message', etc.
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    data JSONB DEFAULT '{}', -- Additional structured data
    priority VARCHAR(20) NOT NULL DEFAULT 'normal' CHECK (priority IN ('low', 'normal', 'high', 'critical')),
    
    -- Sender information
    sender_id VARCHAR(50),
    sender_type VARCHAR(20) DEFAULT 'user' CHECK (sender_type IN ('user', 'system', 'automated')),
    
    -- Notification metadata
    action_url VARCHAR(500), -- URL to navigate when notification is clicked
    icon VARCHAR(50), -- Icon identifier
    sound VARCHAR(50), -- Sound identifier
    
    -- Scheduling and expiration
    scheduled_at TIMESTAMP,
    expires_at TIMESTAMP,
    
    -- Status tracking
    is_sent BOOLEAN DEFAULT false,
    sent_at TIMESTAMP,
    delivery_attempts INTEGER DEFAULT 0,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL
);

-- User notifications (many-to-many relationship)
CREATE TABLE IF NOT EXISTS user_notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    notification_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    
    -- Read status
    is_read BOOLEAN DEFAULT false,
    read_at TIMESTAMP,
    
    -- Delivery status
    is_delivered BOOLEAN DEFAULT false,
    delivered_at TIMESTAMP,
    delivery_method VARCHAR(20) DEFAULT 'realtime' CHECK (delivery_method IN ('realtime', 'email', 'sms', 'push')),
    
    -- User actions
    is_dismissed BOOLEAN DEFAULT false,
    dismissed_at TIMESTAMP,
    clicked BOOLEAN DEFAULT false,
    clicked_at TIMESTAMP,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE(notification_id, user_id)
);

-- Real-time connections tracking
CREATE TABLE IF NOT EXISTS realtime_connections (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(50) NOT NULL,
    connection_id VARCHAR(100) NOT NULL,
    connection_type VARCHAR(20) NOT NULL DEFAULT 'sse' CHECK (connection_type IN ('sse', 'websocket', 'polling')),
    
    -- Connection metadata
    ip_address INET,
    user_agent TEXT,
    browser_info JSONB DEFAULT '{}',
    
    -- Connection status
    is_active BOOLEAN DEFAULT true,
    connected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_ping TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    disconnected_at TIMESTAMP,
    
    -- Subscription preferences
    subscribed_channels JSONB DEFAULT '[]', -- Array of channel names
    notification_preferences JSONB DEFAULT '{}',
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE(connection_id)
);

-- Notification templates
CREATE TABLE IF NOT EXISTS notification_templates (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL,
    type VARCHAR(50) NOT NULL,
    title_template VARCHAR(255) NOT NULL,
    message_template TEXT NOT NULL,
    
    -- Template metadata
    variables JSONB DEFAULT '[]', -- Array of variable names used in template
    default_priority VARCHAR(20) DEFAULT 'normal',
    default_icon VARCHAR(50),
    default_sound VARCHAR(50),
    
    -- Template settings
    is_active BOOLEAN DEFAULT true,
    supports_email BOOLEAN DEFAULT true,
    supports_sms BOOLEAN DEFAULT false,
    supports_push BOOLEAN DEFAULT true,
    
    -- Audit fields
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    
    UNIQUE(name, type)
);

-- User notification preferences
CREATE TABLE IF NOT EXISTS user_notification_preferences (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(50) NOT NULL,
    notification_type VARCHAR(50) NOT NULL,
    
    -- Delivery preferences
    realtime_enabled BOOLEAN DEFAULT true,
    email_enabled BOOLEAN DEFAULT true,
    sms_enabled BOOLEAN DEFAULT false,
    push_enabled BOOLEAN DEFAULT true,
    
    -- Timing preferences
    quiet_hours_start TIME,
    quiet_hours_end TIME,
    weekend_notifications BOOLEAN DEFAULT true,
    
    -- Priority filtering
    min_priority VARCHAR(20) DEFAULT 'normal' CHECK (min_priority IN ('low', 'normal', 'high', 'critical')),
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE(user_id, notification_type)
);

-- Notification delivery log
CREATE TABLE IF NOT EXISTS notification_delivery_log (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    notification_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    delivery_method VARCHAR(20) NOT NULL,
    
    -- Delivery status
    status VARCHAR(20) NOT NULL CHECK (status IN ('pending', 'sent', 'delivered', 'failed', 'bounced')),
    attempt_number INTEGER DEFAULT 1,
    
    -- Delivery details
    sent_at TIMESTAMP,
    delivered_at TIMESTAMP,
    failed_at TIMESTAMP,
    error_message TEXT,
    
    -- External service details
    external_id VARCHAR(100), -- ID from email/SMS service
    service_response JSONB DEFAULT '{}',
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- System alerts and announcements
CREATE TABLE IF NOT EXISTS system_alerts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    alert_type VARCHAR(50) NOT NULL, -- 'maintenance', 'security', 'feature', 'warning', etc.
    severity VARCHAR(20) NOT NULL CHECK (severity IN ('info', 'warning', 'error', 'critical')),
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    
    -- Alert metadata
    affects_all_users BOOLEAN DEFAULT true,
    affected_roles JSONB DEFAULT '[]', -- Array of role names if not all users
    affected_pharmacies JSONB DEFAULT '[]', -- Array of pharmacy IDs if specific
    
    -- Display settings
    is_dismissible BOOLEAN DEFAULT true,
    show_in_banner BOOLEAN DEFAULT false,
    banner_color VARCHAR(20) DEFAULT 'blue',
    
    -- Scheduling
    starts_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ends_at TIMESTAMP,
    
    -- Status
    is_active BOOLEAN DEFAULT true,
    
    -- Audit fields
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- User alert acknowledgments
CREATE TABLE IF NOT EXISTS user_alert_acknowledgments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    alert_id UUID NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    acknowledged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (alert_id) REFERENCES system_alerts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE(alert_id, user_id)
);

-- Real-time channels and subscriptions
CREATE TABLE IF NOT EXISTS realtime_channels (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    
    -- Channel settings
    is_public BOOLEAN DEFAULT false,
    requires_permission BOOLEAN DEFAULT true,
    max_subscribers INTEGER,
    
    -- Message retention
    message_retention_days INTEGER DEFAULT 7,
    max_messages_per_hour INTEGER DEFAULT 1000,
    
    -- Audit fields
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Channel subscriptions
CREATE TABLE IF NOT EXISTS channel_subscriptions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    channel_id UUID NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    
    -- Subscription settings
    is_active BOOLEAN DEFAULT true,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at TIMESTAMP,
    
    -- Permissions
    can_read BOOLEAN DEFAULT true,
    can_write BOOLEAN DEFAULT false,
    can_moderate BOOLEAN DEFAULT false,
    
    FOREIGN KEY (channel_id) REFERENCES realtime_channels(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE(channel_id, user_id)
);

-- Indexes for performance optimization

-- Notifications indexes
CREATE INDEX IF NOT EXISTS idx_notifications_type ON notifications(type);
CREATE INDEX IF NOT EXISTS idx_notifications_priority ON notifications(priority);
CREATE INDEX IF NOT EXISTS idx_notifications_sender_id ON notifications(sender_id);
CREATE INDEX IF NOT EXISTS idx_notifications_created_at ON notifications(created_at);
CREATE INDEX IF NOT EXISTS idx_notifications_scheduled_at ON notifications(scheduled_at);
CREATE INDEX IF NOT EXISTS idx_notifications_expires_at ON notifications(expires_at);
CREATE INDEX IF NOT EXISTS idx_notifications_is_sent ON notifications(is_sent);

-- User notifications indexes
CREATE INDEX IF NOT EXISTS idx_user_notifications_user_id ON user_notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_user_notifications_notification_id ON user_notifications(notification_id);
CREATE INDEX IF NOT EXISTS idx_user_notifications_is_read ON user_notifications(is_read);
CREATE INDEX IF NOT EXISTS idx_user_notifications_delivered_at ON user_notifications(delivered_at);
CREATE INDEX IF NOT EXISTS idx_user_notifications_created_at ON user_notifications(created_at);

-- Composite index for unread notifications per user
CREATE INDEX IF NOT EXISTS idx_user_notifications_unread ON user_notifications(user_id, is_read, created_at DESC) WHERE is_read = false;

-- Real-time connections indexes
CREATE INDEX IF NOT EXISTS idx_realtime_connections_user_id ON realtime_connections(user_id);
CREATE INDEX IF NOT EXISTS idx_realtime_connections_is_active ON realtime_connections(is_active);
CREATE INDEX IF NOT EXISTS idx_realtime_connections_last_ping ON realtime_connections(last_ping);

-- Notification preferences indexes
CREATE INDEX IF NOT EXISTS idx_user_notification_preferences_user_id ON user_notification_preferences(user_id);
CREATE INDEX IF NOT EXISTS idx_user_notification_preferences_type ON user_notification_preferences(notification_type);

-- Delivery log indexes
CREATE INDEX IF NOT EXISTS idx_notification_delivery_log_notification_id ON notification_delivery_log(notification_id);
CREATE INDEX IF NOT EXISTS idx_notification_delivery_log_user_id ON notification_delivery_log(user_id);
CREATE INDEX IF NOT EXISTS idx_notification_delivery_log_status ON notification_delivery_log(status);
CREATE INDEX IF NOT EXISTS idx_notification_delivery_log_created_at ON notification_delivery_log(created_at);

-- System alerts indexes
CREATE INDEX IF NOT EXISTS idx_system_alerts_alert_type ON system_alerts(alert_type);
CREATE INDEX IF NOT EXISTS idx_system_alerts_severity ON system_alerts(severity);
CREATE INDEX IF NOT EXISTS idx_system_alerts_is_active ON system_alerts(is_active);
CREATE INDEX IF NOT EXISTS idx_system_alerts_starts_at ON system_alerts(starts_at);
CREATE INDEX IF NOT EXISTS idx_system_alerts_ends_at ON system_alerts(ends_at);

-- Channel subscriptions indexes
CREATE INDEX IF NOT EXISTS idx_channel_subscriptions_channel_id ON channel_subscriptions(channel_id);
CREATE INDEX IF NOT EXISTS idx_channel_subscriptions_user_id ON channel_subscriptions(user_id);
CREATE INDEX IF NOT EXISTS idx_channel_subscriptions_is_active ON channel_subscriptions(is_active);

-- Full-text search indexes
CREATE INDEX IF NOT EXISTS idx_notifications_fulltext ON notifications USING gin(
    to_tsvector('english', title || ' ' || message)
);

CREATE INDEX IF NOT EXISTS idx_system_alerts_fulltext ON system_alerts USING gin(
    to_tsvector('english', title || ' ' || message)
);

-- Triggers for automatic timestamp updates

-- Update timestamp trigger for notifications
CREATE OR REPLACE FUNCTION update_notification_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_notification_timestamp
    BEFORE UPDATE ON notifications
    FOR EACH ROW
    EXECUTE FUNCTION update_notification_timestamp();

-- Update timestamp trigger for notification templates
CREATE TRIGGER trigger_update_notification_template_timestamp
    BEFORE UPDATE ON notification_templates
    FOR EACH ROW
    EXECUTE FUNCTION update_notification_timestamp();

-- Update timestamp trigger for user preferences
CREATE TRIGGER trigger_update_user_preferences_timestamp
    BEFORE UPDATE ON user_notification_preferences
    FOR EACH ROW
    EXECUTE FUNCTION update_notification_timestamp();

-- Update timestamp trigger for system alerts
CREATE TRIGGER trigger_update_system_alert_timestamp
    BEFORE UPDATE ON system_alerts
    FOR EACH ROW
    EXECUTE FUNCTION update_notification_timestamp();

-- Update timestamp trigger for realtime channels
CREATE TRIGGER trigger_update_realtime_channel_timestamp
    BEFORE UPDATE ON realtime_channels
    FOR EACH ROW
    EXECUTE FUNCTION update_notification_timestamp();

-- Trigger to update last_ping on connection activity
CREATE OR REPLACE FUNCTION update_connection_ping()
RETURNS TRIGGER AS $$
BEGIN
    NEW.last_ping = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_connection_ping
    BEFORE UPDATE ON realtime_connections
    FOR EACH ROW
    EXECUTE FUNCTION update_connection_ping();

-- Views for common queries

-- Active notifications view
CREATE OR REPLACE VIEW active_notifications AS
SELECT 
    n.*,
    u.first_name || ' ' || u.last_name as sender_name,
    COUNT(un.id) as total_recipients,
    COUNT(un.id) FILTER (WHERE un.is_delivered = true) as delivered_count,
    COUNT(un.id) FILTER (WHERE un.is_read = true) as read_count
FROM notifications n
LEFT JOIN users u ON n.sender_id = u.id
LEFT JOIN user_notifications un ON n.id = un.notification_id
WHERE (n.expires_at IS NULL OR n.expires_at > CURRENT_TIMESTAMP)
GROUP BY n.id, u.first_name, u.last_name
ORDER BY n.created_at DESC;

-- User notification dashboard view
CREATE OR REPLACE VIEW user_notification_dashboard AS
SELECT 
    un.id,
    un.user_id,
    n.type,
    n.title,
    n.message,
    n.priority,
    n.icon,
    n.action_url,
    un.is_read,
    un.is_delivered,
    un.delivered_at,
    un.read_at,
    un.created_at,
    CASE 
        WHEN n.priority = 'critical' THEN 1
        WHEN n.priority = 'high' THEN 2
        WHEN n.priority = 'normal' THEN 3
        WHEN n.priority = 'low' THEN 4
    END as priority_order
FROM user_notifications un
JOIN notifications n ON un.notification_id = n.id
WHERE (n.expires_at IS NULL OR n.expires_at > CURRENT_TIMESTAMP)
ORDER BY priority_order ASC, un.created_at DESC;

-- Active system alerts view
CREATE OR REPLACE VIEW active_system_alerts AS
SELECT 
    sa.*,
    u.first_name || ' ' || u.last_name as created_by_name,
    COUNT(uaa.id) as acknowledgment_count
FROM system_alerts sa
LEFT JOIN users u ON sa.created_by = u.id
LEFT JOIN user_alert_acknowledgments uaa ON sa.id = uaa.alert_id
WHERE sa.is_active = true
  AND sa.starts_at <= CURRENT_TIMESTAMP
  AND (sa.ends_at IS NULL OR sa.ends_at > CURRENT_TIMESTAMP)
GROUP BY sa.id, u.first_name, u.last_name
ORDER BY 
    CASE sa.severity
        WHEN 'critical' THEN 1
        WHEN 'error' THEN 2
        WHEN 'warning' THEN 3
        WHEN 'info' THEN 4
    END,
    sa.created_at DESC;

-- Functions for notification management

-- Function to get notification statistics
CREATE OR REPLACE FUNCTION get_notification_stats(
    p_user_id VARCHAR(50) DEFAULT NULL,
    p_date_from DATE DEFAULT NULL,
    p_date_to DATE DEFAULT NULL
)
RETURNS TABLE(
    total_notifications BIGINT,
    unread_notifications BIGINT,
    delivered_notifications BIGINT,
    critical_notifications BIGINT,
    high_notifications BIGINT,
    normal_notifications BIGINT,
    low_notifications BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        COUNT(*) as total_notifications,
        COUNT(*) FILTER (WHERE un.is_read = false) as unread_notifications,
        COUNT(*) FILTER (WHERE un.is_delivered = true) as delivered_notifications,
        COUNT(*) FILTER (WHERE n.priority = 'critical') as critical_notifications,
        COUNT(*) FILTER (WHERE n.priority = 'high') as high_notifications,
        COUNT(*) FILTER (WHERE n.priority = 'normal') as normal_notifications,
        COUNT(*) FILTER (WHERE n.priority = 'low') as low_notifications
    FROM user_notifications un
    JOIN notifications n ON un.notification_id = n.id
    WHERE 
        (p_user_id IS NULL OR un.user_id = p_user_id)
        AND (p_date_from IS NULL OR un.created_at::date >= p_date_from)
        AND (p_date_to IS NULL OR un.created_at::date <= p_date_to);
END;
$$ LANGUAGE plpgsql;

-- Function to clean up old notifications
CREATE OR REPLACE FUNCTION cleanup_old_notifications(
    p_days_old INTEGER DEFAULT 90
)
RETURNS INTEGER AS $$
DECLARE
    deleted_count INTEGER;
BEGIN
    -- Delete expired notifications and their user notifications
    DELETE FROM notifications 
    WHERE expires_at < CURRENT_TIMESTAMP - INTERVAL '1 day' * p_days_old;
    
    GET DIAGNOSTICS deleted_count = ROW_COUNT;
    
    -- Delete old delivery logs
    DELETE FROM notification_delivery_log 
    WHERE created_at < CURRENT_TIMESTAMP - INTERVAL '1 day' * p_days_old;
    
    -- Clean up inactive connections
    DELETE FROM realtime_connections 
    WHERE last_ping < CURRENT_TIMESTAMP - INTERVAL '1 hour'
      AND is_active = false;
    
    RETURN deleted_count;
END;
$$ LANGUAGE plpgsql;

-- Function to mark notifications as read in bulk
CREATE OR REPLACE FUNCTION mark_notifications_read(
    p_user_id VARCHAR(50),
    p_notification_ids VARCHAR(50)[] DEFAULT NULL
)
RETURNS INTEGER AS $$
DECLARE
    updated_count INTEGER;
BEGIN
    UPDATE user_notifications 
    SET is_read = true, read_at = CURRENT_TIMESTAMP
    WHERE user_id = p_user_id
      AND is_read = false
      AND (p_notification_ids IS NULL OR notification_id = ANY(p_notification_ids));
    
    GET DIAGNOSTICS updated_count = ROW_COUNT;
    
    RETURN updated_count;
END;
$$ LANGUAGE plpgsql;

-- Grant permissions
GRANT SELECT, INSERT, UPDATE, DELETE ON notifications TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_notifications TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON realtime_connections TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON notification_templates TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_notification_preferences TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON notification_delivery_log TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON system_alerts TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_alert_acknowledgments TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON realtime_channels TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON channel_subscriptions TO fda_user;

GRANT SELECT ON active_notifications TO fda_user;
GRANT SELECT ON user_notification_dashboard TO fda_user;
GRANT SELECT ON active_system_alerts TO fda_user;

GRANT EXECUTE ON FUNCTION get_notification_stats(VARCHAR(50), DATE, DATE) TO fda_user;
GRANT EXECUTE ON FUNCTION cleanup_old_notifications(INTEGER) TO fda_user;
GRANT EXECUTE ON FUNCTION mark_notifications_read(VARCHAR(50), VARCHAR(50)[]) TO fda_user;
GRANT EXECUTE ON FUNCTION update_notification_timestamp() TO fda_user;
GRANT EXECUTE ON FUNCTION update_connection_ping() TO fda_user;

-- Insert default notification templates
INSERT INTO notification_templates (name, type, title_template, message_template, variables, created_by) VALUES
(
    'CAPA Created',
    'capa_update',
    'CAPA جدید: {{capa_title}}',
    'CAPA جدید "{{capa_title}}" توسط {{user_name}} ایجاد شد. اولویت: {{priority}}',
    '["capa_title", "user_name", "priority"]',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'CAPA Status Changed',
    'capa_update',
    'تغییر وضعیت CAPA: {{capa_title}}',
    'وضعیت CAPA "{{capa_title}}" از {{old_status}} به {{new_status}} تغییر یافت.',
    '["capa_title", "old_status", "new_status"]',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'CAPA Due Soon',
    'capa_update',
    'CAPA نزدیک به سررسید: {{capa_title}}',
    'CAPA "{{capa_title}}" تا {{due_date}} باید تکمیل شود.',
    '["capa_title", "due_date"]',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'Inspection Scheduled',
    'inspection_update',
    'بازرسی زمان‌بندی شد',
    'بازرسی داروخانه {{pharmacy_name}} برای تاریخ {{scheduled_date}} زمان‌بندی شد.',
    '["pharmacy_name", "scheduled_date"]',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'System Maintenance',
    'system_alert',
    'تعمیرات سیستم: {{maintenance_title}}',
    'سیستم از {{start_time}} تا {{end_time}} به دلیل {{reason}} در دسترس نخواهد بود.',
    '["maintenance_title", "start_time", "end_time", "reason"]',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
);

-- Insert default realtime channels
INSERT INTO realtime_channels (name, description, is_public, created_by) VALUES
(
    'general',
    'کانال عمومی برای اعلانات سیستم',
    true,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'capa_updates',
    'به‌روزرسانی‌های CAPA',
    false,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'inspections',
    'اعلانات مربوط به بازرسی‌ها',
    false,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'alerts',
    'هشدارهای سیستم و امنیتی',
    false,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
);

-- Success message
SELECT 'Notification system tables and related objects created successfully!' as message;