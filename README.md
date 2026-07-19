# TapPill v7

TapPill is a privacy-first medication reminder web app for `https://tappill.com`.

## What this release adds

- Reliable Reminders using standards-based Web Push when the app is closed and online.
- Existing full-screen alarm, sound, spoken reminders and recorded voices while the app is open.
- Anonymous server scheduling: medication names, doses, recordings and history stay on the device.
- Free email-account verification after three sessions.
- Stable favicon package for browser tabs, installed apps and search results.
- Complete canonical, Open Graph, Twitter and Schema.org metadata.
- XML and text sitemaps, robots.txt, IndexNow key and a password-protected IndexNow submission page.
- HTTPS/non-www canonical redirects, PWA caching and safer HTTP headers.

## Important files

- `index.html` — public landing page.
- `app.html` — medication reminder application.
- `sw.js` — offline cache and closed-app notification handler.
- `push-api.php` — registers devices and synchronises anonymous reminder timestamps.
- `cron-send-reminders.php` — sends due Web Push notifications.
- `config.php` — shared database, VAPID and security functions.
- `indexnow.php` — password-protected IndexNow submission tool.
- `sitemap.xml`, `sitemap.txt`, `robots.txt` — crawler discovery.
- `favicon.ico`, `favicon-48x48.png`, `apple-touch-icon.png`, `icons/` — icon package.
- `og-image.png` — 1200 × 630 social sharing image.

Start with `DEPLOY-START-HERE.md`.
