<?php
declare(strict_types=1);
namespace App\Crawler;

use PDO;
use App\Crawler\Http\HttpClient;
use App\Crawler\Gopher\GopherClient;
use App\Crawler\Parse\HtmlParser;
use App\Crawler\Parse\GopherParser;
use App\Crawler\Robots\RobotsTxt;
use App\Crawler\Support\Url;
use App\Crawler\Storage\Repositories\{QueueRepository, PageRepository, SiteRepository, SettingsRepository};

final class CrawlerRunner
{
    private PDO $pdo;
    private HttpClient $http;
    private GopherClient $gopher;
    private HtmlParser $html;
    private GopherParser $gopherParser;
    private RobotsTxt $robots;
    private QueueRepository $queue;
    private PageRepository $pages;
    private SiteRepository $sites;
    private SettingsRepository $settingsRepo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->http = new HttpClient('notav-crawler/1.0 (+https://example.invalid/contact)');
        $this->gopher = new GopherClient();
        $this->html = new HtmlParser();
        $this->gopherParser = new GopherParser();
        $this->robots = new RobotsTxt(new HttpClient('robots-fetcher/1.0'));
        $this->queue = new QueueRepository($pdo);
        $this->pages = new PageRepository($pdo);
        $this->sites = new SiteRepository($pdo);
        $this->settingsRepo = new SettingsRepository($pdo);
    }

    public function runOnce(): bool
    {
        $job = $this->queue->dequeue();
        if (!$job) { return false; }

        $url = $job['url'];
        $siteId = (int)$job['site_id'];
        $depth = (int)$job['depth'];
        $proto = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');
        $site = $this->sites->getById($siteId);
        $global = $this->settingsRepo->get();

        $ua = $site['user_agent'] ?? null; if (!$ua || trim($ua)==='') $ua = $global['default_user_agent'];
        $maxDepth = (int)($site['max_depth'] ?? 0); if ($maxDepth <= 0) $maxDepth = (int)$global['default_max_depth'];
        $delayMs = (int)($site['per_host_delay_ms'] ?? 0); if ($delayMs <= 0) $delayMs = (int)$global['default_per_host_delay_ms'];
        $obeyRobots = (int)($site['obey_robots'] ?? -1); if ($obeyRobots < 0) $obeyRobots = (int)$global['obey_robots'];
        $maxPages = (int)($site['max_pages'] ?? 0); if ($maxPages < 0) $maxPages = 0;
        $allowedMime = trim((string)($site['allowed_mime_prefixes'] ?? '')); if ($allowedMime === '') $allowedMime = (string)$global['allowed_mime_prefixes'];
        $allowedMime = array_filter(array_map('trim', explode(',', $allowedMime)));

        $scopeSameHost = (int)($site['scope_same_host'] ?? 1) === 1;
        $includeRegex = (string)($site['include_regex'] ?? '');
        $excludeRegex = (string)($site['exclude_regex'] ?? '');

        $allowHttp = (int)$global['allow_http'] === 1;
        $allowHttps = (int)$global['allow_https'] === 1;
        $allowGopher = (int)$global['allow_gopher'] === 1;

        if (($proto==='http' && !$allowHttp) || ($proto==='https' && !$allowHttps) || ($proto==='gopher' && !$allowGopher)) {
            $this->pages->upsert($siteId, $url, $proto, 997, 'Protocol disabled', null, null, null, null);
            $this->queue->markDone((int)$job['id']);
            return true;
        }

        if ($maxPages > 0 && $this->sites->pageCount($siteId) >= $maxPages) {
            $this->pages->upsert($siteId, $url, $proto, 998, 'Page cap reached', null, null, null, null);
            $this->queue->markDone((int)$job['id']);
            return true;
        }

        $this->http = new HttpClient($ua);

        try {
            if ($proto === 'http' || $proto === 'https') {
                if ($obeyRobots && !$this->robots->allowed($ua, $url)) {
                    $this->pages->upsert($siteId, $url, $proto, 999, 'Blocked by robots.txt', null, null, null, null);
                    $this->queue->markDone((int)$job['id']);
                    return true;
                }
                $prev = $this->pages->findByUrl($siteId, $url);
                $headers = [];
                if ($prev) {
                    if (!empty($prev['etag'])) { $headers['If-None-Match'] = $prev['etag']; }
                    if (!empty($prev['last_modified'])) { $headers['If-Modified-Since'] = gmdate('D, d M Y H:i:s \G\M\T', strtotime($prev['last_modified'])); }
                }
                $res = $this->http->get($url, $headers);
                $status = (int)$res['status'];
                $media = $res['headers']['content-type'] ?? null;
                $title = null;
                $text = null;
                $etag = $res['headers']['etag'] ?? null;

                // Convert RFC1123 Last-Modified to MySQL DATETIME (UTC)
                $lastModHeader = $res['headers']['last-modified'] ?? null;
                $lastModSql = null;
                if ($lastModHeader) {
                    $ts = strtotime($lastModHeader);
                    if ($ts !== false) {
                        $lastModSql = gmdate('Y-m-d H:i:s', $ts);
                    }
                }

                if ($status === 304) {
                    // Not modified: just bump fetched_at, keep previous data
                    $this->pages->upsert(
                        $siteId, $url, $proto, 304,
                        $prev['title'] ?? null,
                        $prev['content_text'] ?? null,
                        $prev['media_type'] ?? null,
                        $prev['etag'] ?? null,
                        $prev['last_modified'] ?? null
                    );
                    $this->queue->markDone((int)$job['id']);
                    return true;
                }

                if ($status === 200) {
                    $okMime = !$media;
                    foreach ($allowedMime as $pref) {
                        if ($media && stripos($media, $pref) === 0) { $okMime = true; break; }
                    }
                    if ($okMime && $media && stripos($media, 'text/html') !== false) {
                        $title = $this->html->extractTitle($res['body']);
                        $text = $this->html->textContent($res['body']);
                        if ($depth < $maxDepth) {
                            foreach ($this->html->extractLinks($url, $res['body']) as $href) {
                                $n = Url::normalize($url, $href);
                                if (!$n) continue;
                                if ($scopeSameHost && !Url::sameHost($url, $n)) continue;
                                if ($includeRegex !== '' && @preg_match("~{$includeRegex}~i", $n) !== 1) continue;
                                if ($excludeRegex !== '' && @preg_match("~{$excludeRegex}~i", $n) === 1) continue;
                                $this->queue->reviveOrInsert($siteId, $n, $depth + 1);
                            }
                        }
                    }
                }
                $this->pages->upsert($siteId, $url, $proto, $status, $title, $text, $media, $etag, $lastModSql);
                usleep($delayMs * 1000);
            } elseif ($proto === 'gopher') {
                $res = $this->gopher->fetch($url);
                $status = $res['status'];
                $title = null;
                $text = null;
                $media = 'text/gopher';
                if ($status === 200) {
                    if ($res['type'] === '1') {
                        $items = $this->gopherParser->parseDirectory($res['content']);
                        if ($depth < $maxDepth) {
                            foreach ($items as $it) {
                                $n = sprintf('gopher://%s:%d/%s%s', $it['host'], $it['port'], $it['type'], $it['selector']);
                                if ($scopeSameHost && !Url::sameHost($url, $n)) continue;
                                if ($includeRegex !== '' && @preg_match("~{$includeRegex}~i", $n) !== 1) continue;
                                if ($excludeRegex !== '' && @preg_match("~{$excludeRegex}~i", $n) === 1) continue;
                                $this->queue->reviveOrInsert($siteId, $n, $depth + 1);
                            }
                        }
                        $text = $res['content'];
                    } else {
                        $text = $res['content'];
                    }
                }
                $this->pages->upsert($siteId, $url, $proto, $status, $title, $text, $media, null, null);
                usleep($delayMs * 1000);
            } else {
                $this->queue->markErrorOrRetry((int)$job['id'], 'Unsupported scheme', (int)$global['retry_limit'], (int)$global['retry_backoff_ms']);
                return true;
            }
            $this->queue->markDone((int)$job['id']);
        } catch (\Throwable $e) {
            $this->queue->markErrorOrRetry((int)$job['id'], $e->getMessage(), (int)$global['retry_limit'], (int)$global['retry_backoff_ms']);
        }
        return true;
    }
}
