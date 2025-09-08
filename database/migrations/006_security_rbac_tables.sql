-- Migration 006: Security and RBAC (Role-Based Access Control) Tables
-- Creates tables for advanced security management and role-based permissions

-- Security logs table
CREATE TABLE IF NOT EXISTS security_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    event_type VARCHAR(50) NOT NULL,
    severity VARCHAR(20) NOT NULL DEFAULT 'low' CHECK (severity IN ('low', 'medium', 'high', 'critical')),
    
    -- Event details
    ip_address INET,
    user_agent TEXT,
    session_id VARCHAR(100),
    user_id VARCHAR(50),
    
    -- Event data
    event_data JSONB DEFAULT '{}',
    
    -- Request details
    request_method VARCHAR(10),
    request_uri TEXT,
    request_headers JSONB DEFAULT '{}',
    
    -- Response details
    response_status INTEGER,
    response_time_ms INTEGER,
    
    -- Geolocation (optional)
    country_code VARCHAR(2),
    city VARCHAR(100),
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- User permissions table (for granular permissions beyond roles)
CREATE TABLE IF NOT EXISTS user_permissions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(50) NOT NULL,
    permission VARCHAR(100) NOT NULL,
    
    -- Permission metadata
    resource_type VARCHAR(50), -- 'pharmacy', 'capa', 'inspection', etc.
    resource_id VARCHAR(50), -- Specific resource ID if applicable
    
    -- Grant/revoke tracking
    granted_by VARCHAR(50) NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    revoked_by VARCHAR(50),
    revoked_at TIMESTAMP,
    
    -- Permission lifecycle
    is_active BOOLEAN DEFAULT true,
    expires_at TIMESTAMP,
    
    -- Additional context
    conditions JSONB DEFAULT '{}', -- Conditions for permission (time-based, IP-based, etc.)
    notes TEXT,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (revoked_by) REFERENCES users(id) ON DELETE SET NULL
);

-- User sessions table (for session management)
CREATE TABLE IF NOT EXISTS user_sessions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    session_id VARCHAR(128) NOT NULL UNIQUE,
    user_id VARCHAR(50) NOT NULL,
    
    -- Session metadata
    ip_address INET,
    user_agent TEXT,
    device_fingerprint VARCHAR(64),
    
    -- Session lifecycle
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    
    -- Session status
    is_active BOOLEAN DEFAULT true,
    logout_reason VARCHAR(50), -- 'manual', 'timeout', 'forced', 'security'
    
    -- Security flags
    is_suspicious BOOLEAN DEFAULT false,
    security_score INTEGER DEFAULT 100, -- 0-100, lower is more suspicious
    
    -- Additional data
    session_data JSONB DEFAULT '{}',
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- API keys table (for API access management)
CREATE TABLE IF NOT EXISTS api_keys (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    key_hash VARCHAR(64) NOT NULL UNIQUE, -- SHA-256 hash of the actual key
    key_prefix VARCHAR(10) NOT NULL, -- First few characters for identification
    
    -- Key metadata
    name VARCHAR(100) NOT NULL,
    description TEXT,
    
    -- Owner information
    user_id VARCHAR(50),
    application_name VARCHAR(100),
    
    -- Permissions and restrictions
    permissions JSONB DEFAULT '[]', -- Array of allowed permissions
    ip_whitelist JSONB DEFAULT '[]', -- Array of allowed IP addresses/ranges
    rate_limit_per_hour INTEGER DEFAULT 1000,
    
    -- Key lifecycle
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    last_used_at TIMESTAMP,
    
    -- Key status
    is_active BOOLEAN DEFAULT true,
    revoked_at TIMESTAMP,
    revoked_by VARCHAR(50),
    revoke_reason TEXT,
    
    -- Usage statistics
    total_requests BIGINT DEFAULT 0,
    successful_requests BIGINT DEFAULT 0,
    failed_requests BIGINT DEFAULT 0,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (revoked_by) REFERENCES users(id) ON DELETE SET NULL
);

