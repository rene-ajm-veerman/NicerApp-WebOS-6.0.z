<?php
header('Content-type: text/javascript');
$rt = realpath(dirname(__FILE__).'/../../..');
require_once ($rt.'/NicerAppWebOS/boot.php');

$js = file_get_contents($rt.$_GET['file']);
$preg = preg_match_all ('/from\s+[\'"](.*?)[\'"]/', $js, $matches);
$matches[2] = [];
$matches[3] = [];

foreach ($matches[1] as $idx => $relPath) {
    //var_dump ($rt); var_dump($relPath);
    $p = realpath($rt.$relPath);
    $m = filemtime($p);
    $matches[2][] = $p;
    $matches[3][] = $m;
}

foreach ($matches[1] as $idx => $relPath) {
    if ($matches[3][$idx]!==false) {
        $js = str_replace($relPath, $relPath.'?c='.date('Ymd-His',$m), $js);
    }
}

//echo '<pre>'; var_dump ($matches);
echo $js;
?>
