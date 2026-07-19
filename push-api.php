<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $keys = tp_vapid_keys();
        tp_json_response([
            'ok' => true,
            'publicKey' => $keys['public'],
            'serviceVersion' => '1.2',
            'privacy' => 'TapPill stores an anonymous push endpoint and reminder timestamps only. Medication details remain on the device.',
        ]);
    } catch (Throwable $e) {
        tp_json_response(['ok' => false, 'msg' => 'Closed-app reminders are not available on this server yet.'], 503);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tp_json_response(['ok' => false, 'msg' => 'Method not allowed.'], 405);
}

$data = tp_json_input();
$action = (string)($data['action'] ?? '');
$deviceId = trim((string)($data['deviceId'] ?? ''));
if (!tp_valid_device_id($deviceId)) {
    tp_json_response(['ok' => false, 'msg' => 'Invalid device identifier.'], 400);
}

try {
    $db = tp_db();
} catch (Throwable $e) {
    tp_json_response(['ok'=>false,'msg'=>'The server database required for closed-app reminders is unavailable.'], 503);
}
$now = gmdate('c');

function tp_push_auth(SQLite3 $db, string $deviceId, string $token): bool {
    if ($token === '') return false;
    $stmt = $db->prepare('SELECT token_hash FROM push_subscriptions WHERE device_id = :d');
    $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    return $row && hash_equals((string)$row['token_hash'], tp_device_token_hash($token));
}

function tp_subscription_row(SQLite3 $db, string $deviceId): ?array {
    $stmt = $db->prepare('SELECT * FROM push_subscriptions WHERE device_id=:d');
    $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    return $row ?: null;
}

if ($action === 'subscribe') {
    $sub = $data['subscription'] ?? null;
    $endpoint = is_array($sub) ? trim((string)($sub['endpoint'] ?? '')) : '';
    $keys = is_array($sub) && is_array($sub['keys'] ?? null) ? $sub['keys'] : [];
    $p256dh = trim((string)($keys['p256dh'] ?? ''));
    $authKey = trim((string)($keys['auth'] ?? ''));

    if (!filter_var($endpoint, FILTER_VALIDATE_URL) || stripos($endpoint, 'https://') !== 0) {
        tp_json_response(['ok' => false, 'msg' => 'The browser returned an invalid push endpoint.'], 400);
    }
    if (strlen($endpoint) > 4096) {
        tp_json_response(['ok' => false, 'msg' => 'Push endpoint is too long.'], 400);
    }
    if ($p256dh !== '' && !preg_match('/^[A-Za-z0-9_-]{20,200}$/', $p256dh)) $p256dh = '';
    if ($authKey !== '' && !preg_match('/^[A-Za-z0-9_-]{10,100}$/', $authKey)) $authKey = '';

    $token = tp_base64url_encode(random_bytes(32));
    $stmt = $db->prepare('INSERT INTO push_subscriptions
        (device_id, token_hash, endpoint, p256dh, auth_key, user_agent, created_utc, updated_utc,
         last_attempt_utc, last_success_utc, last_http_status, last_error, failure_count)
        VALUES (:d,:h,:e,:p,:a,:ua,:c,:u,NULL,NULL,NULL,"",0)
        ON CONFLICT(device_id) DO UPDATE SET
          token_hash=:h, endpoint=:e, p256dh=:p, auth_key=:a, user_agent=:ua,
          updated_utc=:u, last_attempt_utc=NULL, last_success_utc=NULL,
          last_http_status=NULL, last_error="", failure_count=0');
    $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $stmt->bindValue(':h', tp_device_token_hash($token), SQLITE3_TEXT);
    $stmt->bindValue(':e', $endpoint, SQLITE3_TEXT);
    $stmt->bindValue(':p', $p256dh, SQLITE3_TEXT);
    $stmt->bindValue(':a', $authKey, SQLITE3_TEXT);
    $stmt->bindValue(':ua', substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500), SQLITE3_TEXT);
    $stmt->bindValue(':c', $now, SQLITE3_TEXT);
    $stmt->bindValue(':u', $now, SQLITE3_TEXT);
    $stmt->execute();
    tp_event($db, 'push_subscribe');
    tp_json_response(['ok' => true, 'deviceToken' => $token, 'subscribedUtc' => $now]);
}

$token = trim((string)($data['deviceToken'] ?? ''));
if (!tp_push_auth($db, $deviceId, $token)) {
    tp_json_response(['ok' => false, 'msg' => 'This reminder device must be registered again.'], 401);
}

