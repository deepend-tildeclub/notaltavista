
-- Tables for crawler
CREATE TABLE IF NOT EXISTS crawler_admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crawler_sites (
  id INT AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(1024) NOT NULL UNIQUE,
  added_by_user_id INT NOT NULL,
  status ENUM('active','paused') NOT NULL DEFAULT 'active',
  robots_txt MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crawler_queue (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  url VARCHAR(2048) NOT NULL,
  depth INT NOT NULL DEFAULT 0,
  status ENUM('pending','processing','done','error') NOT NULL DEFAULT 'pending',
  error TEXT NULL,
  scheduled_at DATETIME NOT NULL,
  picked_at DATETIME NULL,
  UNIQUE KEY uq_site_url (site_id, url),
  INDEX idx_status (status),
  CONSTRAINT fk_q_site FOREIGN KEY (site_id) REFERENCES crawler_sites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crawler_pages (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  site_id INT NOT NULL,
  url VARCHAR(2048) NOT NULL,
  protocol VARCHAR(16) NOT NULL,
  http_status INT NOT NULL,
  title VARCHAR(512) NULL,
  content_text MEDIUMTEXT NULL,
  media_type VARCHAR(128) NULL,
  fetched_at DATETIME NOT NULL,
  UNIQUE KEY uq_page_url (url),
  INDEX idx_site_fetched (site_id, fetched_at),
  CONSTRAINT fk_p_site FOREIGN KEY (site_id) REFERENCES crawler_sites(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS crawler_submissions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(2048) NOT NULL,
  submit_ip VARCHAR(64) NULL,
  submit_ua VARCHAR(255) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
