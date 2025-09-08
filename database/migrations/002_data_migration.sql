-- FDA Audit System - Data Migration Script
-- Migration: 002_data_migration.sql
-- Created: 2025-01-07
-- Description: Migrate existing JSON data to PostgreSQL

-- This script will be used by PHP migration script to structure the data migration
-- The actual data migration will be handled by PHP script that reads JSON files

-- Create temporary tables for data validation
CREATE TABLE IF NOT EXISTS migration_log (
    id SERIAL PRIMARY KEY,
    table_name VARCHAR(100) NOT NULL,
    operation VARCHAR(50) NOT NULL,
    records_processed INTEGER DEFAULT 0,
    records_success INTEGER DEFAULT 0,
    records_failed INTEGER DEFAULT 0,
    error_details TEXT,
    started_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    completed_at TIMESTAMP WITH TIME ZONE,
    status VARCHAR(20) DEFAULT 'running' CHECK (status IN ('running', 'completed', 'failed'))
);

-- Create function to log migration progress
CREATE OR REPLACE FUNCTION log_migration_start(p_table_name VARCHAR, p_operation VARCHAR)
RETURNS INTEGER AS $$
DECLARE
    log_id INTEGER;
BEGIN
    INSERT INTO migration_log (table_name, operation)
    VALUES (p_table_name, p_operation)
    RETURNING id INTO log_id;
    
    RETURN log_id;
END;
$$ LANGUAGE plpgsql;

-- Create function to update migration progress
CREATE OR REPLACE FUNCTION log_migration_progress(
    p_log_id INTEGER,
    p_processed INTEGER,
    p_success INTEGER,
    p_failed INTEGER,
    p_error_details TEXT DEFAULT NULL
)
RETURNS VOID AS $$
BEGIN
    UPDATE migration_log 
    SET 
        records_processed = p_processed,
        records_success = p_success,
        records_failed = p_failed,
        error_details = p_error_details
    WHERE id = p_log_id;
END;
$$ LANGUAGE plpgsql;

-- Create function to complete migration
CREATE OR REPLACE FUNCTION log_migration_complete(p_log_id INTEGER, p_status VARCHAR)
RETURNS VOID AS $$
BEGIN
    UPDATE migration_log 
    SET 
        completed_at = NOW(),
        status = p_status
    WHERE id = p_log_id;
END;
$$ LANGUAGE plpgsql;

