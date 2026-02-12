
-- Global settings
CREATE TABLE IF NOT EXISTS crawler_settings (
  default_user_agent VARCHAR(255) NOT NULL DEFAULT 'notav-crawler/1.0 (+https://example.invalid/contact)',
  default_max_depth INT NOT NULL DEFAULT 2,
  default_per_host_delay_ms INT NOT NULL DEFAULT 500,
  obey_robots TINYINT(1) NOT NULL DEFAULT 1,
  max_pages_per_site INT NOT NULL DEFAULT 0,
  retry_limit INT NOT NULL DEFAULT 1,
  retry_backoff_ms INT NOT NULL DEFAULT 2000,
  allowed_mime_prefixes VARCHAR(512) NOT NULL DEFAULT 'text/html,text/plain',
  allow_http TINYINT(1) NOT NULL DEFAULT 1,
  allow_https TINYINT(1) NOT NULL DEFAULT 1,
  allow_gopher TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Per-site overrides
ALTER TABLE crawler_sites
  ADD COLUMN IF NOT EXISTS max_depth INT NULL,
  ADD COLUMN IF NOT EXISTS per_host_delay_ms INT NULL,
  ADD COLUMN IF NOT EXISTS user_agent VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS obey_robots TINYINT(1) NULL,
  ADD COLUMN IF NOT EXISTS max_pages INT NULL,
  ADD COLUMN IF NOT EXISTS allowed_mime_prefixes VARCHAR(512) NULL,
  ADD COLUMN IF NOT EXISTS scope_same_host TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS include_regex VARCHAR(512) NULL,
  ADD COLUMN IF NOT EXISTS exclude_regex VARCHAR(512) NULL;

-- Queue attempts/backoff support
ALTER TABLE crawler_queue
  ADD COLUMN IF NOT EXISTS attempts INT NOT NULL DEFAULT 0,
  ADD INDEX IF NOT EXISTS idx_site_status_sched (site_id, status, scheduled_at);
