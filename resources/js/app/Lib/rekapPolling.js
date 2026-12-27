/**
 * Penyegar berkala untuk layar rekap kehadiran.
 *
 * Polling, bukan WebSocket. Satu proses lagi yang harus tetap hidup
 * adalah harga yang tidak sebanding untuk penghitung yang berubah
 * beberapa kali semenit — dan halaman ini dibuka justru saat acara
 * berlangsung, ketika tidak ada seorang pun yang sempat memperbaiki
 * proses yang mati.
 *
 * Sengaja bukan composable Vue: tanpa daur hidup komponen, perilakunya
 * bisa diuji apa adanya.
 */

export const JEDA_MS = 8000;

export function mulaiPolling({ url, terima, gagal, jeda = JEDA_MS }) {
    async function segarkan() {
        /*
         * Tab yang tersembunyi tidak perlu disegarkan. Laptop panitia
         * sering ditinggal terbuka sepanjang acara, dan permintaan tiap
         * 8 detik sepanjang malam tidak ada yang membacanya.
         */
        if (document.visibilityState !== 'visible') {
            return;
        }

        try {
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!res.ok) {
                gagal(true);
                return;
            }

            const { data } = await res.json();
            terima(data);
            gagal(false);
        } catch {
            /*
             * Sinyal putus sesaat bukan alasan mengosongkan layar:
             * angka terakhir tetap ditampilkan, hanya ditandai basi.
             */
            gagal(true);
        }
    }

    const timer = setInterval(segarkan, jeda);

    // Panitia yang kembali ke tab ini ingin angka sekarang, bukan angka
    // delapan detik lagi.
    document.addEventListener('visibilitychange', segarkan);

    return {
        segarkan,
        hentikan() {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', segarkan);
        },
    };
}
