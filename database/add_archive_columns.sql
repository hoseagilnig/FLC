-- Add archive support (deleted_at columns) to all tables
-- Run this migration to enable soft delete functionality

USE flc_governance_leadership;

-- Add deleted_at column to applications table
ALTER TABLE applications 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at_applications (deleted_at);

-- Add deleted_at column to enrollments table
ALTER TABLE enrollments 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at_enrollments (deleted_at);

-- Add deleted_at column to units table
ALTER TABLE units 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at_units (deleted_at);

-- Add deleted_at column to lecturers table
ALTER TABLE lecturers 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at_lecturers (deleted_at);

-- Add deleted_at column to results table
ALTER TABLE results 
ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD INDEX idx_deleted_at_results (deleted_at);

-- Note: Programs table is not included as it's a reference table
-- and should not be deleted/archived

