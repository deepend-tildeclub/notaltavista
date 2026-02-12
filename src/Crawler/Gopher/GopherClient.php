<?php
declare(strict_types=1);
namespace App\Crawler\Gopher;

/**
 * Minimal Gopher client (types 0 and 1).
 * URL format: gopher://host[:port]/[type][selector]
 */
final class GopherClient
{
    public function fetch(string $url): array
    {
        $parts = parse_url($url);
        if (!$parts || ($parts['scheme'] ?? '') !== 'gopher') {
            return ['status' => 0, 'content' => '', 'type' => null, 'error' => 'Invalid gopher URL'];
        }
        $host = $parts['host'] ?? '';
        $port = (int)($parts['port'] ?? 70);
        $path = ltrim($parts['path'] ?? '', '/');
        $type = $path !== '' ? substr($path, 0, 1) : '1';
        $selector = $path !== '' ? substr($path, 1) : '';

        $fp = @fsockopen($host, $port, $errno, $errstr, 10);
        if (!$fp) {
            return ['status' => 0, 'content' => '', 'type' => null, 'error' => $errstr];
        }
        stream_set_timeout($fp, 15);
        fwrite($fp, $selector . "\r\n");
        $data = stream_get_contents($fp);
        fclose($fp);
        if ($data === false) {
            return ['status' => 0, 'content' => '', 'type' => null, 'error' => 'No data'];
        }
        return ['status' => 200, 'content' => $data, 'type' => $type, 'error' => null];
    }
}
