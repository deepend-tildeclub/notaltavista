<?php
require 'db.php';

// Input
$searchTerm      = isset($_GET['q']) ? $_GET['q'] : '';
$searchType      = isset($_GET['what']) ? $_GET['what'] : 'web'; // 'web' or 'gopher'
$page            = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$resultsPerPage  = 10;
$offset          = ($page - 1) * $resultsPerPage;

// Detect optional columns
$hasProtocol = false; $hasContentText = false; $hasContent = false;
try {
    $q = "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='crawler_pages' AND COLUMN_NAME = :col";
    $st = $pdo->prepare($q);

    $st->execute([':col' => 'protocol']);     $hasProtocol    = (int)$st->fetchColumn() > 0;
    $st->execute([':col' => 'content_text']); $hasContentText = (int)$st->fetchColumn() > 0;
    $st->execute([':col' => 'content']);      $hasContent     = (int)$st->fetchColumn() > 0;
} catch (PDOException $e) { /* ignore */ }

// Choose the text column/expression safely
if ($hasContentText && $hasContent)      { $contentExpr = "COALESCE(content_text, content)"; }
elseif ($hasContentText)                 { $contentExpr = "content_text"; }
elseif ($hasContent)                     { $contentExpr = "content"; }
else                                     { $contentExpr = "''"; } // nothing to search

if ($searchTerm) {
    try {
        // Build protocol filter that works with or without the column
        if ($searchType === 'gopher') {
            $protFilter = $hasProtocol ? "protocol = 'gopher'" : "url LIKE 'gopher://%'";
        } else {
            $protFilter = $hasProtocol ? "protocol IN ('http','https')" : "url NOT LIKE 'gopher://%'";
        }

        // COUNT
        $countSql = "
            SELECT COUNT(*)
            FROM crawler_pages
            WHERE {$protFilter}
              AND (title LIKE :s1 OR {$contentExpr} LIKE :s2)
        ";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->bindValue(':s1', '%' . $searchTerm . '%', PDO::PARAM_STR);
        $countStmt->bindValue(':s2', '%' . $searchTerm . '%', PDO::PARAM_STR);
        $countStmt->execute();
        $totalResults = (int)$countStmt->fetchColumn();

        // RESULTS
        $sql = "
            SELECT url, title,
                   SUBSTRING({$contentExpr}, 1, 300) AS meta_description
            FROM crawler_pages
            WHERE {$protFilter}
              AND (title LIKE :s3 OR {$contentExpr} LIKE :s4)
            ORDER BY fetched_at DESC
            LIMIT :lim OFFSET :off
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':s3', '%' . $searchTerm . '%', PDO::PARAM_STR);
        $stmt->bindValue(':s4', '%' . $searchTerm . '%', PDO::PARAM_STR);
        $stmt->bindValue(':lim', (int)$resultsPerPage, PDO::PARAM_INT);
        $stmt->bindValue(':off', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalPages = (int)ceil($totalResults / $resultsPerPage);
    } catch (PDOException $e) {
        echo "Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        exit;
    }
}

function paginate($current_page, $total_pages, $url_base, $url_params = []) {
    $pagination = '';
    $url_params_str = http_build_query($url_params);
    $page_links = 10; // Show 10 page links at most

    if ($total_pages > 1) {
        $pagination .= '<div class="pagination">';

        if ($current_page > 1) {
            $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=1">First</a>';
            $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=' . ($current_page - 1) . '">&laquo;</a>';
        }

        if ($total_pages <= $page_links) {
            for ($i = 1; $i <= $total_pages; $i++) {
                if ($i == $current_page) {
                    $pagination .= '<a class="current-page">' . $i . '</a>';
                } else {
                    $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=' . $i . '">' . $i . '</a>';
                }
            }
        } else {
            $start = max(1, $current_page - $page_links / 2);
            $end = min($total_pages, $current_page + $page_links / 2);

            if ($start > 1) {
                $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=1">1</a>';
                if ($start > 2) {
                    $pagination .= '<span>...</span>';
                }
            }

            for ($i = $start; $i <= $end; $i++) {
                if ($i == $current_page) {
                    $pagination .= '<a class="current-page">' . $i . '</a>';
                } else {
                    $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=' . $i . '">' . $i . '</a>';
                }
            }

            if ($end < $total_pages) {
                if ($end < $total_pages - 1) {
                    $pagination .= '<span>...</span>';
                }
                $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=' . $total_pages . '">' . $total_pages . '</a>';
            }
        }

        if ($current_page < $total_pages) {
            $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=' . ($current_page + 1) . '">&raquo;</a>';
            $pagination .= '<a href="' . $url_base . '?' . $url_params_str . '&page=' . $total_pages . '">Last</a>';
        }

        $pagination .= '</div>';
    }

    return $pagination;
}
?>

<html>
<head>
<title>AltaVista: Main Page</title>
<script>
    function resetForm() {
        window.location.href = window.location.pathname;
    }