-- API request logs table
CREATE TABLE IF NOT EXISTS api_request_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    api_key_id UUID,
    user_id VARCHAR(50),
    
    -- Request details
    method VARCHAR(10) NOT NULL,
    endpoint VARCHAR(500) NOT NULL,
    ip_address INET,
    user_agent TEXT,
    
    -- Request/response data
    request_headers JSONB DEFAULT '{}',
    request_body_size INTEGER,
    response_status INTEGER,
    response_body_size INTEGER,
    response_time_ms INTEGER,
    
    -- Security analysis
    is_suspicious BOOLEAN DEFAULT false,
    security_flags JSONB DEFAULT '[]', -- Array of security concerns
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Password history table (to prevent password reuse)
CREATE TABLE IF NOT EXISTS password_history (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Two-factor authentication table
CREATE TABLE IF NOT EXISTS user_2fa (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(50) NOT NULL,
    
    -- 2FA method
    method VARCHAR(20) NOT NULL CHECK (method IN ('totp', 'sms', 'email', 'backup_codes')),
    
    -- Method-specific data
    secret_key VARCHAR(32), -- For TOTP
    phone_number VARCHAR(20), -- For SMS
    email_address VARCHAR(255), -- For email
    backup_codes JSONB, -- Array of backup codes
    
    -- Status
    is_enabled BOOLEAN DEFAULT false,
    is_verified BOOLEAN DEFAULT false,
    
    -- Usage tracking
    last_used_at TIMESTAMP,
    failure_count INTEGER DEFAULT 0,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE(user_id, method)
);

-- Security incidents table
CREATE TABLE IF NOT EXISTS security_incidents (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- Incident classification
    incident_type VARCHAR(50) NOT NULL, -- 'brute_force', 'data_breach', 'unauthorized_access', etc.
    severity VARCHAR(20) NOT NULL CHECK (severity IN ('low', 'medium', 'high', 'critical')),
    status VARCHAR(20) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'investigating', 'resolved', 'false_positive')),
    
    -- Incident details
    title VARCHAR(255) NOT NULL,
    description TEXT,
    
    -- Affected resources
    affected_users JSONB DEFAULT '[]', -- Array of user IDs
    affected_resources JSONB DEFAULT '[]', -- Array of resource identifiers
    
    -- Detection and response
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    detected_by VARCHAR(50), -- User ID or 'system'
    assigned_to VARCHAR(50),
    resolved_at TIMESTAMP,
    resolved_by VARCHAR(50),
    
    -- Incident data
    evidence JSONB DEFAULT '{}',
    response_actions JSONB DEFAULT '[]',
    
    -- Impact assessment
    impact_level VARCHAR(20) CHECK (impact_level IN ('none', 'low', 'medium', 'high', 'critical')),
    data_compromised BOOLEAN DEFAULT false,
    systems_affected INTEGER DEFAULT 0,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (detected_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- User-pharmacy relationships (for pharmacy operators)
CREATE TABLE IF NOT EXISTS user_pharmacies (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(50) NOT NULL,
    pharmacy_id VARCHAR(50) NOT NULL,
    
    -- Relationship details
    role VARCHAR(50) NOT NULL DEFAULT 'operator', -- 'owner', 'manager', 'operator', 'staff'
    permissions JSONB DEFAULT '[]', -- Specific permissions for this pharmacy
    
    -- Relationship lifecycle
    assigned_by VARCHAR(50) NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    removed_by VARCHAR(50),
    removed_at TIMESTAMP,
    
    -- Status
    is_active BOOLEAN DEFAULT true,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (removed_by) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE(user_id, pharmacy_id)
);

-- Indexes for performance optimization

-- Security logs indexes
CREATE INDEX IF NOT EXISTS idx_security_logs_event_type ON security_logs(event_type);
CREATE INDEX IF NOT EXISTS idx_security_logs_severity ON security_logs(severity);
CREATE INDEX IF NOT EXISTS idx_security_logs_user_id ON security_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_security_logs_ip_address ON security_logs(ip_address);
CREATE INDEX IF NOT EXISTS idx_security_logs_created_at ON security_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_security_logs_session_id ON security_logs(session_id);

-- User permissions indexes
CREATE INDEX IF NOT EXISTS idx_user_permissions_user_id ON user_permissions(user_id);
CREATE INDEX IF NOT EXISTS idx_user_permissions_permission ON user_permissions(permission);
CREATE INDEX IF NOT EXISTS idx_user_permissions_is_active ON user_permissions(is_active);
CREATE INDEX IF NOT EXISTS idx_user_permissions_expires_at ON user_permissions(expires_at);
CREATE INDEX IF NOT EXISTS idx_user_permissions_resource ON user_permissions(resource_type, resource_id);

-- User sessions indexes
CREATE INDEX IF NOT EXISTS idx_user_sessions_user_id ON user_sessions(user_id);
CREATE INDEX IF NOT EXISTS idx_user_sessions_session_id ON user_sessions(session_id);
CREATE INDEX IF NOT EXISTS idx_user_sessions_is_active ON user_sessions(is_active);
CREATE INDEX IF NOT EXISTS idx_user_sessions_last_activity ON user_sessions(last_activity);
CREATE INDEX IF NOT EXISTS idx_user_sessions_expires_at ON user_sessions(expires_at);
CREATE INDEX IF NOT EXISTS idx_user_sessions_ip_address ON user_sessions(ip_address);

-- API keys indexes
CREATE INDEX IF NOT EXISTS idx_api_keys_user_id ON api_keys(user_id);
CREATE INDEX IF NOT EXISTS idx_api_keys_is_active ON api_keys(is_active);
CREATE INDEX IF NOT EXISTS idx_api_keys_expires_at ON api_keys(expires_at);
CREATE INDEX IF NOT EXISTS idx_api_keys_last_used_at ON api_keys(last_used_at);

-- API request logs indexes
CREATE INDEX IF NOT EXISTS idx_api_request_logs_api_key_id ON api_request_logs(api_key_id);
CREATE INDEX IF NOT EXISTS idx_api_request_logs_user_id ON api_request_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_api_request_logs_created_at ON api_request_logs(created_at);
CREATE INDEX IF NOT EXISTS idx_api_request_logs_ip_address ON api_request_logs(ip_address);
CREATE INDEX IF NOT EXISTS idx_api_request_logs_endpoint ON api_request_logs(endpoint);
CREATE INDEX IF NOT EXISTS idx_api_request_logs_is_suspicious ON api_request_logs(is_suspicious);

-- Password history indexes
CREATE INDEX IF NOT EXISTS idx_password_history_user_id ON password_history(user_id);
CREATE INDEX IF NOT EXISTS idx_password_history_created_at ON password_history(created_at);

-- 2FA indexes
CREATE INDEX IF NOT EXISTS idx_user_2fa_user_id ON user_2fa(user_id);
CREATE INDEX IF NOT EXISTS idx_user_2fa_method ON user_2fa(method);
CREATE INDEX IF NOT EXISTS idx_user_2fa_is_enabled ON user_2fa(is_enabled);

-- Security incidents indexes
CREATE INDEX IF NOT EXISTS idx_security_incidents_incident_type ON security_incidents(incident_type);
CREATE INDEX IF NOT EXISTS idx_security_incidents_severity ON security_incidents(severity);
CREATE INDEX IF NOT EXISTS idx_security_incidents_status ON security_incidents(status);
CREATE INDEX IF NOT EXISTS idx_security_incidents_detected_at ON security_incidents(detected_at);
CREATE INDEX IF NOT EXISTS idx_security_incidents_assigned_to ON security_incidents(assigned_to);

-- User-pharmacy relationships indexes
CREATE INDEX IF NOT EXISTS idx_user_pharmacies_user_id ON user_pharmacies(user_id);
CREATE INDEX IF NOT EXISTS idx_user_pharmacies_pharmacy_id ON user_pharmacies(pharmacy_id);
CREATE INDEX IF NOT EXISTS idx_user_pharmacies_is_active ON user_pharmacies(is_active);
CREATE INDEX IF NOT EXISTS idx_user_pharmacies_role ON user_pharmacies(role);

-- Triggers for automatic timestamp updates

-- Update timestamp trigger for user_2fa
CREATE OR REPLACE FUNCTION update_security_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_user_2fa_timestamp
    BEFORE UPDATE ON user_2fa
    FOR EACH ROW
    EXECUTE FUNCTION update_security_timestamp();

-- Update timestamp trigger for security_incidents
CREATE TRIGGER trigger_update_security_incident_timestamp
    BEFORE UPDATE ON security_incidents
    FOR EACH ROW
    EXECUTE FUNCTION update_security_timestamp();

-- Trigger to update session last_activity
CREATE OR REPLACE FUNCTION update_session_activity()
RETURNS TRIGGER AS $$
BEGIN
    NEW.last_activity = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_session_activity
    BEFORE UPDATE ON user_sessions
    FOR EACH ROW
    EXECUTE FUNCTION update_session_activity();

-- Trigger to log password changes
CREATE OR REPLACE FUNCTION log_password_change()
RETURNS TRIGGER AS $$
BEGIN
    -- Only log if password actually changed
    IF OLD.password IS DISTINCT FROM NEW.password THEN
        INSERT INTO password_history (user_id, password_hash)
        VALUES (NEW.id, OLD.password);
        
        -- Keep only last 10 passwords
        DELETE FROM password_history 
        WHERE user_id = NEW.id 
          AND id NOT IN (
              SELECT id FROM password_history 
              WHERE user_id = NEW.id 
              ORDER BY created_at DESC 
              LIMIT 10
          );
    END IF;
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_log_password_change
    AFTER UPDATE ON users
    FOR EACH ROW
    EXECUTE FUNCTION log_password_change();

-- Views for security monitoring

-- Active sessions view
CREATE OR REPLACE VIEW active_user_sessions AS
SELECT 
    us.*,
    u.username,
    u.first_name || ' ' || u.last_name as full_name,
    u.role,
    EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - us.last_activity)) as idle_seconds,
    CASE 
        WHEN us.expires_at < CURRENT_TIMESTAMP THEN 'expired'
        WHEN EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - us.last_activity)) > 3600 THEN 'idle'
        ELSE 'active'
    END as session_status
