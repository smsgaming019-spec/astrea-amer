/* ASTREA: shows a business's offer on the customer's phone and opens it when pressed. Stores nothing. */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
self.addEventListener('push', (e) => {
    let d;
    try { d = e.data.json(); } catch { return; }
    e.waitUntil(self.registration.showNotification(d.title, {
        body: d.body, icon: d.icon || '/brand/app-192.png', image: d.image || undefined, dir: d.dir, tag: d.tag, data: { url: d.url },
    }));
});
self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = new URL(e.notification.data.url);
    if (url.origin === self.location.origin) e.waitUntil(self.clients.openWindow(url.href));
});
