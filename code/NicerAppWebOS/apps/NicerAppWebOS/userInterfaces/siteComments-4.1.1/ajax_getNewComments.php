<?php
require_once (__DIR__.'/../../../../boot.php');
global $naWebOS, $naUsername;

if (empty($naUsername) && !empty($_COOKIE['cdb_loginName'])) {
    $naUsername = $_COOKIE['cdb_loginName'];
}
$naWebOS->comments->mode = 'ajax-PHP-Apache-nginx';
// Accepts loadBeginDatetime / loadEndDatetime (preferred) or legacy dateFrom / dateTo.
// Defaults (when neither supplied): loadEndDatetime = time(), loadBeginDatetime = time() - 3 days.
echo $naWebOS->comments->getHTMLandCSS ($_POST);
?>
