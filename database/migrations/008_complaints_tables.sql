-- Migration: 008_complaints_tables.sql
-- Description: Create complaints table with comprehensive fields for citizen form v2
-- Date: 2025-01-09
-- Version: v2
-- Safety: This is an additive migration (no existing data affected)

-- Enable UUID extension if using PostgreSQL
-- CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Create complaints table with all required fields
CREATE TABLE IF NOT EXISTS complaints (
    -- Primary identification
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id VARCHAR(64) NOT NULL,
    tracking_code VARCHAR(24) UNIQUE NOT NULL,
    
    -- Basic complaint information
    title VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL CHECK (category IN ('pricing', 'shortage', 'quality', 'staff_behavior', 'hygiene', 'other')),
    description TEXT NOT NULL,
    
    -- Event details
    event_date DATE,
    event_time TIME,
    
    -- Pharmacy information
    pharmacy_id VARCHAR(64),
    pharmacy_name VARCHAR(255),
    
    -- Severity and priority
    severity VARCHAR(20) DEFAULT 'medium' CHECK (severity IN ('low', 'medium', 'high')),
    priority VARCHAR(20) DEFAULT 'normal' CHECK (priority IN ('normal', 'urgent', 'critical')),
    
    -- Location data
    location_lat DECIMAL(10, 8),
    location_lng DECIMAL(11, 8),
    
    -- File attachments (JSON array of file metadata)
    attachments JSONB DEFAULT '[]'::jsonb,
    
    -- Contact information (nullable for anonymous complaints)
    contact_name VARCHAR(255),
    contact_phone VARCHAR(20),
    contact_email VARCHAR(255),
    is_anonymous BOOLEAN DEFAULT FALSE,
    
    -- Submission details
    submit_type VARCHAR(20) DEFAULT 'normal' CHECK (submit_type IN ('normal', 'urgent')),
    
    -- Drug-specific information
    drug_name VARCHAR(255),
    irc_code VARCHAR(50),
    prescription_no VARCHAR(100),
    invoice_no VARCHAR(100),
    prescriber_name VARCHAR(255),
    
    -- Additional categorization
    topic VARCHAR(100),
    impact_type VARCHAR(20) DEFAULT 'individual' CHECK (impact_type IN ('individual', 'public')),
    
    -- Notification preferences (JSON array)
    notify_via JSONB DEFAULT '["inapp"]'::jsonb,
    
    -- AI and system fields
    ai_suggested_category VARCHAR(50),
    
    -- Status and workflow
    status VARCHAR(20) DEFAULT 'submitted' CHECK (status IN ('draft', 'submitted', 'in_review', 'resolved', 'closed')),
    
    -- Timestamps
    created_at TIMESTAMPTZ DEFAULT NOW(),
    updated_at TIMESTAMPTZ DEFAULT NOW(),
    
    -- Constraints
    CONSTRAINT chk_contact_required CHECK (
        (is_anonymous = TRUE) OR 
        (is_anonymous = FALSE AND (contact_name IS NOT NULL OR contact_phone IS NOT NULL OR contact_email IS NOT NULL))
    ),
    CONSTRAINT chk_location_complete CHECK (
        (location_lat IS NULL AND location_lng IS NULL) OR 
        (location_lat IS NOT NULL AND location_lng IS NOT NULL)
    )
);

-- Create indexes for performance
CREATE INDEX IF NOT EXISTS idx_complaints_user_id ON complaints(user_id);
CREATE INDEX IF NOT EXISTS idx_complaints_status ON complaints(status);
CREATE INDEX IF NOT EXISTS idx_complaints_tracking_code ON complaints(tracking_code);
CREATE INDEX IF NOT EXISTS idx_complaints_event_date_severity ON complaints(event_date, severity);
CREATE INDEX IF NOT EXISTS idx_complaints_category ON complaints(category);
CREATE INDEX IF NOT EXISTS idx_complaints_created_at ON complaints(created_at);

-- Geospatial index for location queries (if using PostGIS)
-- CREATE INDEX IF NOT EXISTS idx_complaints_location ON complaints USING GIST(ST_Point(location_lng, location_lat));

-- Create trigger for updated_at timestamp
CREATE OR REPLACE FUNCTION update_complaints_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_complaints_updated_at
    BEFORE UPDATE ON complaints
    FOR EACH ROW
    EXECUTE FUNCTION update_complaints_updated_at();

-- Add comments for documentation
COMMENT ON TABLE complaints IS 'Citizen complaints table v2 with comprehensive fields';
COMMENT ON COLUMN complaints.tracking_code IS 'Unique tracking code in format FD-XXXXXXXX';
COMMENT ON COLUMN complaints.attachments IS 'JSON array of file metadata with forensic information';
COMMENT ON COLUMN complaints.notify_via IS 'JSON array of notification methods: sms, email, inapp';
COMMENT ON COLUMN complaints.is_anonymous IS 'If true, contact information should not be stored';
COMMENT ON COLUMN complaints.ai_suggested_category IS 'AI-suggested category for complaint classification';

-- Create rollback script (for emergency use)
-- To rollback this migration, run:
-- DROP TRIGGER IF EXISTS trigger_complaints_updated_at ON complaints;
-- DROP FUNCTION IF EXISTS update_complaints_updated_at();
-- DROP TABLE IF EXISTS complaints;