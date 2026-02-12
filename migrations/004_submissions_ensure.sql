-- Ensure crawler_submissions table/columns exist
CREATE TABLE IF NOT EXISTS crawler_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(2048) NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  submitted_ip VARCHAR(45) NULL,
  submitted_ua VARCHAR(255) NULL,
  approved_at DATETIME NULL,
  approved_by_user_id INT NULL,
  site_id INT NULL,
  reason VARCHAR(512) NULL,
  UNIQUE KEY uq_submission_url (url),
  KEY idx_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
