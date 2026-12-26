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
             *
             * Keduanya TIDAK BOLEH saling mengimpor. Halaman undangan harus
             * tetap di bawah anggaran performa dokumen 11, dan Vue tidak pernah
             * ikut terkirim ke tamu undangan.
             */
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/invitation.css',
                'resources/js/invitation/index.js',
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
