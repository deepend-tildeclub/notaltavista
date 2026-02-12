<?php
declare(strict_types=1);
namespace App\Crawler\Parse;

final class GopherParser
{
    /**
     * Parse a gopher directory (type 1) into list of item arrays.
     * Each line: <type><display>\t<selector>\t<host>\t<port>
     */
    public function parseDirectory(string $content): array
    {
        $items = [];
        foreach (preg_split('~\r?\n~', $content) as $line) {
            if ($line === '.' || $line === '') continue;
            $type = substr($line, 0, 1);
            $rest = substr($line, 1);
            $parts = explode("\t", $rest);
            if (count($parts) < 4) continue;
            [$display, $selector, $host, $port] = $parts;
            $items[] = [
                'type' => $type,
                'display' => $display,
                'selector' => $selector,
                'host' => $host,
                'port' => (int)$port,
            ];
        }
        return $items;
    }
}
