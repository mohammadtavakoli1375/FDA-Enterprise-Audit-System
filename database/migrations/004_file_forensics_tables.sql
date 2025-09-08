-- Migration 004: File Forensics and Evidence Management Tables
-- Creates tables for file upload, forensic analysis, and digital evidence management

-- File uploads main table
CREATE TABLE IF NOT EXISTS file_uploads (
    id VARCHAR(50) PRIMARY KEY,
    original_name VARCHAR(255) NOT NULL,
    filename VARCHAR(500) NOT NULL,
    file_path VARCHAR(1000) NOT NULL,
    watermark_path VARCHAR(1000),
    file_size BIGINT NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    
    -- File integrity hashes
    file_hash VARCHAR(64) NOT NULL, -- SHA-256
    md5_hash VARCHAR(32) NOT NULL,
    sha1_hash VARCHAR(40),
    crc32_hash VARCHAR(8),
    
    -- Digital signature
    digital_signature JSONB NOT NULL,
    
    -- Forensic analysis data
    forensic_data JSONB DEFAULT '{}',
    
    -- Upload metadata
    uploaded_by VARCHAR(50) NOT NULL,
    related_type VARCHAR(50), -- 'capa', 'inspection', 'complaint', etc.
    related_id VARCHAR(50),
    upload_ip INET,
    user_agent TEXT,
    
    -- Verification status
    is_verified BOOLEAN DEFAULT false,
    verification_date TIMESTAMP,
    last_integrity_check TIMESTAMP,
    integrity_status VARCHAR(20) DEFAULT 'pending' CHECK (integrity_status IN ('pending', 'verified', 'compromised', 'failed')),
    
    -- File status
    is_deleted BOOLEAN DEFAULT false,
    deleted_at TIMESTAMP,
    deleted_by VARCHAR(50),
    deletion_reason TEXT,
    
    -- Audit fields
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
);

-- File activities log table
CREATE TABLE IF NOT EXISTS file_activities (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL, -- 'uploaded', 'downloaded', 'verified', 'modified', 'deleted'
    description TEXT,
    metadata JSONB DEFAULT '{}',
    ip_address INET,
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- File access permissions table
CREATE TABLE IF NOT EXISTS file_permissions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    user_id VARCHAR(50),
    role VARCHAR(50),
    permission_type VARCHAR(20) NOT NULL CHECK (permission_type IN ('read', 'write', 'delete', 'admin')),
    granted_by VARCHAR(50) NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP,
    is_active BOOLEAN DEFAULT true,
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE RESTRICT,
    
    -- Ensure either user_id or role is specified, not both
    CHECK ((user_id IS NOT NULL AND role IS NULL) OR (user_id IS NULL AND role IS NOT NULL))
);

-- File versions table (for tracking file modifications)
CREATE TABLE IF NOT EXISTS file_versions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    version_number INTEGER NOT NULL,
    file_path VARCHAR(1000) NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    file_size BIGINT NOT NULL,
    change_description TEXT,
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    
    UNIQUE(file_id, version_number)
);

-- Digital evidence chain table
CREATE TABLE IF NOT EXISTS evidence_chain (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    chain_sequence INTEGER NOT NULL,
    action_type VARCHAR(50) NOT NULL, -- 'created', 'accessed', 'modified', 'transferred', 'verified'
    actor_id VARCHAR(50) NOT NULL,
    actor_role VARCHAR(50) NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    location VARCHAR(255), -- Physical or logical location
    hash_before VARCHAR(64),
    hash_after VARCHAR(64),
    digital_signature JSONB,
    witness_id VARCHAR(50), -- Optional witness for critical actions
    notes TEXT,
    metadata JSONB DEFAULT '{}',
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (witness_id) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE(file_id, chain_sequence)
);

-- File integrity monitoring table
CREATE TABLE IF NOT EXISTS file_integrity_checks (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    check_type VARCHAR(30) NOT NULL, -- 'scheduled', 'manual', 'triggered'
    check_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expected_hash VARCHAR(64) NOT NULL,
    actual_hash VARCHAR(64) NOT NULL,
    integrity_status VARCHAR(20) NOT NULL CHECK (integrity_status IN ('verified', 'compromised', 'missing', 'error')),
    discrepancies JSONB DEFAULT '{}',
    checked_by VARCHAR(50),
    automated BOOLEAN DEFAULT true,
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    FOREIGN KEY (checked_by) REFERENCES users(id) ON DELETE SET NULL
);

