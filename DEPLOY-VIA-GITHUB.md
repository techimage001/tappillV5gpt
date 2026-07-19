# GitHub deployment notes — TapPill v7.2

Replace the public TapPill repository contents with this package, but preserve the server-only `tappill_private` folder outside `public_html`.

After deployment:

1. Hard-refresh the live site and confirm Settings shows **TapPill v7.2**.
2. Confirm the service worker contains cache name `tappill-v7-2`.
3. Open `/push-api.php` and confirm it returns successful JSON.
4. In TapPill Settings, press **Enable & test** for sound and voice.
5. Press **Repair / renew** for closed-app notifications.
6. Press **Test now** and note the provider HTTP result.
7. Confirm the Hostinger cron heartbeat says **running** before using the Lock-screen test.
8. Test one account-verification email.
9. Submit URLs through `indexnow.php`.

This package contains no Google AdSense code, advertisement spaces or `ads.txt`.
