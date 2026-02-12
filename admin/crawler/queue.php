<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_require();

use App\Crawler\Storage\Repositories\QueueRepository;

$pdo = db();
$repo = new QueueRepository($pdo);

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$msg = null; $err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], $csrf)) {
        $err = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            switch ($action) {
                case 'clear_pending_all':
                    $n = $repo->clearPendingAll(); $msg = "Cleared {$n} pending jobs."; break;
                case 'clear_pending_site':
                    $sid = (int)($_POST['site_id'] ?? 0);
                    $n = $repo->clearPendingBySite($sid); $msg = "Cleared {$n} pending jobs for site #{$sid}."; break;
                case 'clear_errors_all':
                    $n = $repo->clearErrorsAll(); $msg = "Cleared {$n} error jobs."; break;
                case 'clear_errors_site':
                    $sid = (int)($_POST['site_id'] ?? 0);
                    $n = $repo->clearErrorsBySite($sid); $msg = "Cleared {$n} error jobs for site #{$sid}."; break;
                case 'purge_done':
                    $days = max(0, (int)($_POST['days'] ?? 7));
                    $n = $repo->purgeDoneOlderThanDays($days); $msg = "Purged {$n} done jobs older than {$days} days."; break;
                case 'cancel_id':
                    $id = (int)($_POST['id'] ?? 0);
                    $n = $repo->cancelPendingById($id); $msg = $n ? "Cancelled pending job #{$id}." : "Job #{$id} was not pending."; break;
                case 'errorout_id':
                    $id = (int)($_POST['id'] ?? 0);
                    $n = $repo->errorOutProcessingById($id); $msg = $n ? "Flagged processing job #{$id} as error (cancelled)." : "Job #{$id} was not processing."; break;
                default:
                    $err = 'Unknown action.';
            }
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
    }
}

$rows = $pdo->query("SELECT q.*, s.url AS site_url FROM crawler_queue q JOIN crawler_sites s ON s.id=q.site_id ORDER BY q.id DESC LIMIT 200")->fetchAll();
?>
<div class="card">
  <h2>Queue (latest 200)</h2>
  <?php if ($msg): ?><div class="alert alert-ok"><?=h($msg)?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?=h($err)?></div><?php endif; ?>

  <form method="post" class="card" style="margin-bottom:16px;">
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
    <label>Action</label>
    <select name="action">
      <option value="clear_pending_all">Clear pending (ALL)</option>
      <option value="clear_errors_all">Clear errors (ALL)</option>
      <option value="clear_pending_site">Clear pending (by site)</option>
      <option value="clear_errors_site">Clear errors (by site)</option>
      <option value="purge_done">Purge done older than N days</option>
    </select>
    <label>Site ID (optional)</label>
    <input type="text" name="site_id" placeholder="123">
    <label>Days</label>
    <input type="text" name="days" value="7">
    <button type="submit" class="btn">Run</button>
  </form>

  <table>
    <tr><th>ID</th><th>Site</th><th>URL</th><th>Depth</th><th>Status</th><th>Attempts</th><th>Error</th><th>Scheduled</th><th>Picked</th><th>Actions</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= h($r['site_url']) ?></td>
      <td><?= h($r['url']) ?></td>
      <td><?= (int)$r['depth'] ?></td>
      <td><?= h($r['status']) ?></td>
      <td><?= (int)$r['attempts'] ?></td>
      <td><?= h($r['error'] ?? '') ?></td>
      <td><?= h($r['scheduled_at']) ?></td>
      <td><?= h($r['picked_at'] ?? '') ?></td>
      <td>
        <form method="post" style="display:inline;">
          <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
          <input type="hidden" name="action" value="cancel_id">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <?php if ($r['status'] === 'pending'): ?>
            <button type="submit" class="btn">Cancel</button>
          <?php endif; ?>
        </form>
        <form method="post" style="display:inline;">
          <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
          <input type="hidden" name="action" value="errorout_id">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <?php if ($r['status'] === 'processing'): ?>
            <button type="submit" class="btn">Error out</button>
          <?php endif; ?>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
</main></body></html>