FROM user_sessions us
JOIN users u ON us.user_id = u.id
WHERE us.is_active = true
ORDER BY us.last_activity DESC;

-- Security incidents dashboard
CREATE OR REPLACE VIEW security_incidents_dashboard AS
SELECT 
    si.*,
    u1.first_name || ' ' || u1.last_name as detected_by_name,
    u2.first_name || ' ' || u2.last_name as assigned_to_name,
    u3.first_name || ' ' || u3.last_name as resolved_by_name,
    EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - si.detected_at))/3600 as hours_since_detection,
    CASE 
        WHEN si.resolved_at IS NOT NULL THEN 
            EXTRACT(EPOCH FROM (si.resolved_at - si.detected_at))/3600
        ELSE NULL
    END as resolution_time_hours
FROM security_incidents si
LEFT JOIN users u1 ON si.detected_by = u1.id
LEFT JOIN users u2 ON si.assigned_to = u2.id
LEFT JOIN users u3 ON si.resolved_by = u3.id
ORDER BY 
    CASE si.severity
        WHEN 'critical' THEN 1
        WHEN 'high' THEN 2
        WHEN 'medium' THEN 3
        WHEN 'low' THEN 4
    END,
    si.detected_at DESC;

-- User permissions summary view
CREATE OR REPLACE VIEW user_permissions_summary AS
SELECT 
    u.id as user_id,
    u.username,
    u.first_name || ' ' || u.last_name as full_name,
    u.role,
    COUNT(up.id) as custom_permissions_count,
    COUNT(up.id) FILTER (WHERE up.expires_at IS NOT NULL AND up.expires_at < CURRENT_TIMESTAMP) as expired_permissions,
    COUNT(up.id) FILTER (WHERE up.is_active = true) as active_permissions
