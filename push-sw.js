/*
 * Service worker Web Push OK-KANTIN7.
 * Menampilkan notifikasi saat pesanan/pesan baru masuk, walau tab ditutup.
 */

'use strict';

self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('push', function (event) {
    var data = {};

    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            try {
                data = { body: event.data.text() };
            } catch (e2) {
                data = {};
            }
        }
    }

    if (!data || typeof data !== 'object') data = {};

    var title = data.title || 'OK-KANTIN7';
    var options = {
        body: data.body || 'Ada aktivitas baru di OK-KANTIN7.',
        icon: data.icon || 'push-icon-192.png',
        tag: data.tag || 'ok7',
        renotify: !!data.renotify,
        data: { url: data.url || './' },
        vibrate: Array.isArray(data.vibrate) ? data.vibrate : [90, 40, 90]
    };

    if (data.badge) options.badge = data.badge;

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    var target = (event.notification.data && event.notification.data.url) || './';

    event.waitUntil((async function () {
        var url;
        try {
            url = new URL(target, self.location.origin).href;
        } catch (e) {
            url = self.location.origin + '/';
        }

        var list = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        var targetUrl = new URL(url);

        for (var i = 0; i < list.length; i++) {
            var client = list[i];
            try {
                var clientUrl = new URL(client.url);
                if (clientUrl.origin === targetUrl.origin && clientUrl.pathname === targetUrl.pathname) {
                    await client.focus();
                    if ('navigate' in client) {
                        try { await client.navigate(url); } catch (e) {}
                    }
                    return;
                }
            } catch (e) {}
        }

        await self.clients.openWindow(url);
    })());
});
