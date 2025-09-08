-- Migration 003: CAPA (Corrective and Preventive Action) Tables
-- Creates tables for CAPA workflow management

-- CAPA main table
CREATE TABLE IF NOT EXISTS capas (
    id VARCHAR(50) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    type VARCHAR(20) NOT NULL CHECK (type IN ('corrective', 'preventive', 'both')),
    priority VARCHAR(20) NOT NULL DEFAULT 'medium' CHECK (priority IN ('low', 'medium', 'high', 'critical')),
    source VARCHAR(30) CHECK (source IN ('inspection', 'complaint', 'violation', 'audit', 'incident', 'self_assessment')),
    source_id VARCHAR(50),
    pharmacy_id VARCHAR(50) NOT NULL,
    assigned_to VARCHAR(50) NOT NULL,
    created_by VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft' CHECK (status IN (
        'draft', 'submitted', 'under_review', 'approved', 'rejected', 
        'in_progress', 'completed', 'verified', 'closed', 'cancelled'
    )),
    
    -- Root cause analysis
    root_cause TEXT,
    
    -- Actions
    corrective_action TEXT,
    preventive_action TEXT,
    implementation_plan TEXT,
    verification_method TEXT,
    effectiveness_check TEXT,
    
    -- Dates
    due_date DATE,
    submitted_at TIMESTAMP,
    approved_at TIMESTAMP,
    completed_at TIMESTAMP,
    verified_at TIMESTAMP,
    closed_at TIMESTAMP,
    
    -- Status tracking
    status_changed_at TIMESTAMP,
    status_changed_by VARCHAR(50),
    approved_by VARCHAR(50),
    verified_by VARCHAR(50),
    closed_by VARCHAR(50),
    
    -- File attachments and metadata
    attachments JSONB DEFAULT '[]',
    metadata JSONB DEFAULT '{}',
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (pharmacy_id) REFERENCES pharmacies(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (status_changed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- CAPA activities log table
CREATE TABLE IF NOT EXISTS capa_activities (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    capa_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    metadata JSONB DEFAULT '{}',
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (capa_id) REFERENCES capas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- CAPA comments table
CREATE TABLE IF NOT EXISTS capa_comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    capa_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    comment TEXT NOT NULL,
    is_internal BOOLEAN DEFAULT false,
    parent_id UUID, -- For threaded comments
    attachments JSONB DEFAULT '[]',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (capa_id) REFERENCES capas(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES capa_comments(id) ON DELETE CASCADE
);

-- CAPA attachments table
CREATE TABLE IF NOT EXISTS capa_attachments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    capa_id VARCHAR(50) NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_hash VARCHAR(64) NOT NULL, -- SHA-256 hash for integrity
    uploaded_by VARCHAR(50) NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_deleted BOOLEAN DEFAULT false,
    
    FOREIGN KEY (capa_id) REFERENCES capas(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- CAPA workflow templates table
CREATE TABLE IF NOT EXISTS capa_templates (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    description TEXT,
    type VARCHAR(20) NOT NULL CHECK (type IN ('corrective', 'preventive', 'both')),
    template_data JSONB NOT NULL, -- Template structure and fields
    is_active BOOLEAN DEFAULT true,
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- CAPA effectiveness reviews table
CREATE TABLE IF NOT EXISTS capa_effectiveness_reviews (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    capa_id VARCHAR(50) NOT NULL,
    reviewer_id VARCHAR(50) NOT NULL,
    review_date DATE NOT NULL,
    effectiveness_score INTEGER CHECK (effectiveness_score BETWEEN 1 AND 5),
    review_notes TEXT,
    follow_up_required BOOLEAN DEFAULT false,
    follow_up_date DATE,
    attachments JSONB DEFAULT '[]',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (capa_id) REFERENCES capas(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE RESTRICT
);

-- Indexes for performance optimization

-- CAPA main table indexes
CREATE INDEX IF NOT EXISTS idx_capas_status ON capas(status);
CREATE INDEX IF NOT EXISTS idx_capas_priority ON capas(priority);
CREATE INDEX IF NOT EXISTS idx_capas_type ON capas(type);
CREATE INDEX IF NOT EXISTS idx_capas_pharmacy_id ON capas(pharmacy_id);
CREATE INDEX IF NOT EXISTS idx_capas_assigned_to ON capas(assigned_to);
CREATE INDEX IF NOT EXISTS idx_capas_created_by ON capas(created_by);
CREATE INDEX IF NOT EXISTS idx_capas_due_date ON capas(due_date);
CREATE INDEX IF NOT EXISTS idx_capas_created_at ON capas(created_at);
CREATE INDEX IF NOT EXISTS idx_capas_source ON capas(source, source_id);

-- Full-text search index
CREATE INDEX IF NOT EXISTS idx_capas_fulltext ON capas USING gin(
    to_tsvector('english', title || ' ' || description || ' ' || COALESCE(root_cause, '') || ' ' || COALESCE(corrective_action, ''))
);

-- CAPA activities indexes
CREATE INDEX IF NOT EXISTS idx_capa_activities_capa_id ON capa_activities(capa_id);
CREATE INDEX IF NOT EXISTS idx_capa_activities_user_id ON capa_activities(user_id);
CREATE INDEX IF NOT EXISTS idx_capa_activities_created_at ON capa_activities(created_at);
CREATE INDEX IF NOT EXISTS idx_capa_activities_action ON capa_activities(action);

-- CAPA comments indexes
CREATE INDEX IF NOT EXISTS idx_capa_comments_capa_id ON capa_comments(capa_id);
CREATE INDEX IF NOT EXISTS idx_capa_comments_user_id ON capa_comments(user_id);
CREATE INDEX IF NOT EXISTS idx_capa_comments_parent_id ON capa_comments(parent_id);
CREATE INDEX IF NOT EXISTS idx_capa_comments_created_at ON capa_comments(created_at);

-- CAPA attachments indexes
CREATE INDEX IF NOT EXISTS idx_capa_attachments_capa_id ON capa_attachments(capa_id);
CREATE INDEX IF NOT EXISTS idx_capa_attachments_uploaded_by ON capa_attachments(uploaded_by);
CREATE INDEX IF NOT EXISTS idx_capa_attachments_file_hash ON capa_attachments(file_hash);

-- CAPA templates indexes
CREATE INDEX IF NOT EXISTS idx_capa_templates_type ON capa_templates(type);
CREATE INDEX IF NOT EXISTS idx_capa_templates_is_active ON capa_templates(is_active);

-- CAPA effectiveness reviews indexes
CREATE INDEX IF NOT EXISTS idx_capa_effectiveness_capa_id ON capa_effectiveness_reviews(capa_id);
CREATE INDEX IF NOT EXISTS idx_capa_effectiveness_reviewer_id ON capa_effectiveness_reviews(reviewer_id);
CREATE INDEX IF NOT EXISTS idx_capa_effectiveness_review_date ON capa_effectiveness_reviews(review_date);

-- Triggers for automatic timestamp updates

-- Update timestamp trigger for capas
CREATE OR REPLACE FUNCTION update_capa_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_capa_timestamp
    BEFORE UPDATE ON capas
    FOR EACH ROW
    EXECUTE FUNCTION update_capa_timestamp();

-- Update timestamp trigger for capa_comments
CREATE TRIGGER trigger_update_capa_comment_timestamp
    BEFORE UPDATE ON capa_comments
    FOR EACH ROW
    EXECUTE FUNCTION update_capa_timestamp();

-- Update timestamp trigger for capa_templates
CREATE TRIGGER trigger_update_capa_template_timestamp
    BEFORE UPDATE ON capa_templates
    FOR EACH ROW
    EXECUTE FUNCTION update_capa_timestamp();

-- Views for common queries

-- Active CAPAs view
CREATE OR REPLACE VIEW active_capas AS
SELECT 
    c.*,
    p.name as pharmacy_name,
    p.license_number as pharmacy_license,
    u1.first_name || ' ' || u1.last_name as assigned_to_name,
    u2.first_name || ' ' || u2.last_name as created_by_name,
    CASE 
        WHEN c.due_date < CURRENT_DATE AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled') THEN true
        ELSE false
    END as is_overdue,
    CASE 
        WHEN c.due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days' 
             AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled') THEN true
        ELSE false
    END as is_due_soon
FROM capas c
LEFT JOIN pharmacies p ON c.pharmacy_id = p.id
LEFT JOIN users u1 ON c.assigned_to = u1.id
LEFT JOIN users u2 ON c.created_by = u2.id
WHERE c.status NOT IN ('closed', 'cancelled');

-- CAPA dashboard view
CREATE OR REPLACE VIEW capa_dashboard AS
SELECT 
    c.id,
    c.title,
    c.type,
    c.priority,
    c.status,
    c.due_date,
    c.created_at,
    p.name as pharmacy_name,
    u.first_name || ' ' || u.last_name as assigned_to_name,
    CASE 
        WHEN c.due_date < CURRENT_DATE AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled') THEN 'overdue'
        WHEN c.due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days' 
             AND c.status NOT IN ('completed', 'verified', 'closed', 'cancelled') THEN 'due_soon'
        ELSE 'normal'
    END as urgency_status,
    (
        SELECT COUNT(*) 
        FROM capa_comments cc 
        WHERE cc.capa_id = c.id
    ) as comment_count,
    (
        SELECT COUNT(*) 
        FROM capa_attachments ca 
        WHERE ca.capa_id = c.id AND ca.is_deleted = false
    ) as attachment_count
FROM capas c
LEFT JOIN pharmacies p ON c.pharmacy_id = p.id
LEFT JOIN users u ON c.assigned_to = u.id
ORDER BY 
    CASE c.priority
        WHEN 'critical' THEN 1
        WHEN 'high' THEN 2
        WHEN 'medium' THEN 3
        WHEN 'low' THEN 4
    END,
    c.due_date ASC NULLS LAST,
    c.created_at DESC;

-- Functions for CAPA management

-- Function to get CAPA statistics
CREATE OR REPLACE FUNCTION get_capa_stats(
    p_pharmacy_id VARCHAR(50) DEFAULT NULL,
    p_date_from DATE DEFAULT NULL,
    p_date_to DATE DEFAULT NULL
)
RETURNS TABLE(
    total_count BIGINT,
    draft_count BIGINT,
    submitted_count BIGINT,
    under_review_count BIGINT,
    approved_count BIGINT,
    in_progress_count BIGINT,
    completed_count BIGINT,
    verified_count BIGINT,
    closed_count BIGINT,
    overdue_count BIGINT,
    due_soon_count BIGINT,
    corrective_count BIGINT,
    preventive_count BIGINT,
    both_count BIGINT,
    critical_count BIGINT,
    high_count BIGINT,
    medium_count BIGINT,
    low_count BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        COUNT(*) as total_count,
        COUNT(*) FILTER (WHERE status = 'draft') as draft_count,
        COUNT(*) FILTER (WHERE status = 'submitted') as submitted_count,
        COUNT(*) FILTER (WHERE status = 'under_review') as under_review_count,
        COUNT(*) FILTER (WHERE status = 'approved') as approved_count,
        COUNT(*) FILTER (WHERE status = 'in_progress') as in_progress_count,
        COUNT(*) FILTER (WHERE status = 'completed') as completed_count,
        COUNT(*) FILTER (WHERE status = 'verified') as verified_count,
        COUNT(*) FILTER (WHERE status = 'closed') as closed_count,
        COUNT(*) FILTER (WHERE due_date < CURRENT_DATE AND status NOT IN ('completed', 'verified', 'closed', 'cancelled')) as overdue_count,
        COUNT(*) FILTER (WHERE due_date BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL '7 days' AND status NOT IN ('completed', 'verified', 'closed', 'cancelled')) as due_soon_count,
        COUNT(*) FILTER (WHERE type = 'corrective') as corrective_count,
        COUNT(*) FILTER (WHERE type = 'preventive') as preventive_count,
        COUNT(*) FILTER (WHERE type = 'both') as both_count,
        COUNT(*) FILTER (WHERE priority = 'critical') as critical_count,
        COUNT(*) FILTER (WHERE priority = 'high') as high_count,
        COUNT(*) FILTER (WHERE priority = 'medium') as medium_count,
        COUNT(*) FILTER (WHERE priority = 'low') as low_count
    FROM capas
    WHERE 
        (p_pharmacy_id IS NULL OR pharmacy_id = p_pharmacy_id)
        AND (p_date_from IS NULL OR created_at::date >= p_date_from)
        AND (p_date_to IS NULL OR created_at::date <= p_date_to);
END;
$$ LANGUAGE plpgsql;

-- Function to auto-assign CAPA based on pharmacy and type
CREATE OR REPLACE FUNCTION auto_assign_capa(
    p_pharmacy_id VARCHAR(50),
    p_capa_type VARCHAR(20)
)
RETURNS VARCHAR(50) AS $$
DECLARE
    v_assigned_user VARCHAR(50);
BEGIN
    -- Try to find the least loaded inspector for this pharmacy
    SELECT u.id INTO v_assigned_user
    FROM users u
    WHERE u.role = 'inspector'
      AND u.status = 'active'
    ORDER BY (
        SELECT COUNT(*) 
        FROM capas c 
        WHERE c.assigned_to = u.id 
          AND c.status IN ('submitted', 'under_review', 'approved', 'in_progress')
    ) ASC
    LIMIT 1;
    
    -- If no inspector found, assign to admin
    IF v_assigned_user IS NULL THEN
        SELECT u.id INTO v_assigned_user
        FROM users u
        WHERE u.role = 'admin'
          AND u.status = 'active'
        ORDER BY u.created_at ASC
        LIMIT 1;
    END IF;
    
    RETURN v_assigned_user;
END;
$$ LANGUAGE plpgsql;

-- Grant permissions
GRANT SELECT, INSERT, UPDATE, DELETE ON capas TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON capa_activities TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON capa_comments TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON capa_attachments TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON capa_templates TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON capa_effectiveness_reviews TO fda_user;

GRANT SELECT ON active_capas TO fda_user;
GRANT SELECT ON capa_dashboard TO fda_user;

GRANT EXECUTE ON FUNCTION get_capa_stats(VARCHAR(50), DATE, DATE) TO fda_user;
GRANT EXECUTE ON FUNCTION auto_assign_capa(VARCHAR(50), VARCHAR(20)) TO fda_user;
GRANT EXECUTE ON FUNCTION update_capa_timestamp() TO fda_user;

-- Insert sample CAPA templates
INSERT INTO capa_templates (name, description, type, template_data, created_by) VALUES
(
    'قالب اقدام اصلاحی استاندارد',
    'قالب پایه برای اقدامات اصلاحی در داروخانه‌ها',
    'corrective',
    '{
        "sections": [
            {
                "title": "شناسایی مشکل",
                "fields": [
                    {"name": "problem_description", "type": "textarea", "required": true, "label": "شرح مشکل"},
                    {"name": "impact_assessment", "type": "select", "required": true, "label": "ارزیابی تأثیر", "options": ["کم", "متوسط", "بالا", "بحرانی"]}
                ]
            },
            {
                "title": "تحلیل علت ریشه",
                "fields": [
                    {"name": "root_cause_method", "type": "select", "required": true, "label": "روش تحلیل", "options": ["5 Why", "Fishbone", "Fault Tree"]},
                    {"name": "root_cause_analysis", "type": "textarea", "required": true, "label": "تحلیل علت ریشه"}
                ]
            },
            {
                "title": "اقدام اصلاحی",
                "fields": [
                    {"name": "corrective_action_plan", "type": "textarea", "required": true, "label": "برنامه اقدام اصلاحی"},
                    {"name": "implementation_timeline", "type": "date", "required": true, "label": "زمان‌بندی اجرا"},
                    {"name": "responsible_person", "type": "user_select", "required": true, "label": "مسئول اجرا"}
                ]
            },
            {
                "title": "تأیید اثربخشی",
                "fields": [
                    {"name": "verification_method", "type": "textarea", "required": true, "label": "روش تأیید"},
                    {"name": "success_criteria", "type": "textarea", "required": true, "label": "معیارهای موفقیت"}
                ]
            }
        ]
    }',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'قالب اقدام پیشگیرانه استاندارد',
    'قالب پایه برای اقدامات پیشگیرانه در داروخانه‌ها',
    'preventive',
    '{
        "sections": [
            {
                "title": "شناسایی ریسک",
                "fields": [
                    {"name": "risk_description", "type": "textarea", "required": true, "label": "شرح ریسک"},
                    {"name": "risk_probability", "type": "select", "required": true, "label": "احتمال وقوع", "options": ["کم", "متوسط", "بالا"]},
                    {"name": "risk_impact", "type": "select", "required": true, "label": "شدت تأثیر", "options": ["کم", "متوسط", "بالا", "بحرانی"]}
                ]
            },
            {
                "title": "اقدام پیشگیرانه",
                "fields": [
                    {"name": "preventive_action_plan", "type": "textarea", "required": true, "label": "برنامه اقدام پیشگیرانه"},
                    {"name": "implementation_steps", "type": "textarea", "required": true, "label": "مراحل اجرا"},
                    {"name": "monitoring_plan", "type": "textarea", "required": true, "label": "برنامه نظارت"}
                ]
            },
            {
                "title": "ارزیابی اثربخشی",
                "fields": [
                    {"name": "effectiveness_metrics", "type": "textarea", "required": true, "label": "معیارهای اثربخشی"},
                    {"name": "review_schedule", "type": "select", "required": true, "label": "برنامه بازبینی", "options": ["ماهانه", "فصلی", "شش‌ماهه", "سالانه"]}
                ]
            }
        ]
    }',
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
);

-- Success message
SELECT 'CAPA tables and related objects created successfully!' as message;