<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

final class SubmissionRepository extends BaseRepository
{
    public function createPending(string $url, ?string $ip, ?string $ua): int
    {
        $sql = "INSERT INTO crawler_submissions(url, status, submitted_ip, submitted_ua, created_at)
                VALUES(:url, 'pending', :ip, :ua, NOW())
                ON DUPLICATE KEY UPDATE
                   status='pending',
                   submitted_ip=VALUES(submitted_ip),
                   submitted_ua=VALUES(submitted_ua)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':url' => $url, ':ip' => $ip, ':ua' => $ua]);
        return (int)$this->pdo->lastInsertId();
    }

    public function list(string $status = 'pending', int $limit = 200): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM crawler_submissions WHERE status = :st ORDER BY created_at ASC, id ASC LIMIT :lim");
        $stmt->bindValue(':st', $status);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function markApproved(int $id, int $adminUserId, int $siteId): void
    {
        $stmt = $this->pdo->prepare("UPDATE crawler_submissions SET status='approved', approved_at=NOW(), approved_by_user_id=:uid, site_id=:sid WHERE id=:id");
        $stmt->execute([':uid' => $adminUserId, ':sid' => $siteId, ':id' => $id]);
    }

    public function markRejected(int $id, string $reason, int $adminUserId): void
    {
        $stmt = $this->pdo->prepare("UPDATE crawler_submissions SET status='rejected', approved_at=NOW(), approved_by_user_id=:uid, reason=:r WHERE id=:id");
        $stmt->execute([':uid' => $adminUserId, ':r' => $reason, ':id' => $id]);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM crawler_submissions WHERE id=?");
        $stmt->execute([$id]);
        $r = $stmt->fetch();
        return $r ?: null;
    }
}
