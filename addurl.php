<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap/app.php';

use App\Crawler\Storage\Repositories\SubmissionRepository;

function read_url_input(): string {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'POST') {
        return trim($_POST['url'] ?? $_POST['q'] ?? '');
    }
    return trim($_GET['url'] ?? $_GET['q'] ?? '');
}
function valid_scheme(string $u): bool {
    $s = strtolower(parse_url($u, PHP_URL_SCHEME) ?? '');
    return in_array($s, ['http','https','gopher'], true);
}

$flash = null;
$prefill = 'http://';

$urlIn = read_url_input();
if ($urlIn !== '') {
    $prefill = $urlIn;
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST' || ($method === 'GET' && ($urlIn !== '' && $urlIn !== 'http://'))) {
    $url = $urlIn;
    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !valid_scheme($url)) {
        $flash = 'Invalid URL. Please submit an http(s) or gopher URL.';
    } else {
        try {
            $repo = new SubmissionRepository(db());
            $repo->createPending($url, $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255));
            $flash = 'Thanks! Your URL was received and is pending admin approval.';
        } catch (Throwable $e) {
            error_log('[addurl] submission failed: ' . $e->getMessage());
            $flash = 'Received your URL. (Note: approval system temporarily unavailable.)';
        }
    }
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 3.2//EN">
<html>
<head>
	<title>AltaVista Search: Adding a URL</title>
</head>
<body bgcolor="#FFFFFF" text="#103163" link="#0000ee" vlink="#551a8b" alink="#ff0000">
<center><table><tr><td><a href="/"><img src="av/gifs/av_header.gif" width="161" height="72" border="0" alt="AltaVista Search Network"></a><a href="av_network.htm"><img src="av/gifs/av_header_map.gif" width="127" height="72" border="0" alt="Palo Alto, CA - USA"></a>
<br><img src="av/gifs/dotclear.gif" width="1" height="10" border="0">
<br>

<table width="468" border="0">
<tr><td valign="top"><img src="av/gifs/dotclear.gif" width="1" height="50" border="0">
<br><img src="av/gifs/plus_circle.gif" width="50" height="50" border="0">
<br><img src="av/gifs/dotclear.gif" width="1" height="225" border="0">
<br><img src="av/gifs/minus_circle.gif" width="50" height="50" border="0"></td>
<td valign="top" align="left"><img src="av/gifs/dot_ltblue.gif" width="1" height="100" border="0" hspace="4"></td><td valign="top"><img src="av/gifs/adding_excluding_urls.jpg" width="400" height="49" border="0">
<table width="400" border="0">
	<tr valign="bottom"><td colspan="2"><font size="+1" face="arial, helvetica" color="#FF0000"><a name="add"><i>Submitting New URLs</i></a><img src="av/gifs/plus_trail.gif" width="29" height="7" border="0" hspace="5"></font><br><img src="av/gifs/dotclear.gif" width="243" height="1" border="0" alt=" "></td>
	<td rowspan="2" width="157" height="80"><a href="about_our_story_2.htm#scooter"><img src="av/gifs/scooter_smoke.gif" width="157" height="80" border="0"></a></td></tr>
	<tr valign="top"><td align="right" height="50"><img src="av/gifs/plus.gif" width="7" height="12" border="0"></td>
	<td><font face="arial, helvetica" size="-1">Please submit only one URL. Our crawler, Scooter, will eventually explore your entire site by following links.</font></td></tr>
	<tr><td valign="top" align="right"><img src="av/gifs/plus.gif" width="7" height="12" border="0"></td>
	<td valign="top" colspan="2"><font face="arial, helvetica" size="-1">Do not submit a description or keywords with a URL.  To control the abstract served back with your page, use <a href="addurl_meta.htm">META tags</a>.</font></td></tr>
	<tr><td valign="top" align="right"><img src="av/gifs/plus.gif" width="7" height="12" border="0"></td>
	<td valign="top" colspan="2"><font face="arial, helvetica" size="-1">Remember that URLs are case-sensitive, and please check your spelling.</font></td></tr>
	<tr><td valign="top" align="right"><img src="av/gifs/plus.gif" width="7" height="12" border="0"></td>
	<td valign="top" colspan="2"><font face="arial, helvetica" size="-1">If the page is successfully fetched, it is added to the index.  It should be available for queries typically in less than a day, possibly two days for our mirror sites.</font></td></tr>
</table>

<a name="remove"><font size="+1" face="arial, helvetica" color="#FF0000"><i>Removing Pages from the Index</i></font></a><img src="av/gifs/minus_trail.gif" width="29" height="7" border="0" hspace="6"></font><br><img src="av/gifs/dotclear.gif" width="243" height="1" border="0" alt=" ">
<br><img src="av/gifs/minus.gif" width="7" height="7" border="0"> <font face="arial, helvetica" size="-1">To remove a bad link from the index, simply resubmit the URL.  All URLs that return a 404 are removed from the index within a day or two of being submitted.</font>
<br><img src="av/gifs/minus.gif" width="7" height="7" border="0"> <font face="arial, helvetica" size="-1">To remove a page that does exist from the index, it will be necessary to write a <a href="addurl_exclude.htm">robots.txt</a> file for the site.</font>
<br><img src="av/gifs/minus.gif" width="7" height="7" border="0"> <font face="arial, helvetica" size="-1">To exclude all pages of a site from the index, it will be necessary to write a <a href="addurl_exclude.htm">robots.txt</a> file for the site.</font>

<?php if ($flash): ?>
<p><center><font face="arial, helvetica" size="-1" color="#FF0000"><b><?= htmlspecialchars($flash, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></b></font></center></p>
<?php endif; ?>

<p><form method="GET" action="addurl.php">
<p>
<center></font>
<input type="hidden" name="ad" value="1">
<input name="q" size="40" maxlength="1000" value="<?= htmlspecialchars($prefill, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><input type="submit" value="Submit URL"><br>
</center></form></td></tr></table>

<table border="0">
<tr><td colspan="3">
<img src="av/gifs/dotblue.gif" width="468" height="1" border="0"><br><img src="av/gifs/av/content/dotclear.gif" width="1" height="10" border="0">
<br><font face="arial, helvetica" size="-1" color="#FF0000"><center><a href="#">Our Network</a> | <a href="addurl.php">Add/Remove URL</a> | <a href="#">Feedback</a> | <a href="help.htm">Help</a><br><a href="#">Advertising Info</a> | <a href="about.htm">About AltaVista</a> | <a href="#">Jobs</a></center></font></td></tr>
<tr><td colspan="3"><img src="av/gifs/dotclear.gif" width="1" height="10" border="0"><br><img src="av/gifs/dotblue.gif" width="468" height="1" border="0"></td></tr>
<tr><td colspan="3"><img src="av/gifs/dotclear.gif" width="1" height="5" border="0"></td></tr>
<tr valign="top"><td><a href="#"><img src="av/gifs/digital-logo.gif" width="90" height="33" border="0"></a></td><td><center><font face="arial, helvetica"><a href="#"><b>DIGITAL Equipment Corporation</b></a></font>
<br><font face="arial, helvetica" size="-2" color="#FF0000"><a href="disclaimer.htm">Disclaimer</a> | <a href="privacy.htm">Privacy Statement</a></font>
<br><font face="arial, helvetica" size="-2">Copyright 1997&copy; All Rights Reserved</font></center></td>
<td><a href="searchpx.htm"><img src="av/gifs/searchpx.gif" width="90" height="33" border="0" align="right"></a></td></tr></table>
</center>
</body>
</html>
