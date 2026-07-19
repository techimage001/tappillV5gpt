const CACHE = "tappill-v7-2";
const SHELL = [
  "/", "/index.html", "/app.html", "/manifest.json", "/favicon.ico",
  "/favicon-48x48.png", "/apple-touch-icon.png", "/icons/icon-192.png",
  "/icons/icon-512.png", "/icons/badge-96.png", "/privacy-policy.html",
  "/terms.html", "/contact.html"
];

self.addEventListener("install", event => {
  event.waitUntil(
    caches.open(CACHE)
      .then(cache => cache.addAll(SHELL))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener("activate", event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", event => {
  const url = new URL(event.request.url);
  if (event.request.method !== "GET" || url.origin !== self.location.origin) return;
  if (url.pathname.endsWith(".php")) return;

  const isNavigation = event.request.mode === "navigate";
  event.respondWith(
    fetch(new Request(event.request, {cache: "no-cache"})).then(response => {
      if (response && response.ok) {
        const copy = response.clone();
        caches.open(CACHE).then(cache => cache.put(event.request, copy));
      }
      return response;
    }).catch(async () => {
      const cached = await caches.match(event.request);
      if (cached) return cached;
      return isNavigation ? caches.match("/app.html") : Response.error();
    })
  );
});

self.addEventListener("push", event => {
  let payload = {};
  try { payload = event.data ? event.data.json() : {}; } catch (e) {}

  const options = {
    body: payload.body || "A scheduled medication reminder is due. Tap to open TapPill.",
    icon: "/icons/icon-192.png",
    badge: "/icons/badge-96.png",
    tag: payload.tag || "tappill-due-reminder",
    renotify: true,
    requireInteraction: true,
    silent: false,
    vibrate: [300, 120, 300, 120, 500],
    timestamp: Date.now(),
    data: {url: payload.url || "/app.html?from=push"},
    actions: [{action: "open", title: "Open TapPill"}]
  };

  event.waitUntil(
    self.registration.showNotification(payload.title || "TapPill medication reminder", options)
  );
});

self.addEventListener("notificationclick", event => {
  event.notification.close();
  const target = new URL(event.notification.data?.url || "/app.html?from=push", self.location.origin).href;
  event.waitUntil((async () => {
    const windows = await self.clients.matchAll({type: "window", includeUncontrolled: true});
    for (const client of windows) {
      if ("navigate" in client) await client.navigate(target);
      if ("focus" in client) return client.focus();
    }
    return self.clients.openWindow(target);
  })());
});

self.addEventListener("pushsubscriptionchange", event => {
  event.waitUntil(
    self.clients.matchAll({type: "window", includeUncontrolled: true}).then(clients => {
      clients.forEach(client => client.postMessage({type: "TAPPILL_PUSH_SUBSCRIPTION_CHANGED"}));
    })
  );
});
