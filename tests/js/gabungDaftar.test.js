import { describe, expect, it } from 'vitest';
import { gabungDaftar } from '../../resources/js/scanner/pemindai';

const tamu = (token, lain = {}) => ({
    token, name: `Tamu ${token}`, quota: 2, checked_in_at: null, headcount: null, ...lain,
});

describe('menyatukan daftar ponsel dengan daftar server', () => {
    it('memakai daftar server saat ponsel belum punya apa-apa', () => {
        expect(gabungDaftar(null, [tamu('A')])).toEqual([tamu('A')]);
    });

    it('memakai daftar ponsel saat server tidak mengirim apa-apa', () => {
        // Halaman dibuka dari cache service worker, tanpa server sama sekali.
        expect(gabungDaftar([tamu('A')], null)).toEqual([tamu('A')]);
    });

    it('mengembalikan daftar kosong saat keduanya tidak ada', () => {
        expect(gabungDaftar(null, null)).toEqual([]);
    });

    it('mempertahankan tanda hadir yang belum sampai ke server', () => {
        /*
         * Ini bug yang pernah ada dan harus tetap mati: petugas yang
         * memuat ulang halaman saat masih ada catatan di antrean akan
         * melihat tamunya kembali tampak belum datang, lalu mencatatnya
         * dua kali.
         */
        const lokal = [tamu('A', { checked_in_at: '2026-12-28T13:05:00Z', headcount: 2 })];
        const server = [tamu('A')];

        expect(gabungDaftar(lokal, server)[0]).toMatchObject({
            checked_in_at: '2026-12-28T13:05:00Z',
            headcount: 2,
        });
    });

    it('menerima tamu baru yang hanya ada di server', () => {
        // Admin menambahkan tamu setelah petugas memuat daftarnya.
        const hasil = gabungDaftar([tamu('A')], [tamu('A'), tamu('B')]);

        expect(hasil.map((g) => g.token)).toEqual(['A', 'B']);
    });

    it('menghapus tamu yang sudah tidak ada di server', () => {
        // Server yang menentukan siapa yang diundang, bukan ponsel.
        const hasil = gabungDaftar([tamu('A'), tamu('B')], [tamu('A')]);

        expect(hasil.map((g) => g.token)).toEqual(['A']);
    });

    it('memakai keterangan tamu dari server', () => {
        // Nama atau nomor meja yang diperbaiki admin harus menang.
        const lokal = [tamu('A', { name: 'Budi', table_number: '1' })];
        const server = [tamu('A', { name: 'Bapak Budi Santoso', table_number: 'A-12' })];

        expect(gabungDaftar(lokal, server)[0]).toMatchObject({
            name: 'Bapak Budi Santoso',
            table_number: 'A-12',
        });
    });

    it('menerima kehadiran yang dicatat petugas lain', () => {
        const server = [tamu('A', { checked_in_at: '2026-12-28T13:00:00Z', headcount: 3 })];

        expect(gabungDaftar([tamu('A')], server)[0]).toMatchObject({
            checked_in_at: '2026-12-28T13:00:00Z',
            headcount: 3,
        });
    });

    it('memakai waktu kedatangan yang paling awal', () => {
        /*
         * Yang dicatat adalah saat tamu sampai di pintu, bukan saat
         * catatannya berhasil terkirim — dan yang luring justru hampir
         * selalu yang lebih dulu.
         */
        const lokal = [tamu('A', { checked_in_at: '2026-12-28T13:05:00Z' })];
        const server = [tamu('A', { checked_in_at: '2026-12-28T13:20:00Z' })];

        expect(gabungDaftar(lokal, server)[0].checked_in_at).toBe('2026-12-28T13:05:00Z');
    });

    it('memakai jumlah orang terbesar dari kedua sisi', () => {
        const lokal = [tamu('A', { checked_in_at: '2026-12-28T13:05:00Z', headcount: 4 })];
        const server = [tamu('A', { checked_in_at: '2026-12-28T13:05:00Z', headcount: 2 })];

        expect(gabungDaftar(lokal, server)[0].headcount).toBe(4);
    });

    it('membiarkan jumlah orang kosong untuk tamu yang belum datang', () => {
        // 0 akan tampil sebagai "0 orang" di layar; kosong tidak tampil.
        expect(gabungDaftar([tamu('A')], [tamu('A')])[0].headcount).toBeNull();
    });

    it('tidak mengubah daftar yang diberikan', () => {
        const lokal = [tamu('A', { checked_in_at: '2026-12-28T13:05:00Z' })];
        const server = [tamu('A')];
        gabungDaftar(lokal, server);

        expect(server[0].checked_in_at).toBeNull();
    });
});
