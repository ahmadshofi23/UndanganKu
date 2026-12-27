import { beforeEach, describe, expect, it } from 'vitest';
import {
    antrekan, bacaAntrean, bacaDaftar, hapusSemua, keluarkan, simpanDaftar,
} from '../../resources/js/scanner/store';
import { pasangLocalStorage } from './setup';

const KODE = 'UK-DEMO6';

describe('daftar tamu tersimpan', () => {
    beforeEach(() => pasangLocalStorage());

    it('mengembalikan daftar yang disimpan', () => {
        simpanDaftar(KODE, [{ token: 'A', name: 'Budi' }]);

        expect(bacaDaftar(KODE)).toEqual([{ token: 'A', name: 'Budi' }]);
    });

    it('mengembalikan null bila belum pernah disimpan', () => {
        expect(bacaDaftar(KODE)).toBeNull();
    });

    it('memisahkan data antar acara', () => {
        // Petugas yang membantu dua acara di akhir pekan yang sama tidak
        // boleh melihat sisa data acara kemarin.
        simpanDaftar('UK-SATU', [{ token: 'A', name: 'Budi' }]);
        simpanDaftar('UK-DUA', [{ token: 'B', name: 'Siti' }]);

        expect(bacaDaftar('UK-SATU')).toEqual([{ token: 'A', name: 'Budi' }]);
        expect(bacaDaftar('UK-DUA')).toEqual([{ token: 'B', name: 'Siti' }]);
    });

    it('hanya menghapus data acara yang diminta', () => {
        simpanDaftar('UK-SATU', [{ token: 'A' }]);
        simpanDaftar('UK-DUA', [{ token: 'B' }]);

        hapusSemua('UK-SATU');

        expect(bacaDaftar('UK-SATU')).toBeNull();
        expect(bacaDaftar('UK-DUA')).toEqual([{ token: 'B' }]);
    });
});

describe('penyimpanan yang bermasalah', () => {
    it('mengembalikan bawaan ketika isinya rusak', () => {
        const ls = pasangLocalStorage();
        ls._isi.set(`uk.scan.${KODE}.roster`, '{bukan json');

        /*
         * Pemindai yang mati karena satu baris JSON rusak jauh lebih
         * buruk daripada pemindai yang lupa daftarnya: yang kedua masih
         * bisa mengunduh ulang dari server.
         */
        expect(bacaDaftar(KODE)).toBeNull();
        expect(bacaAntrean(KODE)).toEqual([]);
    });

    it('tidak melempar galat ketika penyimpanan penuh', () => {
        pasangLocalStorage({ rusak: true });

        expect(() => simpanDaftar(KODE, [{ token: 'A' }])).not.toThrow();
        expect(simpanDaftar(KODE, [{ token: 'A' }])).toBe(false);
    });

    it('tetap mengantre di memori meski penyimpanan penuh', () => {
        pasangLocalStorage({ rusak: true });

        // Catatan hilang kalau halaman dimuat ulang, tapi antrean yang
        // sedang berjalan tetap terkirim.
        expect(antrekan(KODE, { token: 'A', headcount: 2 }))
            .toEqual([{ token: 'A', headcount: 2 }]);
    });
});

describe('antrean kehadiran', () => {
    beforeEach(() => pasangLocalStorage());

    it('dimulai kosong', () => {
        expect(bacaAntrean(KODE)).toEqual([]);
    });

    it('menyimpan catatan berurutan', () => {
        antrekan(KODE, { token: 'A', headcount: 2 });
        antrekan(KODE, { token: 'B', headcount: 1 });

        expect(bacaAntrean(KODE).map((c) => c.token)).toEqual(['A', 'B']);
    });

    it('tidak membuat baris kembar untuk tamu yang sama', () => {
        // Petugas yang ragu dan memindai ulang tidak boleh membuat
        // antrean berisi catatan kembar.
        antrekan(KODE, { token: 'A', headcount: 2 });
        antrekan(KODE, { token: 'A', headcount: 2 });

        expect(bacaAntrean(KODE)).toHaveLength(1);
    });

    it('memakai jumlah orang terbesar saat tamu dipindai ulang', () => {
        // Aturan yang sama dengan server: rombongan yang ternyata lebih
        // besar boleh naik, tapi tidak pernah turun diam-diam.
        antrekan(KODE, { token: 'A', headcount: 2 });
        antrekan(KODE, { token: 'A', headcount: 4 });
        antrekan(KODE, { token: 'A', headcount: 3 });

        expect(bacaAntrean(KODE)[0].headcount).toBe(4);
    });

    it('mengeluarkan catatan yang sudah terkirim', () => {
        antrekan(KODE, { token: 'A', headcount: 1 });
        antrekan(KODE, { token: 'B', headcount: 1 });

        expect(keluarkan(KODE, 'A').map((c) => c.token)).toEqual(['B']);
        expect(bacaAntrean(KODE).map((c) => c.token)).toEqual(['B']);
    });

    it('tidak terganggu saat mengeluarkan catatan yang tidak ada', () => {
        antrekan(KODE, { token: 'A', headcount: 1 });

        expect(keluarkan(KODE, 'Z')).toHaveLength(1);
    });
});
