# GitHub deployment notes

Replace the contents of the existing TapPill repository with this package, but do not delete or commit the server-only `tappill_private` folder.

The deployment root must map directly to `public_html`, so `index.html`, `app.html`, `.htaccess`, `sw.js` and the PHP files sit at the domain root after deployment.

After each deployment:

1. Open the homepage in a private browser window.
2. Confirm `app.html` shows TapPill v7.0 in Settings.
3. Confirm `sw.js` is the v7 cache version.
4. Test one account-verification email.
5. Run the Reliable Reminders test.
6. Submit URLs through `indexnow.php`.

See `DEPLOY-START-HERE.md` for the complete process.
