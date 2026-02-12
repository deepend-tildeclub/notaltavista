<?php
declare(strict_types=1);
namespace App\Crawler\Storage\Repositories;

use PDO;
use PDOException;

abstract class BaseRepository
{
    protected PDO $pdo;
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
}
