#!/usr/bin/env php
<?php
require __DIR__ . '/../bootstrap/app.php';

use App\Crawler\Storage\Repositories\{SiteRepository, PageRepository, QueueRepository};

/**
 * Migrate legacy pages table into crawler_pages and ensure crawler_sites.
 *
 * Usage:
 *   php bin/migrate_legacy_pages.php <legacy_table_name> [--seed-queue] [--limit=10000] [--offset=0] [--admin=1]
 *
 * Notes:
 * - Idempotent: uses repositories' UPSERTs and SiteRepository::create() de-dupe.
 * - Converts RFC1123 Last-Modified strings to MySQL DATETIME (UTC).
 */
function arg(string $name, $default = null) {
    foreach ($GLOBALS['argv'] as $a) {
        if (str_starts_with($a, "--{$name}=")) return substr($a, strlen($name) + 3);
        if ($a === "--{$name}") return true;
    }
    return $default;
}

$pdo = db();
$siteRepo = new SiteRepository($pdo);
$pageRepo = new PageRepository($pdo);
$queueRepo = new QueueRepository($pdo);

$legacy = $argv[1] ?? 'pages';
if (!preg_match('/^[A-Za-z0-9_]+$/', $legacy)) {
    fwrite(STDERR, "Invalid legacy table name. Use alphanumerics/underscore only.\n");
    exit(2);
}

$seedQueue = (bool) arg('seed-queue', false);
$limit = (int) (arg('limit', 10000));
$offset = (int) (arg('offset', 0));
$adminId = (int) (arg('admin', 1));

// Verify table exists (SHOW ... cannot be prepared in MySQL; use quoted literal)
$like = $pdo->quote($legacy);
$exists = $pdo->query("SHOW TABLES LIKE {$like}")->fetchColumn();
if (!$exists) {
    fwrite(STDERR, "Legacy table '{$legacy}' not found.\n");
    exit(2);
}

// Describe columns (DESCRIBE also cannot be prepared reliably)
$cols = $pdo->query("DESCRIBE `{$legacy}`")->fetchAll(PDO::FETCH_ASSOC);
$names = array_map(fn($c) => strtolower($c['Field']), $cols);
$has = fn(string $n) => in_array(strtolower($n), $names, true);
$pick = function(array $options) use ($names): ?string {
    foreach ($options as $o) {
        if (in_array(strtolower($o), $names, true)) return $o;
    }
    return null;
};

$colUrl = $pick(['url','page_url','link','href']);
if (!$colUrl) { fwrite(STDERR, "No URL column found in {$legacy}. Tried url/page_url/link/href.\n"); exit(2); }
$colTitle = $pick(['title','page_title']);
$colText = $pick(['content_text','content','body','text']);
$colMedia = $pick(['media_type','mime','content_type']);
$colStatus = $pick(['http_status','status','code']);
$colLastMod = $pick(['last_modified','lastmod','lm']);
$colEtag = $pick(['etag']);
$colFetched = $pick(['fetched_at','fetched','updated_at','crawl_time']);

// Build SELECT list based on available columns
$sel = ["`{$colUrl}` AS url"];
if ($colTitle) $sel[] = "`{$colTitle}` AS title";
if ($colText) $sel[] = "`{$colText}` AS content_text";
if ($colMedia) $sel[] = "`{$colMedia}` AS media_type";
if ($colStatus) $sel[] = "`{$colStatus}` AS http_status";
if ($colLastMod) $sel[] = "`{$colLastMod}` AS last_modified";
if ($colEtag) $sel[] = "`{$colEtag}` AS etag";
if ($colFetched) $sel[] = "`{$colFetched}` AS fetched_at";

$sql = "SELECT " . implode(", ", $sel) . " FROM `{$legacy}` LIMIT :off, :lim";
$q = $pdo->prepare($sql);
$q->bindValue(':off', $offset, PDO::PARAM_INT);
$q->bindValue(':lim', $limit, PDO::PARAM_INT);
$q->execute();

$rows = $q->fetchAll(PDO::FETCH_ASSOC);
$total = count($rows);
$siteCache = []; // site_url => site_id
$sitesNew = 0; $pagesUpsert = 0; $queued = 0;

function site_base(string $u): ?string {
    $p = @parse_url($u);
    if (!$p || !isset($p['scheme'], $p['host'])) return null;
    $host = $p['host'];
    $port = isset($p['port']) ? (":" . $p['port']) : "";
    return strtolower($p['scheme'] . "://" . $host . $port);
}
function to_mysql_datetime(?string $v): ?string {
    if (!$v) return null;
    $ts = strtotime($v);
    if ($ts !== false) return gmdate('Y-m-d H:i:s', $ts);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v)) return $v;
    return null;
}

foreach ($rows as $r) {
    $url = trim((string)$r['url']);
    if ($url === '') continue;
    $siteUrl = site_base($url);
    if (!$siteUrl) continue;

    // Ensure site
    if (!isset($siteCache[$siteUrl])) {
        $sid = $siteRepo->create($siteUrl, $adminId);
        $siteCache[$siteUrl] = $sid;
        $sitesNew++;
    }
    $sid = $siteCache[$siteUrl];

    // Map fields
    $proto = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');
    $status = isset($r['http_status']) ? (int)$r['http_status'] : 0;
    $title = $r['title'] ?? null;
    $text = $r['content_text'] ?? null;
    $media = $r['media_type'] ?? null;
    $etag = $r['etag'] ?? null;
    $lm = to_mysql_datetime($r['last_modified'] ?? null);

    // Upsert page
    $pageRepo->upsert($sid, $url, $proto, $status, $title, $text, $media, $etag, $lm);
    $pagesUpsert++;

    if ($seedQueue) {
        $queueRepo->reviveOrInsert($sid, $url, 0, 0);
        $queued++;
    }
}

echo "Migrated {$total} legacy rows.\n";
echo "Sites created/seen: " . count($siteCache) . " (new this run: {$sitesNew})\n";
echo "Pages upserted: {$pagesUpsert}\n";
if ($seedQueue) echo "Queue revived/inserted: {$queued}\n";
