/**
 * localStorage tiruan yang bisa dibuat gagal.
 *
 * jsdom punya localStorage sendiri, tapi tidak ada cara membuatnya
 * penuh — padahal justru itu yang perlu diuji: ponsel petugas yang
 * penyimpanannya habis di tengah acara.
 */
export function pasangLocalStorage({ rusak = false } = {}) {
    const isi = new Map();

    const palsu = {
        getItem: (k) => (isi.has(k) ? isi.get(k) : null),
        setItem: (k, v) => {
            if (rusak) {
                throw new DOMException('penuh', 'QuotaExceededError');
            }
            isi.set(k, String(v));
        },
        removeItem: (k) => isi.delete(k),
        clear: () => isi.clear(),
        get length() {
            return isi.size;
        },
        _isi: isi,
    };

    Object.defineProperty(globalThis, 'localStorage', {
        value: palsu, configurable: true, writable: true,
    });

    return palsu;
}

/** Jawaban fetch sederhana. */
export function jawaban(status, body = {}) {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: async () => body,
    };
}
