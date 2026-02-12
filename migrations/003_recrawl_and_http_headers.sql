
-- Page metadata for conditional GET
ALTER TABLE crawler_pages
  ADD COLUMN IF NOT EXISTS etag VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS last_modified DATETIME NULL,
  ADD INDEX IF NOT EXISTS idx_fetched (fetched_at);

-- Recrawl settings
ALTER TABLE crawler_settings
  ADD COLUMN IF NOT EXISTS recrawl_enabled TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS recrawl_interval_hours INT NOT NULL DEFAULT 168; -- 7 days
