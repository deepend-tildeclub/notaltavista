-- Make created_at compatible with STRICT SQL modes and older MySQL
ALTER TABLE crawler_submissions
  MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
