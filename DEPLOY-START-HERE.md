# Deploy TapPill v7.2 through GitHub and Hostinger

## 1. Preserve the private folder

Do not delete this Hostinger folder if it already exists:

`domains/tappill.com/tappill_private/`

It contains verified account emails, private settings, the SQLite database and the Web Push VAPID key. GitHub deployment must update `public_html` only.

Do not delete `tappill_private/vapid-keys.json`. If that key changes, users must renew their browser push subscription. TapPill v7.2 can repair this from Settings.

## 2. Replace the GitHub repository files

Upload every file and folder inside this package to the root of the TapPill repository, including hidden `.htaccess` and the complete `icons` folder.

This release intentionally contains no AdSense script, advertisement placeholder or `ads.txt` file.

Do not upload your real `secrets.php` file to GitHub.

## 3. Deploy to Hostinger

Deploy the repository to TapPill's `public_html` directory. Confirm these URLs load:

- `https://tappill.com/`
- `https://tappill.com/app.html`
- `https://tappill.com/push-api.php`
- `https://tappill.com/sw.js`
- `https://tappill.com/favicon.ico`
- `https://tappill.com/manifest.json`
- `https://tappill.com/sitemap.xml`
- `https://tappill.com/robots.txt`

`push-api.php` should return JSON containing `"ok":true`, a public key and service version `1.2`. If it returns an error, check that Hostinger PHP has SQLite3, OpenSSL and outbound HTTPS enabled.

## 4. Replace the old cached app

After deployment:

1. Open `https://tappill.com/app.html`.
2. Press `Ctrl + Shift + R` on Windows, or clear TapPill site data once on a phone.
3. Reopen TapPill.
4. In Settings, confirm the footer says **TapPill v7.2**.

The service-worker cache is `tappill-v7-2`, so the previous broken files should be replaced.

## 5. Create the Hostinger cron job

In Hostinger:

1. Open **Websites → TapPill → Dashboard**.
2. Open **Advanced → Cron Jobs**.
3. Choose a PHP cron job.
4. Select the deployed `cron-send-reminders.php` file.
5. Run it every minute where the plan allows, or use the shortest available interval.
6. Save it and wait for at least one run.

Expected output resembles:

`TapPill push cron 2026-07-19T09:30:00+00:00 | sent=0 failed=0 removed=0`

## 6. Enable sound and voice

1. Open **TapPill → Settings → Reminders**.
2. Press **Enable & test** beside Sound & voice test.
3. Confirm you hear a short tone and the words “TapPill sound and spoken reminders are enabled.”
4. For a medicine, choose Spoken or My recording and use the Preview/Play button before saving.
5. Keep the device media volume above zero and check that the browser tab/site is not muted.

Browsers require a user tap before automatic audio can start. Repeat this test after restarting the browser if it blocks audio again.

## 7. Enable closed-app and Lock Screen notifications

1. Open TapPill from the device on which reminders are required.
2. On iPhone/iPad, first open TapPill in Safari, choose **Share → Add to Home Screen**, then launch the installed icon.
3. Open **Settings → Reminders**.
4. Press **Allow** or **Enable** and approve the browser notification permission.
5. Press **Repair / renew** once after deploying v7.2. This removes any subscription tied to an old VAPID key and creates a fresh one.
6. Press **Test now**. This contacts the push provider immediately and does not require cron.
7. A successful dialog shows the push provider HTTP status. Lock the screen and confirm the system notification appears.
8. Press **Refresh** and confirm the scheduler says **running**.
9. Press **Lock-screen test**, close TapPill and lock the device for about one minute.

Also allow Lock Screen notifications in the operating-system notification settings. Silent, Focus, Do Not Disturb, battery restrictions and browser background settings can suppress sound or visibility, and TapPill cannot override them.

## 8. Search-engine submission

1. Visit `https://tappill.com/indexnow.php`.
2. Sign in with the TapPill admin password.
3. Submit the sitemap URLs.
4. Submit `https://tappill.com/sitemap.xml` in Google Search Console and Bing Webmaster Tools.
5. Follow `SEARCH-ENGINE-SETUP.md` for other search engines.