-- QR code verification table
CREATE TABLE IF NOT EXISTS qr_verifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    qr_code_data TEXT NOT NULL,
    verification_url VARCHAR(500) NOT NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    generated_by VARCHAR(50) NOT NULL,
    access_count INTEGER DEFAULT 0,
    last_accessed TIMESTAMP,
    expires_at TIMESTAMP,
    is_active BOOLEAN DEFAULT true,
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- File metadata extraction table
CREATE TABLE IF NOT EXISTS file_metadata (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    file_id VARCHAR(50) NOT NULL,
    metadata_type VARCHAR(50) NOT NULL, -- 'exif', 'document_properties', 'system_metadata'
    metadata_key VARCHAR(255) NOT NULL,
    metadata_value TEXT,
    extracted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (file_id) REFERENCES file_uploads(id) ON DELETE CASCADE,
    
    UNIQUE(file_id, metadata_type, metadata_key)
);

-- Indexes for performance optimization

-- File uploads indexes
CREATE INDEX IF NOT EXISTS idx_file_uploads_uploaded_by ON file_uploads(uploaded_by);
CREATE INDEX IF NOT EXISTS idx_file_uploads_related ON file_uploads(related_type, related_id);
CREATE INDEX IF NOT EXISTS idx_file_uploads_hash ON file_uploads(file_hash);
CREATE INDEX IF NOT EXISTS idx_file_uploads_mime_type ON file_uploads(mime_type);
CREATE INDEX IF NOT EXISTS idx_file_uploads_created_at ON file_uploads(created_at);
CREATE INDEX IF NOT EXISTS idx_file_uploads_integrity_status ON file_uploads(integrity_status);
CREATE INDEX IF NOT EXISTS idx_file_uploads_is_deleted ON file_uploads(is_deleted);

-- File activities indexes
CREATE INDEX IF NOT EXISTS idx_file_activities_file_id ON file_activities(file_id);
CREATE INDEX IF NOT EXISTS idx_file_activities_user_id ON file_activities(user_id);
CREATE INDEX IF NOT EXISTS idx_file_activities_action ON file_activities(action);
CREATE INDEX IF NOT EXISTS idx_file_activities_created_at ON file_activities(created_at);

-- File permissions indexes
CREATE INDEX IF NOT EXISTS idx_file_permissions_file_id ON file_permissions(file_id);
CREATE INDEX IF NOT EXISTS idx_file_permissions_user_id ON file_permissions(user_id);
CREATE INDEX IF NOT EXISTS idx_file_permissions_role ON file_permissions(role);
CREATE INDEX IF NOT EXISTS idx_file_permissions_is_active ON file_permissions(is_active);

-- Evidence chain indexes
CREATE INDEX IF NOT EXISTS idx_evidence_chain_file_id ON evidence_chain(file_id);
CREATE INDEX IF NOT EXISTS idx_evidence_chain_actor_id ON evidence_chain(actor_id);
CREATE INDEX IF NOT EXISTS idx_evidence_chain_timestamp ON evidence_chain(timestamp);
CREATE INDEX IF NOT EXISTS idx_evidence_chain_action_type ON evidence_chain(action_type);

-- File integrity checks indexes
CREATE INDEX IF NOT EXISTS idx_file_integrity_file_id ON file_integrity_checks(file_id);
CREATE INDEX IF NOT EXISTS idx_file_integrity_timestamp ON file_integrity_checks(check_timestamp);
CREATE INDEX IF NOT EXISTS idx_file_integrity_status ON file_integrity_checks(integrity_status);

-- QR verifications indexes
CREATE INDEX IF NOT EXISTS idx_qr_verifications_file_id ON qr_verifications(file_id);
CREATE INDEX IF NOT EXISTS idx_qr_verifications_generated_by ON qr_verifications(generated_by);
CREATE INDEX IF NOT EXISTS idx_qr_verifications_is_active ON qr_verifications(is_active);

