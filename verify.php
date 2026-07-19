<?php
/* verify.php — the link in the email lands here. Marks the lead verified,
   then unlocks TapPill in this browser via localStorage. */
require __DIR__ . '/config.php';
header('X-Robots-Tag: noindex, nofollow');

$ok = false; $msg = 'That link is not valid.'; $email = '';
try {
    $token = preg_replace('/[^a-f0-9]/', '', $_GET['t'] ?? '');
    if (strlen($token) === 32) {
        $db = tp_db();
        $stmt = $db->prepare('SELECT id, email, verified, token_created FROM leads WHERE token = :t');
        $stmt->bindValue(':t', $token);
        $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
        if ($row) {
            $age = time() - strtotime($row['token_created'] . ' UTC');
            if ($age > VERIFY_EXPIRY_HOURS * 3600) {
                $msg = 'That link has expired. Please request a new one from the app.';
            } else {
                $email = $row['email'];
                if ((int)$row['verified'] !== 1) {
                    $u = $db->prepare('UPDATE leads SET verified = 1, verified_at = :n, token = NULL WHERE id = :id');
                    $u->bindValue(':n', gmdate('Y-m-d H:i:s')); $u->bindValue(':id', $row['id']); $u->execute();
                    tp_event($db, 'verified');
                    @mail(NOTIFY_EMAIL, 'Verified TapPill signup: ' . $email,
                          "Confirmed email: $email\nWhen: " . gmdate('Y-m-d H:i:s') . " UTC\n", 'From: ' . FROM_EMAIL);
                }
                $ok = true;
            }
        }
    }
} catch (Throwable $e) { $msg = 'Something went wrong. Please try the link again.'; }
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= $ok ? 'Email confirmed' : 'Link problem' ?> | TapPill</title>
<style>
:root{--bg:#f9fafb;--card:#fff;--ink:#141031;--muted:#6b7280;--teal:#0d9488;--green:#059669;--line:#e5e7eb;--red:#dc2626}
@media(prefers-color-scheme:dark){:root{--bg:#141031;--card:#1e1b3a;--ink:#f3f4f6;--muted:#9ca3af;--line:#2d2a4a}}
*{box-sizing:border-box}body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--ink);display:flex;align-items:center;justify-content:center;min-height:100vh;padding:22px}
.card{background:var(--card);border:1px solid var(--line);border-radius:22px;max-width:460px;width:100%;padding:34px 26px;text-align:center;box-shadow:0 24px 60px -24px rgba(20,16,49,.3)}
.crest{width:60px;height:60px;margin:0 auto 16px;border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:30px;background:rgba(13,148,136,.12)}
.crest.ok{background:rgba(5,150,105,.14)}
h1{font-size:22px;margin:0 0 10px}p{color:var(--muted);font-size:14.5px;line-height:1.55;margin:0 0 18px}
.kick{font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--teal);margin-bottom:8px}
.btn{display:inline-block;background:var(--teal);color:#fff;text-decoration:none;font-weight:800;padding:13px 26px;border-radius:14px;font-size:15px}
a.link{color:var(--teal)}
</style></head><body>
<div class="card">
  <div class="crest <?= $ok?'ok':'' ?>"><?= $ok ? '✓' : '✕' ?></div>
  <?php if ($ok): ?>
    <p class="kick">Email confirmed</p>
    <h1>You're in. Everything stays unlocked.</h1>
    <p>Thanks for confirming <strong><?= htmlspecialchars($email) ?></strong>. Every TapPill feature is now yours, free, on this device.</p>
    <a class="btn" href="app.html">Open TapPill</a>
    <p style="margin-top:16px;font-size:12.5px">You can unsubscribe from any email we send, and ask us to delete your address anytime via the <a class="link" href="contact.html">contact page</a>.</p>
  <?php else: ?>
    <p class="kick">Link problem</p>
    <h1>We couldn't confirm that link</h1>
    <p><?= htmlspecialchars($msg) ?></p>
    <a class="btn" href="app.html">Back to TapPill</a>
  <?php endif; ?>
</div>
<?php if ($ok): ?>
<script>
  try {
    localStorage.setItem("tp_verified_email", <?= json_encode($email) ?>);
    localStorage.setItem("tp_pending_verify", "");
  } catch(e){}
</script>
<?php endif; ?>
</body></html>
