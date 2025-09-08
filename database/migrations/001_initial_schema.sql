-- FDA Audit System - Initial Database Schema
-- Migration: 001_initial_schema.sql
-- Created: 2025-01-07
-- Description: Create initial database schema for FDA Audit System

-- Enable required extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";
CREATE EXTENSION IF NOT EXISTS "btree_gin";

-- Create custom types
CREATE TYPE user_role AS ENUM ('admin', 'inspector', 'user');
CREATE TYPE user_status AS ENUM ('active', 'inactive', 'suspended');
CREATE TYPE pharmacy_status AS ENUM ('active', 'inactive', 'closed');
CREATE TYPE license_status AS ENUM ('active', 'expired', 'suspended', 'revoked');
CREATE TYPE inspection_type AS ENUM ('routine', 'complaint', 'follow_up', 'random', 'license_renewal');
CREATE TYPE inspection_status AS ENUM ('scheduled', 'in_progress', 'completed', 'cancelled');
CREATE TYPE priority_level AS ENUM ('low', 'medium', 'high', 'urgent');
CREATE TYPE complaint_status AS ENUM ('new', 'acknowledged', 'investigating', 'resolved', 'closed', 'rejected');
CREATE TYPE violation_severity AS ENUM ('minor', 'major', 'critical');
CREATE TYPE violation_status AS ENUM ('open', 'acknowledged', 'corrected', 'pending_verification', 'closed');
CREATE TYPE payment_status AS ENUM ('pending', 'paid', 'waived', 'appealed');
CREATE TYPE checklist_item_status AS ENUM ('pass', 'fail', 'na', 'pending');
CREATE TYPE evidence_type AS ENUM ('photo', 'document', 'video', 'audio', 'report');
CREATE TYPE alert_type AS ENUM ('license_expiry', 'inspection_due', 'violation_deadline', 'complaint_escalation', 'system');
CREATE TYPE alert_severity AS ENUM ('info', 'warning', 'error', 'critical');

-- Users table
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role user_role NOT NULL DEFAULT 'user',
    status user_status NOT NULL DEFAULT 'active',
    
    -- Profile information
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    phone VARCHAR(20),
    avatar_url TEXT,
    department VARCHAR(100),
    employee_id VARCHAR(50),
    
    -- Permissions (stored as JSONB for flexibility)
    permissions JSONB DEFAULT '{}',
    
    -- User preferences
    preferences JSONB DEFAULT '{
        "language": "fa",
        "theme": "light",
        "notifications": {
            "email": true,
            "push": true,
            "sms": false
        }
    }',
    
    -- Security information
    last_login TIMESTAMP WITH TIME ZONE,
    login_attempts INTEGER DEFAULT 0,
    locked_until TIMESTAMP WITH TIME ZONE,
    password_changed_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    recovery_codes TEXT[],
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    created_by UUID REFERENCES users(id)
);

-- Pharmacies table
CREATE TABLE pharmacies (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(255) NOT NULL,
    name_en VARCHAR(255),
    license_number VARCHAR(100) UNIQUE NOT NULL,
    national_code VARCHAR(20),
    
    -- Address information
    street_address TEXT,
    city VARCHAR(100),
    province VARCHAR(100),
    postal_code VARCHAR(20),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    
    -- Contact information
    phone VARCHAR(20),
    mobile VARCHAR(20),
    email VARCHAR(255),
    fax VARCHAR(20),
    website VARCHAR(255),
    
    -- Management information
    owner_name VARCHAR(255),
    manager_name VARCHAR(255),
    pharmacist_name VARCHAR(255),
    pharmacist_license VARCHAR(100),
    
    -- License information
    license_issue_date DATE,
    license_expiry_date DATE,
    license_status license_status DEFAULT 'active',
    issuing_authority VARCHAR(255),
    license_type VARCHAR(50),
    
    -- Business information (stored as JSONB)
    opening_hours JSONB DEFAULT '{}',
    services TEXT[],
    specializations TEXT[],
    insurance_accepted TEXT[],
    
    -- Statistics (calculated fields)
    total_inspections INTEGER DEFAULT 0,
    last_inspection_date DATE,
    last_inspection_score DECIMAL(5,2),
    violation_count INTEGER DEFAULT 0,
    complaint_count INTEGER DEFAULT 0,
    compliance_rating CHAR(1) CHECK (compliance_rating IN ('A', 'B', 'C', 'D', 'F')),
    
    -- Status and notes
    status pharmacy_status DEFAULT 'active',
    notes TEXT,
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    created_by UUID REFERENCES users(id)
);

