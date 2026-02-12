<?php
require 'db.php';

define('CRAWL_DELAY', 2);
define('DEBUG', true);
define('MAX_TEXT_LENGTH', 10000);
define('QUEUE_LIMIT', 1000);
define('FETCH_TIMEOUT', 2);

function log_message($message) {
    if (DEBUG) {
        file_put_contents('status.txt', $message . "\n", FILE_APPEND);
    }
}

function get_robots_txt($url) {
    $parsed_url = parse_url($url);
    $robots_url = 'https://' . $parsed_url['host'] . '/robots.txt';
    $robots_txt = @file_get_contents($robots_url);
    return $robots_txt ?: '';
}

function parse_robots_txt($robots_txt) {
    $rules = [];
    $user_agent = '*';
    $lines = explode("\n", $robots_txt);

    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }
        if (stripos($line, 'User-agent:') === 0) {
            $user_agent = trim(substr($line, 11));
        }
        if (stripos($line, 'Disallow:') === 0) {
            $path = trim(substr($line, 9));
            $rules[$user_agent][] = $path;
        }
    }
    return $rules;
}

function is_allowed_by_robots($url, $rules, $user_agent = 'Altavista/1.0') {
    $parsed_url = parse_url($url);
    $path = $parsed_url['path'] ?? '/';

    foreach ($rules as $agent => $paths) {
        if ($agent === '*' || stripos($user_agent, $agent) !== false) {
            foreach ($paths as $disallow_path) {
                if ($disallow_path === '/' || strpos($path, $disallow_path) === 0) {
                    return false;
                }
            }
        }
    }
    return true;
}

function get_visible_text($node) {
    if ($node->nodeType == XML_TEXT_NODE) {
        return trim($node->wholeText);
    }

    if ($node->nodeType == XML_ELEMENT_NODE && !in_array($node->tagName, ['script', 'style', 'noscript'])) {
        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= get_visible_text($child) . ' ';
        }
        return trim($text);
    }
    return '';
}

function clean_text($text) {
    $text = preg_replace('/[^\x20-\x7E]/', ' ', $text);       // remove non-printables
    $text = preg_replace('/[^a-zA-Z0-9\s]+/', ' ', $text);    // remove special chars
    $text = preg_replace('/\s+/', ' ', $text);                // collapse spaces
    return trim($text);
}

function get_english_text($text) {
    $sentences = explode('.', $text);
    $english_sentences = array_filter($sentences, function($sentence) {
        $clean_sentence = clean_text($sentence);
        return preg_match('/[a-zA-Z]/', $clean_sentence) && strlen($clean_sentence) > 10;
    });

    $description = implode('. ', array_slice($english_sentences, 0, 2)) . '.';
    if (strlen($description) > 160) {
        $description = substr($description, 0, 160);
        $last_period_pos = strrpos($description, '.');
        if ($last_period_pos !== false) {
            $description = substr($description, 0, $last_period_pos + 1);
        } else {
            $description = rtrim($description) . '...';
        }
    }
    return $description;
}

function should_stop() {
    return trim(file_get_contents('stop.txt')) === '1';
}

function is_valid_extension($url) {
    $path = parse_url($url, PHP_URL_PATH);
    $extension = pathinfo($path, PATHINFO_EXTENSION);
    $valid_extensions = ['', 'html', 'htm', 'php', 'zip', 'tar', 'gz', 'rar', '7z', 'iso', 'bin', 'exe'];
    return in_array(strtolower($extension), $valid_extensions);
}

function normalize_url($url) {
    $parsed_url = parse_url($url);
    if (!isset($parsed_url['path']) || $parsed_url['path'] === '') {
        $url .= '/';
    }
    // Force HTTPS if it's HTTP
    if (strpos($url, 'http://') === 0) {
        $url = preg_replace('/^http:/i', 'https:', $url);
    }
    return $url;
}

function is_same_domain($base_domain, $url) {
    $parsed_url = parse_url($url);
    if (!isset($parsed_url['host'])) {
        return false;
    }
    $host = $parsed_url['host'];
    return substr($host, -strlen($base_domain)) === $base_domain;
}

function resolve_url($base, $relative) {
    if (parse_url($relative, PHP_URL_SCHEME) != '') return $relative;
    if (substr($relative, 0, 2) == '//') {
        return parse_url($base, PHP_URL_SCHEME) . ':' . $relative;
    }
    $base = parse_url($base);
    if (substr($relative, 0, 1) == '/') {
        $path = $relative;
    } else {
        $path = preg_replace('#/[^/]*$#', '', $base['path']) . '/' . $relative;
    }
    $path = preg_replace('#(/\.?/)#', '/', $path);
    while (preg_match('#/(?!\.\.)[^/]+/\.\./#', $path)) {
        $path = preg_replace('#/(?!\.\.)[^/]+/\.\./#', '/', $path);
    }
    return $base['scheme'] . '://' . $base['host'] . $path;
}

