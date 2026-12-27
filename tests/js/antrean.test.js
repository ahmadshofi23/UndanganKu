import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { pemindai } from '../../resources/js/scanner/pemindai';
import { bacaAntrean, bacaDaftar } from '../../resources/js/scanner/store';
import { jawaban, pasangLocalStorage } from './setup';

const KODE = 'UK-DEMO6';

// Token tamu selalu 10 karakter alfanumerik; yang lebih pendek ditolak
// pembaca QR, jadi test tidak boleh memakai 'A' dan 'B' saja.
const A = 'Aaaaaaaaaa';
const B = 'Bbbbbbbbbb';

const tamu = (token, lain = {}) => ({
    token, name: `Tamu ${token}`, quota: 2, checked_in_at: null, headcount: null, ...lain,
});

/**
 * Bangun komponen tanpa Alpine.
 *
 * Yang dikembalikan `pemindai` adalah objek biasa; Alpine hanya
 * membungkusnya jadi reaktif. Jadi logikanya bisa dijalankan apa adanya.
 */
function buat(daftarAwal = [tamu(A), tamu(B)]) {
    const komponen = pemindai({
        kode: KODE,
        urlCheckin: '/scan/UK-DEMO6/checkin',
        urlRekap: '/scan/UK-DEMO6/rekap',
        csrf: 'token-csrf',
        daftarAwal,
    });

    komponen.init();
    return komponen;
}

beforeEach(() => {
    pasangLocalStorage();
    vi.useFakeTimers();
    // Pemindai tidak diuji di sini, dan tanpa ini jsqr ikut diunduh.
    globalThis.BarcodeDetector = class {};
    globalThis.fetch = vi.fn(async () => jawaban(200, { ok: true }));
});

afterEach(() => {
    vi.useRealTimers();
    delete globalThis.BarcodeDetector;
});

describe('mencatat kehadiran', () => {
    it('menandai tamu hadir sebelum server menjawab', async () => {
        /*
         * Tamu sudah berdiri di depan petugas dan antreannya panjang.
         * Menunggu jaringan di sini berarti menahan antrean itu.
         */
        globalThis.fetch = vi.fn(() => new Promise(() => {}));
        const k = buat();

        k.pilih(k.daftar[0]);
        k.catat();

        expect(k.daftar[0].checked_in_at).not.toBeNull();
        expect(k.sudahHadir).toBe(1);
        expect(k.kabar).toMatchObject({ nada: 'sukses' });
    });

    it('menyimpan tanda hadir ke ponsel, bukan hanya ke layar', () => {
        globalThis.fetch = vi.fn(() => new Promise(() => {}));
        const k = buat();

        k.pilih(k.daftar[0]);
        k.catat();

        // Halaman yang dimuat ulang tanpa jaringan harus ingat ini.
        expect(bacaDaftar(KODE)[0].checked_in_at).not.toBeNull();
    });

    it('mengusulkan kuota sebagai jumlah orang', () => {
        const k = buat([tamu(A, { quota: 4 })]);

        k.pilih(k.daftar[0]);

        expect(k.jumlah).toBe(4);
    });

    it('mengusulkan jumlah yang sudah tercatat untuk tamu yang kembali', () => {
        const k = buat([tamu(A, { quota: 4, checked_in_at: '2026-12-28T13:00:00Z', headcount: 2 })]);

        k.pilih(k.daftar[0]);

        expect(k.jumlah).toBe(2);
    });
});

describe('antrean saat jaringan mati', () => {
    it('menahan catatan saat jaringan mati', async () => {
        globalThis.fetch = vi.fn(async () => { throw new TypeError('Failed to fetch'); });
        const k = buat();

        k.pilih(k.daftar[0]);
        k.catat();
        await vi.waitFor(() => expect(k.daring).toBe(false));

        expect(bacaAntrean(KODE)).toHaveLength(1);
    });

    it('mengirim ulang saat jaringan kembali', async () => {
        globalThis.fetch = vi.fn(async () => { throw new TypeError('Failed to fetch'); });
        const k = buat();
        k.pilih(k.daftar[0]);
        k.catat();
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(1));

        globalThis.fetch = vi.fn(async () => jawaban(200, { ok: true }));
        window.dispatchEvent(new Event('online'));
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(0));

        expect(k.daring).toBe(true);
    });

    it('mencoba lagi berkala tanpa menunggu peristiwa online', async () => {
        /*
         * `online` tidak terpicu untuk sinyal yang ada tapi tidak sampai
         * ke mana-mana — justru keadaan yang paling sering di gedung.
         */
        globalThis.fetch = vi.fn(async () => { throw new TypeError('Failed to fetch'); });
        const k = buat();
        k.pilih(k.daftar[0]);
        k.catat();
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(1));

        globalThis.fetch = vi.fn(async () => jawaban(200, { ok: true }));
        await vi.advanceTimersByTimeAsync(20000);

        expect(bacaAntrean(KODE)).toHaveLength(0);
    });

    it('mengirim antrean yang tertinggal dari sesi sebelumnya', async () => {
        const pertama = buat();
        globalThis.fetch = vi.fn(async () => { throw new TypeError('Failed to fetch'); });
        pertama.pilih(pertama.daftar[0]);
        pertama.catat();
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(1));

        // Halaman dimuat ulang: komponen baru, penyimpanan yang sama.
        globalThis.fetch = vi.fn(async () => jawaban(200, { ok: true }));
        buat();
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(0));
    });

    it('mengirim satu per satu, bukan sekaligus', async () => {
        // Koneksi yang hanya cukup untuk satu permintaan tetap
        // memajukan antrean.
        const k = buat();
        globalThis.fetch = vi.fn(async () => { throw new TypeError('mati'); });
        k.pilih(k.daftar[0]);
        k.catat();
        k.pilih(k.daftar[1]);
        k.catat();
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(2));

        let ke = 0;
        globalThis.fetch = vi.fn(async () => {
            ke += 1;
            if (ke === 1) return jawaban(200, { ok: true });
            throw new TypeError('mati lagi');
        });
        await vi.advanceTimersByTimeAsync(20000);

        expect(bacaAntrean(KODE).map((c) => c.token)).toEqual([B]);
    });
});

