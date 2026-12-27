#!/usr/bin/env php
<?php
// Unhide all comments and comment categories (siteComments-4.y.z).
// Dry run by default.
//
// Usage:
//   COUCH_ADMIN=admin COUCH_PASS=secret php repair_comments_unhideAll.php \
//       --db=nicer_app___cms_comments [--apply] [--include-authority]

if (php_sapi_name() !== 'cli') exit("CLI only.\n");

$opts  = getopt('', ['db:', 'apply', 'include-authority']);
$db    = $opts['db'] ?? '';
$apply = isset($opts['apply']);
$force = isset($opts['include-authority']);

$url  = rtrim(getenv('COUCH_URL') ?: 'http://127.0.0.1:5984', '/');
$user = getenv('COUCH_ADMIN') ?: 'admin';
$pass = getenv('COUCH_PASS') ?: '';

if ($db === '' || $pass === '') exit("Need --db=... and the COUCH_PASS environment variable.\n");

function couch(string $method, string $path, ?array $body = null) {
    global $url, $user, $pass;
    $ch = curl_init($url . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_USERPWD        => "$user:$pass",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_TIMEOUT        => 60,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res === false || $code >= 300) {
        fwrite(STDERR, "CouchDB $method $path failed ($code): " . ($res ?: curl_error($ch)) . "\n");
        exit(1);
    }
    // Decode as objects, so that empty {} stays {} when written back.
    return json_decode($res);
}

$changed = [];
$backup  = [];
$skipped = 0;
$start   = null;
$limit   = 500;

do {
    $query = ['include_docs' => 'true', 'limit' => $limit];
    if ($start !== null) {
        $query['startkey'] = json_encode($start);
        $query['skip'] = 1;
    }
    $rows = couch('GET', '/' . rawurlencode($db) . '/_all_docs?' . http_build_query($query))->rows;

    foreach ($rows as $row) {
        $start = $row->id;
        $doc = $row->doc;
        if (str_starts_with($row->id, '_design/') || empty($doc->hidden)) continue;

        if (!empty($doc->hiddenByAuthority) && !$force) {
            $skipped++;
            continue;
        }

        $backup[] = clone $doc;
        $doc->hidden = false;

        if (($doc->type ?? '') !== 'commentCategory') {
            foreach (['hiddenBy', 'hiddenAt', 'hiddenAtStr', 'hiddenReason', 'hiddenAuthorityNote'] as $field) {
                if (property_exists($doc, $field)) $doc->$field = null;
            }
            $doc->hiddenByAuthority = false;
            $doc->authorCanUnhide   = true;
        }
        $changed[] = $doc;
    }
} while (count($rows) === $limit);

foreach ($changed as $doc) {
    echo (($doc->type ?? '') === 'commentCategory' ? 'category ' : 'comment  ') . $doc->_id . "\n";
}
echo count($changed) . " to unhide, $skipped authority-hidden skipped.\n";

if (!$apply) exit("Dry run, nothing written. Add --apply to write.\n");
if (!$changed) exit(0);

// Keep the originals, outside of the web root if you run it from there.
$backupFile = getcwd() . '/unhideAll_backup_' . $db . '_' . date('Ymd-His') . '.json';
umask(0077);
if (file_put_contents($backupFile, json_encode($backup, JSON_PRETTY_PRINT)) === false) {
    exit("Could not write backup, aborting.\n");
}
echo "Backup: $backupFile\n";

$failed = 0;
foreach (array_chunk($changed, 200) as $chunk) {
    foreach (couch('POST', '/' . rawurlencode($db) . '/_bulk_docs', ['docs' => $chunk]) as $result) {
        if (!empty($result->error)) {
            $failed++;
            echo "FAILED {$result->id}: {$result->error}\n";
        }
    }
}
echo (count($changed) - $failed) . " unhidden, $failed failed.\n";
exit($failed ? 1 : 0);
?>