</script>
<style>
    .results-container {
        width: 550px;
        margin: 20px auto;
        text-align: left;
    }
    .result-item { margin-bottom: 20px; }
    .result-title { font-size: 18px; color: #1a0dab; text-decoration: none; }
    .result-url { font-size: 14px; color: #006621; }
    .result-description { font-size: 14px; color: #545454; }
    .pagination { text-align: center; margin-top: 20px; }
    .pagination a { margin: 0 5px; text-decoration: none; color: #1a0dab; }
    .pagination a.current-page { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body bgcolor="#ffffff" text="#000000" link="#0000ee" vlink="551a8b" alink="ff0000">

<center>
  <map name="bdg">
<area shape="rect" coords="0,0,89,72" , href="http://altavista.iname.com/" alt="Free eMail">
<area shape="rect" coords="91,0,179,72" , href="http://babelfish.altavista.digital.com/cgi-bin/translate" alt="Translations">
</map>
<center><table cellpadding="0" cellspacing="0" border="0"><td><img src="av/gifs/av_logo.gif" alt="AltaVista" border="0" height="72" width="161"></td><td><a href="av/content/av_network.htm"><img src="av/gifs/av_map.gif" alt="Network" border="0" height="72" width="127"></a></td><td><img src="av/gifs/badges.gif" border="0" height="72" width="179" usemap="#bdg"></td></table></center><p>
<form name="mfrm" method="GET" action="" id="searchForm">
    <input type="hidden" name="pg" value="q">
    <table border="0" cellpadding="0" cellspacing="0">
        <tr><td></td><td align="right"></td><td></td></tr>
        <tr><td colspan="3" bgcolor="#aaaaaa"><img src="/av/gifs/pixel.gif" alt="" height="1" width="1" border="0"></td>
        <tr><td bgcolor="#aaaaaa"><img src="av/gifs/pixel.gif" alt="" height="1" width="1" border="0"></td>
        <td>
            <table border="0" bgcolor="#ffffcc" cellspacing="0" cellpadding="4">
                <tr>
                    <td valign="top">
                        <font size="-1" face="arial"><b>Search 
                        <select name="what">
                            <option value="web" <?= $searchType === 'web' ? 'selected' : '' ?>>the Web</option>
                            <option value="gopher" <?= $searchType === 'gopher' ? 'selected' : '' ?>>Gopherholes</option>
                        </select>
                        for documents in 
                        <select name="kl">
                            <option value="XX" selected>any language</option>
                        </select>
                        </b></font>
                    </td>
                </tr>
                <tr>
                    <td><input name="q" size="65" maxlength="800" wrap="virtual" value="<?= htmlspecialchars($searchTerm) ?>"></td>
                </tr>
                <tr>
                    <td align="right"><input type="image" src="av/gifs/search.gif" height="17" width="85" border="0" value="search.gif" name="search" alt="search"> <input type="image" src="av/gifs/refine.gif" height="17" width="85" border="0" value="refine.gif" name="refine" alt="refine"></td>
                </tr>
            </table>
        </td>
        <td bgcolor="#aaaaaa"><img src="av/gifs/pixel.gif" alt="" height="1" width="1" border="0"></td>
        <tr><td colspan="3" bgcolor="#aaaaaa"><img src="av/gifs/pixel.gif" alt="" height="1" width="1" border="0"></td>
        <tr><td colspan="3" bgcolor="#ffffff" align="right"><font face="arial" size="-1"><a href="av/content/help_simple.htm">Help</a> . <a href="cgi-bin/query?pg=tmpl&amp;v=pref.html">Preferences</a> . <a href="javascript:resetForm()">New Search</a> . <a href="cgi-bin/query?pg=aq">Advanced Search</a></font></td>
    </table>
</form>
</center>

<?php if ($searchTerm): ?>
    <div class="results-container">
        <?php if (!empty($results)): ?>
            <?php foreach ($results as $result): ?>
                <div class="result-item">
                    <a href="<?= htmlspecialchars($result['url']) ?>" class="result-title" target="_blank"><?= htmlspecialchars($result['title'] ?: $result['url']) ?></a><br>
                    <div class="result-url"><?= htmlspecialchars($result['url']) ?></div>
                    <div class="result-description"><?= htmlspecialchars($result['meta_description'] ?? '') ?></div>
                </div>
            <?php endforeach; ?>

            <?= paginate($page, $totalPages, '', ['q' => $searchTerm, 'what' => $searchType]) ?>
        <?php else: ?>
            <p>No results found for <?= htmlspecialchars($searchTerm) ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<center><table width="550" border="0"><tr><td align="CENTER"><font size="-1" face="ARIAL" color="RED"><hr size="0" width="525"><a href="#">Our Network</a> | <a href="addurl.php">Add/Remove URL</a> | <a href="#">Feedback</a> | <a href="help.php">Help</a><br><a href="#">Advertising Info</a> | <a href="about.php">About AltaVista</a> | <a href="#">Jobs</a> | </font><hr size="0" width="525" align="CENTER"></td></tr></table></center>

<!-- PAV begincut --><center><table width="550" border="0"><tr><td valign="TOP"><a href="#"><img src="av/gifs/digital-logo.gif" width="90" height="33" border="0"></a></td><td align="CENTER"><font face="ARIAL"><a href="#"><b>Digital Equipment Corporation</b></a><br><font size="-2" color="RED"><a href="#">Disclaimer</a> | <a href="#">Privacy Statement</a></font><br><font size="-2">Copyright 1995-98 &copy; All Rights Reserved</font></font></td><td valign="TOP"><a href="#"><img src="av/gifs/searchpx.gif" width="90" height="31" border="0" align="RIGHT"></a></td></tr></table></center><!-- PAV endcut --><!-- PAV insertfooter -->
</form>
</body>
</html>
