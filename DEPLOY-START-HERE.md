# Deploy TapPill v7 through GitHub and Hostinger

## 1. Preserve the private folder

Do not delete this Hostinger folder if it already exists:

`domains/tappill.com/tappill_private/`

It contains your verified account emails and private settings. GitHub deployment should update `public_html` only.

If `tappill_private/secrets.php` does not exist, follow `SECRETS-SETUP.md` before testing account verification.

## 2. Upload this repository to GitHub

Upload every file and folder in this package to the root of the TapPill repository, including hidden `.htaccess` and the `icons` folder.

Do not upload your real `secrets.php` file to GitHub.

## 3. Deploy to Hostinger

Deploy the repository to the TapPill `public_html` directory. Confirm that these URLs load:

- `https://tappill.com/`
- `https://tappill.com/app.html`
- `https://tappill.com/favicon.ico`
- `https://tappill.com/favicon-48x48.png`
- `https://tappill.com/manifest.json`
- `https://tappill.com/sitemap.xml`
- `https://tappill.com/robots.txt`
- `https://tappill.com/ads.txt`

## 4. Create the closed-app reminder cron job

In Hostinger:

1. Open the TapPill website dashboard.
2. Open **Advanced → Cron Jobs**.
3. Choose **PHP** as the job type.
4. Select the deployed `cron-send-reminders.php` file.
5. Schedule it for every minute where the plan permits. If the control only permits a longer interval, choose the shortest available interval; notifications may arrive later by that interval.
6. Save it and inspect its output after the first run.

The expected output resembles:

`TapPill push cron ... | sent=0 failed=0 removed=0`

## 5. Test Reliable Reminders

1. Open `https://tappill.com/app.html` on a phone.
2. On iPhone/iPad, first use Safari → Share → **Add to Home Screen**, then open the installed icon.
3. Open **Settings → Reliable Reminders → Enable**.
4. Allow notifications.
5. Press **Test**.
6. Close TapPill and wait for the next cron run.
7. Tap the generic TapPill notification. TapPill should open and check due medications.

The full repeating alarm and recorded voice begin only when TapPill is open. A web app cannot override a switched-off device, Silent/Focus modes or operating-system restrictions.

## 6. Notify search engines

1. Visit `https://tappill.com/indexnow.php`.
2. Sign in using the same admin password used for `leads.php`.
3. Select **Submit sitemap URLs now**.
4. Follow `SEARCH-ENGINE-SETUP.md` for Google Search Console, Bing Webmaster Tools and other webmaster portals.

## 7. Final checks

- Create and verify a free TapPill email account.
- Add a medication due a few minutes ahead.
- Test Gentle, Persistent and Full Alarm modes while the app is open.
- Test Snooze, Skip and Taken actions.
- Confirm a JSON backup downloads and restores.
- Confirm the doctor report opens and prints.
- Confirm `www.tappill.com` redirects to `https://tappill.com/`.
