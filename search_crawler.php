<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap/app.php';

use App\Search\{SearchRepository, QueryParser, Snippet};

$qRaw = (string)($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));

$parser = new QueryParser();
$parsed = $parser->parse($qRaw);
$q = $parsed['q'];
$site = $parsed['site'];
$type = $parsed['type'];

$repo = new SearchRepository(db());
$res = $repo->search($q, $page, 10, $site, $type);
$rows = $res['rows'];
$total = $res['total'];
$pages = max(1, (int)ceil($total / $res['per_page']));

function h($s){return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 3.2//EN">
<html>
<head>
  <title>AltaVista Search</title>
</head>
<body bgcolor="#FFFFFF" text="#103163" link="#0000ee" vlink="#551a8b" alink="#ff0000">
<center>
  <form method="get" action="/search_crawler.php">
    <input type="text" name="q" size="50" value="<?= h($qRaw) ?>">
    <input type="submit" value="Search">
    <br><font face="arial, helvetica" size="-2">Use operators: <code>site:example.com</code>, <code>type:html|text</code></font>
  </form>

  <table width="640" border="0" cellpadding="4" cellspacing="0">
    <tr><td align="left">
      <font face="arial, helvetica" size="-1">
        <?= (int)$total ?> results<?= $q !== '' ? (' for <b>' . h($q) . '</b>') : '' ?>
        <?php if ($site): ?> on site: <?= h($site) ?><?php endif; ?>
      </font>
    </td></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td>
        <font face="arial, helvetica"><a href="<?= h($r['url']) ?>"><b><?= h($r['title'] ?: $r['url']) ?></b></a></font><br>
        <font face="arial, helvetica" size="-1"><?= h(Snippet::make((string)($r['content_text'] ?? ''), $q)) ?></font><br>
        <font face="arial, helvetica" size="-2" color="#008000"><?= h($r['url']) ?></font>
        <font face="arial, helvetica" size="-2"> — <?= h((string)($r['media_type'] ?? '')) ?> — <?= h((string)($r['fetched_at'] ?? '')) ?></font>
      </td></tr>
      <tr><td><img src="av/gifs/dotblue.gif" width="640" height="1" border="0"></td></tr>
    <?php endforeach; ?>
  </table>

  <div>
    <?php if ($pages > 1): ?>
      <font face="arial, helvetica" size="-1">
      <?php for ($p=1; $p<=$pages && $p<=20; $p++): ?>
        <?php if ($p === $page): ?>
          <b>[<?= $p ?>]</b>
        <?php else: ?>
          <a href="/search_crawler.php?q=<?= urlencode($qRaw) ?>&page=<?= $p ?>">[<?= $p ?>]</a>
        <?php endif; ?>
      <?php endfor; ?>
      </font>
    <?php endif; ?>
  </div>
</center>
</body>
</html>