-- Create function to validate migrated data
CREATE OR REPLACE FUNCTION validate_migration_data()
RETURNS TABLE(
    table_name VARCHAR,
    total_records BIGINT,
    validation_status VARCHAR,
    issues TEXT
) AS $$
BEGIN
    -- Validate users table
    RETURN QUERY
    SELECT 
        'users'::VARCHAR as table_name,
        COUNT(*)::BIGINT as total_records,
        CASE 
            WHEN COUNT(*) > 0 AND COUNT(*) FILTER (WHERE username IS NULL OR email IS NULL) = 0 
            THEN 'PASS'::VARCHAR
            ELSE 'FAIL'::VARCHAR
        END as validation_status,
        CASE 
            WHEN COUNT(*) FILTER (WHERE username IS NULL OR email IS NULL) > 0
            THEN 'Found records with missing username or email'::TEXT
            ELSE NULL::TEXT
        END as issues
    FROM users;
    
    -- Validate pharmacies table
    RETURN QUERY
    SELECT 
        'pharmacies'::VARCHAR as table_name,
        COUNT(*)::BIGINT as total_records,
        CASE 
            WHEN COUNT(*) > 0 AND COUNT(*) FILTER (WHERE name IS NULL OR license_number IS NULL) = 0 
            THEN 'PASS'::VARCHAR
            ELSE 'FAIL'::VARCHAR
        END as validation_status,
        CASE 
            WHEN COUNT(*) FILTER (WHERE name IS NULL OR license_number IS NULL) > 0
            THEN 'Found records with missing name or license_number'::TEXT
            ELSE NULL::TEXT
        END as issues
    FROM pharmacies;
    
    -- Validate inspections table
    RETURN QUERY
    SELECT 
        'inspections'::VARCHAR as table_name,
        COUNT(*)::BIGINT as total_records,
        CASE 
            WHEN COUNT(*) > 0 AND COUNT(*) FILTER (WHERE pharmacy_id IS NULL OR inspector_id IS NULL) = 0 
            THEN 'PASS'::VARCHAR
            ELSE 'FAIL'::VARCHAR
        END as validation_status,
        CASE 
            WHEN COUNT(*) FILTER (WHERE pharmacy_id IS NULL OR inspector_id IS NULL) > 0
            THEN 'Found records with missing pharmacy_id or inspector_id'::TEXT
            ELSE NULL::TEXT
        END as issues
    FROM inspections;
    
    -- Validate complaints table
    RETURN QUERY
    SELECT 
        'complaints'::VARCHAR as table_name,
        COUNT(*)::BIGINT as total_records,
        CASE 
            WHEN COUNT(*) > 0 AND COUNT(*) FILTER (WHERE pharmacy_id IS NULL OR subject IS NULL) = 0 
            THEN 'PASS'::VARCHAR
            ELSE 'FAIL'::VARCHAR
        END as validation_status,
        CASE 
            WHEN COUNT(*) FILTER (WHERE pharmacy_id IS NULL OR subject IS NULL) > 0
            THEN 'Found records with missing pharmacy_id or subject'::TEXT
            ELSE NULL::TEXT
        END as issues
    FROM complaints;
    
    -- Validate violations table
    RETURN QUERY
    SELECT 
        'violations'::VARCHAR as table_name,
        COUNT(*)::BIGINT as total_records,
        CASE 
            WHEN COUNT(*) > 0 AND COUNT(*) FILTER (WHERE pharmacy_id IS NULL OR description IS NULL) = 0 
            THEN 'PASS'::VARCHAR
            ELSE 'FAIL'::VARCHAR
        END as validation_status,
        CASE 
            WHEN COUNT(*) FILTER (WHERE pharmacy_id IS NULL OR description IS NULL) > 0
            THEN 'Found records with missing pharmacy_id or description'::TEXT
            ELSE NULL::TEXT
        END as issues
    FROM violations;
    
    -- Validate alerts table
    RETURN QUERY
    SELECT 
        'alerts'::VARCHAR as table_name,
        COUNT(*)::BIGINT as total_records,
        CASE 
            WHEN COUNT(*) > 0 AND COUNT(*) FILTER (WHERE title IS NULL OR message IS NULL) = 0 
            THEN 'PASS'::VARCHAR
            ELSE 'FAIL'::VARCHAR
        END as validation_status,
        CASE 
            WHEN COUNT(*) FILTER (WHERE title IS NULL OR message IS NULL) > 0
            THEN 'Found records with missing title or message'::TEXT
            ELSE NULL::TEXT
        END as issues
    FROM alerts;
    
END;
$$ LANGUAGE plpgsql;

-- Create function to generate migration summary
CREATE OR REPLACE FUNCTION get_migration_summary()
RETURNS TABLE(
    table_name VARCHAR,
    operation VARCHAR,
    records_processed INTEGER,
    records_success INTEGER,
    records_failed INTEGER,
    success_rate DECIMAL(5,2),
    duration INTERVAL,
    status VARCHAR
) AS $$
BEGIN
    RETURN QUERY
    SELECT 
        ml.table_name,
        ml.operation,
        ml.records_processed,
        ml.records_success,
        ml.records_failed,
        CASE 
            WHEN ml.records_processed > 0 
            THEN ROUND((ml.records_success::DECIMAL / ml.records_processed::DECIMAL) * 100, 2)
            ELSE 0::DECIMAL(5,2)
        END as success_rate,
        (ml.completed_at - ml.started_at) as duration,
        ml.status
    FROM migration_log ml
    ORDER BY ml.started_at;
END;
$$ LANGUAGE plpgsql;

