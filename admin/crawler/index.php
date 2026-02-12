<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
admin_require();
?>
<div class="card">
  <h2>Welcome, <?=h($_SESSION['admin_user']['username'])?></h2>
  <p>Use the tabs to manage sites, queue, and pages.</p>
</div>
</main></body></html>
