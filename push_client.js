/*
 * Klien Web Push OK-KANTIN7.
 * - Mendaftarkan service worker
 * - Meminta izin notifikasi lewat tombol (harus interaksi user)
 * - Menyimpan / menghapus subscription ke server
 * - Menyelaraskan subscription lama saat halaman dibuka
 *
 * Markup yang dipakai:
 *   <button data-push-toggle><span data-push-label>Aktifkan notifikasi</span></button>
 *   <div data-push-banner class="hidden">...</div>
 */

(function () {
    'use strict';

    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return;
    }

    var SW_URL = 'push-sw.js?v=1';
    var VAPID_URL = 'push_vapid.php';
    var SAVE_URL = 'push_simpan.php';
    var DELETE_URL = 'push_hapus.php';
    var TEST_URL = 'push_test.php';

    var state = 'loading';
    var OPT_OUT_KEY = 'ok7_push_off';

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.content) return meta.content;

        var input = document.querySelector('input[name="csrf_token"]');
        return input ? input.value : '';
    }

    function urlBase64ToUint8Array(base64String) {
        var padding = new Array((4 - (base64String.length % 4)) % 4 + 1).join('=');
        var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        var raw = atob(base64);
        var out = new Uint8Array(raw.length);

        for (var i = 0; i < raw.length; i++) {
            out[i] = raw.charCodeAt(i);
        }

        return out;
    }

    function postJson(url, payload) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken()
            },
            body: JSON.stringify(payload || {})
        });
    }

    function registerSW() {
        return navigator.serviceWorker.register(SW_URL, { scope: './' });
    }

    function getRegistration() {
        if (navigator.serviceWorker.getRegistration) {
            return navigator.serviceWorker.getRegistration();
        }
        return Promise.resolve(null);
    }

    function saveSubscription(sub) {
        return postJson(SAVE_URL, { subscription: sub.toJSON() })
            .then(function (res) { return res.ok; })
            .catch(function () { return false; });
    }

    function subscribe(reg) {
        return fetch(VAPID_URL, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (res) {
                if (!res.ok) throw new Error('vapid');
                return res.text();
            })
            .then(function (key) {
                key = key.trim();
                if (!key) throw new Error('vapid-empty');

                return reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(key)
                });
            });
    }

    function enable() {
        if (Notification.permission === 'denied') {
            return Promise.resolve({ ok: false, reason: 'denied' });
        }

        var ask = Notification.permission === 'granted'
            ? Promise.resolve('granted')
            : Notification.requestPermission();

        return ask.then(function (perm) {
            if (perm !== 'granted') {
                return { ok: false, reason: perm };
            }

            return registerSW().then(function (reg) {
                return navigator.serviceWorker.ready.then(function () {
                    return reg.pushManager.getSubscription().then(function (sub) {
                        return sub || subscribe(reg);
                    });
                }).then(function (sub) {
                    return saveSubscription(sub).then(function (saved) {
                        return { ok: saved, reason: saved ? 'ok' : 'save' };
                    });
                });
            });
        }).catch(function (err) {
            return { ok: false, reason: 'error', error: String((err && err.message) || err) };
        });
    }

    function disable() {
        return getRegistration().then(function (reg) {
            if (!reg || !reg.pushManager) return true;

            return reg.pushManager.getSubscription().then(function (sub) {
                if (!sub) return true;

                return postJson(DELETE_URL, { endpoint: sub.endpoint })
                    .catch(function () {})
                    .then(function () { return sub.unsubscribe(); })
                    .then(function () { return true; });
            });
        }).catch(function () { return false; });
    }

    function sync() {
        if (Notification.permission !== 'granted') {
            return Promise.resolve(Notification.permission === 'denied' ? 'denied' : 'inactive');
        }

        var optedOut = false;
        try {
            optedOut = localStorage.getItem(OPT_OUT_KEY) === '1';
        } catch (e) {}

        return getRegistration().then(function (reg) {
            if (!reg || !reg.pushManager) return 'inactive';

            return reg.pushManager.getSubscription().then(function (sub) {
                if (sub) {
                    return saveSubscription(sub).then(function () { return 'active'; });
                }

                // Pengguna pernah menekan "matikan": jangan aktifkan lagi diam-diam.
                if (optedOut) return 'inactive';

                return subscribe(reg).then(saveSubscription).then(function () {
                    return 'active';
                });
            });
        }).catch(function () { return 'inactive'; });
    }

    function setState(next) {
        state = next;

        var active = next === 'active';
        var denied = next === 'denied';

        document.querySelectorAll('[data-push-toggle]').forEach(function (btn) {
            btn.disabled = false;
            btn.classList.toggle('opacity-60', denied);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.title = active
                ? 'Notifikasi aktif — klik untuk mematikan'
                : (denied ? 'Notifikasi diblokir di browser' : 'Aktifkan notifikasi');

            if (active) {
                btn.style.background = '#ffd700';
                btn.style.color = '#800020';
            } else {
                btn.style.background = '';
                btn.style.color = '';
            }

            var label = btn.querySelector('[data-push-label]');
            if (label) {
                label.textContent = active
                    ? 'Notifikasi aktif'
                    : (denied ? 'Notifikasi diblokir' : 'Aktifkan notifikasi');
            }
        });

        document.querySelectorAll('[data-push-banner]').forEach(function (el) {
            el.classList.toggle('hidden', next !== 'inactive');
        });
    }

    function handleClick(event) {
        var btn = event.currentTarget;
        if (btn.disabled) return;

        if (state === 'denied') {
            alert('Notifikasi diblokir oleh browser.\n\nBuka pengaturan situs (ikon gembok di address bar) → Notifikasi → Izinkan, lalu muat ulang halaman.');
            return;
        }

        if (state === 'active') {
            if (!confirm('Matikan notifikasi di perangkat ini?')) return;

            btn.disabled = true;
            try { localStorage.setItem(OPT_OUT_KEY, '1'); } catch (e) {}
            disable().then(function () { setState('inactive'); });
            return;
        }

        btn.disabled = true;

        enable().then(function (result) {
            if (result.ok) {
                try { localStorage.removeItem(OPT_OUT_KEY); } catch (e) {}
                setState('active');
                postJson(TEST_URL, {}).catch(function () {});
            } else if (result.reason === 'denied') {
                setState('denied');
            } else {
                setState('inactive');

                if (result.reason === 'error') {
                    alert('Notifikasi gagal diaktifkan. Pastikan situs dibuka lewat HTTPS lalu coba lagi.');
                }
            }
        });
    }

    function init() {
        var toggles = document.querySelectorAll('[data-push-toggle]');
        if (!toggles.length) return;

        toggles.forEach(function (btn) {
            btn.addEventListener('click', handleClick);
        });

        if (Notification.permission === 'denied') {
            setState('denied');
            return;
        }

        setState('inactive');

        sync().then(function (result) {
            setState(result === 'active' ? 'active' : (result === 'denied' ? 'denied' : 'inactive'));
        });
    }

    window.OK7Push = { enable: enable, disable: disable, sync: sync };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