function fetch_page($url, $user_agent) {
    if (strpos($url, 'gopher://') === 0) {
        return fetch_gopher_page($url);
    } elseif (strpos($url, 'ftp://') === 0) {
        return fetch_ftp_page($url);
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, $user_agent);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, FETCH_TIMEOUT);
    curl_setopt($ch, CURLOPT_TIMEOUT, FETCH_TIMEOUT);
    $output = curl_exec($ch);
    if ($output === false) {
        $error = curl_error($ch);
        log_message("cURL error fetching $url: $error");
        return false;
    }
    curl_close($ch);
    return $output;
}

function fetch_gopher_page($url) {
    $parsed_url = parse_url($url);
    $host = $parsed_url['host'];
    $port = $parsed_url['port'] ?? 70;
    $path = $parsed_url['path'] ?? '';

    $fp = fsockopen($host, $port, $errno, $errstr, FETCH_TIMEOUT);
    if (!$fp) {
        log_message("Error connecting to gopher://$host:$port$path: $errstr ($errno)");
        return false;
    }
    fwrite($fp, $path . "\r\n");
    stream_set_timeout($fp, FETCH_TIMEOUT);
    $response = stream_get_contents($fp);
    fclose($fp);

    if ($response === false) {
        log_message("Error reading from gopher://$host:$port$path");
        return false;
    }
    return $response;
}

function fetch_ftp_page($url) {
    $parsed_url = parse_url($url);
    $host = $parsed_url['host'];
    $port = $parsed_url['port'] ?? 21;
    $user = $parsed_url['user'] ?? 'anonymous';
    $pass = $parsed_url['pass'] ?? '';
    $path = $parsed_url['path'] ?? '/';

    log_message("Connecting to FTP server: $host:$port");
    $conn_id = ftp_connect($host, $port, FETCH_TIMEOUT);
    if (!$conn_id) {
        log_message("Error connecting to ftp://$host:$port$path");
        return false;
    }
    log_message("Logging in to FTP server: $user@$host");
    $login_result = ftp_login($conn_id, $user, $pass);
    if (!$login_result) {
        log_message("Error logging in to ftp://$host:$port$path");
        ftp_close($conn_id);
        return false;
    }
    log_message("Setting passive mode");
    if (!ftp_pasv($conn_id, true)) {
        log_message("Error setting passive mode on ftp://$host:$port$path");
        ftp_close($conn_id);
        return false;
    }
    log_message("Listing directory: $path");
    $contents = ftp_rawlist($conn_id, $path);
    if ($contents === false) {
        log_message("Error listing ftp://$host:$port$path");
        ftp_close($conn_id);
        return false;
    }
    log_message("Successfully listed directory: $path");
    ftp_close($conn_id);
    return implode("\n", $contents);
}

function is_forum_url($url) {
    $patterns = [
        '/forum/', '/viewtopic/', '/thread/', '/topic/', '/board/', '/showthread/', '/forumdisplay/'
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url)) {
            return true;
        }
    }
    return false;
}

function parse_gopher_menu($gopher_data) {
    $lines = explode("\n", $gopher_data);
    $links = [];
    foreach ($lines as $line) {
        $parts = explode("\t", $line);
        if (count($parts) < 4) {
            continue;
        }
        $type = $parts[0][0];
        $display_text = substr($parts[0], 1);
        $selector = $parts[1];
        $host = $parts[2];
        $port = $parts[3];
        $url = "gopher://$host:$port$selector";
        $links[] = ['url' => $url, 'text' => $display_text];
    }
    return $links;
}

// New helper function to gather informational lines (type 'i')
function parse_gopher_info($gopher_data) {
    $lines = explode("\n", $gopher_data);
    $infoLines = [];
    foreach ($lines as $line) {
        $line = rtrim($line, "\r");
        if (strlen($line) > 1 && $line[0] === 'i') {
            // Skip the first character ('i'), the rest is info text
            $infoLines[] = substr($line, 1);
        }
    }
    return implode("\n", $infoLines);
}

