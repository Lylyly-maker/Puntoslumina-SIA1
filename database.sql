-- Your tables and sample data.
-- The server imports this file into YOUR database whenever it changes
-- (that resets the tables, so keep your sample data in here).
-- Do NOT add CREATE DATABASE or USE lines; the server picks the database for you.
DROP TABLE IF EXISTS proofs;
DROP TABLE IF EXISTS point_claims;
DROP TABLE IF EXISTS activities;
DROP TABLE IF EXISTS users;

-- users: one row = one person who logs in (student or activity coordinator)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student', 'coordinator') NOT NULL DEFAULT 'student'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- activities: one row = one seminar, outreach program, or competition
CREATE TABLE activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  points INT NOT NULL DEFAULT 0,
  activity_date DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- point_claims: one row = one student's claim for one activity (connects users and activities)
CREATE TABLE point_claims (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  activity_id INT NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
  UNIQUE (student_id, activity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- proofs: one row = one uploaded proof file for one claim
CREATE TABLE proofs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  claim_id INT NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (claim_id) REFERENCES point_claims(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data. Both sample accounts use the password: password123
-- (password_hash holds a bcrypt hash made with PHP's password_hash, never the plain password)
INSERT INTO users (student_id, name, password_hash, role) VALUES
  ('COORD-001', 'Sample Coordinator', '$2y$10$O9ek0IOHQJphQYrqWiGoRegrU47hQM3git971uRlgV0FRr3.775hh9Xq', 'coordinator'),
  ('2023-0001', 'Sample Student', '$2y$10$O9ek0IOHQJphQYrqWiGoRegrU47hQM3971uRlgV0FRr3.775hh9Xq', 'student');

INSERT INTO activities (title, description, points, activity_date) VALUES
  ('IT Seminar', 'Seminar on web development', 5, '2026-10-10'),
  ('Community Outreach', 'Tree planting outreach program', 10, '2026-10-20'),
  ('Programming Contest', 'Inter-class coding competition', 15, '2026-11-05');

INSERT INTO point_claims (student_id, activity_id, status) VALUES
  (2, 1, 'approved'),
  (2, 2, 'pending');

INSERT INTO proofs (claim_id, file_path) VALUES
  (1, 'uploads/seminar_certificate.jpg'),
  (2, 'uploads/outreach_photo.jpg');
