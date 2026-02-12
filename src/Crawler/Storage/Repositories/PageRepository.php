<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

final class PageRepository extends BaseRepository
{
    public function upsert(
        int $siteId,
        string $url,
        string $protocol,
        int $status,
        ?string $title = null,
        ?string $text = null,
        ?string $mediaType = null,
        ?string $etag = null,
        ?string $lastModified = null
    ): void {
        $sql = "INSERT INTO crawler_pages
                (site_id, url, protocol, http_status, title, content_text, media_type, fetched_at, etag, last_modified)
                VALUES
                (:sid, :url, :proto, :st_ins, :ti_ins, :tx_ins, :mt_ins, NOW(), :etag_ins, :lm_ins)
                ON DUPLICATE KEY UPDATE
                  http_status = :st_upd,
                  title = :ti_upd,
                  content_text = :tx_upd,
                  media_type = :mt_upd,
                  fetched_at = NOW(),
                  etag = :etag_upd,
                  last_modified = :lm_upd";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':sid' => $siteId,
            ':url' => $url,
            ':proto' => $protocol,
            ':st_ins' => $status,
            ':ti_ins' => $title,
            ':tx_ins' => $text,
            ':mt_ins' => $mediaType,
            ':etag_ins' => $etag,
            ':lm_ins' => $lastModified,
            ':st_upd' => $status,
            ':ti_upd' => $title,
            ':tx_upd' => $text,
            ':mt_upd' => $mediaType,
            ':etag_upd' => $etag,
            ':lm_upd' => $lastModified,
        ]);
    }

    public function findByUrl(int $siteId, string $url): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM crawler_pages WHERE site_id=? AND url=?");
        $stmt->execute([$siteId, $url]);
        $r = $stmt->fetch();
        return $r ?: null;
    }
}
