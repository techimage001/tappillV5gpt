# Reliable Reminders architecture

TapPill uses two reminder layers.

## While TapPill is open

The on-device JavaScript engine checks schedules every 20 seconds and can show:

- Gentle notifications.
- Persistent reminders.
- A full-screen repeating alarm.
- Sound, speech, recorded voice and vibration where the browser allows them.

## While TapPill is closed and online

1. The browser creates an anonymous Web Push subscription.
2. TapPill sends only that subscription and UTC reminder timestamps to `push-api.php`.
3. `cron-send-reminders.php` checks due timestamps.
4. The server sends an empty Web Push message authenticated with an automatically generated VAPID key pair.
5. `sw.js` creates a generic notification: “A scheduled medication reminder is due.”
6. Tapping it opens TapPill, where medication details remain stored locally.

## Server data that is stored

- Anonymous device ID and authentication-token hash.
- Browser push endpoint.
- Browser user-agent string for troubleshooting.
- Opaque reminder key and UTC due timestamp.
- Reminder persistence setting.
- Delivery timestamps and failure count.

## Server data that is not stored

- Medication name or condition.
- Dose or unit.
- Recorded voice.
- Medication history or doctor report.
- Skip reason.

## Automatically generated VAPID keys

The first request to `push-api.php` creates a P-256 VAPID pair in:

`domains/tappill.com/tappill_private/vapid-keys.json`

The private key never enters the GitHub repository. Do not delete this file after users subscribe, because changing the key can invalidate existing subscriptions.
