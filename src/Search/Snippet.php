<?php
declare(strict_types=1);
namespace App\Search;

final class Snippet
{
    public static function make(?string $text, string $query, int $max = 220): string
    {
        if (!$text) return '';
        $text = strip_tags($text);
        $text = preg_replace('/\s+/', ' ', $text);
        if ($text === '') return '';

        $q = trim($query);
        if ($q === '') {
            return mb_substr($text, 0, $max) . (mb_strlen($text) > $max ? '…' : '');
        }

        $pos = stripos($text, $q);
        if ($pos === false) {
            return mb_substr($text, 0, $max) . (mb_strlen($text) > $max ? '…' : '');
        }
        $start = max(0, $pos - (int)($max/3));
        $snip = mb_substr($text, $start, $max);
        if ($start > 0) $snip = '…' . $snip;
        if ($start + $max < mb_strlen($text)) $snip .= '…';
        return $snip;
    }
}
