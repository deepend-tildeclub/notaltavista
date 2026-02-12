<?php
declare(strict_types=1);
namespace App\Search;

final class QueryParser
{
    public function parse(string $q): array
    {
        $q = trim($q);
        $site = null;
        $type = null; // 'html'|'text'|null

        $tokens = preg_split('/\s+/', $q);
        $terms = [];
        foreach ($tokens as $tok) {
            if (stripos($tok, 'site:') === 0) {
                $site = substr($tok, 5);
                continue;
            }
            if (stripos($tok, 'type:') === 0) {
                $type = strtolower(substr($tok, 5));
                continue;
            }
            $terms[] = $tok;
        }
        $clean = trim(implode(' ', $terms));
        return ['q' => $clean, 'site' => $site, 'type' => $type];
    }
}
