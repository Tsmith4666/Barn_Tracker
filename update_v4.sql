-- Run this ONCE if you already have the database set up
USE barn;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);
-- Default login: admin / CSC120Fall2026!  (stored as a bcrypt hash, never plain text)
INSERT INTO users (username, password_hash) VALUES ('admin', '$2y$10$1vnil8FO7yeMwADrmkaG0emh1HiNOt443.XEY3Q1uQcpB90y59BNO');
