<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';

use App\Crawler\CrawlerRunner;

$pdo = db();
$runner = new CrawlerRunner($pdo);
$max = (int)($_SERVER['argv'][1] ?? 50);
$processed = 0;
while ($processed < $max) {
    if (!$runner->runOnce()) break;
    $processed++;
}
echo "Processed {$processed} jobs\n";