-- File metadata indexes
CREATE INDEX IF NOT EXISTS idx_file_metadata_file_id ON file_metadata(file_id);
CREATE INDEX IF NOT EXISTS idx_file_metadata_type ON file_metadata(metadata_type);
CREATE INDEX IF NOT EXISTS idx_file_metadata_key ON file_metadata(metadata_key);

-- Full-text search index for file names and descriptions
CREATE INDEX IF NOT EXISTS idx_file_uploads_fulltext ON file_uploads USING gin(
    to_tsvector('english', original_name || ' ' || COALESCE(deletion_reason, ''))
);

-- Triggers for automatic timestamp updates

-- Update timestamp trigger for file_uploads
CREATE OR REPLACE FUNCTION update_file_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_update_file_timestamp
    BEFORE UPDATE ON file_uploads
    FOR EACH ROW
    EXECUTE FUNCTION update_file_timestamp();

-- Evidence chain trigger
CREATE OR REPLACE FUNCTION create_evidence_chain_entry()
RETURNS TRIGGER AS $$
DECLARE
    next_sequence INTEGER;
BEGIN
    -- Get next sequence number for this file
    SELECT COALESCE(MAX(chain_sequence), 0) + 1 INTO next_sequence
    FROM evidence_chain
    WHERE file_id = NEW.id;
    
    -- Insert initial evidence chain entry
    INSERT INTO evidence_chain (
        file_id,
        chain_sequence,
        action_type,
        actor_id,
        actor_role,
        hash_after,
        notes
    ) VALUES (
        NEW.id,
        next_sequence,
        'created',
        NEW.uploaded_by,
        (SELECT role FROM users WHERE id = NEW.uploaded_by),
        NEW.file_hash,
        'File uploaded to system'
    );
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_create_evidence_chain
    AFTER INSERT ON file_uploads
    FOR EACH ROW
    EXECUTE FUNCTION create_evidence_chain_entry();

-- Integrity check trigger
CREATE OR REPLACE FUNCTION schedule_integrity_check()
RETURNS TRIGGER AS $$
BEGIN
    -- Schedule initial integrity check
    INSERT INTO file_integrity_checks (
        file_id,
        check_type,
        expected_hash,
        actual_hash,
        integrity_status,
        automated
    ) VALUES (
        NEW.id,
        'triggered',
        NEW.file_hash,
        NEW.file_hash,
        'verified',
        true
    );
    
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_schedule_integrity_check
    AFTER INSERT ON file_uploads
    FOR EACH ROW
    EXECUTE FUNCTION schedule_integrity_check();

-- Views for common queries

-- Active files view
CREATE OR REPLACE VIEW active_files AS
SELECT 
    f.*,
    u.first_name || ' ' || u.last_name as uploaded_by_name,
    u.email as uploaded_by_email,
    (
        SELECT COUNT(*) 
        FROM file_activities fa 
        WHERE fa.file_id = f.id
    ) as activity_count,
    (
        SELECT MAX(check_timestamp) 
        FROM file_integrity_checks fic 
        WHERE fic.file_id = f.id
    ) as last_integrity_check,
    (
        SELECT integrity_status 
        FROM file_integrity_checks fic 
        WHERE fic.file_id = f.id 
        ORDER BY check_timestamp DESC 
        LIMIT 1
    ) as current_integrity_status
FROM file_uploads f
LEFT JOIN users u ON f.uploaded_by = u.id
WHERE f.is_deleted = false;

-- File forensics dashboard view
CREATE OR REPLACE VIEW file_forensics_dashboard AS
SELECT 
    f.id,
    f.original_name,
    f.file_size,
    f.mime_type,
    f.created_at,
    f.integrity_status,
    u.first_name || ' ' || u.last_name as uploaded_by_name,
    (
        SELECT COUNT(*) 
        FROM evidence_chain ec 
        WHERE ec.file_id = f.id
    ) as chain_length,
    (
        SELECT COUNT(*) 
        FROM file_integrity_checks fic 
        WHERE fic.file_id = f.id 
          AND fic.integrity_status = 'verified'
    ) as successful_checks,
    (
        SELECT COUNT(*) 
        FROM file_integrity_checks fic 
        WHERE fic.file_id = f.id 
          AND fic.integrity_status = 'compromised'
    ) as failed_checks,
    CASE 
        WHEN f.last_integrity_check < CURRENT_TIMESTAMP - INTERVAL '7 days' THEN 'overdue'
        WHEN f.last_integrity_check < CURRENT_TIMESTAMP - INTERVAL '3 days' THEN 'due_soon'
        ELSE 'current'
    END as check_status
