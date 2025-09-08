-- Rollback Script for Migration 008_complaints_tables.sql
-- Description: Safely remove complaints table and related objects
-- Date: 2025-01-09
-- Version: v2
-- WARNING: This will permanently delete all data in the complaints table

-- Remove trigger first
DROP TRIGGER IF EXISTS trigger_complaints_updated_at ON complaints;

-- Remove function
DROP FUNCTION IF EXISTS update_complaints_updated_at();

-- Remove indexes (they will be dropped automatically with the table, but explicit for clarity)
DROP INDEX IF EXISTS idx_complaints_user_id;
DROP INDEX IF EXISTS idx_complaints_status;
DROP INDEX IF EXISTS idx_complaints_tracking_code;
DROP INDEX IF EXISTS idx_complaints_event_date_severity;
DROP INDEX IF EXISTS idx_complaints_category;
DROP INDEX IF EXISTS idx_complaints_created_at;
-- DROP INDEX IF EXISTS idx_complaints_location; -- Uncomment if using PostGIS

-- Remove the table (this will also remove all data)
DROP TABLE IF EXISTS complaints;

-- Log the rollback
-- INSERT INTO migration_log (migration_file, action, executed_at) 
-- VALUES ('008_complaints_tables.sql', 'ROLLBACK', NOW());

SELECT 'Migration 008_complaints_tables.sql has been rolled back successfully' AS result;