#!/usr/bin/env php
<?php
/**
 * normalize_php_headers.php
 * - Removes UTF-8 BOM and leading whitespace before '<?php'
 * - Ensures 'declare(strict_types=1);' is the first statement (for non-shebang files)
 * - Deduplicates any existing declare() occurrences
 * - Leaves CLI files with shebang alone regarding declare()
 *
 * Usage: php tools/normalize_php_headers.php [paths...]
 * If no paths provided, scans ./src ./admin ./bootstrap ./bin ./addurl.php
 */
declare(strict_types=1);

$inputs = array_slice($argv, 1);
if (!$inputs) {
    $inputs = ['src', 'admin', 'bootstrap', 'bin', 'addurl.php'];
}

function iterFiles($path): array {
    $files = [];
    if (is_file($path)) {
        if (str_ends_with(strtolower($path), '.php')) $files[] = $path;
    } elseif (is_dir($path)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (strtolower($f->getExtension()) === 'php') $files[] = $f->getPathname();
        }
    }
    return $files;
}

function normalizeFile(string $file): ?string {
    $data = file_get_contents($file);
    if ($data === false) return null;
    $orig = $data;

    // strip BOM
    if (substr($data, 0, 3) === "\xEF\xBB\xBF") {
        $data = substr($data, 3);
    }

    $hasShebang = str_starts_with($data, "#!");
    $shebang = "";
    if ($hasShebang) {
        $pos = strpos($data, "\n");
        if ($pos !== false) {
            $shebang = substr($data, 0, $pos+1);
            $data = substr($data, $pos+1);
        } else {
            // single line shebang-only file? leave it
            return null;
        }
    }

    // cut to first <?php
    $idx = strpos($data, "<?php");
    if ($idx === false) {
        // not a pure PHP file; skip
        return null;
    }
    $data = ltrim(substr($data, $idx)); // remove leading whitespace before <?php

    // Ensure declare(strict_types=1); is first for non-shebang files
    $body = substr($data, 5); // after '<?php'
    // Remove ALL declare(strict_types=1); occurrences
    $body = preg_replace('~^\s*declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;\s*~mi', '', $body);
    if (!$hasShebang) {
        $data = "<?php\n" . "declare(strict_types=1);\n" . ltrim($body);
    } else {
        // for shebang files, do not enforce declare at top (keeps CLI safe)
        $data = "<?php\n" . ltrim($body);
    }

    if ($shebang !== "") {
        $data = $shebang . $data;
    }

    if ($data !== $orig) {
        file_put_contents($file, $data);
        return $file;
    }
    return null;
}

$changed = [];
foreach ($inputs as $in) {
    foreach (iterFiles($in) as $f) {
        $c = normalizeFile($f);
        if ($c) $changed[] = $c;
    }
}

echo "Normalized " . count($changed) . " file(s).\n";
foreach ($changed as $c) echo $c, "\n";
