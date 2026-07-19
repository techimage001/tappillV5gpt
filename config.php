<?php
declare(strict_types=1);

/* ============================================================
   TapPill configuration

   This file is safe for GitHub. Passwords and email settings live
   outside public_html in:

       domains/tappill.com/tappill_private/secrets.php

   The private directory also holds the SQLite database and an
   automatically generated VAPID key pair used for closed-app Web Push.
   ============================================================ */

$TP_SECRETS = [];
$__docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? (string)$_SERVER['DOCUMENT_ROOT'] : __DIR__;
foreach ([
    dirname($__docRoot) . '/tappill_private/secrets.php',
    dirname(__DIR__) . '/tappill_private/secrets.php',
] as $__p) {
    if (is_readable($__p)) { $TP_SECRETS = include $__p; break; }
}
if (!is_array($TP_SECRETS)) $TP_SECRETS = [];

define('ADMIN_PASSWORD', $TP_SECRETS['admin_password'] ?? '');
define('NOTIFY_EMAIL',   $TP_SECRETS['notify_email'] ?? 'info@tappill.com');
define('FROM_EMAIL',     $TP_SECRETS['from_email']   ?? 'info@tappill.com');
define('SITE_URL',       'https://tappill.com');
define('SITE_NAME',      'TapPill');
define('REQUIRE_VERIFICATION', true);
define('VERIFY_EXPIRY_HOURS', 48);
define('PUSH_CONTACT',   'mailto:info@tappill.com');

