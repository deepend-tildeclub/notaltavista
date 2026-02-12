<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_require();
$pdo = db();
$rows = $pdo->query("SELECT p.*, s.url AS site_url FROM crawler_pages p JOIN crawler_sites s ON s.id=p.site_id ORDER BY p.fetched_at DESC LIMIT 200")->fetchAll();
?>
<div class="card">
  <h2>Pages (latest 200)</h2>
  <table>
    <tr><th>ID</th><th>Site</th><th>URL</th><th>Protocol</th><th>Status</th><th>Title</th><th>Media</th><th>Fetched</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= h($r['site_url']) ?></td>
      <td><?= h($r['url']) ?></td>
      <td><?= h($r['protocol']) ?></td>
      <td><?= (int)$r['http_status'] ?></td>
      <td><?= h((string)($r['title'] ?? '')) ?></td>
      <td><?= h((string)($r['media_type'] ?? '')) ?></td>
      <td><?= h((string)$r['fetched_at']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
</main></body></html>
