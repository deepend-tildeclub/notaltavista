<html>
<head>
    <title>Web Crawler</title>
</head>
<body>
    <form method="POST" action="start_crawl.php">
        <label for="url">Enter URL to Crawl:</label>
        <input type="text" id="url" name="url" size="50" required>
        <button type="submit">Crawl</button>
    </form>
    <button onclick="stopCrawl()">Stop Crawl</button>
    <div id="status"></div>

    <script>
        function stopCrawl() {
            fetch('stop_crawl.php')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('status').innerHTML = data;
                });
        }

        function checkStatus() {
            fetch('status.php')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('status').innerHTML = data;
                    if (!data.includes("Crawling completed") && !data.includes("Crawling stopped")) {
                        setTimeout(checkStatus, 5000); // Check again after 5 seconds
                    }
                });
        }

        setTimeout(checkStatus, 5000); // Start checking status after 5 seconds
    </script>
</body>
</html>
