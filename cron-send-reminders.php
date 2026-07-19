<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/* Run this file as a PHP cron job. Web execution is intentionally blocked. */
if (PHP_SAPI !== 'cli') {
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    http_response_code(403);
    exit('Run this file from the Hostinger Cron Jobs panel.');
}

$db = tp_db();
$now = gmdate('c');
$db->exec("DELETE FROM push_reminders WHERE expires_utc < '" . SQLite3::escapeString($now) . "'");

$q = $db->prepare('SELECT r.id, r.device_id, r.reminder_key, r.persistence, r.sent_count, r.expires_utc, s.endpoint
    FROM push_reminders r JOIN push_subscriptions s ON s.device_id=r.device_id
    WHERE r.state="pending" AND r.next_send_utc<=:n AND r.expires_utc>:n
    ORDER BY r.next_send_utc ASC LIMIT 100');
$q->bindValue(':n', $now, SQLITE3_TEXT);
$res = $q->execute();
$sent = 0; $failed = 0; $removed = 0;

function tp_repeat_delay(string $persistence, int $sentCount): ?int {
    $plans = [
        'gentle' => [0],
        'persistent' => [0, 5, 10, 20, 40],
        'alarm' => [0, 3, 6, 10, 15, 30, 60],
    ];
    $plan = $plans[$persistence] ?? $plans['persistent'];
    $nextIndex = $sentCount + 1;
    if (!isset($plan[$nextIndex])) return null;
    return max(1, ($plan[$nextIndex] - $plan[$sentCount]) * 60);
}

while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    try {
        $result = tp_send_empty_push((string)$row['endpoint']);
    } catch (Throwable $e) {
        $result = ['ok'=>false,'status'=>0,'gone'=>false,'error'=>$e->getMessage()];
    }

    if (!empty($result['ok'])) {
        $sent++;
        $newCount = (int)$row['sent_count'] + 1;
        $delay = tp_repeat_delay((string)$row['persistence'], (int)$row['sent_count']);
        if ($delay === null) {
            $u = $db->prepare('UPDATE push_reminders SET sent_count=:c, state="sent", updated_utc=:u WHERE id=:id');
        } else {
            $u = $db->prepare('UPDATE push_reminders SET sent_count=:c, next_send_utc=:next, updated_utc=:u WHERE id=:id');
            $u->bindValue(':next', gmdate('c', time() + $delay), SQLITE3_TEXT);
        }
        $u->bindValue(':c', $newCount, SQLITE3_INTEGER);
        $u->bindValue(':u', $now, SQLITE3_TEXT);
        $u->bindValue(':id', (int)$row['id'], SQLITE3_INTEGER);
        $u->execute();
        $s = $db->prepare('UPDATE push_subscriptions SET last_success_utc=:u, failure_count=0 WHERE device_id=:d');
        $s->bindValue(':u', $now, SQLITE3_TEXT);
        $s->bindValue(':d', $row['device_id'], SQLITE3_TEXT);
        $s->execute();
    } elseif (!empty($result['gone'])) {
        $removed++;
        $d = $db->prepare('DELETE FROM push_subscriptions WHERE device_id=:d');
        $d->bindValue(':d', $row['device_id'], SQLITE3_TEXT);
        $d->execute();
    } else {
        $failed++;
        $s = $db->prepare('UPDATE push_subscriptions SET failure_count=failure_count+1, updated_utc=:u WHERE device_id=:d');
        $s->bindValue(':u', $now, SQLITE3_TEXT);
        $s->bindValue(':d', $row['device_id'], SQLITE3_TEXT);
        $s->execute();
        $u = $db->prepare('UPDATE push_reminders SET next_send_utc=:next, updated_utc=:u WHERE id=:id');
        $u->bindValue(':next', gmdate('c', time() + 10 * 60), SQLITE3_TEXT);
        $u->bindValue(':u', $now, SQLITE3_TEXT);
        $u->bindValue(':id', (int)$row['id'], SQLITE3_INTEGER);
        $u->execute();
    }
}

echo sprintf("TapPill push cron %s | sent=%d failed=%d removed=%d\n", $now, $sent, $failed, $removed);
