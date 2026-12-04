-- Run this ONCE if you already have the database set up
ALTER TABLE barn.horses
  MODIFY sex ENUM('Colt','Filly','Gelding','Mare','Stallion') NULL,
  ADD COLUMN in_barn TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN starts_adjustment INT NOT NULL DEFAULT 0,
  ADD COLUMN wins_adjustment INT NOT NULL DEFAULT 0,
  ADD COLUMN seconds_adjustment INT NOT NULL DEFAULT 0,
  ADD COLUMN thirds_adjustment INT NOT NULL DEFAULT 0;
