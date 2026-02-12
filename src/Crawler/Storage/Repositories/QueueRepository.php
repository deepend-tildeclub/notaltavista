<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

final class QueueRepository extends BaseRepository
{
    public function enqueue(int $siteId, string $url, int $depth = 0, int $delaySeconds = 0): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT IGNORE INTO crawler_queue(site_id, url, depth, status, attempts, scheduled_at)
             VALUES(?, ?, ?, 'pending', 0, DATE_ADD(NOW(), INTERVAL ? SECOND))"
        );
        $stmt->execute([$siteId, $url, $depth, $delaySeconds]);
    }

    public function reviveOrInsert(int $siteId, string $url, int $depth = 0, int $delaySeconds = 0): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO crawler_queue(site_id, url, depth, status, attempts, scheduled_at)
             VALUES(:sid, :url, :depth, 'pending', 0, DATE_ADD(NOW(), INTERVAL :sec SECOND))
             ON DUPLICATE KEY UPDATE status='pending', attempts=0, error=NULL, scheduled_at=VALUES(scheduled_at), depth=LEAST(VALUES(depth), depth)"
        );
        $stmt->execute([':sid' => $siteId, ':url' => $url, ':depth' => $depth, ':sec' => $delaySeconds]);
    }

    public function dequeue(): ?array
    {
        $this->pdo->beginTransaction();
        $row = $this->pdo->query(
            "SELECT * FROM crawler_queue
             WHERE status = 'pending' AND scheduled_at <= NOW()
             ORDER BY scheduled_at ASC
             LIMIT 1 FOR UPDATE"
        )->fetch();
        if ($row) {
            $stmt = $this->pdo->prepare("UPDATE crawler_queue SET status='processing', picked_at=NOW() WHERE id=?");
            $stmt->execute([$row['id']]);
            $this->pdo->commit();
            return $row;
        }
        $this->pdo->commit();
        return null;
    }

    public function markDone(int $id): void
    {
        $stmt = $this->pdo->prepare("UPDATE crawler_queue SET status='done' WHERE id=?");
        $stmt->execute([$id]);
    }

    public function markErrorOrRetry(int $id, string $error, int $retryLimit, int $backoffMs): void
    {
        $stmt = $this->pdo->prepare("SELECT attempts FROM crawler_queue WHERE id=?");
        $stmt->execute([$id]);
        $attempts = (int)$stmt->fetchColumn();
        if ($attempts < $retryLimit) {
            $stmt = $this->pdo->prepare(
                "UPDATE crawler_queue
                 SET status='pending', attempts=attempts+1, error=:e,
                     scheduled_at=DATE_ADD(NOW(), INTERVAL :sec SECOND)
                 WHERE id=:id"
            );
            $stmt->execute([':e' => $error, ':sec' => max(1, (int)ceil($backoffMs/1000)), ':id' => $id]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE crawler_queue SET status='error', error=:e WHERE id=:id");
            $stmt->execute([':e' => $error, ':id' => $id]);
        }
    }

    // ---- Admin helpers for clearing/cancelling ----

    public function clearPendingAll(): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM crawler_queue WHERE status='pending'");
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function clearPendingBySite(int $siteId): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM crawler_queue WHERE status='pending' AND site_id=?");
        $stmt->execute([$siteId]);
        return $stmt->rowCount();
    }

    public function clearErrorsAll(): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM crawler_queue WHERE status='error'");
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function clearErrorsBySite(int $siteId): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM crawler_queue WHERE status='error' AND site_id=?");
        $stmt->execute([$siteId]);
        return $stmt->rowCount();
    }

    public function purgeDoneOlderThanDays(int $days): int
    {
        $days = max(0, $days);
        $stmt = $this->pdo->prepare("DELETE FROM crawler_queue WHERE status='done' AND COALESCE(picked_at, scheduled_at) < DATE_SUB(NOW(), INTERVAL :d DAY)");
        $stmt->bindValue(':d', $days, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function cancelPendingById(int $id): int
    {
        $stmt = $this->pdo->prepare("DELETE FROM crawler_queue WHERE id=? AND status='pending'");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function errorOutProcessingById(int $id): int
    {
        $stmt = $this->pdo->prepare("UPDATE crawler_queue SET status='error', error='Cancelled by admin' WHERE id=? AND status='processing'");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
