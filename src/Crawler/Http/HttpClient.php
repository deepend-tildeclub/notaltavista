<?php
declare(strict_types=1);
namespace App\Crawler\Http;

final class HttpClient
{
    private string $ua;
    private int $timeout;
    public function __construct(string $userAgent = 'notav-crawler/1.0', int $timeout = 15)
    {
        $this->ua = $userAgent;
        $this->timeout = $timeout;
    }

    public function get(string $url, array $headers = []): array
    {
        $ch = curl_init($url);
        $headerList = [];
        foreach ($headers as $k => $v) {
            $headerList[] = $k . ': ' . $v;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_USERAGENT => $this->ua,
            CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => $headerList,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return ['status' => 0, 'headers' => [], 'body' => '', 'error' => $err];
        }
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headersRaw = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize);
        curl_close($ch);

        $headersOut = [];
        foreach (preg_split('/\r?\n/', trim($headersRaw)) as $line) {
            if (strpos($line, ':') !== false) {
                [$k, $v] = explode(':', $line, 2);
                $headersOut[strtolower(trim($k))] = trim($v);
            }
        }
        return ['status' => $status, 'headers' => $headersOut, 'body' => $body, 'error' => null];
    }
}
