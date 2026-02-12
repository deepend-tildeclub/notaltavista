<?php
declare(strict_types=1);
namespace App\Crawler\Parse;

final class HtmlParser
{
    public function extractTitle(string $html): ?string
    {
        if (!preg_match('~<title[^>]*>(.*?)</title>~is', $html, $m)) return null;
        $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $title !== '' ? $title : null;
    }

    public function extractLinks(string $baseUrl, string $html): array
    {
        $links = [];
        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//a[@href]') as $a) {
            /** @var \DOMElement $a */
            $href = $a->getAttribute('href');
            $links[] = $href;
        }
        return $links;
    }

    public function textContent(string $html): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        return trim($dom->textContent ?? '');
    }
}
