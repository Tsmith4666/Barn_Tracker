CREATE DATABASE IF NOT EXISTS barn CHARACTER SET utf8mb4;
USE barn;
DROP TABLE IF EXISTS users; DROP TABLE IF EXISTS entries; DROP TABLE IF EXISTS races; DROP TABLE IF EXISTS horses;

CREATE TABLE horses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  sex ENUM('Colt','Filly','Gelding','Mare','Stallion') NULL,
  color VARCHAR(30), birth_date DATE, sire VARCHAR(80), dam VARCHAR(80),
  stall VARCHAR(10),
  earnings_adjustment DECIMAL(12,2) NOT NULL DEFAULT 0,
  in_barn TINYINT(1) NOT NULL DEFAULT 1,
  starts_adjustment INT NOT NULL DEFAULT 0,
  wins_adjustment INT NOT NULL DEFAULT 0,
  seconds_adjustment INT NOT NULL DEFAULT 0,
  thirds_adjustment INT NOT NULL DEFAULT 0,
  fig_high_override INT NULL,
  fig_low_override INT NULL,
  fig_avg_override DECIMAL(5,1) NULL,
  status ENUM('Active','Injured','Retired') NOT NULL DEFAULT 'Active'
);
CREATE TABLE races (
  id INT AUTO_INCREMENT PRIMARY KEY,
  race_name VARCHAR(100) NOT NULL, track VARCHAR(80) NOT NULL,
  race_date DATE NOT NULL, distance VARCHAR(20), surface ENUM('Dirt','Turf','Synthetic') DEFAULT 'Dirt',
  purse DECIMAL(10,2) DEFAULT 0
);
CREATE TABLE entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  horse_id INT NOT NULL, race_id INT NOT NULL,
  post_position INT, jockey VARCHAR(80),
  status ENUM('Scheduled','Scratched','Completed') NOT NULL DEFAULT 'Scheduled',
  finish_position INT NULL, earnings DECIMAL(10,2) NULL, speed_figure INT NULL,
  UNIQUE (horse_id, race_id),
  FOREIGN KEY (horse_id) REFERENCES horses(id) ON DELETE CASCADE,
  FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE
);

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);
-- Default login: admin / CSC120Fall2026!  (stored as a bcrypt hash, never plain text)
INSERT INTO users (username, password_hash) VALUES ('admin', '$2y$10$1vnil8FO7yeMwADrmkaG0emh1HiNOt443.XEY3Q1uQcpB90y59BNO');

INSERT INTO horses (name,sex,color,birth_date,sire,dam,stall,status) VALUES
('Thunder Road','Colt','Bay','2022-03-14','Storm Cat Jr','Prairie Rose','A1','Active'),
('Silver Lining','Filly','Gray','2021-04-02','Silver Charm II','Cloud Nine','A2','Active'),
('Midnight Run','Gelding','Black','2020-02-21','Dark Star','Night Mare','B1','Active'),
('Copper Penny','Mare','Chestnut','2019-05-30','Pennywise','Red Clover','B2','Injured'),
('Old Faithful','Gelding','Bay','2017-01-11','Steady Eddie','Fair Lady','C1','Retired');

INSERT INTO races (race_name,track,race_date,distance,surface,purse) VALUES
('Maiden Special Weight','Penn National','2026-08-15','6 furlongs','Dirt',40000),
('Allowance Optional Claiming','Presque Isle Downs','2026-09-20','1 mile','Synthetic',55000),
('Keystone Stakes','Parx Racing','2026-10-10','1 1/16 miles','Dirt',100000),
('Turf Sprint','Penn National','2026-12-05','5 furlongs','Turf',60000),
('Winter Classic','Parx Racing','2027-01-16','1 mile','Dirt',75000);

INSERT INTO entries (horse_id,race_id,post_position,jockey,status,finish_position,earnings,speed_figure) VALUES
(1,1,3,'M. Alvarez','Completed',1,24000,84),
(2,1,5,'T. Brooks','Completed',2,8000,79),
(3,2,2,'J. Rivera','Completed',3,5500,81),
(1,2,4,'M. Alvarez','Completed',1,33000,91),
(1,3,6,'M. Alvarez','Completed',2,20000,88),
(2,4,1,'T. Brooks','Scheduled',NULL,NULL,NULL),
(3,4,3,'J. Rivera','Scheduled',NULL,NULL,NULL),
(1,5,2,'M. Alvarez','Scheduled',NULL,NULL,NULL);