describe('jawaban server', () => {
    it('membuang catatan yang ditolak server', async () => {
        /*
         * 404 dan 422 tidak akan pernah berubah jadi diterima berapa
         * kali pun dicoba, dan antrean yang macet karenanya menahan
         * semua catatan di belakangnya.
         */
        globalThis.fetch = vi.fn(async () => jawaban(404, {}));
        const k = buat();

        k.pilih(k.daftar[0]);
        k.catat();
        await vi.waitFor(() => expect(bacaAntrean(KODE)).toHaveLength(0));
    });

    it('menahan antrean dan memberi tahu petugas saat sesi berakhir', async () => {
        globalThis.fetch = vi.fn(async () => jawaban(401, {}));
        const k = buat();

        k.pilih(k.daftar[0]);
        k.catat();
        await vi.waitFor(() => expect(k.kabar?.nada).toBe('galat'));

        // Tidak ada kehadiran yang boleh hilang saat petugas masuk lagi.
        expect(bacaAntrean(KODE)).toHaveLength(1);
        expect(k.kabar.teks).toContain('PIN');
    });

    it('menahan antrean saat server sedang galat', async () => {
        globalThis.fetch = vi.fn(async () => jawaban(500, {}));
        const k = buat();

        k.pilih(k.daftar[0]);
        k.catat();
        await vi.advanceTimersByTimeAsync(100);

        expect(bacaAntrean(KODE)).toHaveLength(1);
    });

    it('mengirim token CSRF dan isi catatan', async () => {
        const k = buat();
        k.pilih(k.daftar[0]);
        k.jumlah = 3;
        k.catat();
        await vi.waitFor(() => expect(globalThis.fetch).toHaveBeenCalled());

        const [url, opsi] = globalThis.fetch.mock.calls[0];
        expect(url).toBe('/scan/UK-DEMO6/checkin');
        expect(opsi.headers['X-CSRF-TOKEN']).toBe('token-csrf');
        expect(JSON.parse(opsi.body)).toMatchObject({ token: A, headcount: 3 });
    });
});

describe('menangani hasil pemindaian', () => {
    it('memilih tamu dari QR yang sah', () => {
        const k = buat();

        k.tangani(`UK1:${A}`);

        expect(k.terpilih?.token).toBe(A);
    });

    it('membedakan QR bukan tamu dari tamu yang tidak terdaftar', () => {
        const k = buat();

        k.tangani('WIFI:S=Ballroom;;');
        expect(k.kabar.teks).toBe('Ini bukan QR tamu.');

        k.tangani('UK1:ZZZZZZZZZZ');
        expect(k.kabar.teks).toBe('Tamu tidak ada di daftar undangan ini.');
    });

    it('mengabaikan QR yang sama yang terbaca berulang', () => {
        // Kamera membaca QR yang sama puluhan kali sedetik.
        const k = buat();

        expect(k.bukanUlangan(`UK1:${A}`)).toBe(true);
        expect(k.bukanUlangan(`UK1:${A}`)).toBe(false);
    });

    it('menerima lagi QR yang sama setelah jeda', () => {
        // Rombongan yang terpisah dan kembali ke pintu harus bisa.
        const k = buat();
        k.bukanUlangan(`UK1:${A}`);

        vi.advanceTimersByTime(2600);

        expect(k.bukanUlangan(`UK1:${A}`)).toBe(true);
    });

    it('langsung menerima QR tamu yang berbeda', () => {
        const k = buat();
        k.bukanUlangan(`UK1:${A}`);

        expect(k.bukanUlangan(`UK1:${B}`)).toBe(true);
    });
});

describe('pencarian nama', () => {
    it('diam sampai dua huruf diketik', () => {
        const k = buat();
        k.cari = 'T';

        expect(k.hasilCari).toEqual([]);
    });

    it('mencari tanpa membedakan huruf besar kecil', () => {
        const k = buat([tamu(A, { name: 'Bapak Budi Santoso' })]);
        k.cari = 'budi';

        expect(k.hasilCari).toHaveLength(1);
    });

    it('bisa mencari dengan nomor meja', () => {
        // Tamu yang menyodorkan undangan cetak berisi nomor mejanya.
        const k = buat([tamu(A, { name: 'Budi', table_number: 'A-12' })]);
        k.cari = 'a-12';

        expect(k.hasilCari).toHaveLength(1);
    });

    it('menghitung total orang dari yang sudah hadir saja', () => {
        const k = buat([
            tamu(A, { checked_in_at: '2026-12-28T13:00:00Z', headcount: 3 }),
            tamu('B'),
        ]);

        expect(k.totalOrang).toBe(3);
        expect(k.sudahHadir).toBe(1);
    });
});
