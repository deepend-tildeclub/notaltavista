<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 3.2//EN">
<html>
<head>

	<title>AltaVista Search: Adding a URL</title>
</head>

<body bgcolor="#FFFFFF" text="#103163" link="#0000ee" vlink="#551a8b" alink="#ff0000">
<!-- Alta La Vista 
what=web	script=/cgi-bin/query	text=the Web [Palo Alto]
what=news	script=/cgi-bin/query	text=Usenet [Palo Alto]
-->
<!--header-->
<center><a href="/"><img src="av/gifs/av_header.gif" alt="AltaVista" border="0" height="72" width="161"></a><a href="av_network.htm"><img src="av/gifs/av_header_map.gif" alt="Network" border="0" height="72" width="127"></a><img src="av/gifs/badges.gif" border="0" height="72" width="179" usemap="#bdg"></center><p>

<center><table width="468" border="0" align="center">
<tr><td valign="top"><img src="av/gifs/dotclear.gif" width="1" height="50" border="0">
<br><img src="av/gifs/plus_circle.gif" width="50" height="50" border="0"></td>
<td valign="top" align="left"><img src="av/gifs/dot_ltblue.gif" width="1" height="625" border="0" hspace="4"></td>
<td valign="top">

<a href="addurl.htm"><img src="av/gifs/adding_excluding_urls.jpg" width="400" height="49" border="0"></a>

<p><a name="meta"></a>
<font size="+1" face="arial, helvetica" color="#FF0000">The META tag: Controlling how your Web page is indexed by AltaVista</font>

<p><font size="-1" face="arial, helvetica">In the absence of any other information, AltaVista will index all words 
in your document (except for comments), and will use the first few words
of the document as a short abstract. 
<p>
It is however possible for you to control how your page is indexed by using 
the META tag to specify both additional keywords to index, and a short description.
Let's suppose your page contains:
</font>
<pre>
&lt;META  name="description" 
content="We specialize in grooming pink poodles."&gt;
&lt;META  name="keywords" content="pet grooming, 
Palo Alto, dog"&gt;
</pre>

<font size="-1" face="arial, helvetica">AltaVista will then do two things:
  <ul>
     <li> It will index both fields as words,
            so a search on either <em>poodles</em> or <em>dog</em> will match. 
     <li> It will return the description with the URL. 
	In other words, instead of showing the first couple of 
          lines of the page, a match will look like the following:
  </ul>
  
<dl>
<dt><b>Pink Poodles Inc        </b><br>
<dd> We specialize in grooming pink poodles.<br>
     <em> http://pink.poodle.org/ - size 3k - 29 Feb 96</em> 
</dl>
<p>

AltaVista will index the description and keywords up to a limit of 1,024 characters.
</font>
</td></tr></table>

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

<map name="bdg">
<area shape="rect" coords="0,0,89,72" , href="#" alt="Free eMail">
<area shape="rect" coords="91,0,179,72" , href="#" alt="Translations">
</map>
</body>
</html>