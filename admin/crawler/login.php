<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
use App\Crawler\Storage\Repositories\UserRepository;

if (isset($_SESSION['admin_user'])) {
    header('Location: index.php'); exit;
}

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $repo = new UserRepository(db());
    $user = $repo->findByUsername($u);
    if ($user && password_verify($p, $user['password_hash'])) {
        $_SESSION['admin_user'] = ['id' => (int)$user['id'], 'username' => $user['username']];
        header('Location: index.php'); exit;
    } else {
        $err = 'Invalid credentials';
    }
}
?>
<div class="card" style="max-width:420px;margin:40px auto;">
  <h2>Admin Login</h2>
  <?php if ($err): ?><div class="alert alert-error"><?=h($err)?></div><?php endif; ?>
  <form method="post">
    <label>Username</label>
    <input type="text" name="username" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <div style="margin-top:12px;"><button type="submit">Login</button></div>
  </form>
</div>
</main></body></html>
