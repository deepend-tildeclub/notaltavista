<?php
declare(strict_types=1);
namespace App\Crawler\Robots;

use App\Crawler\Http\HttpClient;

final class RobotsTxt
{
    private HttpClient $http;
    private array $cache = [];

    public function __construct(HttpClient $http)
    {
        $this->http = $http;
    }

    public function allowed(string $userAgent, string $url): bool
    {
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return true;
        if (($parts['scheme'] ?? '') !== 'http' && ($parts['scheme'] ?? '') !== 'https') return true;
        $key = strtolower("{$parts['scheme']}://{$parts['host']}" . (isset($parts['port'])? ':' . $parts['port'] : ''));
        if (!isset($this->cache[$key])) {
            $robotsUrl = $key . '/robots.txt';
            $res = $this->http->get($robotsUrl);
            $this->cache[$key] = $res['status'] === 200 ? $this->parse($res['body']) : [];
        }
        $path = $parts['path'] ?? '/';
        $rules = $this->cache[$key][$this->matchAgent($userAgent, $this->cache[$key])] ?? [];
        foreach ($rules as $rule) {
            if (str_starts_with($path, $rule['path'])) {
                return $rule['type'] === 'allow';
            }
        }
        return true;
    }

    private function parse(string $txt): array
    {
        $groups = [];
        $current = ['*'];
        foreach (preg_split('~\r?\n~', $txt) as $line) {
            $line = trim(preg_replace('~#.*$~', '', $line));
            if ($line === '') continue;
            if (stripos($line, 'User-agent:') === 0) {
                $ua = trim(substr($line, strlen('User-agent:')));
                $current = [$ua];
                $groups[$ua] ??= [];
            } elseif (stripos($line, 'Disallow:') === 0) {
                $p = trim(substr($line, strlen('Disallow:')));
                foreach ($current as $ua) {
                    $groups[$ua][] = ['type' => 'disallow', 'path' => $p === '' ? '' : $p];
                }
            } elseif (stripos($line, 'Allow:') === 0) {
                $p = trim(substr($line, strlen('Allow:')));
                foreach ($current as $ua) {
                    $groups[$ua][] = ['type' => 'allow', 'path' => $p];
                }
            }
        }
        // sort rules: longer path first
        foreach ($groups as &$rules) {
            usort($rules, fn($a,$b) => strlen($b['path']) <=> strlen($a['path']));
        }
        return $groups;
    }

    private function matchAgent(string $ua, array $groups): string
    {
        $ua = strtolower($ua);
        $best = '*';
        foreach (array_keys($groups) as $g) {
            if ($g === '*') continue;
            if (stripos($ua, strtolower($g)) !== false) { $best = $g; break; }
        }
        return $best;
    }
}
