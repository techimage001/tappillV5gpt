# TapPill v7.2 reliable reminders

TapPill uses two reminder layers.

## App open

The on-device scheduler checks medication times and can show:

- A full-screen persistent reminder.
- Alarm pings.
- Browser-spoken medication name and dose.
- A personal recording stored on the device.
- Vibration where supported.

Because browsers block automatic audio until the user interacts, the user must press **Settings → Sound & voice test → Enable & test** at least once. The alarm screen also contains **Start sound & voice** as a recovery control.

## App closed and online

1. The user presses Enable and grants notification permission.
2. The browser creates a PushSubscription tied to TapPill's VAPID public key.
3. TapPill stores only the anonymous endpoint and UTC reminder times.
4. Hostinger runs `cron-send-reminders.php`.
5. The server sends an empty privacy-preserving Web Push request.
6. `sw.js` displays a generic system notification.
7. Tapping it opens TapPill, where medication details remain local.

## Why v7.2 renews subscriptions

A browser PushSubscription is tied to the application-server VAPID key used when it was created. If the server key changes but the old browser subscription is reused, the push provider can reject delivery. **Repair / renew** now unsubscribes the old browser endpoint and creates a new subscription using the current server key.

## Built-in diagnostics

- **Test now:** sends immediately and reports the push provider HTTP response. It does not need cron.
- **Refresh:** shows provider status, pending reminders, last server error and cron heartbeat.
- **Lock-screen test:** schedules a notification for about one minute later and verifies that cron has run recently before starting.

## Lock Screen requirements

Notification permission is requested only after a direct user tap. The operating system decides whether the alert appears on the Lock Screen and whether it makes a sound.

- iPhone/iPad: install TapPill to the Home Screen first, then grant permission from the installed web app.
- Android: allow TapPill/Chrome notifications, Lock Screen display and background activity.
- Windows: allow Chrome notifications and permit Chrome background apps to continue after the browser window closes.

A web app cannot bypass Silent, Focus, Do Not Disturb, battery restrictions or a powered-off device. A fully closed web app also cannot play the user's custom spoken or recorded voice; it can show the system notification, then start the full voice alarm after TapPill is opened.

## Server data stored

- Anonymous device ID and token hash.
- Browser push endpoint and subscription keys.
- Opaque reminder key and UTC due time.
- Reminder persistence level.
- Provider response, failure count and cron heartbeat for troubleshooting.

Medication name, dose, condition, recording and adherence history are not stored on the server.