if ($action === 'status') {
    $row = tp_subscription_row($db, $deviceId);
    $cron = tp_runtime_get($db, 'last_cron_utc');
    $cronTs = $cron ? strtotime((string)$cron['value']) : false;
    $cronAge = $cronTs ? max(0, time() - $cronTs) : null;
    $pendingStmt = $db->prepare('SELECT COUNT(*) AS n FROM push_reminders WHERE device_id=:d AND state="pending"');
    $pendingStmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $pending = (int)($pendingStmt->execute()->fetchArray(SQLITE3_ASSOC)['n'] ?? 0);
    tp_json_response([
        'ok' => true,
        'registered' => (bool)$row,
        'lastAttemptUtc' => $row['last_attempt_utc'] ?? null,
        'lastSuccessUtc' => $row['last_success_utc'] ?? null,
        'lastHttpStatus' => isset($row['last_http_status']) ? (int)$row['last_http_status'] : null,
        'lastError' => $row['last_error'] ?? '',
        'failureCount' => isset($row['failure_count']) ? (int)$row['failure_count'] : 0,
        'pendingCount' => $pending,
        'lastCronUtc' => $cron ? $cron['value'] : null,
        'cronAgeSeconds' => $cronAge,
        'schedulerHealthy' => $cronAge !== null && $cronAge <= 300,
        'checkedUtc' => $now,
    ]);
}

if ($action === 'unsubscribe') {
    $stmt = $db->prepare('DELETE FROM push_subscriptions WHERE device_id=:d');
    $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $stmt->execute();
    tp_event($db, 'push_unsubscribe');
    tp_json_response(['ok' => true]);
}

if ($action === 'acknowledge') {
    $key = substr(trim((string)($data['reminderKey'] ?? '')), 0, 180);
    if ($key !== '') {
        $stmt = $db->prepare('UPDATE push_reminders SET state="done", updated_utc=:u WHERE device_id=:d AND reminder_key=:k');
        $stmt->bindValue(':u', $now, SQLITE3_TEXT);
        $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
        $stmt->bindValue(':k', $key, SQLITE3_TEXT);
        $stmt->execute();
    }
    tp_json_response(['ok' => true]);
}

if ($action === 'testNow') {
    $row = tp_subscription_row($db, $deviceId);
    if (!$row || empty($row['endpoint'])) {
        tp_json_response(['ok' => false, 'msg' => 'No browser push subscription is registered. Repair reminders first.'], 409);
    }
    $lastAttempt = !empty($row['last_attempt_utc']) ? strtotime((string)$row['last_attempt_utc']) : false;
    if ($lastAttempt && time() - $lastAttempt < 8) {
        tp_json_response(['ok' => false, 'msg' => 'Please wait a few seconds before sending another test.'], 429);
    }
    try {
        $result = tp_send_empty_push((string)$row['endpoint'], 300, 'tappill-test');
    } catch (Throwable $e) {
        $result = ['ok'=>false,'status'=>0,'gone'=>false,'error'=>$e->getMessage(),'body'=>''];
    }
    tp_record_push_result($db, $deviceId, $result);
    tp_event($db, !empty($result['ok']) ? 'push_test_now_ok' : 'push_test_now_fail');
    if (!empty($result['gone'])) {
        $stmt = $db->prepare('DELETE FROM push_subscriptions WHERE device_id=:d');
        $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
        $stmt->execute();
    }
    if (empty($result['ok'])) {
        $status = (int)($result['status'] ?? 0);
        $detail = trim((string)($result['error'] ?? '')) ?: trim((string)($result['body'] ?? ''));
        $msg = $status ? "The push provider rejected the test (HTTP {$status})." : 'The server could not contact the push provider.';
        if ($detail !== '') $msg .= ' ' . substr(preg_replace('/\s+/', ' ', $detail), 0, 220);
        tp_json_response(['ok'=>false,'msg'=>$msg,'providerStatus'=>$status,'mustRepair'=>!empty($result['gone'])], 502);
    }
    tp_json_response([
        'ok' => true,
        'providerAccepted' => true,
        'providerStatus' => (int)$result['status'],
        'sentUtc' => gmdate('c'),
        'msg' => 'The push provider accepted the test. Your device should show a TapPill notification shortly.',
    ]);
}

