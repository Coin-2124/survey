-- Digital Infrastructure Quality & Firm Performance survey — database schema
-- Import in phpMyAdmin, or: mysql -u root -p thesis_survey < schema.sql

CREATE DATABASE IF NOT EXISTS thesis_survey CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE thesis_survey;

-- One row per completed questionnaire (Section A: demographics)
CREATE TABLE IF NOT EXISTS responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  firm_type VARCHAR(50) NOT NULL,
  firm_type_other VARCHAR(150) DEFAULT NULL,
  employees VARCHAR(50) NOT NULL,
  years_operation VARCHAR(50) NOT NULL,
  respondent_position VARCHAR(50) NOT NULL,
  years_in_position VARCHAR(50) NOT NULL,
  industry_sector VARCHAR(50) NOT NULL,
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per Likert-scale statement answered (Sections B–G)
-- question_key looks like 'b1', 'b2', ... 'g7' — matches the keys used in
-- survey/index.html and api/submit.php so scores can be pivoted back into
-- named columns at export time.
CREATE TABLE IF NOT EXISTS answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  response_id INT NOT NULL,
  question_key VARCHAR(10) NOT NULL,
  score TINYINT NOT NULL,
  FOREIGN KEY (response_id) REFERENCES responses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_answers_response ON answers(response_id);
