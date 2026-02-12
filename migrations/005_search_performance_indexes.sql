-- Improve search query performance on larger datasets.
-- 1) Ensure FULLTEXT index exists for search relevance mode.
-- 2) Add btree index to speed filtered/sorted fallback searches.

ALTER TABLE crawler_pages
  ADD FULLTEXT INDEX ft_cp_title_text (title, content_text),
  ADD INDEX idx_pages_status_media_fetched (http_status, media_type, fetched_at, id);
