<?php
declare(strict_types=1);
require __DIR__ . '/../bootstrap/app.php';

use App\Crawler\Storage\Repositories\UserRepository;

if ($argc < 3) {
    fwrite(STDERR, "Usage: php bin/create_admin.php <username> <password>\n");
    exit(1);
}
[$script, $u, $p] = $argv;
$repo = new UserRepository(db());
$id = $repo->create($u, $p);
echo "Created admin user #{$id}\n";