-- Create backup tables for rollback (will be populated by PHP script)
CREATE TABLE IF NOT EXISTS users_backup AS SELECT * FROM users WHERE 1=0;
CREATE TABLE IF NOT EXISTS pharmacies_backup AS SELECT * FROM pharmacies WHERE 1=0;
CREATE TABLE IF NOT EXISTS inspections_backup AS SELECT * FROM inspections WHERE 1=0;
CREATE TABLE IF NOT EXISTS complaints_backup AS SELECT * FROM complaints WHERE 1=0;
CREATE TABLE IF NOT EXISTS violations_backup AS SELECT * FROM violations WHERE 1=0;
CREATE TABLE IF NOT EXISTS alerts_backup AS SELECT * FROM alerts WHERE 1=0;

-- Create rollback function
CREATE OR REPLACE FUNCTION rollback_migration()
RETURNS VOID AS $$
DECLARE
    backup_count INTEGER;
BEGIN
    -- Check if backup data exists
    SELECT COUNT(*) INTO backup_count FROM users_backup;
    
    IF backup_count = 0 THEN
        RAISE EXCEPTION 'No backup data found. Cannot rollback migration.';
    END IF;
    
    -- Disable triggers temporarily
    SET session_replication_role = replica;
    
    -- Truncate current tables
    TRUNCATE users, pharmacies, inspections, complaints, violations, alerts CASCADE;
    
    -- Restore from backup
    INSERT INTO users SELECT * FROM users_backup;
    INSERT INTO pharmacies SELECT * FROM pharmacies_backup;
    INSERT INTO inspections SELECT * FROM inspections_backup;
    INSERT INTO complaints SELECT * FROM complaints_backup;
    INSERT INTO violations SELECT * FROM violations_backup;
    INSERT INTO alerts SELECT * FROM alerts_backup;
    
    -- Re-enable triggers
    SET session_replication_role = DEFAULT;
    
    -- Log rollback
    INSERT INTO migration_log (table_name, operation, status, completed_at)
    VALUES ('all_tables', 'rollback', 'completed', NOW());
    
    RAISE NOTICE 'Migration rollback completed successfully';
END;
$$ LANGUAGE plpgsql;

-- Create function to clean up migration artifacts
CREATE OR REPLACE FUNCTION cleanup_migration_artifacts()
RETURNS VOID AS $$
BEGIN
    -- Drop backup tables
    DROP TABLE IF EXISTS users_backup;
    DROP TABLE IF EXISTS pharmacies_backup;
    DROP TABLE IF EXISTS inspections_backup;
    DROP TABLE IF EXISTS complaints_backup;
    DROP TABLE IF EXISTS violations_backup;
    DROP TABLE IF EXISTS alerts_backup;
    
    -- Keep migration_log for audit purposes
    RAISE NOTICE 'Migration artifacts cleaned up successfully';
END;
$$ LANGUAGE plpgsql;

-- Create indexes for migration performance
CREATE INDEX IF NOT EXISTS idx_migration_log_table_operation ON migration_log(table_name, operation);
CREATE INDEX IF NOT EXISTS idx_migration_log_status ON migration_log(status);
CREATE INDEX IF NOT EXISTS idx_migration_log_started_at ON migration_log(started_at);

-- Insert initial migration log entry
INSERT INTO migration_log (table_name, operation, status)
VALUES ('schema', 'initial_setup', 'completed');

-- Create view for migration dashboard
CREATE VIEW migration_dashboard AS
SELECT 
    COUNT(*) as total_migrations,
    COUNT(*) FILTER (WHERE status = 'completed') as completed_migrations,
    COUNT(*) FILTER (WHERE status = 'failed') as failed_migrations,
    COUNT(*) FILTER (WHERE status = 'running') as running_migrations,
    SUM(records_processed) as total_records_processed,
    SUM(records_success) as total_records_success,
    SUM(records_failed) as total_records_failed,
    CASE 
        WHEN SUM(records_processed) > 0 
        THEN ROUND((SUM(records_success)::DECIMAL / SUM(records_processed)::DECIMAL) * 100, 2)
        ELSE 0::DECIMAL(5,2)
    END as overall_success_rate,
    MIN(started_at) as first_migration_started,
    MAX(completed_at) as last_migration_completed
