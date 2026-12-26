import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from 'ziggy-js';

import AdminLayout from './app/Layouts/AdminLayout.vue';
import PublicLayout from './app/Layouts/PublicLayout.vue';

createInertiaApp({
    title: (title) => (title ? `${title} — UndanganKu` : 'UndanganKu'),

    resolve: async (name) => {
        const page = await resolvePageComponent(
            `./app/Pages/${name}.vue`,
            import.meta.glob('./app/Pages/**/*.vue'),
        );

        /*
         * Layout dipilih dari nama halaman, supaya tiap halaman tidak perlu
         * mengimpornya satu per satu. Halaman Auth sengaja tanpa layout:
         * login tidak boleh menampilkan navigasi admin.
         */
        if (name.startsWith('Public/')) page.default.layout ??= PublicLayout;
        if (name.startsWith('Admin/')) page.default.layout ??= AdminLayout;
        // Portal sengaja tanpa layout: customer tidak boleh melihat navigasi
        // etalase atau admin di tengah mengisi formulir.

        return page;
    },

    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },

    progress: { color: '#8A9A5B', showSpinner: false },
});
