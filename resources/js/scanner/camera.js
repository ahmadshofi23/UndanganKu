/**
 * Pembacaan QR dari kamera.
 *
 * Dua jalur. `BarcodeDetector` dipakai bila ada — ia berjalan di luar
 * thread utama dan jauh lebih hemat baterai, dan baterai adalah hal nyata
 * ketika petugas memindai tiga jam tanpa colokan. Bila tidak ada, jsQR
 * dipakai: Safari iOS belum memilikinya, dan petugas memakai ponsel
 * mereka sendiri, bukan ponsel yang kita pilihkan.
 */

let jsQR = null;

async function muatJsQr() {
    if (jsQR === null) {
        // Diimpor saat dibutuhkan saja: ponsel yang punya BarcodeDetector
        // tidak perlu ikut mengunduh pembaca cadangan.
        jsQR = (await import('jsqr')).default;
    }

    return jsQR;
}

export function punyaKamera() {
    return typeof navigator !== 'undefined'
        && navigator.mediaDevices?.getUserMedia !== undefined;
}

export async function mulaiKamera(video) {
    const stream = await navigator.mediaDevices.getUserMedia({
        // Kamera belakang: petugas mengarahkan ponsel ke layar tamu.
        video: { facingMode: { ideal: 'environment' } },
        audio: false,
    });

    video.srcObject = stream;
    video.setAttribute('playsinline', 'true');
    await video.play();

    return stream;
}

export function hentikanKamera(stream) {
    stream?.getTracks().forEach((track) => track.stop());
}

/**
 * Pembaca yang mengembalikan teks QR, atau null bila tidak ada.
 *
 * Bentuknya satu fungsi supaya pemanggilnya tidak perlu tahu jalur mana
 * yang terpakai.
 */
export async function buatPembaca() {
    if ('BarcodeDetector' in window) {
        try {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });

            return async (video) => {
                const hasil = await detector.detect(video);
                return hasil[0]?.rawValue ?? null;
            };
        } catch {
            // Beberapa peramban mengaku punya BarcodeDetector tapi gagal
            // saat diminta format QR. Jatuh ke jsQR.
        }
    }

    const decode = await muatJsQr();
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    return async (video) => {
        if (video.videoWidth === 0) {
            return null;
        }

        /*
         * Dikecilkan ke lebar 480. jsQR berjalan di thread utama, dan
         * memindai bingkai 1080p tiga puluh kali sedetik akan membuat
         * antarmukanya tersendat justru saat petugas sedang terburu-buru.
         */
        const skala = Math.min(1, 480 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * skala);
        canvas.height = Math.round(video.videoHeight * skala);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        const data = ctx.getImageData(0, 0, canvas.width, canvas.height);
        return decode(data.data, data.width, data.height)?.data ?? null;
    };
}

/** Penanda skema QR tamu (lihat App\Services\Guest\GuestQr). */
const PREFIX = 'UK1:';

/**
 * Baca token tamu dari hasil pindai.
 *
 * Mengembalikan null untuk QR apa pun yang bukan QR tamu, supaya petugas
 * diberi tahu "ini bukan QR tamu" dan bukan "tamu tidak ditemukan" —
 * di pintu masuk ada tiket parkir dan barcode minuman juga.
 */
export function tokenDari(teks) {
    const bersih = (teks ?? '').trim();

    if (!bersih.startsWith(PREFIX)) {
        return null;
    }

    const token = bersih.slice(PREFIX.length);

    return /^[A-Za-z0-9]{10}$/.test(token) ? token : null;
}
