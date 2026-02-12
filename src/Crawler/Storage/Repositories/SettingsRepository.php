<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

final class SettingsRepository extends BaseRepository
{
    public function get(): array
    {
        $row = $this->pdo->query("SELECT * FROM crawler_settings LIMIT 1")->fetch();
        if (!$row) {
            return [
                'default_user_agent' => 'notav-crawler/1.0 (+https://example.invalid/contact)',
                'default_max_depth' => 2,
                'default_per_host_delay_ms' => 500,
                'obey_robots' => 1,
                'max_pages_per_site' => 0,
                'retry_limit' => 1,
                'retry_backoff_ms' => 2000,
                'allowed_mime_prefixes' => 'text/html,text/plain',
                'allow_http' => 1,
                'allow_https' => 1,
                'allow_gopher' => 1,
                'recrawl_enabled' => 0,
                'recrawl_interval_hours' => 168,
            ];
        }
        // Backfill defaults if columns missing
        $row += [
            'recrawl_enabled' => 0,
            'recrawl_interval_hours' => 168,
        ];
        return $row;
    }

    public function save(array $data): void
    {
        $exists = (bool)$this->pdo->query("SELECT 1 FROM crawler_settings LIMIT 1")->fetchColumn();
        $fields = [
            'default_user_agent','default_max_depth','default_per_host_delay_ms','obey_robots',
            'max_pages_per_site','retry_limit','retry_backoff_ms','allowed_mime_prefixes',
            'allow_http','allow_https','allow_gopher','recrawl_enabled','recrawl_interval_hours'
        ];
        $data = array_intersect_key($data, array_flip($fields));
        if ($exists) {
            $sets = implode(',', array_map(fn($k)=> "$k = :$k", array_keys($data)));
            $stmt = $this->pdo->prepare("UPDATE crawler_settings SET $sets");
            $stmt->execute($data);
        } else {
            $cols = implode(',', array_keys($data));
            $vals = implode(',', array_map(fn($k)=> ":$k", array_keys($data)));
            $stmt = $this->pdo->prepare("INSERT INTO crawler_settings ($cols) VALUES ($vals)");
            $stmt->execute($data);
        }
    }
}
