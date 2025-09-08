-- Migration 007: Risk Scoring and Business Intelligence Tables
-- Creates tables for risk assessment, scoring, and business intelligence

-- Risk assessments table
CREATE TABLE IF NOT EXISTS risk_assessments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- Entity information
    entity_type VARCHAR(50) NOT NULL, -- 'pharmacy', 'capa', 'inspection', 'complaint'
    entity_id VARCHAR(50) NOT NULL,
    
    -- Risk scoring
    risk_score DECIMAL(5,2) NOT NULL CHECK (risk_score >= 0 AND risk_score <= 100),
    risk_level VARCHAR(20) NOT NULL CHECK (risk_level IN ('low', 'medium', 'high', 'critical')),
    
    -- Risk factors and analysis
    risk_factors JSONB NOT NULL DEFAULT '{}',
    contributing_factors JSONB DEFAULT '[]',
    mitigation_factors JSONB DEFAULT '[]',
    
    -- Assessment metadata
    assessment_method VARCHAR(50) DEFAULT 'automated', -- 'automated', 'manual', 'hybrid'
    confidence_level DECIMAL(3,2) DEFAULT 0.85 CHECK (confidence_level >= 0 AND confidence_level <= 1),
    
    -- Temporal information
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    
    -- Assessment context
    calculated_by VARCHAR(50), -- User ID if manual assessment
    assessment_notes TEXT,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (calculated_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Risk thresholds configuration
CREATE TABLE IF NOT EXISTS risk_thresholds (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type VARCHAR(50) NOT NULL,
    risk_factor VARCHAR(100) NOT NULL,
    
    -- Threshold values
    low_threshold DECIMAL(5,2) NOT NULL,
    medium_threshold DECIMAL(5,2) NOT NULL,
    high_threshold DECIMAL(5,2) NOT NULL,
    critical_threshold DECIMAL(5,2) NOT NULL,
    
    -- Configuration metadata
    is_active BOOLEAN DEFAULT true,
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    
    UNIQUE(entity_type, risk_factor)
);

-- Risk mitigation actions
CREATE TABLE IF NOT EXISTS risk_mitigation_actions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    risk_assessment_id UUID NOT NULL,
    
    -- Action details
    action_type VARCHAR(50) NOT NULL, -- 'inspection', 'training', 'monitoring', 'enforcement'
    action_title VARCHAR(255) NOT NULL,
    action_description TEXT,
    
    -- Priority and timing
    priority VARCHAR(20) NOT NULL CHECK (priority IN ('low', 'medium', 'high', 'urgent')),
    target_completion_date DATE,
    
    -- Assignment
    assigned_to VARCHAR(50),
    assigned_by VARCHAR(50) NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Status tracking
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'in_progress', 'completed', 'cancelled')),
    completion_date TIMESTAMP,
    completion_notes TEXT,
    
    -- Effectiveness tracking
    effectiveness_score DECIMAL(3,2) CHECK (effectiveness_score >= 0 AND effectiveness_score <= 1),
    effectiveness_notes TEXT,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (risk_assessment_id) REFERENCES risk_assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Business intelligence metrics
