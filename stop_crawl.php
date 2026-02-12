<?php
file_put_contents('stop.txt', '1');
file_put_contents('status.txt', "Crawling stopped by user.\n", FILE_APPEND);
echo "Crawling stopped.";
?>
