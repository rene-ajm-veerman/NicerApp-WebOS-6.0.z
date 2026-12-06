#!/usr/bin/env php
<?php
// couchdb-passwd.php - reset passwords for a list of CouchDB users
// Usage: COUCH_ADMIN=admin COUCH_PASS=secret php couchdb-passwd.php
require_once (__DIR__.'/../boot.php');
global $naWebOS;

if (php_sapi_name() !== 'cli') { exit("CLI only.\n"); }

$couchUrl  = getenv('COUCH_URL')   ?: 'http://127.0.0.1:5984';
$adminUser = getenv('COUCH_ADMIN') ?: 'admin';
$adminPass = getenv('COUCH_PASS')  ?: file_get_contents(__DIR__.'/couchdb-reset-passwords.admin.pw.txt');
$configDir    = getenv('DOMAINCONFIG_DIR') ?: $naWebOS->domainPath.'/domainConfig';
$passwordKeys = ['password', 'passwd', 'pass'];   // keys to overwrite in the JSON files

$usernames = [
    'admin',
    'nicer_app___Administrator',
    'nicer_app___Rene__AJM__Veerman',
    'said_by___Administrator',
    'said_by___Rene__AJM__Veerman'
];

function randomPassword(int $length = 20): string {
    $chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789-_.';
    $max = strlen($chars) - 1;

    $j = 26;
    $k = 46;
    $length = random_int(min($j, $k), max($j, $k));

    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

function couch(string $method, string $url, string $auth, ?array $body = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_USERPWD        => $auth,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_TIMEOUT        => 15,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $response = curl_exec($ch);
    $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);
    return [$code, json_decode((string)$response, true), $err];
}
// Recursively replace string values of matching keys. Works on objects and arrays.
function replacePasswordKeys(&$node, string $newPass, array $keys, int &$count): void {
    if (!is_array($node) && !is_object($node)) { return; }
    foreach ($node as $k => &$v) {
        if (is_string($k) && is_string($v) && in_array(strtolower($k), $keys, true)) {
            $v = $newPass;
            $count++;
        } elseif (is_array($v) || is_object($v)) {
            replacePasswordKeys($v, $newPass, $keys, $count);
        }
    }
}
// Returns [ok, message]
function updateConfigFile(string $path, string $newPass, array $keys): array {
    if (!is_file($path)) {
        return [true, 'no config file, skipped'];
    }
    $raw = file_get_contents($path);
    if ($raw === false) { return [false, 'cannot read file']; }

    $data = json_decode($raw, false);   // objects preserved, so {} stays {}
    if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
        return [false, 'invalid JSON: ' . json_last_error_msg()];
    }

    $count = 0;
    replacePasswordKeys($data, $newPass, $keys, $count);
    if ($count === 0) {
        return [false, 'no password key found in file, left untouched'];
    }

    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) { return [false, 'encode failed: ' . json_last_error_msg()]; }

    // Backup, then atomic write, preserving permissions
    if (!copy($path, $path . '.bak')) { return [false, 'cannot write backup']; }
    $perms = fileperms($path) & 0777;
    $tmp   = $path . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) { return [false, 'cannot write temp file']; }
    chmod($tmp, $perms);
    if (!rename($tmp, $path)) { @unlink($tmp); return [false, 'rename failed']; }

    return [true, "updated $count field(s)"];
}



$auth = $adminUser . ':' . $adminPass;
foreach ($usernames as $name) {
    // Guard against path tricks in the filename
    if (!preg_match('/^[A-Za-z0-9._@-]+$/', $name)) {
        echo "FAILED  $name (unsafe characters in username, skipped)\n";
        continue;
    }

    $docUrl = rtrim($couchUrl, '/') . '/_users/' . rawurlencode('org.couchdb.user:' . $name);

    [$code, $doc, $err] = couch('GET', $docUrl, $auth);
    if ($code !== 200 || !is_array($doc)) {
        echo "FAILED  $name (GET $code) $err\n";
        var_dump ($doc);
        continue;
    }

    unset($doc['derived_key'], $doc['salt'], $doc['iterations'], $doc['password_scheme'], $doc['pbkdf2_prf']);

    $newPass = randomPassword();
    $doc['password'] = $newPass;

    [$code, $res, $err] = couch('PUT', $docUrl, $auth, $doc);
    if ($code !== 201 && $code !== 202) {
        $reason = $res['reason'] ?? $err;
        echo "FAILED  $name (PUT $code) $reason\n";
        continue;
    }

    // CouchDB succeeded; now sync the config file
    $file = rtrim($configDir, '/') . '/databases.username-' . $name . '.json';
    [$ok, $msg] = updateConfigFile($file, $newPass, $passwordKeys);

    echo "$name : $newPass\n";
    echo $ok ? "        file: $msg\n"
    : "        WARNING file not updated ($msg) - CouchDB has the new password, $file still has the old one\n";
}

?>