CREATE TABLE IF NOT EXISTS bi_metrics (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- Metric identification
    metric_name VARCHAR(100) NOT NULL,
    metric_category VARCHAR(50) NOT NULL, -- 'performance', 'compliance', 'risk', 'operational'
    metric_type VARCHAR(20) NOT NULL, -- 'count', 'percentage', 'average', 'sum', 'ratio'
    
    -- Metric value
    metric_value DECIMAL(15,4) NOT NULL,
    metric_unit VARCHAR(20), -- 'count', 'percent', 'days', 'score', etc.
    
    -- Dimensional data
    dimensions JSONB DEFAULT '{}', -- Additional categorization (region, department, etc.)
    
    -- Temporal information
    period_start TIMESTAMP NOT NULL,
    period_end TIMESTAMP NOT NULL,
    calculation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Metadata
    calculation_method TEXT,
    data_sources JSONB DEFAULT '[]',
    
    -- Quality indicators
    data_quality_score DECIMAL(3,2) CHECK (data_quality_score >= 0 AND data_quality_score <= 1),
    confidence_interval JSONB, -- {"lower": value, "upper": value}
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Key Performance Indicators (KPIs)
CREATE TABLE IF NOT EXISTS kpi_definitions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- KPI identification
    kpi_name VARCHAR(100) NOT NULL UNIQUE,
    kpi_description TEXT,
    kpi_category VARCHAR(50) NOT NULL,
    
    -- Calculation details
    calculation_formula TEXT NOT NULL,
    data_sources JSONB NOT NULL DEFAULT '[]',
    update_frequency VARCHAR(20) NOT NULL, -- 'daily', 'weekly', 'monthly', 'quarterly'
    
    -- Target and thresholds
    target_value DECIMAL(15,4),
    warning_threshold DECIMAL(15,4),
    critical_threshold DECIMAL(15,4),
    
    -- Display configuration
    display_format VARCHAR(50), -- 'number', 'percentage', 'currency', 'duration'
    chart_type VARCHAR(30), -- 'line', 'bar', 'pie', 'gauge', 'table'
    
    -- Status
    is_active BOOLEAN DEFAULT true,
    
    -- Ownership
    owner_id VARCHAR(50) NOT NULL,
    
    -- Audit fields
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- KPI values (historical tracking)
CREATE TABLE IF NOT EXISTS kpi_values (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    kpi_id UUID NOT NULL,
    
    -- Value information
    kpi_value DECIMAL(15,4) NOT NULL,
    period_start TIMESTAMP NOT NULL,
    period_end TIMESTAMP NOT NULL,
    
    -- Status indicators
    status VARCHAR(20) NOT NULL, -- 'on_target', 'warning', 'critical', 'unknown'
    variance_from_target DECIMAL(15,4),
    
    -- Calculation metadata
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    calculation_notes TEXT,
    
    -- Data quality
    data_completeness DECIMAL(3,2) CHECK (data_completeness >= 0 AND data_completeness <= 1),
    
    FOREIGN KEY (kpi_id) REFERENCES kpi_definitions(id) ON DELETE CASCADE
);

-- Dashboard configurations
CREATE TABLE IF NOT EXISTS dashboards (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    
    -- Dashboard identification
    dashboard_name VARCHAR(100) NOT NULL,
    dashboard_description TEXT,
    dashboard_type VARCHAR(30) NOT NULL, -- 'executive', 'operational', 'analytical', 'regulatory'
    
    -- Configuration
    layout_config JSONB NOT NULL DEFAULT '{}',
    widget_config JSONB NOT NULL DEFAULT '[]',
    filter_config JSONB DEFAULT '{}',
    
    -- Access control
    is_public BOOLEAN DEFAULT false,
    allowed_roles JSONB DEFAULT '[]',
    allowed_users JSONB DEFAULT '[]',
    
    -- Status
    is_active BOOLEAN DEFAULT true,
    
    -- Ownership
    created_by VARCHAR(50) NOT NULL,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- Dashboard access logs
CREATE TABLE IF NOT EXISTS dashboard_access_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    dashboard_id UUID NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    
    -- Access details
    access_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    session_duration INTEGER, -- in seconds
    
    -- Technical details
    ip_address INET,
    user_agent TEXT,
    
    -- Interaction data
    widgets_viewed JSONB DEFAULT '[]',
    filters_applied JSONB DEFAULT '{}',
    exports_generated INTEGER DEFAULT 0,
    
    FOREIGN KEY (dashboard_id) REFERENCES dashboards(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Materialized views for performance
CREATE MATERIALIZED VIEW IF NOT EXISTS mv_pharmacy_risk_summary AS
SELECT 
    p.id as pharmacy_id,
    p.name as pharmacy_name,
    p.license_number,
    ra.risk_score,
    ra.risk_level,
    ra.calculated_at as last_assessment,
    
    -- Inspection metrics
    (
        SELECT COUNT(*) 
        FROM inspections i 
        WHERE i.pharmacy_id = p.id 
          AND i.inspection_date >= CURRENT_DATE - INTERVAL '1 year'
    ) as inspections_last_year,
    
    -- Violation metrics
    (
        SELECT COUNT(*) 
        FROM violations v
        JOIN inspections i ON v.inspection_id = i.id
        WHERE i.pharmacy_id = p.id 
          AND i.inspection_date >= CURRENT_DATE - INTERVAL '1 year'
    ) as violations_last_year,
    
    -- CAPA metrics
    (
        SELECT COUNT(*) 
        FROM capas c 
        WHERE c.pharmacy_id = p.id 
          AND c.status = 'open'
    ) as open_capas,
    
    -- Complaint metrics
    (
        SELECT COUNT(*) 
        FROM complaints comp 
        WHERE comp.pharmacy_id = p.id 
          AND comp.created_at >= CURRENT_DATE - INTERVAL '1 year'
    ) as complaints_last_year
    
FROM pharmacies p
LEFT JOIN LATERAL (
    SELECT risk_score, risk_level, calculated_at
    FROM risk_assessments ra
    WHERE ra.entity_type = 'pharmacy' 
      AND ra.entity_id = p.id
      AND ra.expires_at > CURRENT_TIMESTAMP
    ORDER BY ra.calculated_at DESC
    LIMIT 1
) ra ON true
WHERE p.status = 'active';

-- Materialized view for CAPA performance
CREATE MATERIALIZED VIEW IF NOT EXISTS mv_capa_performance AS
SELECT 
    DATE_TRUNC('month', c.created_at) as month,
    COUNT(*) as total_capas,
    COUNT(*) FILTER (WHERE c.status = 'closed') as closed_capas,
    COUNT(*) FILTER (WHERE c.due_date < CURRENT_DATE AND c.status != 'closed') as overdue_capas,
    AVG(EXTRACT(EPOCH FROM (c.closed_at - c.created_at))/86400) as avg_closure_days,
    
    -- Risk distribution
    COUNT(*) FILTER (WHERE c.priority = 'low') as low_priority,
    COUNT(*) FILTER (WHERE c.priority = 'medium') as medium_priority,
    COUNT(*) FILTER (WHERE c.priority = 'high') as high_priority,
    COUNT(*) FILTER (WHERE c.priority = 'critical') as critical_priority
    
FROM capas c
WHERE c.created_at >= CURRENT_DATE - INTERVAL '2 years'
GROUP BY DATE_TRUNC('month', c.created_at)
ORDER BY month;

-- Materialized view for inspection trends
CREATE MATERIALIZED VIEW IF NOT EXISTS mv_inspection_trends AS
SELECT 
    DATE_TRUNC('month', i.inspection_date) as month,
    COUNT(*) as total_inspections,
    COUNT(*) FILTER (WHERE i.status = 'completed') as completed_inspections,
    
    -- Violation statistics
    COUNT(DISTINCT v.id) as total_violations,
    COUNT(DISTINCT v.id) FILTER (WHERE v.severity = 'minor') as minor_violations,
    COUNT(DISTINCT v.id) FILTER (WHERE v.severity = 'major') as major_violations,
    COUNT(DISTINCT v.id) FILTER (WHERE v.severity = 'critical') as critical_violations,
    
    -- Compliance rate
    ROUND(
        (COUNT(*) FILTER (WHERE i.status = 'completed' AND NOT EXISTS (
            SELECT 1 FROM violations v WHERE v.inspection_id = i.id
        )) * 100.0 / NULLIF(COUNT(*) FILTER (WHERE i.status = 'completed'), 0)), 2
    ) as compliance_rate
    
FROM inspections i
LEFT JOIN violations v ON i.id = v.inspection_id
WHERE i.inspection_date >= CURRENT_DATE - INTERVAL '2 years'
GROUP BY DATE_TRUNC('month', i.inspection_date)
ORDER BY month;

-- Indexes for performance optimization

-- Risk assessments indexes
CREATE INDEX IF NOT EXISTS idx_risk_assessments_entity ON risk_assessments(entity_type, entity_id);
CREATE INDEX IF NOT EXISTS idx_risk_assessments_risk_level ON risk_assessments(risk_level);
CREATE INDEX IF NOT EXISTS idx_risk_assessments_calculated_at ON risk_assessments(calculated_at);
CREATE INDEX IF NOT EXISTS idx_risk_assessments_expires_at ON risk_assessments(expires_at);
CREATE INDEX IF NOT EXISTS idx_risk_assessments_score ON risk_assessments(risk_score DESC);

-- Composite index for active high-risk entities
CREATE INDEX IF NOT EXISTS idx_risk_assessments_active_high_risk ON risk_assessments(risk_level, calculated_at DESC) 
WHERE risk_level IN ('high', 'critical') AND expires_at > CURRENT_TIMESTAMP;

-- Risk mitigation actions indexes
CREATE INDEX IF NOT EXISTS idx_risk_mitigation_actions_assessment_id ON risk_mitigation_actions(risk_assessment_id);
CREATE INDEX IF NOT EXISTS idx_risk_mitigation_actions_assigned_to ON risk_mitigation_actions(assigned_to);
CREATE INDEX IF NOT EXISTS idx_risk_mitigation_actions_status ON risk_mitigation_actions(status);
CREATE INDEX IF NOT EXISTS idx_risk_mitigation_actions_priority ON risk_mitigation_actions(priority);
CREATE INDEX IF NOT EXISTS idx_risk_mitigation_actions_target_date ON risk_mitigation_actions(target_completion_date);

-- BI metrics indexes
CREATE INDEX IF NOT EXISTS idx_bi_metrics_name_category ON bi_metrics(metric_name, metric_category);
CREATE INDEX IF NOT EXISTS idx_bi_metrics_period ON bi_metrics(period_start, period_end);
CREATE INDEX IF NOT EXISTS idx_bi_metrics_calculation_date ON bi_metrics(calculation_date);

-- KPI indexes
CREATE INDEX IF NOT EXISTS idx_kpi_values_kpi_id ON kpi_values(kpi_id);
CREATE INDEX IF NOT EXISTS idx_kpi_values_period ON kpi_values(period_start, period_end);
CREATE INDEX IF NOT EXISTS idx_kpi_values_status ON kpi_values(status);

-- Dashboard indexes
CREATE INDEX IF NOT EXISTS idx_dashboards_type ON dashboards(dashboard_type);
CREATE INDEX IF NOT EXISTS idx_dashboards_is_active ON dashboards(is_active);
CREATE INDEX IF NOT EXISTS idx_dashboards_created_by ON dashboards(created_by);

-- Dashboard access logs indexes
CREATE INDEX IF NOT EXISTS idx_dashboard_access_logs_dashboard_id ON dashboard_access_logs(dashboard_id);
CREATE INDEX IF NOT EXISTS idx_dashboard_access_logs_user_id ON dashboard_access_logs(user_id);
CREATE INDEX IF NOT EXISTS idx_dashboard_access_logs_timestamp ON dashboard_access_logs(access_timestamp);

-- Triggers for automatic timestamp updates

-- Update timestamp trigger for risk assessments
CREATE OR REPLACE FUNCTION update_risk_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_risk_assessment_timestamp
    BEFORE UPDATE ON risk_assessments
    FOR EACH ROW
    EXECUTE FUNCTION update_risk_timestamp();

CREATE TRIGGER trigger_update_risk_threshold_timestamp
    BEFORE UPDATE ON risk_thresholds
    FOR EACH ROW
    EXECUTE FUNCTION update_risk_timestamp();

CREATE TRIGGER trigger_update_risk_mitigation_timestamp
    BEFORE UPDATE ON risk_mitigation_actions
    FOR EACH ROW
    EXECUTE FUNCTION update_risk_timestamp();

CREATE TRIGGER trigger_update_kpi_definition_timestamp
    BEFORE UPDATE ON kpi_definitions
    FOR EACH ROW
    EXECUTE FUNCTION update_risk_timestamp();

CREATE TRIGGER trigger_update_dashboard_timestamp
    BEFORE UPDATE ON dashboards
    FOR EACH ROW
    EXECUTE FUNCTION update_risk_timestamp();

-- Functions for BI and risk management

-- Function to refresh materialized views
CREATE OR REPLACE FUNCTION refresh_bi_materialized_views()
RETURNS VOID AS $$
BEGIN
    REFRESH MATERIALIZED VIEW mv_pharmacy_risk_summary;
    REFRESH MATERIALIZED VIEW mv_capa_performance;
    REFRESH MATERIALIZED VIEW mv_inspection_trends;
END;
$$ LANGUAGE plpgsql;

-- Function to calculate KPI values
CREATE OR REPLACE FUNCTION calculate_kpi_value(
    p_kpi_id UUID,
    p_period_start TIMESTAMP,
    p_period_end TIMESTAMP
)
RETURNS DECIMAL(15,4) AS $$
DECLARE
    kpi_record RECORD;
    calculated_value DECIMAL(15,4);
BEGIN
    -- Get KPI definition
    SELECT * INTO kpi_record FROM kpi_definitions WHERE id = p_kpi_id;
    
    IF NOT FOUND THEN
        RAISE EXCEPTION 'KPI not found: %', p_kpi_id;
    END IF;
    
    -- This is a simplified example - in practice, you'd have more sophisticated calculation logic
    CASE kpi_record.kpi_name
        WHEN 'pharmacy_compliance_rate' THEN
            SELECT 
                COALESCE(
                    ROUND(
                        (COUNT(*) FILTER (WHERE NOT EXISTS (
                            SELECT 1 FROM violations v 
                            JOIN inspections i ON v.inspection_id = i.id 
                            WHERE i.pharmacy_id = p.id
                        )) * 100.0 / NULLIF(COUNT(*), 0)), 2
                    ), 0
                )
            INTO calculated_value
            FROM pharmacies p
            WHERE p.status = 'active';
            
        WHEN 'capa_closure_rate' THEN
            SELECT 
                COALESCE(
                    ROUND(
                        (COUNT(*) FILTER (WHERE status = 'closed') * 100.0 / NULLIF(COUNT(*), 0)), 2
                    ), 0
                )
            INTO calculated_value
            FROM capas
            WHERE created_at BETWEEN p_period_start AND p_period_end;
            
        ELSE
            calculated_value := 0;
    END CASE;
    
    RETURN calculated_value;
END;
$$ LANGUAGE plpgsql;

-- Function to get risk distribution
CREATE OR REPLACE FUNCTION get_risk_distribution(
    p_entity_type VARCHAR(50) DEFAULT NULL
)
RETURNS TABLE(
    risk_level VARCHAR(20),
    entity_count BIGINT,
    percentage DECIMAL(5,2)
) AS $$
BEGIN
    RETURN QUERY
    WITH risk_counts AS (
        SELECT 
            ra.risk_level,
            COUNT(*) as count
        FROM risk_assessments ra
        WHERE (p_entity_type IS NULL OR ra.entity_type = p_entity_type)
          AND ra.expires_at > CURRENT_TIMESTAMP
        GROUP BY ra.risk_level
    ),
    total_count AS (
        SELECT SUM(count) as total FROM risk_counts
    )
    SELECT 
        rc.risk_level,
        rc.count,
        ROUND((rc.count * 100.0 / tc.total), 2)
    FROM risk_counts rc
    CROSS JOIN total_count tc
    ORDER BY 
        CASE rc.risk_level
            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            WHEN 'low' THEN 4
        END;
END;
$$ LANGUAGE plpgsql;

-- Function to get trending metrics
CREATE OR REPLACE FUNCTION get_trending_metrics(
    p_metric_category VARCHAR(50),
    p_days_back INTEGER DEFAULT 30
)
RETURNS TABLE(
    metric_date DATE,
    metric_name VARCHAR(100),
    metric_value DECIMAL(15,4),
    trend_direction VARCHAR(10)
) AS $$
BEGIN
    RETURN QUERY
    WITH daily_metrics AS (
        SELECT 
            DATE(bm.calculation_date) as metric_date,
            bm.metric_name,
            AVG(bm.metric_value) as avg_value
        FROM bi_metrics bm
        WHERE bm.metric_category = p_metric_category
          AND bm.calculation_date >= CURRENT_DATE - INTERVAL '1 day' * p_days_back
        GROUP BY DATE(bm.calculation_date), bm.metric_name
    ),
    with_lag AS (
        SELECT 
            dm.*,
            LAG(dm.avg_value) OVER (PARTITION BY dm.metric_name ORDER BY dm.metric_date) as prev_value
        FROM daily_metrics dm
    )
    SELECT 
        wl.metric_date,
        wl.metric_name,
        wl.avg_value,
        CASE 
            WHEN wl.prev_value IS NULL THEN 'stable'
            WHEN wl.avg_value > wl.prev_value THEN 'up'
            WHEN wl.avg_value < wl.prev_value THEN 'down'
            ELSE 'stable'
        END
    FROM with_lag wl
    ORDER BY wl.metric_name, wl.metric_date;
END;
$$ LANGUAGE plpgsql;

-- Grant permissions
GRANT SELECT, INSERT, UPDATE, DELETE ON risk_assessments TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON risk_thresholds TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON risk_mitigation_actions TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON bi_metrics TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON kpi_definitions TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON kpi_values TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON dashboards TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON dashboard_access_logs TO fda_user;

GRANT SELECT ON mv_pharmacy_risk_summary TO fda_user;
GRANT SELECT ON mv_capa_performance TO fda_user;
GRANT SELECT ON mv_inspection_trends TO fda_user;

GRANT EXECUTE ON FUNCTION refresh_bi_materialized_views() TO fda_user;
GRANT EXECUTE ON FUNCTION calculate_kpi_value(UUID, TIMESTAMP, TIMESTAMP) TO fda_user;
GRANT EXECUTE ON FUNCTION get_risk_distribution(VARCHAR(50)) TO fda_user;
GRANT EXECUTE ON FUNCTION get_trending_metrics(VARCHAR(50), INTEGER) TO fda_user;
GRANT EXECUTE ON FUNCTION update_risk_timestamp() TO fda_user;

-- Insert default KPI definitions
INSERT INTO kpi_definitions (kpi_name, kpi_description, kpi_category, calculation_formula, data_sources, update_frequency, target_value, owner_id, created_by) VALUES
(
    'pharmacy_compliance_rate',
    'نرخ انطباق داروخانه‌ها (درصد داروخانه‌های بدون تخلف)',
    'compliance',
    'COUNT(pharmacies without violations) / COUNT(total active pharmacies) * 100',
    '["pharmacies", "inspections", "violations"]',
    'monthly',
    95.0,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1),
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'capa_closure_rate',
    'نرخ بسته شدن اقدامات اصلاحی در موعد مقرر',
    'performance',
    'COUNT(closed CAPAs on time) / COUNT(total CAPAs) * 100',
    '["capas"]',
    'monthly',
    90.0,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1),
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'average_inspection_score',
    'میانگین امتیاز بازرسی‌ها',
    'performance',
    'AVG(inspection_scores)',
    '["inspections"]',
    'monthly',
    85.0,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1),
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'high_risk_entities_count',
    'تعداد موجودیت‌های پرخطر',
    'risk',
    'COUNT(entities with high or critical risk)',
    '["risk_assessments"]',
    'weekly',
    10.0,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1),
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
),
(
    'complaint_resolution_time',
    'میانگین زمان حل شکایات (روز)',
    'operational',
    'AVG(resolution_date - created_date)',
    '["complaints"]',
    'monthly',
    7.0,
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1),
    (SELECT id FROM users WHERE role = 'admin' LIMIT 1)
);

-- Insert default risk thresholds
INSERT INTO risk_thresholds (entity_type, risk_factor, low_threshold, medium_threshold, high_threshold, critical_threshold, created_by) VALUES
('pharmacy', 'overall_risk', 0, 25, 50, 75, (SELECT id FROM users WHERE role = 'admin' LIMIT 1)),
('capa', 'overall_risk', 0, 30, 60, 85, (SELECT id FROM users WHERE role = 'admin' LIMIT 1)),
('inspection', 'overall_risk', 0, 20, 45, 70, (SELECT id FROM users WHERE role = 'admin' LIMIT 1)),
('complaint', 'overall_risk', 0, 25, 55, 80, (SELECT id FROM users WHERE role = 'admin' LIMIT 1));

-- Success message
SELECT 'Risk scoring and BI tables created successfully!' as message;