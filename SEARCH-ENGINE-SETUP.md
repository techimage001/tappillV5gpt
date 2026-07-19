# Search-engine discovery and indexing setup

The repository supplies the technical files needed for broad crawler discovery:

- Canonical HTTPS/non-www URLs.
- Indexable HTML metadata.
- `robots.txt` with the sitemap location.
- `sitemap.xml` and `sitemap.txt`.
- IndexNow ownership key at the site root.
- Password-protected `indexnow.php` submission tool.
- Stable square favicon files and a 1200 × 630 sharing image.

These files make TapPill eligible for crawling; no file can guarantee that a search engine will index or rank a page.

## Google Search Console

1. Verify the `tappill.com` domain property using the DNS TXT record supplied by Google.
2. Submit `https://tappill.com/sitemap.xml`.
3. Inspect and request indexing for:
   - `https://tappill.com/`
   - `https://tappill.com/app.html`
4. After deployment, request indexing of the homepage again so Google can reprocess the favicon.

Google does not use IndexNow, so Search Console and the XML sitemap remain important.

## Bing Webmaster Tools

1. Add or import the `tappill.com` property.
2. Submit `https://tappill.com/sitemap.xml`.
3. Open `https://tappill.com/indexnow.php` and submit all sitemap URLs.
4. Use Bing URL Inspection to confirm that the homepage and app are crawlable.

## Other search engines

Submit the same XML sitemap in any webmaster portal you actively use, including Yandex Webmaster, Naver Search Advisor and Baidu Search Resource Platform where available to your market and account. IndexNow submissions are shared among participating search engines, but non-participating engines may still require their own verification and sitemap submission.

## Favicon checks

The homepage points to a stable root-level favicon:

- `/favicon.ico` — 16, 32 and 48 pixel sizes.
- `/favicon-48x48.png` — stable 48 × 48 search favicon.
- `/apple-touch-icon.png` — 180 × 180.
- `/icons/icon-192.png` and `/icons/icon-512.png` — installed PWA icons.

Search-result favicon changes are not immediate. A crawler must revisit the homepage and icon, and display is still controlled by the search engine.