function tp_private_dir(): string {
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? (string)$_SERVER['DOCUMENT_ROOT'] : __DIR__;
    $above = dirname($docRoot) . '/tappill_private';
    if ((is_dir($above) || @mkdir($above, 0700, true)) && is_writable($above)) {
        return $above;
    }
    $inside = __DIR__ . '/_private';
    if (!is_dir($inside)) {
        @mkdir($inside, 0700, true);
        @file_put_contents($inside . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($inside . '/index.html', '');
    }
    return $inside;
}

function tp_db_path(): string {
    return tp_private_dir() . '/leads-tp9m4.sqlite';
}

function tp_db(): SQLite3 {
    $db = new SQLite3(tp_db_path());
    $db->busyTimeout(5000);
    $db->exec('PRAGMA journal_mode=WAL');
    $db->exec('PRAGMA foreign_keys=ON');

    $db->exec('CREATE TABLE IF NOT EXISTS leads (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE NOT NULL,
        source TEXT, created TEXT, ip_hash TEXT,
        verified INTEGER DEFAULT 0,
        token TEXT, token_created TEXT, verified_at TEXT)');

    $cols = [];
    $r = $db->query("PRAGMA table_info(leads)");
    while ($row = $r->fetchArray(SQLITE3_ASSOC)) $cols[] = $row['name'];
    foreach ([['verified','INTEGER DEFAULT 0'],['token','TEXT'],['token_created','TEXT'],['verified_at','TEXT']] as $c) {
        if (!in_array($c[0], $cols, true)) @$db->exec("ALTER TABLE leads ADD COLUMN {$c[0]} {$c[1]}");
    }

    $db->exec('CREATE TABLE IF NOT EXISTS events (
        day TEXT, type TEXT, n INTEGER DEFAULT 0, PRIMARY KEY (day, type))');
    $db->exec('CREATE TABLE IF NOT EXISTS rate (
        ip_hash TEXT, hour TEXT, n INTEGER DEFAULT 0, PRIMARY KEY (ip_hash, hour))');

    /* Anonymous Web Push subscriptions. Medication names, doses and
       history are never stored here. */
    $db->exec('CREATE TABLE IF NOT EXISTS push_subscriptions (
        device_id TEXT PRIMARY KEY,
        token_hash TEXT NOT NULL,
        endpoint TEXT NOT NULL,
        user_agent TEXT,
        created_utc TEXT NOT NULL,
        updated_utc TEXT NOT NULL,
        last_success_utc TEXT,
        failure_count INTEGER DEFAULT 0)');
    $db->exec('DROP INDEX IF EXISTS idx_push_endpoint');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_push_endpoint_lookup ON push_subscriptions(endpoint)');

    $db->exec('CREATE TABLE IF NOT EXISTS push_reminders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        device_id TEXT NOT NULL,
        reminder_key TEXT NOT NULL,
        due_utc TEXT NOT NULL,
        persistence TEXT NOT NULL DEFAULT "persistent",
        next_send_utc TEXT NOT NULL,
        sent_count INTEGER NOT NULL DEFAULT 0,
        state TEXT NOT NULL DEFAULT "pending",
        expires_utc TEXT NOT NULL,
        created_utc TEXT NOT NULL,
        updated_utc TEXT NOT NULL,
        UNIQUE(device_id, reminder_key),
        FOREIGN KEY(device_id) REFERENCES push_subscriptions(device_id) ON DELETE CASCADE)');
    $db->exec('CREATE INDEX IF NOT EXISTS idx_push_due ON push_reminders(state, next_send_utc)');

    return $db;
}

function tp_event(SQLite3 $db, string $type): void {
    $stmt = $db->prepare('INSERT INTO events (day, type, n) VALUES (:d, :t, 1)
        ON CONFLICT(day, type) DO UPDATE SET n = n + 1');
    $stmt->bindValue(':d', gmdate('Y-m-d'));
    $stmt->bindValue(':t', substr($type, 0, 60));
    $stmt->execute();
}

function tp_ip_hash(): string {
    return substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|tappill-2026'), 0, 24);
}

function tp_base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function tp_base64url_decode(string $data): string|false {
    $data = strtr($data, '-_', '+/');
    $pad = strlen($data) % 4;
    if ($pad) $data .= str_repeat('=', 4 - $pad);
    return base64_decode($data, true);
}

/**
 * Generate the VAPID pair once and keep it outside public_html.
 * The public key is safe to expose to browsers; the private PEM never is.
 */
function tp_vapid_keys(): array {
    $file = tp_private_dir() . '/vapid-keys.json';
    if (is_readable($file)) {
        $saved = json_decode((string)file_get_contents($file), true);
        if (is_array($saved) && !empty($saved['public']) && !empty($saved['private_pem'])) return $saved;
    }

    if (!function_exists('openssl_pkey_new')) {
        throw new RuntimeException('OpenSSL is required for Web Push.');
    }
    $resource = openssl_pkey_new([
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name' => 'prime256v1',
    ]);
    if (!$resource) throw new RuntimeException('Could not generate the Web Push key pair.');

    $privatePem = '';
    if (!openssl_pkey_export($resource, $privatePem)) {
        throw new RuntimeException('Could not export the Web Push private key.');
    }
    $details = openssl_pkey_get_details($resource);
    $x = $details['ec']['x'] ?? null;
    $y = $details['ec']['y'] ?? null;
    if (!is_string($x) || !is_string($y)) throw new RuntimeException('Could not read the Web Push public key.');

    $keys = [
        'public' => tp_base64url_encode("\x04" . $x . $y),
        'private_pem' => $privatePem,
        'created_utc' => gmdate('c'),
    ];
    $tmp = $file . '.tmp';
    file_put_contents($tmp, json_encode($keys, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($tmp, 0600);
    rename($tmp, $file);
    return $keys;
}

function tp_device_token_hash(string $token): string {
    return hash('sha256', $token . '|tappill-device-token-v1');
}

function tp_json_input(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}

function tp_json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function tp_valid_device_id(string $id): bool {
    return (bool)preg_match('/^[A-Za-z0-9_-]{20,100}$/', $id);
}

function tp_origin_from_url(string $url): ?string {
    $p = parse_url($url);
    if (!$p || empty($p['scheme']) || empty($p['host'])) return null;
    $origin = strtolower($p['scheme']) . '://' . strtolower($p['host']);
    if (!empty($p['port'])) {
        $default = ($p['scheme'] === 'https' && (int)$p['port'] === 443) || ($p['scheme'] === 'http' && (int)$p['port'] === 80);
        if (!$default) $origin .= ':' . (int)$p['port'];
    }
    return $origin;
}

/** Convert an ASN.1 DER ECDSA signature into the 64-byte JOSE form. */
function tp_der_to_jose(string $der, int $partLength = 32): string {
    $offset = 0;
    if (ord($der[$offset++]) !== 0x30) throw new RuntimeException('Invalid ECDSA signature.');
    $seqLen = ord($der[$offset++]);
    if ($seqLen & 0x80) {
        $n = $seqLen & 0x7f; $seqLen = 0;
        for ($i = 0; $i < $n; $i++) $seqLen = ($seqLen << 8) | ord($der[$offset++]);
    }
    $parts = [];
    for ($j = 0; $j < 2; $j++) {
        if (ord($der[$offset++]) !== 0x02) throw new RuntimeException('Invalid ECDSA integer.');
        $len = ord($der[$offset++]);
        if ($len & 0x80) {
            $n = $len & 0x7f; $len = 0;
            for ($i = 0; $i < $n; $i++) $len = ($len << 8) | ord($der[$offset++]);
        }
        $part = substr($der, $offset, $len); $offset += $len;
        $part = ltrim($part, "\x00");
        if (strlen($part) > $partLength) $part = substr($part, -$partLength);
        $parts[] = str_pad($part, $partLength, "\x00", STR_PAD_LEFT);
    }
    return $parts[0] . $parts[1];
}

function tp_vapid_jwt(string $endpoint, array $keys): string {
    $aud = tp_origin_from_url($endpoint);
    if (!$aud) throw new RuntimeException('Invalid push endpoint.');
    $header = tp_base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'], JSON_UNESCAPED_SLASHES));
    $payload = tp_base64url_encode(json_encode([
        'aud' => $aud,
        'exp' => time() + 12 * 3600,
        'sub' => PUSH_CONTACT,
    ], JSON_UNESCAPED_SLASHES));
    $input = $header . '.' . $payload;
    $der = '';
    if (!openssl_sign($input, $der, $keys['private_pem'], OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('Could not sign the Web Push request.');
    }
    return $input . '.' . tp_base64url_encode(tp_der_to_jose($der));
}

/**
 * Send an empty, privacy-preserving Web Push message.
 * The service worker creates a generic notification locally.
 */
function tp_send_empty_push(string $endpoint): array {
    $keys = tp_vapid_keys();
    $jwt = tp_vapid_jwt($endpoint, $keys);
    $headers = [
        'TTL: 300',
        'Urgency: high',
        'Content-Length: 0',
        'Authorization: vapid t=' . $jwt . ', k=' . $keys['public'],
    ];

    $status = 0; $body = ''; $error = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'TapPill-WebPush/1.0',
        ]);
        $result = curl_exec($ch);
        $body = is_string($result) ? $result : '';
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => '',
            'timeout' => 20,
            'ignore_errors' => true,
        ]]);
        $result = @file_get_contents($endpoint, false, $context);
        $body = is_string($result) ? $result : '';
        foreach (($http_response_header ?? []) as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) { $status = (int)$m[1]; break; }
        }
        if ($result === false && $status === 0) $error = 'HTTP request failed';
    }

    return [
        'ok' => in_array($status, [200, 201, 202, 204], true),
        'status' => $status,
        'gone' => in_array($status, [404, 410], true),
        'error' => $error,
        'body' => substr($body, 0, 500),
    ];
}
