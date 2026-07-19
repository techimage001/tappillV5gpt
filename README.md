# TapPill v7.2

TapPill is a privacy-first medication reminder web app for `https://tappill.com`.

## What this release fixes

- Restores audible alarm pings, browser-spoken reminders and personal recordings after the user enables browser audio.
- Repairs stale Web Push subscriptions when the server VAPID key and browser subscription no longer match.
- Adds an immediate provider test that does not depend on the scheduled cron job.
- Adds a one-minute Lock Screen test plus server-scheduler heartbeat and provider error diagnostics.
- Requests notification permission only after a direct user tap.
- Removes Google AdSense, advertising scripts, `ads.txt` and all advertisement spaces.
- Keeps medication names, doses, recordings and history on the user's device.
- Preserves the complete favicon, metadata, sitemap, robots and IndexNow setup.

## Reminder behaviour

- **App open:** full-screen alarm, audible ping, spoken reminder or personal recording, and vibration where the browser/device permits it.
- **App closed and online:** generic system Web Push notification. It can appear on the Lock Screen when notification permission and operating-system settings allow it.
- A fully closed web app cannot play a custom spoken or recorded voice. That voice starts after the user opens TapPill and enables browser sound.

## Important files

- `index.html` — public landing page.
- `app.html` — medication reminder application.
- `sw.js` — offline cache and closed-app notification handler.
- `push-api.php` — push registration, immediate testing, diagnostics and anonymous reminder synchronisation.
- `cron-send-reminders.php` — sends scheduled closed-app notifications and records a scheduler heartbeat.
- `config.php` — shared database, VAPID and Web Push functions.
- `indexnow.php` — password-protected IndexNow submission tool.
- `sitemap.xml`, `sitemap.txt`, `robots.txt` — crawler discovery.

Start with `DEPLOY-START-HERE.md`.
