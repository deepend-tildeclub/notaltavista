<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';

use App\Crawler\Storage\Repositories\{SettingsRepository, QueueRepository};

$pdo = db();
$settings = new SettingsRepository($pdo);
$cfg = $settings->get();

$hours = (int)($_SERVER['argv'][1] ?? $cfg['recrawl_interval_hours'] ?? 168);
$limit = (int)($_SERVER['argv'][2] ?? 1000);

if (($cfg['recrawl_enabled'] ?? 0) != 1) {
    fwrite(STDERR, "Recrawl disabled by settings. Enable in admin > Settings.
");
    exit(0);
}

$sql = "SELECT site_id, url FROM crawler_pages
        WHERE fetched_at < DATE_SUB(NOW(), INTERVAL :h HOUR)
        ORDER BY fetched_at ASC
        LIMIT :lim";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':h', $hours, PDO::PARAM_INT);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$q = new QueueRepository($pdo);
$enq = 0;
foreach ($rows as $r) {
    $q->reviveOrInsert((int)$r['site_id'], (string)$r['url'], 0, 0);
    $enq++;
}
echo "Enqueued/Revived {$enq} stale pages (>{${'hours'}}h).
";
