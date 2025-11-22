-- Migration: add flyer columns to programs table
ALTER TABLE programs ADD COLUMN IF NOT EXISTS flyer VARCHAR(255) DEFAULT NULL;
ALTER TABLE programs ADD COLUMN IF NOT EXISTS flyer_thumb VARCHAR(255) DEFAULT NULL;