FROM file_uploads f
LEFT JOIN users u ON f.uploaded_by = u.id
WHERE f.is_deleted = false
ORDER BY f.created_at DESC;

-- Functions for file forensics management

-- Function to get file statistics
CREATE OR REPLACE FUNCTION get_file_stats(
    p_date_from DATE DEFAULT NULL,
    p_date_to DATE DEFAULT NULL
)
RETURNS TABLE(
    total_files BIGINT,
    total_size BIGINT,
    verified_files BIGINT,
    compromised_files BIGINT,
    pending_files BIGINT,
    image_files BIGINT,
    document_files BIGINT,
    other_files BIGINT
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        COUNT(*) as total_files,
        SUM(f.file_size) as total_size,
        COUNT(*) FILTER (WHERE f.integrity_status = 'verified') as verified_files,
        COUNT(*) FILTER (WHERE f.integrity_status = 'compromised') as compromised_files,
        COUNT(*) FILTER (WHERE f.integrity_status = 'pending') as pending_files,
        COUNT(*) FILTER (WHERE f.mime_type LIKE 'image/%') as image_files,
        COUNT(*) FILTER (WHERE f.mime_type LIKE 'application/%') as document_files,
        COUNT(*) FILTER (WHERE f.mime_type NOT LIKE 'image/%' AND f.mime_type NOT LIKE 'application/%') as other_files
    FROM file_uploads f
    WHERE f.is_deleted = false
      AND (p_date_from IS NULL OR f.created_at::date >= p_date_from)
      AND (p_date_to IS NULL OR f.created_at::date <= p_date_to);
END;
$$ LANGUAGE plpgsql;

-- Function to perform bulk integrity check
CREATE OR REPLACE FUNCTION schedule_bulk_integrity_check(
    p_file_ids VARCHAR(50)[] DEFAULT NULL
)
RETURNS INTEGER AS $$
DECLARE
    scheduled_count INTEGER := 0;
    file_record RECORD;
BEGIN
    FOR file_record IN 
        SELECT id, file_hash 
        FROM file_uploads 
        WHERE is_deleted = false 
          AND (p_file_ids IS NULL OR id = ANY(p_file_ids))
    LOOP
        INSERT INTO file_integrity_checks (
            file_id,
            check_type,
            expected_hash,
            actual_hash,
            integrity_status,
            automated
        ) VALUES (
            file_record.id,
            'scheduled',
            file_record.file_hash,
            file_record.file_hash, -- Will be updated by actual check
            'pending',
            true
        );
        
        scheduled_count := scheduled_count + 1;
    END LOOP;
    
    RETURN scheduled_count;
END;
$$ LANGUAGE plpgsql;

-- Grant permissions
GRANT SELECT, INSERT, UPDATE, DELETE ON file_uploads TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON file_activities TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON file_permissions TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON file_versions TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON evidence_chain TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON file_integrity_checks TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON qr_verifications TO fda_user;
GRANT SELECT, INSERT, UPDATE, DELETE ON file_metadata TO fda_user;

GRANT SELECT ON active_files TO fda_user;
GRANT SELECT ON file_forensics_dashboard TO fda_user;

GRANT EXECUTE ON FUNCTION get_file_stats(DATE, DATE) TO fda_user;
GRANT EXECUTE ON FUNCTION schedule_bulk_integrity_check(VARCHAR(50)[]) TO fda_user;
GRANT EXECUTE ON FUNCTION update_file_timestamp() TO fda_user;
GRANT EXECUTE ON FUNCTION create_evidence_chain_entry() TO fda_user;
GRANT EXECUTE ON FUNCTION schedule_integrity_check() TO fda_user;

-- Success message
SELECT 'File forensics tables and related objects created successfully!' as message;