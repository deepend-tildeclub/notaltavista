<?php
declare(strict_types=1);
namespace App\Crawler\Support;

final class Url
{
    public static function normalize(string $base, string $href): ?string
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '#') || preg_match('~^javascript:~i', $href)) {
            return null;
        }
        // Absolute
        if (preg_match('~^https?://~i', $href) || preg_match('~^gopher://~i', $href)) {
            return self::sanitize($href);
        }
        // Protocol-relative
        if (str_starts_with($href, '//')) {
            $scheme = parse_url($base, PHP_URL_SCHEME) ?: 'http';
            return self::sanitize($scheme . ':' . $href);
        }
        // Relative
        $parts = parse_url($base);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }
        $scheme = $parts['scheme'];
        $host = $parts['host'];
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = $parts['path'] ?? '/';
        if (!str_starts_with($href, '/')) {
            // resolve against directory
            $dir = preg_replace('~/[^/]*$~', '/', $path);
            $href = $dir . $href;
        }
        // Collapse ../ and ./
        $segments = [];
        foreach (explode('/', $href) as $seg) {
            if ($seg === '' || $seg === '.') continue;
            if ($seg === '..') { array_pop($segments); continue; }
            $segments[] = $seg;
        }
        $normPath = '/' . implode('/', $segments);
        return self::sanitize("{$scheme}://{$host}{$port}{$normPath}");
    }

    public static function sameHost(string $a, string $b): bool
    {
        $ha = strtolower(parse_url($a, PHP_URL_HOST) ?? '');
        $hb = strtolower(parse_url($b, PHP_URL_HOST) ?? '');
        return $ha !== '' && $ha === $hb;
    }

    private static function sanitize(string $url): string
    {
        // strip fragments
        $u = preg_replace('~#.*$~', '', $url);
        // normalize percent-encoding for spaces etc.
        return preg_replace_callback('~%[0-9a-fA-F]{2}~', fn($m) => strtoupper($m[0]), $u);
    }
}
