<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_require();

use App\Crawler\Storage\Repositories\SettingsRepository;

$repo = new SettingsRepository(db());
$msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'default_user_agent' => trim($_POST['default_user_agent'] ?? ''),
        'default_max_depth' => (int)($_POST['default_max_depth'] ?? 2),
        'default_per_host_delay_ms' => (int)($_POST['default_per_host_delay_ms'] ?? 500),
        'obey_robots' => isset($_POST['obey_robots']) ? 1 : 0,
        'max_pages_per_site' => (int)($_POST['max_pages_per_site'] ?? 0),
        'retry_limit' => (int)($_POST['retry_limit'] ?? 1),
        'retry_backoff_ms' => (int)($_POST['retry_backoff_ms'] ?? 2000),
        'allowed_mime_prefixes' => trim($_POST['allowed_mime_prefixes'] ?? 'text/html,text/plain'),
        'allow_http' => isset($_POST['allow_http']) ? 1 : 0,
        'allow_https' => isset($_POST['allow_https']) ? 1 : 0,
        'allow_gopher' => isset($_POST['allow_gopher']) ? 1 : 0,
        'recrawl_enabled' => isset($_POST['recrawl_enabled']) ? 1 : 0,
        'recrawl_interval_hours' => (int)($_POST['recrawl_interval_hours'] ?? 168),
    ];
    $repo->save($data);
    $msg = 'Settings saved.';
}

$cfg = $repo->get();
?>
<div class="card">
  <h2>Global Crawler Settings</h2>
  <?php if ($msg): ?><div class="alert alert-ok"><?=h($msg)?></div><?php endif; ?>
  <form method="post">
    <label>User Agent</label>
    <input type="text" name="default_user_agent" value="<?=h($cfg['default_user_agent'])?>">

    <label>Default Max Depth</label>
    <input type="text" name="default_max_depth" value="<?=(int)$cfg['default_max_depth']?>">

    <label>Per-host Delay (ms)</label>
    <input type="text" name="default_per_host_delay_ms" value="<?=(int)$cfg['default_per_host_delay_ms']?>">

    <label>Obey robots.txt</label>
    <input type="checkbox" name="obey_robots" <?=((int)$cfg['obey_robots']===1?'checked':'')?>>
    <label>Max Pages per Site (0 = unlimited)</label>
    <input type="text" name="max_pages_per_site" value="<?=(int)$cfg['max_pages_per_site']?>">

    <label>Retry Limit</label>
    <input type="text" name="retry_limit" value="<?=(int)$cfg['retry_limit']?>">
    <label>Retry Backoff (ms)</label>
    <input type="text" name="retry_backoff_ms" value="<?=(int)$cfg['retry_backoff_ms']?>">

    <label>Allowed MIME prefixes (comma-separated)</label>
    <input type="text" name="allowed_mime_prefixes" value="<?=h($cfg['allowed_mime_prefixes'])?>">

    <div style="margin:10px 0;">
      <label>Allow HTTP</label> <input type="checkbox" name="allow_http" <?=((int)$cfg['allow_http']===1?'checked':'')?>>
      <label>Allow HTTPS</label> <input type="checkbox" name="allow_https" <?=((int)$cfg['allow_https']===1?'checked':'')?>>
      <label>Allow Gopher</label> <input type="checkbox" name="allow_gopher" <?=((int)$cfg['allow_gopher']===1?'checked':'')?>>
    </div>

    <h3>Auto Recrawl</h3>
    <label>Enabled</label>
    <input type="checkbox" name="recrawl_enabled" <?=((int)$cfg['recrawl_enabled']===1?'checked':'')?>>
    <label>Recrawl interval (hours)</label>
    <input type="text" name="recrawl_interval_hours" value="<?=(int)$cfg['recrawl_interval_hours']?>">

    <div style="margin-top:12px;"><button type="submit">Save</button></div>
  </form>
</div>
</main></body></html>
