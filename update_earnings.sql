-- Run this ONCE if you already imported the original schema.sql
ALTER TABLE barn.horses ADD COLUMN earnings_adjustment DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER stall;
