<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

final class UserRepository extends BaseRepository
{
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM crawler_admin_users WHERE username = ?");
        $stmt->execute([$username]);
        $r = $stmt->fetch();
        return $r ?: null;
    }

    public function create(string $username, string $password): int
    {
        $hash = password_hash($password, PASSWORD_ARGON2ID);
        $stmt = $this->pdo->prepare("INSERT INTO crawler_admin_users(username, password_hash, created_at) VALUES(?, ?, NOW())");
        $stmt->execute([$username, $hash]);
        return (int)$this->pdo->lastInsertId();
    }
}