-- Inspections table
CREATE TABLE inspections (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    inspection_number VARCHAR(50) UNIQUE NOT NULL,
    pharmacy_id UUID NOT NULL REFERENCES pharmacies(id) ON DELETE CASCADE,
    inspector_id UUID NOT NULL REFERENCES users(id),
    
    -- Inspection details
    type inspection_type NOT NULL,
    status inspection_status DEFAULT 'scheduled',
    priority priority_level DEFAULT 'medium',
    
    -- Timing
    scheduled_date TIMESTAMP WITH TIME ZONE,
    started_at TIMESTAMP WITH TIME ZONE,
    completed_at TIMESTAMP WITH TIME ZONE,
    duration_minutes INTEGER,
    
    -- Scoring
    total_score DECIMAL(5,2),
    max_possible_score DECIMAL(5,2),
    percentage DECIMAL(5,2),
    grade CHAR(1) CHECK (grade IN ('A', 'B', 'C', 'D', 'F')),
    
    -- Content
    inspector_notes TEXT,
    pharmacy_response TEXT,
    recommendations TEXT,
    
    -- Follow-up
    follow_up_required BOOLEAN DEFAULT FALSE,
    follow_up_date DATE,
    
    -- Report
    report_generated BOOLEAN DEFAULT FALSE,
    report_url TEXT,
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Inspection checklist categories
CREATE TABLE inspection_categories (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(255) NOT NULL,
    name_en VARCHAR(255),
    description TEXT,
    weight DECIMAL(3,2) DEFAULT 1.0,
    sort_order INTEGER DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Inspection checklist items
CREATE TABLE inspection_checklist_items (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    inspection_id UUID NOT NULL REFERENCES inspections(id) ON DELETE CASCADE,
    category_id UUID NOT NULL REFERENCES inspection_categories(id),
    
    -- Item details
    item_code VARCHAR(50),
    description TEXT NOT NULL,
    requirement TEXT,
    
    -- Scoring
    status checklist_item_status DEFAULT 'pending',
    score DECIMAL(5,2) DEFAULT 0,
    max_score DECIMAL(5,2) DEFAULT 10,
    
    -- Notes and evidence
    notes TEXT,
    corrective_action_required BOOLEAN DEFAULT FALSE,
    deadline DATE,
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Evidence files
CREATE TABLE evidence_files (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    inspection_id UUID REFERENCES inspections(id) ON DELETE CASCADE,
    checklist_item_id UUID REFERENCES inspection_checklist_items(id) ON DELETE CASCADE,
    complaint_id UUID, -- Will be added later
    violation_id UUID, -- Will be added later
    
    -- File information
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_path TEXT NOT NULL,
    file_size BIGINT,
    mime_type VARCHAR(100),
    
    -- Evidence details
    type evidence_type NOT NULL,
    description TEXT,
    
    -- Security
    file_hash VARCHAR(64), -- SHA-256 hash
    watermark_applied BOOLEAN DEFAULT FALSE,
    
    -- Audit fields
    uploaded_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    uploaded_by UUID REFERENCES users(id)
);

-- Complaints table
CREATE TABLE complaints (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    tracking_number VARCHAR(50) UNIQUE NOT NULL,
    pharmacy_id UUID NOT NULL REFERENCES pharmacies(id),
    
    -- Complainant information
    complainant_name VARCHAR(255),
    complainant_phone VARCHAR(20),
    complainant_email VARCHAR(255),
    complainant_address TEXT,
    complainant_national_id VARCHAR(20),
    anonymous BOOLEAN DEFAULT FALSE,
    
    -- Complaint details
    subject VARCHAR(500) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100),
    subcategory VARCHAR(100),
    incident_date DATE,
    severity priority_level DEFAULT 'medium',
    
    -- Status and assignment
    status complaint_status DEFAULT 'new',
    priority priority_level DEFAULT 'medium',
    assigned_to UUID REFERENCES users(id),
    
    -- Investigation
    investigation_started_at TIMESTAMP WITH TIME ZONE,
    investigation_notes TEXT,
    actions_taken TEXT[],
    findings TEXT,
    resolution TEXT,
    
    -- Related inspection
    inspection_scheduled BOOLEAN DEFAULT FALSE,
    inspection_id UUID REFERENCES inspections(id),
    
    -- Resolution
    resolved_at TIMESTAMP WITH TIME ZONE,
    resolution_type VARCHAR(100),
    complainant_satisfied BOOLEAN,
    follow_up_required BOOLEAN DEFAULT FALSE,
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Complaint timeline
CREATE TABLE complaint_timeline (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    complaint_id UUID NOT NULL REFERENCES complaints(id) ON DELETE CASCADE,
    
    -- Timeline entry
    timestamp TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    action VARCHAR(255) NOT NULL,
    description TEXT,
    
    -- User information
    user_id UUID REFERENCES users(id),
    user_name VARCHAR(255),
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Violations table
CREATE TABLE violations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    violation_number VARCHAR(50) UNIQUE NOT NULL,
    pharmacy_id UUID NOT NULL REFERENCES pharmacies(id),
    inspection_id UUID REFERENCES inspections(id),
    complaint_id UUID REFERENCES complaints(id),
    
    -- Violation details
    category VARCHAR(100) NOT NULL,
    subcategory VARCHAR(100),
    description TEXT NOT NULL,
    regulation_reference VARCHAR(255),
    severity violation_severity NOT NULL,
    risk_level priority_level DEFAULT 'medium',
    
    -- Status
    status violation_status DEFAULT 'open',
    
    -- Financial
    fine_amount DECIMAL(12,2),
    fine_currency VARCHAR(3) DEFAULT 'IRR',
    payment_status payment_status DEFAULT 'pending',
    payment_date DATE,
    payment_reference VARCHAR(100),
    
    -- Corrective action
    corrective_action_required BOOLEAN DEFAULT TRUE,
    corrective_action_description TEXT,
    corrective_action_deadline DATE,
    corrective_action_status VARCHAR(50) DEFAULT 'pending',
    corrective_action_completion_date DATE,
    
    -- Verification
    verification_required BOOLEAN DEFAULT FALSE,
    verified_by UUID REFERENCES users(id),
    verified_at TIMESTAMP WITH TIME ZONE,
    
    -- Appeal
    appealed BOOLEAN DEFAULT FALSE,
    appeal_date DATE,
    appeal_reason TEXT,
    appeal_status VARCHAR(50),
    appeal_decision TEXT,
    appeal_decided_by UUID REFERENCES users(id),
    appeal_decided_at TIMESTAMP WITH TIME ZONE,
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    created_by UUID REFERENCES users(id)
);

-- Violation timeline
CREATE TABLE violation_timeline (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    violation_id UUID NOT NULL REFERENCES violations(id) ON DELETE CASCADE,
    
    -- Timeline entry
    timestamp TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    action VARCHAR(255) NOT NULL,
    description TEXT,
    
    -- User information
    user_id UUID REFERENCES users(id),
    user_name VARCHAR(255),
    
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Alerts table
CREATE TABLE alerts (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    type alert_type NOT NULL,
    severity alert_severity DEFAULT 'info',
    
    -- Alert content
    title VARCHAR(500) NOT NULL,
    message TEXT NOT NULL,
    
    -- Targeting
    target_type VARCHAR(20) CHECK (target_type IN ('user', 'role', 'all')),
    target_id VARCHAR(100), -- user_id or role name
    
    -- Related entity
    related_entity_type VARCHAR(50),
    related_entity_id UUID,
    
    -- Status and behavior
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'acknowledged', 'resolved', 'dismissed')),
    auto_resolve BOOLEAN DEFAULT FALSE,
    resolve_condition TEXT,
    
    -- Actions (stored as JSONB)
    actions JSONB DEFAULT '[]',
    
    -- Delivery settings
    delivery_email BOOLEAN DEFAULT TRUE,
    delivery_push BOOLEAN DEFAULT TRUE,
    delivery_sms BOOLEAN DEFAULT FALSE,
    delivery_in_app BOOLEAN DEFAULT TRUE,
    
    -- Scheduling
    trigger_date TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    expiry_date TIMESTAMP WITH TIME ZONE,
    recurring BOOLEAN DEFAULT FALSE,
    recurrence_pattern VARCHAR(100),
    
    -- Audit fields
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    acknowledged_at TIMESTAMP WITH TIME ZONE,
    acknowledged_by UUID REFERENCES users(id)
);

-- System configuration table
CREATE TABLE system_config (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    key VARCHAR(255) UNIQUE NOT NULL,
    value JSONB,
    description TEXT,
    category VARCHAR(100),
    is_sensitive BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_by UUID REFERENCES users(id)
);

-- Audit log table for tracking all changes
CREATE TABLE audit_log (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    table_name VARCHAR(100) NOT NULL,
    record_id UUID NOT NULL,
    operation VARCHAR(10) NOT NULL CHECK (operation IN ('INSERT', 'UPDATE', 'DELETE')),
    old_values JSONB,
    new_values JSONB,
    changed_fields TEXT[],
    user_id UUID REFERENCES users(id),
    user_ip INET,
    user_agent TEXT,
    timestamp TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Create indexes for performance

-- Users indexes
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_status ON users(status);
CREATE INDEX idx_users_created_at ON users(created_at);

-- Pharmacies indexes
CREATE INDEX idx_pharmacies_license_number ON pharmacies(license_number);
CREATE INDEX idx_pharmacies_name ON pharmacies USING gin(name gin_trgm_ops);
CREATE INDEX idx_pharmacies_city ON pharmacies(city);
CREATE INDEX idx_pharmacies_status ON pharmacies(status);
CREATE INDEX idx_pharmacies_license_status ON pharmacies(license_status);
CREATE INDEX idx_pharmacies_location ON pharmacies(latitude, longitude);
CREATE INDEX idx_pharmacies_created_at ON pharmacies(created_at);

-- Inspections indexes
CREATE INDEX idx_inspections_pharmacy_id ON inspections(pharmacy_id);
CREATE INDEX idx_inspections_inspector_id ON inspections(inspector_id);
CREATE INDEX idx_inspections_status ON inspections(status);
CREATE INDEX idx_inspections_type ON inspections(type);
CREATE INDEX idx_inspections_scheduled_date ON inspections(scheduled_date);
CREATE INDEX idx_inspections_created_at ON inspections(created_at);
CREATE INDEX idx_inspections_number ON inspections(inspection_number);

-- Complaints indexes
CREATE INDEX idx_complaints_pharmacy_id ON complaints(pharmacy_id);
CREATE INDEX idx_complaints_tracking_number ON complaints(tracking_number);
CREATE INDEX idx_complaints_status ON complaints(status);
CREATE INDEX idx_complaints_assigned_to ON complaints(assigned_to);
CREATE INDEX idx_complaints_created_at ON complaints(created_at);
CREATE INDEX idx_complaints_category ON complaints(category);

-- Violations indexes
CREATE INDEX idx_violations_pharmacy_id ON violations(pharmacy_id);
CREATE INDEX idx_violations_inspection_id ON violations(inspection_id);
CREATE INDEX idx_violations_complaint_id ON violations(complaint_id);
CREATE INDEX idx_violations_status ON violations(status);
CREATE INDEX idx_violations_severity ON violations(severity);
CREATE INDEX idx_violations_created_at ON violations(created_at);
CREATE INDEX idx_violations_number ON violations(violation_number);

-- Evidence files indexes
CREATE INDEX idx_evidence_inspection_id ON evidence_files(inspection_id);
CREATE INDEX idx_evidence_checklist_item_id ON evidence_files(checklist_item_id);
CREATE INDEX idx_evidence_type ON evidence_files(type);
CREATE INDEX idx_evidence_uploaded_at ON evidence_files(uploaded_at);

-- Alerts indexes
CREATE INDEX idx_alerts_type ON alerts(type);
CREATE INDEX idx_alerts_severity ON alerts(severity);
CREATE INDEX idx_alerts_status ON alerts(status);
CREATE INDEX idx_alerts_target ON alerts(target_type, target_id);
CREATE INDEX idx_alerts_trigger_date ON alerts(trigger_date);

-- Audit log indexes
CREATE INDEX idx_audit_log_table_record ON audit_log(table_name, record_id);
CREATE INDEX idx_audit_log_user_id ON audit_log(user_id);
CREATE INDEX idx_audit_log_timestamp ON audit_log(timestamp);
CREATE INDEX idx_audit_log_operation ON audit_log(operation);

-- Full-text search indexes
CREATE INDEX idx_pharmacies_search ON pharmacies USING gin(to_tsvector('english', name || ' ' || COALESCE(street_address, '')));
CREATE INDEX idx_complaints_search ON complaints USING gin(to_tsvector('english', subject || ' ' || description));
CREATE INDEX idx_violations_search ON violations USING gin(to_tsvector('english', description));

-- Insert default system configuration
INSERT INTO system_config (key, value, description, category) VALUES
('app.name', '"FDA Audit System"', 'Application name', 'general'),
('app.version', '"2.0.0"', 'Application version', 'general'),
('app.timezone', '"Asia/Tehran"', 'Default timezone', 'general'),
('app.language', '"fa"', 'Default language', 'general'),
('security.jwt_secret', '"change_this_in_production"', 'JWT secret key', 'security'),
('security.session_timeout', '3600', 'Session timeout in seconds', 'security'),
('security.max_login_attempts', '5', 'Maximum login attempts', 'security'),
('security.lockout_duration', '900', 'Account lockout duration in seconds', 'security'),
('notifications.email_enabled', 'true', 'Enable email notifications', 'notifications'),
('notifications.sms_enabled', 'false', 'Enable SMS notifications', 'notifications'),
('inspection.default_score', '100', 'Default maximum inspection score', 'inspection'),
('violation.fine_currency', '"IRR"', 'Default fine currency', 'violation'),
('file_storage.max_size', '10485760', 'Maximum file size in bytes (10MB)', 'storage'),
('file_storage.allowed_types', '["jpg", "jpeg", "png", "pdf", "doc", "docx"]', 'Allowed file types', 'storage');

-- Create a function to generate tracking numbers
CREATE OR REPLACE FUNCTION generate_tracking_number(prefix TEXT DEFAULT 'TRK')
RETURNS TEXT AS $$
DECLARE
    year_part TEXT;
    sequence_part TEXT;
    tracking_number TEXT;
BEGIN
    year_part := EXTRACT(YEAR FROM NOW())::TEXT;
    sequence_part := LPAD((EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT::TEXT, 10, '0');
    tracking_number := prefix || year_part || sequence_part;
    RETURN tracking_number;
END;
$$ LANGUAGE plpgsql;

-- Create a function to generate inspection numbers
CREATE OR REPLACE FUNCTION generate_inspection_number()
RETURNS TEXT AS $$
DECLARE
    year_part TEXT;
    month_part TEXT;
    sequence_part TEXT;
    inspection_number TEXT;
BEGIN
    year_part := EXTRACT(YEAR FROM NOW())::TEXT;
    month_part := LPAD(EXTRACT(MONTH FROM NOW())::TEXT, 2, '0');
    sequence_part := LPAD((EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT::TEXT, 10, '0');
    inspection_number := 'INS' || year_part || month_part || sequence_part;
    RETURN inspection_number;
END;
$$ LANGUAGE plpgsql;

-- Create a function to generate violation numbers
CREATE OR REPLACE FUNCTION generate_violation_number()
RETURNS TEXT AS $$
DECLARE
    year_part TEXT;
    sequence_part TEXT;
    violation_number TEXT;
BEGIN
    year_part := EXTRACT(YEAR FROM NOW())::TEXT;
    sequence_part := LPAD((EXTRACT(EPOCH FROM NOW()) * 1000)::BIGINT::TEXT, 10, '0');
    violation_number := 'VIO' || year_part || sequence_part;
    RETURN violation_number;
END;
$$ LANGUAGE plpgsql;

-- Create triggers for automatic number generation
CREATE OR REPLACE FUNCTION set_tracking_number()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.tracking_number IS NULL OR NEW.tracking_number = '' THEN
        NEW.tracking_number := generate_tracking_number('TRK');
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION set_inspection_number()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.inspection_number IS NULL OR NEW.inspection_number = '' THEN
        NEW.inspection_number := generate_inspection_number();
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION set_violation_number()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.violation_number IS NULL OR NEW.violation_number = '' THEN
        NEW.violation_number := generate_violation_number();
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Create triggers
CREATE TRIGGER trigger_set_complaint_tracking_number
    BEFORE INSERT ON complaints
    FOR EACH ROW
    EXECUTE FUNCTION set_tracking_number();

CREATE TRIGGER trigger_set_inspection_number
    BEFORE INSERT ON inspections
    FOR EACH ROW
    EXECUTE FUNCTION set_inspection_number();

CREATE TRIGGER trigger_set_violation_number
    BEFORE INSERT ON violations
    FOR EACH ROW
    EXECUTE FUNCTION set_violation_number();

-- Create updated_at triggers
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply updated_at triggers to all relevant tables
CREATE TRIGGER trigger_users_updated_at BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trigger_pharmacies_updated_at BEFORE UPDATE ON pharmacies FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trigger_inspections_updated_at BEFORE UPDATE ON inspections FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trigger_complaints_updated_at BEFORE UPDATE ON complaints FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trigger_violations_updated_at BEFORE UPDATE ON violations FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trigger_alerts_updated_at BEFORE UPDATE ON alerts FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
CREATE TRIGGER trigger_system_config_updated_at BEFORE UPDATE ON system_config FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Create audit trigger function
CREATE OR REPLACE FUNCTION audit_trigger_function()
RETURNS TRIGGER AS $$
DECLARE
    old_data JSONB;
    new_data JSONB;
    changed_fields TEXT[];
BEGIN
    -- Skip audit log table itself
    IF TG_TABLE_NAME = 'audit_log' THEN
        RETURN COALESCE(NEW, OLD);
    END IF;
    
    -- Prepare data based on operation
    IF TG_OP = 'DELETE' THEN
        old_data := to_jsonb(OLD);
        new_data := NULL;
    ELSIF TG_OP = 'INSERT' THEN
        old_data := NULL;
        new_data := to_jsonb(NEW);
    ELSE -- UPDATE
        old_data := to_jsonb(OLD);
        new_data := to_jsonb(NEW);
        
        -- Find changed fields
        SELECT array_agg(key) INTO changed_fields
        FROM jsonb_each(old_data) o
        WHERE o.value IS DISTINCT FROM (new_data->o.key);
    END IF;
    
    -- Insert audit record
    INSERT INTO audit_log (
        table_name,
        record_id,
        operation,
        old_values,
        new_values,
        changed_fields,
        user_id,
        timestamp
    ) VALUES (
        TG_TABLE_NAME,
        COALESCE(NEW.id, OLD.id),
        TG_OP,
        old_data,
        new_data,
        changed_fields,
        NULLIF(current_setting('app.current_user_id', true), '')::UUID,
        NOW()
    );
    
    RETURN COALESCE(NEW, OLD);
END;
$$ LANGUAGE plpgsql;

-- Create audit triggers for all main tables
CREATE TRIGGER audit_users AFTER INSERT OR UPDATE OR DELETE ON users FOR EACH ROW EXECUTE FUNCTION audit_trigger_function();
CREATE TRIGGER audit_pharmacies AFTER INSERT OR UPDATE OR DELETE ON pharmacies FOR EACH ROW EXECUTE FUNCTION audit_trigger_function();
CREATE TRIGGER audit_inspections AFTER INSERT OR UPDATE OR DELETE ON inspections FOR EACH ROW EXECUTE FUNCTION audit_trigger_function();
CREATE TRIGGER audit_complaints AFTER INSERT OR UPDATE OR DELETE ON complaints FOR EACH ROW EXECUTE FUNCTION audit_trigger_function();
CREATE TRIGGER audit_violations AFTER INSERT OR UPDATE OR DELETE ON violations FOR EACH ROW EXECUTE FUNCTION audit_trigger_function();
CREATE TRIGGER audit_system_config AFTER INSERT OR UPDATE OR DELETE ON system_config FOR EACH ROW EXECUTE FUNCTION audit_trigger_function();

-- Create views for common queries

-- Active pharmacies view
CREATE VIEW active_pharmacies AS
SELECT 
    p.*,
    CASE 
        WHEN p.license_expiry_date < CURRENT_DATE THEN 'expired'
        WHEN p.license_expiry_date < CURRENT_DATE + INTERVAL '30 days' THEN 'expiring_soon'
        ELSE 'valid'
    END as license_alert_status
FROM pharmacies p
WHERE p.status = 'active';

-- Recent inspections view
CREATE VIEW recent_inspections AS
SELECT 
    i.*,
    p.name as pharmacy_name,
    p.license_number,
    u.first_name || ' ' || u.last_name as inspector_name
FROM inspections i
JOIN pharmacies p ON i.pharmacy_id = p.id
JOIN users u ON i.inspector_id = u.id
WHERE i.created_at >= CURRENT_DATE - INTERVAL '30 days'
ORDER BY i.created_at DESC;

-- Pending complaints view
CREATE VIEW pending_complaints AS
SELECT 
    c.*,
    p.name as pharmacy_name,
    p.license_number,
    u.first_name || ' ' || u.last_name as assigned_to_name
FROM complaints c
JOIN pharmacies p ON c.pharmacy_id = p.id
LEFT JOIN users u ON c.assigned_to = u.id
WHERE c.status IN ('new', 'acknowledged', 'investigating')
ORDER BY c.priority DESC, c.created_at ASC;

-- Open violations view
CREATE VIEW open_violations AS
SELECT 
    v.*,
    p.name as pharmacy_name,
    p.license_number,
    i.inspection_number
FROM violations v
JOIN pharmacies p ON v.pharmacy_id = p.id
LEFT JOIN inspections i ON v.inspection_id = i.id
WHERE v.status IN ('open', 'acknowledged', 'pending_verification')
ORDER BY v.severity DESC, v.created_at ASC;

-- Dashboard statistics view
CREATE VIEW dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM pharmacies WHERE status = 'active') as total_pharmacies,
    (SELECT COUNT(*) FROM inspections WHERE status IN ('scheduled', 'in_progress')) as active_inspections,
    (SELECT COUNT(*) FROM complaints WHERE status IN ('new', 'acknowledged', 'investigating')) as pending_complaints,
    (SELECT COUNT(*) FROM violations WHERE status IN ('open', 'acknowledged', 'pending_verification')) as open_violations,
    (SELECT COUNT(*) FROM pharmacies WHERE license_expiry_date < CURRENT_DATE + INTERVAL '30 days' AND status = 'active') as licenses_expiring_soon;

-- Grant permissions (will be customized based on roles)
-- Note: In production, create specific roles with limited permissions

-- Create default admin user (password: admin123 - CHANGE IN PRODUCTION)
INSERT INTO users (
    username, 
    email, 
    password_hash, 
    role, 
    first_name, 
    last_name,
    permissions
) VALUES (
    'admin',
    'admin@fda-audit.local',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- bcrypt hash of 'admin123'
    'admin',
    'System',
    'Administrator',
    '{
        "can_create_inspections": true,
        "can_manage_users": true,
        "can_view_reports": true,
        "can_manage_pharmacies": true,
        "can_manage_violations": true,
        "can_manage_complaints": true,
        "can_manage_system": true
    }'
);

-- Insert default inspection categories
INSERT INTO inspection_categories (name, name_en, description, weight, sort_order) VALUES
('مجوزها و مدارک', 'Licenses and Documents', 'بررسی مجوزها و مدارک قانونی', 1.0, 1),
('نگهداری و انبارداری', 'Storage and Warehousing', 'بررسی شرایط نگهداری و انبارداری دارو', 1.2, 2),
('فروش و توزیع', 'Sales and Distribution', 'بررسی فرآیند فروش و توزیع دارو', 1.1, 3),
('سوابق و مستندات', 'Records and Documentation', 'بررسی سوابق و مستندات فروش', 0.9, 4),
('ایمنی و بهداشت', 'Safety and Hygiene', 'بررسی شرایط ایمنی و بهداشتی', 1.3, 5),
('پرسنل و آموزش', 'Personnel and Training', 'بررسی صلاحیت پرسنل و آموزش‌ها', 0.8, 6);

-- Create materialized view for performance (will be refreshed periodically)
CREATE MATERIALIZED VIEW pharmacy_statistics AS
SELECT 
    p.id,
    p.name,
    p.license_number,
    COUNT(DISTINCT i.id) as total_inspections,
    COUNT(DISTINCT CASE WHEN i.created_at >= CURRENT_DATE - INTERVAL '1 year' THEN i.id END) as inspections_last_year,
    AVG(CASE WHEN i.status = 'completed' THEN i.percentage END) as avg_inspection_score,
    COUNT(DISTINCT v.id) as total_violations,
    COUNT(DISTINCT CASE WHEN v.status IN ('open', 'acknowledged') THEN v.id END) as open_violations,
    COUNT(DISTINCT c.id) as total_complaints,
    COUNT(DISTINCT CASE WHEN c.status IN ('new', 'acknowledged', 'investigating') THEN c.id END) as pending_complaints,
    MAX(i.completed_at) as last_inspection_date
FROM pharmacies p
LEFT JOIN inspections i ON p.id = i.pharmacy_id
LEFT JOIN violations v ON p.id = v.pharmacy_id
LEFT JOIN complaints c ON p.id = c.pharmacy_id
GROUP BY p.id, p.name, p.license_number;

-- Create index on materialized view
CREATE UNIQUE INDEX idx_pharmacy_statistics_id ON pharmacy_statistics(id);

-- Create function to refresh materialized views
CREATE OR REPLACE FUNCTION refresh_materialized_views()
RETURNS void AS $$
BEGIN
    REFRESH MATERIALIZED VIEW CONCURRENTLY pharmacy_statistics;
END;
$$ LANGUAGE plpgsql;

-- Schema creation completed successfully
SELECT 'FDA Audit System database schema created successfully!' as result;