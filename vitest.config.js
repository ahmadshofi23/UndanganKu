import { defineConfig } from 'vitest/config';

/*
 * Test JS berdiri sendiri, terpisah dari vite.config.js.
 *
 * Konfigurasi build memuat plugin Laravel, Vue dan Tailwind — semuanya
 * butuh berkas dan proses yang tidak ada hubungannya dengan menguji
 * sepotong logika, dan membuat test gagal karena alasan yang bukan
 * salah test-nya.
 */
export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['tests/js/**/*.test.js'],
        restoreMocks: true,
    },
});
