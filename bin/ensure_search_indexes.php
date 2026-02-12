<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';

$pdo = db();

// Ensure columns are correct types to allow FULLTEXT
$pdo->exec("ALTER TABLE crawler_pages
  MODIFY COLUMN title TEXT NULL,
  MODIFY COLUMN content_text LONGTEXT NULL,
  MODIFY COLUMN media_type VARCHAR(255) NULL,
  MODIFY COLUMN http_status INT NOT NULL DEFAULT 0");

$idxName = 'ft_cp_title_text';

// Check if index exists
$sql = "SELECT COUNT(*) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'crawler_pages' AND INDEX_NAME = :idx";
$st = $pdo->prepare($sql);
$st->execute([':idx' => $idxName]);
$exists = (int)$st->fetchColumn() > 0;

if (!$exists) {
    echo "Creating FULLTEXT index {$idxName} on crawler_pages(title, content_text)...\n";
    $pdo->exec("CREATE FULLTEXT INDEX {$idxName} ON crawler_pages(title, content_text)");
} else {
    echo "FULLTEXT index {$idxName} already exists.\n";
}

echo "OK.\n";
