-- Run this ONCE if you already have the database set up
ALTER TABLE barn.horses
  ADD COLUMN fig_high_override INT NULL,
  ADD COLUMN fig_low_override INT NULL,
  ADD COLUMN fig_avg_override DECIMAL(5,1) NULL;
