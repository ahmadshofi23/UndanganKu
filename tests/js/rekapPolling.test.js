import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { JEDA_MS, mulaiPolling } from '../../resources/js/app/Lib/rekapPolling';
import { jawaban } from './setup';

const DATA = {
    summary: { invited: 6, checked_in: 3, headcount: 5 },
    categories: [{ name: 'Keluarga', invited: 3, checked_in: 2 }],
    recent: [{ id: 1, name: 'Budi' }],
};

function terlihat(keadaan) {
    Object.defineProperty(document, 'visibilityState', {
        value: keadaan, configurable: true,
    });
}

let diterima;
let gagal;

/*
 * `document` dipakai bersama oleh semua test di berkas ini, dan
 * mulaiPolling memasang pendengar visibilitas padanya. Tanpa dihentikan,
 * polling dari test sebelumnya ikut menjawab test berikutnya.
 */
const berjalan = [];

function mulai() {
    const p = mulaiPolling({
        url: '/admin/undangan/sage-arch/kehadiran/data',
        terima: (d) => { diterima = d; },
        gagal: (ya) => { gagal = ya; },
    });

    berjalan.push(p);
    return p;
}

beforeEach(() => {
    vi.useFakeTimers();
    terlihat('visible');
    diterima = null;
    gagal = null;
    globalThis.fetch = vi.fn(async () => jawaban(200, { data: DATA }));
});

afterEach(() => {
    berjalan.splice(0).forEach((p) => p.hentikan());
    vi.useRealTimers();
});

describe('menyegarkan berkala', () => {
    it('tidak meminta apa pun sebelum jeda pertama', () => {
        mulai();

        // Angka awal datang bersama halaman; meminta ulang seketika
        // hanya menggandakan permintaan tanpa menambah apa-apa.
        expect(globalThis.fetch).not.toHaveBeenCalled();
    });

    it('menyegarkan tiap delapan detik', async () => {
        mulai();

        await vi.advanceTimersByTimeAsync(JEDA_MS);
        expect(globalThis.fetch).toHaveBeenCalledTimes(1);

        await vi.advanceTimersByTimeAsync(JEDA_MS);
        expect(globalThis.fetch).toHaveBeenCalledTimes(2);
    });

    it('menyerahkan data baru ke pemanggil', async () => {
        mulai();

        await vi.advanceTimersByTimeAsync(JEDA_MS);

        expect(diterima).toEqual(DATA);
        expect(gagal).toBe(false);
    });

    it('meminta JSON dengan cookie sesi', async () => {
        mulai();
        await vi.advanceTimersByTimeAsync(JEDA_MS);

        const [url, opsi] = globalThis.fetch.mock.calls[0];
        expect(url).toBe('/admin/undangan/sage-arch/kehadiran/data');
        expect(opsi.credentials).toBe('same-origin');
        expect(opsi.headers.Accept).toBe('application/json');
    });
});

describe('tab yang tersembunyi', () => {
    it('berhenti meminta saat tab tidak terlihat', async () => {
        /*
         * Laptop panitia sering ditinggal terbuka sepanjang acara.
         * Permintaan tiap 8 detik semalaman tidak ada yang membacanya.
         */
        mulai();
        terlihat('hidden');

        await vi.advanceTimersByTimeAsync(JEDA_MS * 5);

        expect(globalThis.fetch).not.toHaveBeenCalled();
    });

    it('menyegarkan seketika saat panitia kembali ke tab', async () => {
        // Orang yang baru kembali ingin angka sekarang, bukan angka
        // delapan detik lagi.
        mulai();
        terlihat('hidden');
        await vi.advanceTimersByTimeAsync(JEDA_MS);

        terlihat('visible');
        document.dispatchEvent(new Event('visibilitychange'));
        await vi.waitFor(() => expect(diterima).toEqual(DATA));
    });

    it('melanjutkan jadwal setelah tab terlihat lagi', async () => {
        mulai();
        terlihat('hidden');
        await vi.advanceTimersByTimeAsync(JEDA_MS * 3);

        terlihat('visible');
        await vi.advanceTimersByTimeAsync(JEDA_MS);

        expect(globalThis.fetch).toHaveBeenCalledTimes(1);
    });
});

describe('saat penyegaran gagal', () => {
    it('menandai basi ketika jaringan mati', async () => {
        globalThis.fetch = vi.fn(async () => { throw new TypeError('Failed to fetch'); });
        mulai();

        await vi.advanceTimersByTimeAsync(JEDA_MS);

        expect(gagal).toBe(true);
    });

    it('menandai basi ketika server menjawab galat', async () => {
        globalThis.fetch = vi.fn(async () => jawaban(500, {}));
        mulai();

        await vi.advanceTimersByTimeAsync(JEDA_MS);

        expect(gagal).toBe(true);
    });

    it('tidak mengosongkan data yang sudah ada', async () => {
        mulai();
        await vi.advanceTimersByTimeAsync(JEDA_MS);
        expect(diterima).toEqual(DATA);

        globalThis.fetch = vi.fn(async () => { throw new TypeError('mati'); });
        await vi.advanceTimersByTimeAsync(JEDA_MS);

        // Angka terakhir tetap ditampilkan, hanya ditandai basi.
        expect(diterima).toEqual(DATA);
        expect(gagal).toBe(true);
    });

    it('terus mencoba setelah gagal', async () => {
        globalThis.fetch = vi.fn(async () => { throw new TypeError('mati'); });
        mulai();
        await vi.advanceTimersByTimeAsync(JEDA_MS);

        globalThis.fetch = vi.fn(async () => jawaban(200, { data: DATA }));
        await vi.advanceTimersByTimeAsync(JEDA_MS);

        expect(gagal).toBe(false);
        expect(diterima).toEqual(DATA);
    });
});

describe('menghentikan polling', () => {
    it('berhenti meminta setelah dihentikan', async () => {
        // Panitia yang pindah halaman tidak boleh meninggalkan timer
        // yang terus meminta di latar.
        const p = mulai();
        p.hentikan();

        await vi.advanceTimersByTimeAsync(JEDA_MS * 5);

        expect(globalThis.fetch).not.toHaveBeenCalled();
    });

    it('melepas pendengar visibilitas saat dihentikan', async () => {
        const p = mulai();
        p.hentikan();

        document.dispatchEvent(new Event('visibilitychange'));
        await vi.advanceTimersByTimeAsync(10);

        expect(globalThis.fetch).not.toHaveBeenCalled();
    });
});