FROM migration_log
WHERE operation != 'initial_setup';

-- Grant necessary permissions for migration user
-- Note: These will be customized based on actual database roles
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO fda_user;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO fda_user;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO fda_user;

-- Create migration status check function
CREATE OR REPLACE FUNCTION check_migration_status()
RETURNS TABLE(
    status VARCHAR,
    message TEXT,
    details JSONB
) AS $$
DECLARE
    running_count INTEGER;
    failed_count INTEGER;
    total_records BIGINT;
    success_records BIGINT;
BEGIN
    -- Check for running migrations
    SELECT COUNT(*) INTO running_count FROM migration_log WHERE status = 'running';
    
    -- Check for failed migrations
    SELECT COUNT(*) INTO failed_count FROM migration_log WHERE status = 'failed';
    
    -- Get record counts
    SELECT 
        COALESCE(SUM(records_processed), 0),
        COALESCE(SUM(records_success), 0)
    INTO total_records, success_records
    FROM migration_log 
    WHERE operation != 'initial_setup';
    
    IF running_count > 0 THEN
        RETURN QUERY SELECT 
            'RUNNING'::VARCHAR as status,
            'Migration is currently in progress'::TEXT as message,
            jsonb_build_object(
                'running_migrations', running_count,
                'total_processed', total_records,
                'successful', success_records
            ) as details;
    ELSIF failed_count > 0 THEN
        RETURN QUERY SELECT 
            'FAILED'::VARCHAR as status,
            'Some migrations have failed'::TEXT as message,
            jsonb_build_object(
                'failed_migrations', failed_count,
                'total_processed', total_records,
                'successful', success_records
            ) as details;
    ELSIF total_records = 0 THEN
        RETURN QUERY SELECT 
            'PENDING'::VARCHAR as status,
            'No data migration has been performed yet'::TEXT as message,
            jsonb_build_object(
                'schema_ready', true,
                'data_migrated', false
            ) as details;
    ELSE
        RETURN QUERY SELECT 
            'COMPLETED'::VARCHAR as status,
            'All migrations completed successfully'::TEXT as message,
            jsonb_build_object(
                'total_processed', total_records,
                'successful', success_records,
                'success_rate', ROUND((success_records::DECIMAL / total_records::DECIMAL) * 100, 2)
            ) as details;
    END IF;
END;
$$ LANGUAGE plpgsql;

-- Create function to estimate migration time
CREATE OR REPLACE FUNCTION estimate_migration_time()
RETURNS TABLE(
    table_name VARCHAR,
    estimated_records INTEGER,
    estimated_duration INTERVAL,
    complexity VARCHAR
) AS $$
BEGIN
    -- This function provides estimates based on typical JSON file sizes
    -- Actual implementation will read JSON files and provide real estimates
    
    RETURN QUERY VALUES
        ('users'::VARCHAR, 100::INTEGER, '00:01:00'::INTERVAL, 'LOW'::VARCHAR),
        ('pharmacies'::VARCHAR, 1000::INTEGER, '00:05:00'::INTERVAL, 'MEDIUM'::VARCHAR),
        ('inspections'::VARCHAR, 5000::INTEGER, '00:15:00'::INTERVAL, 'HIGH'::VARCHAR),
        ('complaints'::VARCHAR, 2000::INTEGER, '00:08:00'::INTERVAL, 'MEDIUM'::VARCHAR),
        ('violations'::VARCHAR, 3000::INTEGER, '00:10:00'::INTERVAL, 'MEDIUM'::VARCHAR),
        ('alerts'::VARCHAR, 500::INTEGER, '00:02:00'::INTERVAL, 'LOW'::VARCHAR);
END;
$$ LANGUAGE plpgsql;

-- Final setup message
SELECT 'Data migration schema setup completed. Ready for PHP migration script.' as result;