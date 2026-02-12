<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_require();

use App\Crawler\Storage\Repositories\{SiteRepository, QueueRepository};

$siteRepo = new SiteRepository(db());
$qRepo = new QueueRepository(db());
$msg = null; $err = null;

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], $csrf)) {
        $err = 'Invalid CSRF token.';
    } else {
        if (isset($_POST['add_site'])) {
            $url = trim($_POST['url'] ?? '');
            if ($url !== '') {
                $sid = $siteRepo->create($url, (int)$_SESSION['admin_user']['id']);
                $qRepo->enqueue($sid, $url, 0);
                $msg = 'Site added and seeded into queue.';
            }
        } elseif (isset($_POST['save_site'])) {
            $id = (int)$_POST['id'];
            $siteRepo->updateSettings($id, [
                'status' => in_array($_POST['status'] ?? 'active', ['active','paused']) ? $_POST['status'] : 'active',
                'max_depth' => (int)($_POST['max_depth'] ?? 0),
                'per_host_delay_ms' => (int)($_POST['per_host_delay_ms'] ?? 0),
                'user_agent' => trim($_POST['user_agent'] ?? ''),
                'obey_robots' => isset($_POST['obey_robots']) ? 1 : 0,
                'max_pages' => (int)($_POST['max_pages'] ?? 0),
                'allowed_mime_prefixes' => trim($_POST['allowed_mime_prefixes'] ?? ''),
                'scope_same_host' => isset($_POST['scope_same_host']) ? 1 : 0,
                'include_regex' => trim($_POST['include_regex'] ?? ''),
                'exclude_regex' => trim($_POST['exclude_regex'] ?? ''),
            ]);
            $msg = 'Site settings saved.';
        } elseif (isset($_POST['delete_site'])) {
            $id = (int)$_POST['id'];
            $siteRepo->delete($id);
            $msg = "Site #{$id} deleted.";
        }
    }
}

$sites = $siteRepo->all();
?>
<div class="card">
  <h2>Sites</h2>
  <?php if ($msg): ?><div class="alert alert-ok"><?=h($msg)?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?=h($err)?></div><?php endif; ?>

  <form method="post" style="margin-bottom:16px;">
    <input type="hidden" name="add_site" value="1">
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
    <label>New site URL (http/https or gopher)</label>
    <input type="text" name="url" placeholder="https://example.org/ or gopher://server:70/1">
    <div style="margin-top:8px;"><button type="submit">Add Site</button></div>
  </form>

  <?php foreach ($sites as $s): ?>
    <form method="post" class="card">
      <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
      <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
      <h3 style="margin-top:0;">Edit Site #<?= (int)$s['id'] ?> — <?= h($s['url']) ?></h3>

      <label>Status</label>
      <select name="status">
        <option value="active" <?=($s['status']==='active'?'selected':'')?>>active</option>
        <option value="paused" <?=($s['status']==='paused'?'selected':'')?>>paused</option>
      </select>

      <label>User Agent (blank = global)</label>
      <input type="text" name="user_agent" value="<?= h((string)($s['user_agent'] ?? '')) ?>">

      <label>Max Depth (0 = global default)</label>
      <input type="text" name="max_depth" value="<?= (int)($s['max_depth'] ?? 0) ?>">

      <label>Per-host Delay (ms, 0 = global default)</label>
      <input type="text" name="per_host_delay_ms" value="<?= (int)($s['per_host_delay_ms'] ?? 0) ?>">

      <label>Obey robots.txt</label>
      <input type="checkbox" name="obey_robots" <?= ((int)($s['obey_robots'] ?? 1)===1?'checked':'') ?>>

      <label>Max Pages (0 = unlimited)</label>
      <input type="text" name="max_pages" value="<?= (int)($s['max_pages'] ?? 0) ?>">

      <label>Allowed MIME prefixes (blank = global)</label>
      <input type="text" name="allowed_mime_prefixes" value="<?= h((string)($s['allowed_mime_prefixes'] ?? '')) ?>">

      <label>Scope: Same Host Only</label>
      <input type="checkbox" name="scope_same_host" <?= ((int)($s['scope_same_host'] ?? 1)===1?'checked':'') ?>>

      <label>Include Regex (optional)</label>
      <input type="text" name="include_regex" value="<?= h((string)($s['include_regex'] ?? '')) ?>">

      <label>Exclude Regex (optional)</label>
      <input type="text" name="exclude_regex" value="<?= h((string)($s['exclude_regex'] ?? '')) ?>">

      <div style="margin-top:8px;">
        <button type="submit" name="save_site" value="1" class="btn">Save</button>
        <button type="submit" name="delete_site" value="1" class="btn" onclick="return confirm('Delete this site? This also removes its queued jobs and pages.');">Delete</button>
      </div>
    </form>
  <?php endforeach; ?>
</div>
</main></body></html>
