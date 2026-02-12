<?php
declare(strict_types=1);
require_once __DIR__ . '/../../bootstrap/app.php';
session_start();

if (!function_exists('admin_require')) {
    function admin_require(): void {
        if (!isset($_SESSION['admin_user'])) {
            header('Location: login.php');
            exit;
        }
    }
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crawler Admin</title>
<style>
body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,Cantarell,'Helvetica Neue',sans-serif;margin:0;padding:0;background:#0b1020;color:#e6e8ef;}
header{background:#111834;border-bottom:1px solid #222b55;padding:12px 16px;font-weight:600;}
main{padding:16px;max-width:980px;margin:0 auto;}
.card{background:#0f1730;border:1px solid #1c2750;border-radius:12px;padding:16px;margin-bottom:16px;box-shadow:0 8px 24px rgba(0,0,0,.25);}
input[type=text],input[type=password]{width:100%;padding:10px;border-radius:8px;border:1px solid #2a356b;background:#0b1330;color:#e6e8ef;}
button, .btn{display:inline-block;background:#3b82f6;border:none;color:white;padding:10px 14px;border-radius:8px;text-decoration:none;cursor:pointer;}
table{width:100%;border-collapse:collapse;}
th,td{padding:8px;border-bottom:1px solid #1c2750;}
th{text-align:left;color:#9fb4ff;}
a{color:#9fb4ff;text-decoration:none;}
nav a{margin-right:12px;}
.alert{padding:10px;border-radius:8px;margin:8px 0;}
.alert-error{background:#3b0f0f;border:1px solid #802727;}
.alert-ok{background:#0f3b1c;border:1px solid #278048;}
</style>
</head>
<body>
<header>
  <nav>
    <a href="index.php">Dashboard</a>
    <a href="sites.php">Sites</a>
    <a href="queue.php">Queue</a>
    <a href="pages.php">Pages</a>
    <a href="submissions.php">Submissions</a>
    <a href="settings.php">Settings</a>
    <a href="logout.php" style="float:right;">Logout</a>
  </nav>
</header>
<main>
