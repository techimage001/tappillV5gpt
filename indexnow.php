<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
session_start();
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');

$keyFile = '';
foreach (glob(__DIR__ . '/*.txt') ?: [] as $candidate) {
    $base = basename($candidate);
    if (preg_match('/^([a-f0-9]{48})\.txt$/', $base, $m) && trim((string)@file_get_contents($candidate)) === $m[1]) { $keyFile = $m[1]; break; }
}
$keyLocation = SITE_URL . '/' . $keyFile . '.txt';
$message = '';
$details = [];

if (isset($_POST['logout'])) { session_destroy(); header('Location: indexnow.php'); exit; }
if (isset($_POST['password'])) {
    if (ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) $_SESSION['tp_indexnow'] = true;
    else $message = 'Incorrect admin password.';
}

$authorised = !empty($_SESSION['tp_indexnow']);

function tp_http_post_json(string $url, array $payload): array {
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
    $headers = ['Content-Type: application/json; charset=utf-8', 'Content-Length: ' . strlen($json), 'User-Agent: TapPill-IndexNow/1.0'];
    $status = 0; $body = ''; $error = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$json, CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>10, CURLOPT_TIMEOUT=>25]);
        $r = curl_exec($ch); $body = is_string($r) ? $r : ''; $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
    } else {
        $ctx = stream_context_create(['http'=>['method'=>'POST','header'=>implode("\r\n",$headers),'content'=>$json,'timeout'=>25,'ignore_errors'=>true]]);
        $r = @file_get_contents($url,false,$ctx); $body = is_string($r)?$r:'';
        foreach (($http_response_header ?? []) as $line) if (preg_match('#^HTTP/\S+\s+(\d{3})#',$line,$m)) { $status=(int)$m[1]; break; }
        if ($r===false && !$status) $error='Request failed';
    }
    return ['status'=>$status,'body'=>$body,'error'=>$error];
}

if ($authorised && isset($_POST['submit'])) {
    $xml = @simplexml_load_file(__DIR__ . '/sitemap.xml');
    $urls = [];
    if ($xml) foreach ($xml->url as $u) {
        $loc = trim((string)$u->loc);
        if (str_starts_with($loc, SITE_URL . '/')) $urls[] = $loc;
    }
    if (!$urls) $message = 'No valid TapPill URLs were found in sitemap.xml.';
    elseif (!$keyFile || !preg_match('/^[A-Za-z0-9-]{8,128}$/', $keyFile)) $message = 'The IndexNow key file is missing or invalid.';
    else {
        $result = tp_http_post_json('https://api.indexnow.org/indexnow', [
            'host' => parse_url(SITE_URL, PHP_URL_HOST),
            'key' => $keyFile,
            'keyLocation' => $keyLocation,
            'urlList' => $urls,
        ]);
        $details = $result;
        if (in_array($result['status'], [200,202], true)) $message = count($urls) . ' URLs were submitted successfully to IndexNow.';
        else $message = 'IndexNow returned HTTP ' . ($result['status'] ?: 'no response') . '. Check the deployment and try again.';
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>IndexNow submission | TapPill Admin</title><meta name="robots" content="noindex,nofollow,noarchive">
<link rel="icon" href="/favicon.ico" sizes="any"><style>body{font:16px/1.55 system-ui,sans-serif;max-width:720px;margin:48px auto;padding:0 20px;color:#151936}main{border:1px solid #ddd;border-radius:18px;padding:26px}input,button{font:inherit;padding:12px 14px;border-radius:10px;border:1px solid #bbb}button{background:#141031;color:white;cursor:pointer}.ok{background:#ecfdf5;border:1px solid #7ee2b8;padding:12px;border-radius:10px}.muted{color:#62677c;font-size:14px}code{word-break:break-all}</style></head><body><main>
<h1>TapPill IndexNow</h1>
<?php if ($message): ?><p class="ok"><?= htmlspecialchars($message) ?></p><?php endif; ?>
<?php if (!$authorised): ?>
<p>This private tool submits every public URL in <code>sitemap.xml</code> to IndexNow.</p>
<?php if (ADMIN_PASSWORD === ''): ?><p>First set <code>admin_password</code> in your private <code>secrets.php</code> file.</p><?php else: ?><form method="post"><input type="password" name="password" placeholder="Admin password" required><button>Sign in</button></form><?php endif; ?>
<?php else: ?>
<p><b>Key file:</b> <code><?= htmlspecialchars($keyLocation) ?></code></p>
<form method="post"><button name="submit" value="1">Submit sitemap URLs now</button></form>
<?php if ($details): ?><p class="muted">HTTP status: <?= (int)$details['status'] ?><?= $details['error'] ? ' · '.htmlspecialchars($details['error']) : '' ?></p><?php endif; ?>
<form method="post" style="margin-top:24px"><button name="logout" value="1">Sign out</button></form>
<?php endif; ?>
<p class="muted">IndexNow notifies participating search engines. Google Search Console and other webmaster accounts still require their own site verification and sitemap submission.</p>
</main></body></html>