if ($action === 'test') {
    $testKey = 'test-' . bin2hex(random_bytes(8));
    $due = gmdate('c', time() + 60);
    $expires = gmdate('c', time() + 20 * 60);
    $stmt = $db->prepare('INSERT INTO push_reminders
        (device_id, reminder_key, due_utc, persistence, next_send_utc, sent_count, state, expires_utc, created_utc, updated_utc)
        VALUES (:d,:k,:due,"gentle",:next,0,"pending",:exp,:c,:u)');
    $stmt->bindValue(':d', $deviceId, SQLITE3_TEXT);
    $stmt->bindValue(':k', $testKey, SQLITE3_TEXT);
    $stmt->bindValue(':due', $due, SQLITE3_TEXT);
    $stmt->bindValue(':next', $due, SQLITE3_TEXT);
    $stmt->bindValue(':exp', $expires, SQLITE3_TEXT);
    $stmt->bindValue(':c', $now, SQLITE3_TEXT);
    $stmt->bindValue(':u', $now, SQLITE3_TEXT);
    $stmt->execute();
    tp_event($db, 'push_test_scheduled');
    tp_json_response(['ok' => true, 'dueInSeconds' => 60, 'dueUtc' => $due]);
}

if ($action === 'sync') {
    $reminders = $data['reminders'] ?? [];
    if (!is_array($reminders)) tp_json_response(['ok' => false, 'msg' => 'Invalid reminder list.'], 400);
    if (count($reminders) > 700) tp_json_response(['ok' => false, 'msg' => 'Too many reminders in one sync.'], 400);

    $db->exec('BEGIN IMMEDIATE');
    try {
        $keep = [];
        $up = $db->prepare('INSERT INTO push_reminders
            (device_id, reminder_key, due_utc, persistence, next_send_utc, sent_count, state, expires_utc, created_utc, updated_utc)
            VALUES (:d,:k,:due,:p,:next,0,"pending",:exp,:c,:u)
            ON CONFLICT(device_id, reminder_key) DO UPDATE SET
              due_utc=:due, persistence=:p,
              next_send_utc=CASE
                WHEN push_reminders.due_utc<>:due OR push_reminders.state<>"pending" THEN :next
                ELSE push_reminders.next_send_utc END,
              sent_count=CASE WHEN push_reminders.due_utc<>:due THEN 0 ELSE push_reminders.sent_count END,
              state="pending", expires_utc=:exp, updated_utc=:u');

        foreach ($reminders as $item) {
            if (!is_array($item)) continue;
            $key = substr(trim((string)($item['key'] ?? '')), 0, 180);
            $dueRaw = trim((string)($item['dueUtc'] ?? ''));
            $persistence = (string)($item['persistence'] ?? 'persistent');
            if (!in_array($persistence, ['gentle','persistent','alarm'], true)) $persistence = 'persistent';
            if ($key === '') continue;
            $ts = strtotime($dueRaw);
            if (!$ts || $ts < time() - 36 * 3600 || $ts > time() + 45 * 86400) continue;
            $due = gmdate('c', $ts);
            $next = gmdate('c', max(time() + 2, $ts));
            $expiryWindow = $persistence === 'gentle' ? 3 * 3600 : 36 * 3600;
            $exp = gmdate('c', max($ts + $expiryWindow, time() + 900));

            $up->bindValue(':d', $deviceId, SQLITE3_TEXT);
            $up->bindValue(':k', $key, SQLITE3_TEXT);
            $up->bindValue(':due', $due, SQLITE3_TEXT);
            $up->bindValue(':p', $persistence, SQLITE3_TEXT);
            $up->bindValue(':next', $next, SQLITE3_TEXT);
            $up->bindValue(':exp', $exp, SQLITE3_TEXT);
            $up->bindValue(':c', $now, SQLITE3_TEXT);
            $up->bindValue(':u', $now, SQLITE3_TEXT);
            $up->execute();
            $keep[] = $key;
        }

        if ($keep) {
            $placeholders = [];
            foreach ($keep as $i => $_) $placeholders[] = ':k' . $i;
            $sql = 'DELETE FROM push_reminders WHERE device_id=:d AND reminder_key NOT IN (' . implode(',', $placeholders) . ')';
            $del = $db->prepare($sql);
            $del->bindValue(':d', $deviceId, SQLITE3_TEXT);
            foreach ($keep as $i => $key) $del->bindValue(':k' . $i, $key, SQLITE3_TEXT);
            $del->execute();
        } else {
            $del = $db->prepare('DELETE FROM push_reminders WHERE device_id=:d');
            $del->bindValue(':d', $deviceId, SQLITE3_TEXT);
            $del->execute();
        }
        $touch = $db->prepare('UPDATE push_subscriptions SET updated_utc=:u WHERE device_id=:d');
        $touch->bindValue(':u', $now, SQLITE3_TEXT);
        $touch->bindValue(':d', $deviceId, SQLITE3_TEXT);
        $touch->execute();
        $db->exec('COMMIT');
    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        tp_json_response(['ok' => false, 'msg' => 'Could not synchronise reminders.'], 500);
    }
    tp_event($db, 'push_sync');
    tp_json_response(['ok' => true, 'count' => count($keep), 'syncedUtc' => $now]);
}

tp_json_response(['ok' => false, 'msg' => 'Unknown action.'], 400);
