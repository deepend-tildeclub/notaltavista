<?php
declare(strict_types=1);
namespace App\Search;

use PDO;
use PDOException;

final class SearchRepository
{
    private ?bool $fullTextAvailable = null;

    public function __construct(private PDO $pdo) {}

    public function search(string $q, int $page = 1, int $perPage = 10, ?string $siteFilter = null, ?string $type = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $off = ($page - 1) * $perPage;

        // Base filters
        $needsSiteJoin = $siteFilter !== null && trim($siteFilter) !== '';
        $countJoin = $needsSiteJoin ? ' JOIN crawler_sites s ON s.id = p.site_id' : '';

        $whereBase = ["p.http_status IN (200,304)"];
        $paramsBase = [];
        if ($needsSiteJoin) {
            $whereBase[] = "s.url LIKE :sitef";
            $paramsBase[':sitef'] = '%' . $siteFilter . '%';
        }
        if ($type === 'html') {
            $whereBase[] = "p.media_type LIKE 'text/html%'";
        } elseif ($type === 'text') {
            $whereBase[] = "p.media_type LIKE 'text/plain%'";
        }

        $hasQuery = trim($q) !== '';

        // Try FULLTEXT first when there's a query
        if ($hasQuery && $this->fullTextAvailable()) {
            try {
                $whereFt = array_merge($whereBase, ["MATCH(p.title, p.content_text) AGAINST(:q_where IN NATURAL LANGUAGE MODE)"]);
                $wFt = "WHERE " . implode(" AND ", $whereFt);

                // COUNT
                $countSql = "SELECT COUNT(*) FROM crawler_pages p{$countJoin} {$wFt}";
                $stmt = $this->pdo->prepare($countSql);
                foreach ($paramsBase as $k => $v) { $stmt->bindValue($k, $v); }
                $stmt->bindValue(':q_where', $q);
                $stmt->execute();
                $total = (int)$stmt->fetchColumn();

                // PAGE (use DISTINCT placeholders for native prepares)
                $sql = "SELECT p.url, p.title, p.content_text, p.media_type, p.fetched_at, s.url AS site_url,
                               MATCH(p.title, p.content_text) AGAINST(:q_score IN NATURAL LANGUAGE MODE) AS score
                        FROM crawler_pages p
                        JOIN crawler_sites s ON s.id = p.site_id
                        {$wFt}
                        ORDER BY score DESC, p.fetched_at DESC
                        LIMIT :off, :lim";
                $stmt = $this->pdo->prepare($sql);
                foreach ($paramsBase as $k => $v) { $stmt->bindValue($k, $v); }
                $stmt->bindValue(':q_where', $q);
                $stmt->bindValue(':q_score', $q);
                $stmt->bindValue(':off', $off, PDO::PARAM_INT);
                $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                return ['total' => $total, 'rows' => $rows, 'page' => $page, 'per_page' => $perPage, 'query' => $q];
            } catch (PDOException $e) {
                $this->fullTextAvailable = false;
                // Fall through to LIKE-based search
            }
        }

        // LIKE fallback (or empty query) — avoid duplicate named params
        $whereLike = $whereBase;
        $paramsLike = $paramsBase;
        if ($hasQuery) {
            $whereLike[] = "(p.title LIKE :like1 OR p.content_text LIKE :like2)";
            $paramsLike[':like1'] = '%' . $q . '%';
            $paramsLike[':like2'] = '%' . $q . '%';
        }
        $wLike = "WHERE " . implode(" AND ", $whereLike);

        // COUNT
        $countSql = "SELECT COUNT(*) FROM crawler_pages p{$countJoin} {$wLike}";
        $stmt = $this->pdo->prepare($countSql);
        foreach ($paramsLike as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->execute();
        $total = (int)$stmt->fetchColumn();

        // PAGE
        $sql = "SELECT p.url, p.title, p.content_text, p.media_type, p.fetched_at, s.url AS site_url
                FROM crawler_pages p
                JOIN crawler_sites s ON s.id = p.site_id
                {$wLike}
                ORDER BY p.fetched_at DESC
                LIMIT :off, :lim";
        $stmt = $this->pdo->prepare($sql);
        foreach ($paramsLike as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->bindValue(':off', $off, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['total' => $total, 'rows' => $rows, 'page' => $page, 'per_page' => $perPage, 'query' => $q];
    }

    private function fullTextAvailable(): bool
    {
        if ($this->fullTextAvailable !== null) {
            return $this->fullTextAvailable;
        }

        $sql = "SELECT COUNT(*) FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'crawler_pages' AND INDEX_NAME = 'ft_cp_title_text'";
        $stmt = $this->pdo->query($sql);

        $this->fullTextAvailable = $stmt !== false && (int)$stmt->fetchColumn() > 0;

        return $this->fullTextAvailable;
    }
}
