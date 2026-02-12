<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_require();

use App\Crawler\Storage\Repositories\{SubmissionRepository, SiteRepository, QueueRepository};

$pdo = db();
$subRepo = new SubmissionRepository($pdo);
$siteRepo = new SiteRepository($pdo);
$qRepo = new QueueRepository($pdo);

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$msg = null; $err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'], $csrf)) {
        $err = 'Invalid CSRF token.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $sub = $subRepo->findById($id);
        if (!$sub || $sub['status'] !== 'pending') {
            $err = 'Submission not found or not pending.';
        } else {
            $adminId = (int)$_SESSION['admin_user']['id'];
            if (isset($_POST['approve'])) {
                // Create site (idempotent) and seed into queue
                $sid = $siteRepo->create($sub['url'], $adminId);
                $qRepo->enqueue($sid, $sub['url'], 0);
                $subRepo->markApproved($id, $adminId, $sid);
                $msg = "Approved and queued: {$sub['url']} (site #{$sid}).";
            } elseif (isset($_POST['reject'])) {
                $reason = trim($_POST['reason'] ?? '');
                $subRepo->markRejected($id, $reason, $adminId);
                $msg = "Rejected submission #{$id}.";
            }
        }
    }
}

$pending = $subRepo->list('pending', 200);
$recentApproved = $subRepo->list('approved', 20);
$recentRejected = $subRepo->list('rejected', 20);
?>
<div class="card">
  <h2>Pending Submissions</h2>
  <?php if ($msg): ?><div class="alert alert-ok"><?=h($msg)?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-error"><?=h($err)?></div><?php endif; ?>

  <table>
    <tr><th>ID</th><th>URL</th><th>IP</th><th>UA</th><th>Submitted</th><th>Actions</th></tr>
    <?php foreach ($pending as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= h($r['url']) ?></td>
      <td><?= h($r['submitted_ip'] ?? '') ?></td>
      <td><?= h($r['submitted_ua'] ?? '') ?></td>
      <td><?= h($r['created_at']) ?></td>
      <td>
        <form method="post" style="display:inline;">
          <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button type="submit" name="approve" value="1" class="btn">Approve</button>
        </form>
        <form method="post" style="display:inline;">
          <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="text" name="reason" placeholder="Reason (optional)">
          <button type="submit" name="reject" value="1" class="btn">Reject</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="card">
  <h3>Recently Approved</h3>
  <table>
    <tr><th>ID</th><th>URL</th><th>Approved</th><th>By</th><th>Site ID</th></tr>
    <?php foreach ($recentApproved as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= h($r['url']) ?></td>
      <td><?= h($r['approved_at'] ?? '') ?></td>
      <td><?= (int)($r['approved_by_user_id'] ?? 0) ?></td>
      <td><?= (int)($r['site_id'] ?? 0) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="card">
  <h3>Recently Rejected</h3>
  <table>
    <tr><th>ID</th><th>URL</th><th>Rejected</th><th>By</th><th>Reason</th></tr>
    <?php foreach ($recentRejected as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= h($r['url']) ?></td>
      <td><?= h($r['approved_at'] ?? '') ?></td>
      <td><?= (int)($r['approved_by_user_id'] ?? 0) ?></td>
      <td><?= h($r['reason'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
</main></body></html>
