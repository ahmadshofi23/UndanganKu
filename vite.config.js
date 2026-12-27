import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            /*
             * DUA BUNDLE TERPISAH.
             * - app      : etalase + dashboard admin (Inertia + Vue + Tailwind)
             * - invitation: halaman undangan (Blade + CSS murni + JS vanilla)
             * - scanner  : pemindai check-in petugas (Blade + Alpine)
             *
             * Ketiganya TIDAK BOLEH saling mengimpor. Halaman undangan harus
             * tetap di bawah anggaran performa dokumen 11, dan Vue tidak pernah
             * ikut terkirim ke tamu undangan. Pemindai dipisah karena alasan
             * lain: ia harus tetap jalan di gedung resepsi tanpa sinyal, jadi
             * ia tidak boleh menyeret apa pun yang butuh server.
             */
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/invitation.css',
                'resources/js/invitation/index.js',
                'resources/css/scanner.css',
                'resources/js/scanner/index.js',
            ],
            refresh: true,
        }),
        vue({ template: { transformAssetUrls: { base: null, includeAbsolute: false } } }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
