// Deteksi build baru tanpa user harus clear cache.
// SPA yang tetap terbuka (atau di-resume dari background) masih memakai JS lama di memori.
// Kita bandingkan file main.js yang sedang berjalan dengan /build/manifest.json di server;
// jika berbeda, muat ulang halaman pada saat yang aman.

const MANIFEST_URL = '/build/manifest.json';
const ENTRY = 'resources/js/mobile-app/main.js';
const CHECK_INTERVAL_MS = 60 * 1000;
const RELOAD_GUARD_KEY = 'mobile-spa:update-reload';

// Halaman berisi isian form: jangan reload paksa, tunggu user pindah halaman.
const FORM_ROUTES = new Set([
    'checkout',
    'payment',
    'checkout-address-new',
    'account-profile',
    'account-addresses',
    'account-password',
    'login',
    'register',
]);

const runningEntry = (entryUrl) => {
    const match = new URL(entryUrl, window.location.href).pathname.match(/\/build\/(assets\/[^/]+\.js)$/);
    return match ? match[1] : null;
};

const alreadyReloadedFor = (file) => {
    try {
        return sessionStorage.getItem(RELOAD_GUARD_KEY) === file;
    } catch {
        return false;
    }
};

const markReloadFor = (file) => {
    try {
        sessionStorage.setItem(RELOAD_GUARD_KEY, file);
    } catch {
        // abaikan
    }
};

const isChunkLoadError = (error) => /dynamically imported module|Importing a module script failed|Failed to fetch|Loading chunk|error loading dynamically/i
    .test(String(error?.message || error || ''));

// entryUrl = import.meta.url dari main.js (URL file main-<hash>.js yang sedang berjalan).
export const installAppUpdateCheck = (router, entryUrl) => {
    const current = runningEntry(entryUrl);
    // Mode dev (Vite server) tidak memakai /build, jadi tidak perlu dicek.
    if (!current) return;

    let latest = null;
    let lastCheck = 0;
    let checking = null;

    const outdated = () => Boolean(latest && latest !== current && !alreadyReloadedFor(latest));

    const check = async (force = false) => {
        if (checking) return checking;
        if (!force && Date.now() - lastCheck < CHECK_INTERVAL_MS) return outdated();

        checking = (async () => {
            try {
                const response = await fetch(`${MANIFEST_URL}?t=${Date.now()}`, { cache: 'no-store', credentials: 'same-origin' });
                if (response.ok) {
                    const manifest = await response.json();
                    latest = manifest?.[ENTRY]?.file || latest;
                }
            } catch {
                // offline / gagal: pakai versi yang sedang berjalan
            } finally {
                lastCheck = Date.now();
                checking = null;
            }

            return outdated();
        })();

        return checking;
    };

    const hardNavigate = (path) => {
        markReloadFor(latest || 'chunk-error');
        window.location.assign(path);
    };

    // Pindah halaman saat ada versi baru → muat halaman tujuan secara penuh (terasa seperti navigasi biasa).
    router.beforeEach(async (to, from) => {
        if (!from.name) return true;
        if (await check()) {
            hardNavigate(to.fullPath);
            return false;
        }

        return true;
    });

    // File chunk lama sudah tidak ada di server setelah deploy → muat ulang ke halaman tujuan.
    router.onError((error, to) => {
        if (!isChunkLoadError(error) || alreadyReloadedFor('chunk-error')) return;
        hardNavigate(to?.fullPath || window.location.pathname + window.location.search);
    });

    // User kembali membuka aplikasi dari background.
    document.addEventListener('visibilitychange', async () => {
        if (document.visibilityState !== 'visible') return;
        if (!(await check(true))) return;
        if (FORM_ROUTES.has(router.currentRoute.value.name)) return;
        hardNavigate(router.currentRoute.value.fullPath);
    });

    check(true);
};
