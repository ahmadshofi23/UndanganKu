/*
 * Service worker pemindai check-in.
 *
 * Alasannya satu: tanpa ini, satu kali muat ulang di gedung tanpa sinyal
 * membuat pemindai mati total — dan ponsel memuat ulang sendiri setelah
 * terkunci lama, justru di tengah acara. Antrean kehadiran yang belum
 * terkirim ikut terkunci di balik halaman yang tidak bisa dibuka.
 *
 * Cakupannya hanya /scan/. Tidak ada halaman lain di situs ini yang
 * perlu bekerja luring, dan service worker yang mencakup lebih luas
 * berarti lebih banyak hal yang bisa disajikan basi.
 *
 * Berkas ini dibangkitkan Blade supaya nama berkas aset yang ber-hash
 * ikut berubah tiap rilis; itu yang membuat cache lama terbuang.
 */

const VERSI = @json($version);
const CACHE = `uk-scan-${VERSI}`;
const ASET = @json($assets);

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE)
            // Satu aset gagal diunduh tidak boleh menggagalkan pemasangan:
            // lebih baik sebagian tersimpan daripada tidak sama sekali.
            .then((cache) => Promise.allSettled(ASET.map((url) => cache.add(url))))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((kunci) => Promise.all(
                kunci.filter((k) => k.startsWith('uk-scan-') && k !== CACHE)
                    .map((k) => caches.delete(k)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    /*
     * Halaman pemindai: jaringan dulu, cache sebagai jaring pengaman.
     * Jaringan dulu karena salinan segar memuat daftar tamu terbaru dan
     * sesi yang masih sah; cache dipakai hanya ketika jaringan memang
     * tidak menjawab.
     */
    if (request.mode === 'navigate' && url.pathname.startsWith('/scan/')) {
        event.respondWith(
            fetch(request)
                .then((res) => {
                    const salinan = res.clone();
                    caches.open(CACHE).then((c) => c.put(request, salinan));
                    return res;
                })
                .catch(() => caches.match(request).then((cached) => cached ?? Response.error())),
        );

        return;
    }

    // Aset ber-hash: isinya tidak pernah berubah untuk URL yang sama,
    // jadi cache lebih dulu, dan jaringan hanya untuk yang belum ada.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => cached ?? fetch(request).then((res) => {
                const salinan = res.clone();
                caches.open(CACHE).then((c) => c.put(request, salinan));
                return res;
            })),
        );
    }

    /*
     * Sisanya — termasuk POST check-in dan GET rekap — sengaja tidak
     * disentuh. Permintaan yang gagal harus benar-benar gagal supaya
     * antrean luring tahu catatannya belum sampai.
     */
});