function crawl_page($url, $pdo, $domain, $rules, $user_agent = 'MyCrawler/1.0') {
    static $visited = [];
    static $queue = [];

    $url = normalize_url($url);
    if (isset($visited[$url]) || should_stop()) {
        log_message("Already visited or should stop: $url");
        return;
    }
    $visited[$url] = true;

    if (!is_allowed_by_robots($url, $rules, $user_agent)) {
        log_message("Skipping $url due to robots.txt restrictions.");
        return;
    }
    if (is_forum_url($url)) {
        log_message("Skipping $url as it appears to be a forum.");
        return;
    }

    log_message("Crawling $url...");
    $html = fetch_page($url, $user_agent);
    if ($html === false || strlen($html) == 0) {
        log_message("Failed to retrieve or empty content for $url");
        return;
    }
    log_message("HTML content length for $url: " . strlen($html));
    $html = substr($html, 0, MAX_TEXT_LENGTH);

    if (strpos($url, 'gopher://') === 0) {
        // Gather info lines for a more accurate description
        $title = $url;
        $infoText = parse_gopher_info($html);
        $meta_description = !empty($infoText) ? get_english_text($infoText) : get_english_text($html);
        $content = $html;

        // Parse Gopher menu items for links
        $links = parse_gopher_menu($html);
        foreach ($links as $link) {
            $resolved_url = $link['url'];
            log_message("Found Gopher link: {$link['text']} => $resolved_url");
            if (is_same_domain($domain, $resolved_url) && !isset($visited[$resolved_url]) && is_valid_extension($resolved_url)) {
                if (count($queue) < QUEUE_LIMIT) {
                    $queue[] = $resolved_url;
                } else {
                    log_message("Queue limit reached, stopping link additions.");
                    break;
                }
            }
        }
    } elseif (strpos($url, 'ftp://') === 0) {
        $title = $url;
        $meta_description = get_english_text($html);
        $content = $html;
        $lines = explode("\n", $html);
        foreach ($lines as $line) {
            if (preg_match('/^.*\s+(\S+)$/', $line, $matches)) {
                $file_url = $url . '/' . $matches[1];
                log_message("Found FTP link: $file_url");
                if (is_valid_extension($file_url)) {
                    if (count($queue) < QUEUE_LIMIT) {
                        $queue[] = $file_url;
                    } else {
                        log_message("Queue limit reached, stopping link additions.");
                        break;
                    }
                }
            }
        }
    } else {
        $dom = new DOMDocument();
        @$dom->loadHTML($html);

        $title = $dom->getElementsByTagName('title')->item(0)->textContent ?? $url;
        $meta_description = '';
        $metas = $dom->getElementsByTagName('meta');
        foreach ($metas as $meta) {
            if ($meta->getAttribute('name') == 'description') {
                $meta_description = $meta->getAttribute('content');
                break;
            }
        }
        if (empty($meta_description)) {
            $body = $dom->getElementsByTagName('body')->item(0);
            if ($body) {
                $visible_text = get_visible_text($body);
                $visible_text = substr($visible_text, 0, MAX_TEXT_LENGTH);
                $meta_description = get_english_text($visible_text);
            }
        }
        $meta_description = clean_text($meta_description);
        if (strlen($meta_description) < 10 && strlen($title) < 10) {
            log_message("Skipping $url due to minimal content.");
            return;
        }
        $content = strip_tags($html);

        $anchors = $dom->getElementsByTagName('a');
        foreach ($anchors as $anchor) {
            $href = $anchor->getAttribute('href');
            $resolved_url = resolve_url($url, $href);
            $resolved_url = normalize_url($resolved_url);
            log_message("Found link: $href => $resolved_url");
            if (is_same_domain($domain, $resolved_url) && !isset($visited[$resolved_url]) && is_valid_extension($resolved_url)) {
                if (count($queue) < QUEUE_LIMIT) {
                    $queue[] = $resolved_url;
                } else {
                    log_message("Queue limit reached, stopping link additions.");
                    break;
                }
            }
        }
    }

    // Insert or update in DB
    $stmt = $pdo->prepare("
        INSERT INTO pages (url, title, meta_description, content)
        VALUES (:url, :title, :meta_description, :content)
        ON DUPLICATE KEY UPDATE
        title = VALUES(title),
        meta_description = VALUES(meta_description),
        content = VALUES(content),
        last_crawled = CURRENT_TIMESTAMP
    ");
    try {
        $stmt->execute([
            'url' => $url,
            'title' => $title,
            'meta_description' => $meta_description,
            'content' => $content
        ]);
        log_message("Processed $url with title: $title");
    } catch (PDOException $e) {
        log_message("Database error while processing $url: " . $e->getMessage());
    }

    while ($next_url = array_shift($queue)) {
        if (should_stop()) {
            log_message("Crawling stopped.");
            return;
        }
        sleep(CRAWL_DELAY);
        crawl_page($next_url, $pdo, $domain, $rules, $user_agent);
    }

    if (!empty($queue)) {
        log_message("Clearing queue and continuing crawl.");
        $queue = [];
        crawl_page($url, $pdo, $domain, $rules, $user_agent);
    }
}

if (isset($argv[1])) {
    $url = $argv[1];
    $parsed_url = parse_url($url);
    $domain = $parsed_url['host'];
    $robots_txt = get_robots_txt($url);
    $rules = parse_robots_txt($robots_txt);

    log_message("<h2>Crawling started for $url</h2>");
    crawl_page($url, $pdo, $domain, $rules);
    log_message("<h2>Crawling completed.</h2>");
}
?>
