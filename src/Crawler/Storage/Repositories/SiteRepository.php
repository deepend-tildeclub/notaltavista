<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

final class SiteRepository extends BaseRepository
{
    public function create(string $url, int $addedByUserId): int
    {
        $sql = "INSERT INTO crawler_sites(url, added_by_user_id, status, created_at)
                VALUES(:url, :uid, 'active', NOW())
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':url' => $url, ':uid' => $addedByUserId]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateSettings(int $id, array $data): void
    {
        $fields = [
            'status','max_depth','per_host_delay_ms','user_agent','obey_robots',
            'max_pages','allowed_mime_prefixes','scope_same_host','include_regex','exclude_regex'
        ];
        $data = array_intersect_key($data, array_flip($fields));
        if (!$data) return;
        $sets = implode(',', array_map(fn($k)=> "$k = :$k", array_keys($data)));
        $data['id'] = $id;
        $stmt = $this->pdo->prepare("UPDATE crawler_sites SET $sets WHERE id = :id");
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM crawler_sites WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM crawler_sites WHERE id = ?");
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        return $r ?: null;
    }

    public function all(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM crawler_sites ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function pageCount(int $siteId): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM crawler_pages WHERE site_id = ?");
        $stmt->execute([$siteId]);
        return (int)$stmt->fetchColumn();
    }
}
