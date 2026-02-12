#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * bin/migrate_only_gopher.php
 *
 * Usage:
 *   php bin/migrate_only_gopher.php <legacy_table_name=pages> [batch=20000] [admin_user_id=1]
 *
 * Migrates ONLY gopher:// rows from a legacy table into the new crawler tables.
 * - Creates/uses crawler_sites per origin (idempotent).
 * - UPSERTs into crawler_pages with protocol='gopher' and media_type='text/gopher'.
 * - Uses legacy columns: url (required), title (optional), content_text|content (optional).
 */

require __DIR__ . '/../bootstrap/app.php';

use App\Crawler\Storage\Repositories\{SiteRepository, PageRepository};

$pdo       = db();
$siteRepo  = new SiteRepository($pdo);
$pageRepo  = new PageRepository($pdo);

$legacy    = $argv[1] ?? 'pages';
$batch     = (int)($argv[2] ?? 20000);
$adminId   = (int)($argv[3] ?? 1);
$offset    = 0;

// Validate legacy table
$like = $pdo->quote($legacy);
if (!$pdo->query("SHOW TABLES LIKE {$like}")->fetchColumn()) {
    fwrite(STDERR, "Table '{$legacy}' not found.\n");
    exit(2);
}

// Detect columns
$cols  = $pdo->query("DESCRIBE `{$legacy}`")->fetchAll(PDO::FETCH_ASSOC);
$names = array_map(static fn($c) => strtolower($c['Field']), $cols);
$has   = static fn(string $n) => in_array(strtolower($n), $names, true);

if (!$has('url')) {
    fwrite(STDERR, "Legacy table '{$legacy}' must have a 'url' column.\n");
    exit(2);
}
$titleCol   = $has('title') ? 'title' : null;
$contentCol = $has('content_text') ? 'content_text' : ($has('content') ? 'content' : null);

// Helpers
$siteCache = []; // site_url => id

$select = "SELECT url"
       . ($titleCol   ? ", `{$titleCol}` AS title" : "")
       . ($contentCol ? ", `{$contentCol}` AS content_text" : "")
       . " FROM `{$legacy}` WHERE url LIKE 'gopher://%' LIMIT :off, :lim";

$getSiteId = function (string $siteUrl) use ($pdo, &$siteCache, $siteRepo, $adminId): int {
    if (isset($siteCache[$siteUrl])) {
        return $siteCache[$siteUrl];
    }
    // Try fast path: read existing
    $sel = $pdo->prepare("SELECT id FROM crawler_sites WHERE url = ?");
    $sel->execute([$siteUrl]);
    $id = (int)($sel->fetchColumn() ?: 0);
    if ($id > 0) {
        $siteCache[$siteUrl] = $id;
        return $id;
    }
    // Create or get
    try {
        $id = (int)$siteRepo->create($siteUrl, $adminId);
        $siteCache[$siteUrl] = $id;
        return $id;
    } catch (\PDOException $e) {
        if ($e->getCode() === '23000') { // duplicate
            $sel->execute([$siteUrl]);
            $id = (int)$sel->fetchColumn();
            if ($id > 0) {
                $siteCache[$siteUrl] = $id;
                return $id;
            }
        }
        throw $e;
    }
};

$origin = static function (string $u): ?string {
    $p = @parse_url($u);
    if (!$p || empty($p['scheme']) || empty($p['host'])) return null;
    $host = strtolower($p['host']);
    $port = isset($p['port']) ? (':' . (int)$p['port']) : '';
    return strtolower($p['scheme']) . '://' . $host . $port;
};

$total = 0; $sitesNewOrSeen = 0; $pagesUpserted = 0;

while (true) {
    $st = $pdo->prepare($select);
    $st->bindValue(':off', $offset, \PDO::PARAM_INT);
    $st->bindValue(':lim', $batch, \PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll(\PDO::FETCH_ASSOC);
    if (!$rows) break;

    foreach ($rows as $r) {
        $url = trim((string)($r['url'] ?? ''));
        if ($url === '') continue;
        $siteUrl = $origin($url);
        if (!$siteUrl) continue;

        $sid = $getSiteId($siteUrl);
        $sitesNewOrSeen++;

        $title = $titleCol ? ($r['title'] ?? null) : null;
        $text  = $contentCol ? ($r['content_text'] ?? null) : null;

        // http_status = 0 (unknown from legacy), media_type fixed for gopher text
        $pageRepo->upsert($sid, $url, 'gopher', 0, $title, $text, 'text/gopher', null, null);
        $pagesUpserted++;
        $total++;
    }

    $offset += $batch;
    fwrite(STDOUT, "Batch done: offset={$offset}, pages_upserted={$pagesUpserted}\n");
}

echo "Gopher migration complete.\n";
echo "Sites touched: {$sitesNewOrSeen}\n";
echo "Pages upserted: {$pagesUpserted}\n";
echo "Total rows processed: {$total}\n";
