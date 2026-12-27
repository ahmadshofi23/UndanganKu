import { describe, expect, it } from 'vitest';
import { tokenDari } from '../../resources/js/scanner/camera';

describe('membaca isi QR tamu', () => {
    it('mengambil token dari QR tamu', () => {
        expect(tokenDari('UK1:8r5LMdjghF')).toBe('8r5LMdjghF');
    });

    it('memaafkan spasi di sekitarnya', () => {
        expect(tokenDari('  UK1:8r5LMdjghF\n')).toBe('8r5LMdjghF');
    });

    it.each([
        ['QR WiFi gedung', 'WIFI:S=Ballroom;T=WPA;P=rahasia;;'],
        ['tautan undangan', 'https://undanganku.test/sage-arch?to=8r5LMdjghF'],
        ['QR pembayaran', '00020101021126...'],
        ['teks kosong', ''],
        ['token telanjang', '8r5LMdjghF'],
    ])('menolak %s', (_, isi) => {
        /*
         * Penanda UK1: ada supaya pemindai bisa berkata "ini bukan QR
         * tamu" — jauh lebih berguna bagi petugas di pintu daripada
         * "tamu tidak ditemukan".
         */
        expect(tokenDari(isi)).toBeNull();
    });

    it.each([
        ['terlalu pendek', 'UK1:8r5LMdjgh'],
        ['terlalu panjang', 'UK1:8r5LMdjghFF'],
        ['ada tanda hubung', 'UK1:8r5-Mdjghf'],
        ['ada spasi di dalam', 'UK1:8r5LMdjg F'],
    ])('menolak token yang %s', (_, isi) => {
        expect(tokenDari(isi)).toBeNull();
    });

    it('tidak meledak pada masukan kosong', () => {
        expect(tokenDari(null)).toBeNull();
        expect(tokenDari(undefined)).toBeNull();
    });
});