FROM users u
LEFT JOIN user_permissions up ON u.id = up.user_id
GROUP BY u.id, u.username, u.first_name, u.last_name, u.role
ORDER BY u.username;

-- Functions for security management

-- Function to get security statistics
CREATE OR REPLACE FUNCTION get_security_stats(
    p_hours_back INTEGER DEFAULT 24
)
RETURNS TABLE(
    total_events BIGINT,
    critical_events BIGINT,
    high_events BIGINT,
    medium_events BIGINT,
    low_events BIGINT,
    failed_logins BIGINT,
    suspicious_activities BIGINT,
    active_sessions BIGINT,
    expired_sessions BIGINT,
    open_incidents BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        (SELECT COUNT(*) FROM security_logs WHERE created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as total_events,
        (SELECT COUNT(*) FROM security_logs WHERE severity = 'critical' AND created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as critical_events,
        (SELECT COUNT(*) FROM security_logs WHERE severity = 'high' AND created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as high_events,
        (SELECT COUNT(*) FROM security_logs WHERE severity = 'medium' AND created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as medium_events,
        (SELECT COUNT(*) FROM security_logs WHERE severity = 'low' AND created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as low_events,
        (SELECT COUNT(*) FROM security_logs WHERE event_type = 'failed_login' AND created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as failed_logins,
        (SELECT COUNT(*) FROM security_logs WHERE event_type = 'suspicious_activity' AND created_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour' * p_hours_back) as suspicious_activities,
        (SELECT COUNT(*) FROM user_sessions WHERE is_active = true AND expires_at > CURRENT_TIMESTAMP) as active_sessions,
        (SELECT COUNT(*) FROM user_sessions WHERE is_active = true AND expires_at <= CURRENT_TIMESTAMP) as expired_sessions,
        (SELECT COUNT(*) FROM security_incidents WHERE status IN ('open', 'investigating')) as open_incidents;
END;
$$ LANGUAGE plpgsql;

-- Function to cleanup old security data
CREATE OR REPLACE FUNCTION cleanup_security_data(
    p_days_old INTEGER DEFAULT 90
)
RETURNS INTEGER AS $$
DECLARE
    deleted_count INTEGER := 0;
BEGIN
    -- Clean up old security logs
    DELETE FROM security_logs 
    WHERE created_at < CURRENT_TIMESTAMP - INTERVAL '1 day' * p_days_old
      AND severity IN ('low', 'medium');
    
    GET DIAGNOSTICS deleted_count = ROW_COUNT;
    
    -- Clean up old API request logs
    DELETE FROM api_request_logs 
    WHERE created_at < CURRENT_TIMESTAMP - INTERVAL '1 day' * p_days_old
      AND is_suspicious = false;
    
    -- Clean up expired sessions
    DELETE FROM user_sessions 
    WHERE expires_at < CURRENT_TIMESTAMP - INTERVAL '7 days'
      AND is_active = false;
    
    -- Clean up old password history (keep last 10 per user)
    DELETE FROM password_history ph1
    WHERE ph1.created_at < CURRENT_TIMESTAMP - INTERVAL '1 year'
      AND EXISTS (
          SELECT 1 FROM (
              SELECT id FROM password_history ph2
              WHERE ph2.user_id = ph1.user_id
              ORDER BY created_at DESC
              LIMIT 10
          ) recent
          WHERE recent.id != ph1.id
      );
    
    RETURN deleted_count;
END;
$$ LANGUAGE plpgsql;

-- Function to detect anomalous user behavior
CREATE OR REPLACE FUNCTION detect_user_anomalies(
    p_user_id VARCHAR(50)
)
RETURNS TABLE(
    anomaly_type VARCHAR(50),
    severity VARCHAR(20),
    description TEXT,
    detected_at TIMESTAMP
) AS $$
BEGIN
    -- Check for multiple concurrent sessions
    RETURN QUERY
    SELECT 
        'multiple_sessions'::VARCHAR(50),
        'medium'::VARCHAR(20),
        'User has ' || COUNT(*) || ' active sessions from different IPs'::TEXT,
        CURRENT_TIMESTAMP
    FROM user_sessions
    WHERE user_id = p_user_id 
      AND is_active = true 
      AND expires_at > CURRENT_TIMESTAMP
    GROUP BY user_id
    HAVING COUNT(DISTINCT ip_address) > 2;
    
    -- Check for unusual login times
    RETURN QUERY
    SELECT 
        'unusual_login_time'::VARCHAR(50),
        'low'::VARCHAR(20),
        'User logged in during unusual hours'::TEXT,
        sl.created_at
    FROM security_logs sl
    WHERE sl.user_id = p_user_id
      AND sl.event_type = 'successful_login'
      AND sl.created_at >= CURRENT_TIMESTAMP - INTERVAL '24 hours'
      AND EXTRACT(HOUR FROM sl.created_at) NOT BETWEEN 6 AND 22;
    
    -- Check for rapid permission changes
    RETURN QUERY
    SELECT 
        'rapid_permission_changes'::VARCHAR(50),
        'high'::VARCHAR(20),
        'Multiple permission changes in short time'::TEXT,
        MAX(up.granted_at)
    FROM user_permissions up
    WHERE up.user_id = p_user_id
      AND up.granted_at >= CURRENT_TIMESTAMP - INTERVAL '1 hour'
    GROUP BY up.user_id
    HAVING COUNT(*) > 5;
END;
$$ LANGUAGE plpgsql;

-- Grant permissions
GRANT SELECT, INSERT, UPDATE, DELETE ON security_logs TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_permissions TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_sessions TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON api_keys TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON api_request_logs TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON password_history TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_2fa TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON security_incidents TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON user_pharmacies TO fda_user;

GRANT SELECT ON active_user_sessions TO fda_user;
GRANT SELECT ON security_incidents_dashboard TO fda_user;
GRANT SELECT ON user_permissions_summary TO fda_user;

GRANT EXECUTE ON FUNCTION get_security_stats(INTEGER) TO fda_user;
GRANT EXECUTE ON FUNCTION cleanup_security_data(INTEGER) TO fda_user;
GRANT EXECUTE ON FUNCTION detect_user_anomalies(VARCHAR(50)) TO fda_user;
GRANT EXECUTE ON FUNCTION update_security_timestamp() TO fda_user;
GRANT EXECUTE ON FUNCTION update_session_activity() TO fda_user;
GRANT EXECUTE ON FUNCTION log_password_change() TO fda_user;

-- Success message
SELECT 'Security and RBAC tables created successfully!' as message;