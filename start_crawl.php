<?php
$url = isset($_POST['url']) ? $_POST['url'] : '';

if ($url) {
    file_put_contents('status.txt', "Starting crawl for $url\n");
    file_put_contents('stop.txt', '0'); // Reset the stop flag
    $command = "php crawler.php " . escapeshellarg($url) . " > /dev/null 2>&1 &";
    exec($command);
    header('Location: crawl.php');
}
?>
