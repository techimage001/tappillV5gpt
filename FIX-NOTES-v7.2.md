# TapPill v7.2 reminder and advertising fix

## Fixed

- Added an explicit user-gesture audio unlock and audible test.
- Improved browser speech-synthesis startup and voice selection.
- Added playback verification for personal recordings.
- Added visible recovery buttons when automatic sound is blocked.
- Detects and renews stale Web Push subscriptions tied to a different VAPID key.
- Added an immediate push-provider test independent of cron.
- Added provider HTTP/error diagnostics and Hostinger cron heartbeat.
- Added a one-minute Lock Screen test.
- Requests notification permission only after the user presses Allow/Enable.
- Removed Google AdSense, advertising scripts, advertisement areas and ads.txt.
- Updated the service-worker cache to `tappill-v7-2`.

## Important limitation

Closed-app Web Push can display a system notification where the device permits it, including the Lock Screen. A fully closed web app cannot play TapPill's custom spoken or recorded voice; that audio begins after TapPill opens and browser sound is enabled.
