<script setup>
import { ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import UiToast from '../Components/Ui/UiToast.vue';

const page = usePage();
const open = ref(false);

const NAV = [
    { label: 'Ringkasan', route: 'admin.dashboard', exact: true },
    { label: 'Pesanan', route: 'admin.orders.index' },
    { label: 'Tema', route: 'admin.themes.index' },
];

function logout() {
    router.post(route('logout'));
}

function isCurrent(item) {
    return item.exact ? route().current(item.route) : route().current(item.route + '*');
}
</script>

<template>
    <div class="min-h-dvh bg-neutral-50">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow-md"
        >Lompat ke konten</a>

        <header class="sticky top-0 z-30 border-b border-neutral-200 bg-white">
            <div class="flex items-center justify-between gap-4 px-5 py-3">
                <div class="flex items-center gap-6">
                    <Link :href="route('admin.dashboard')" class="font-display text-h3 text-sage-900">
                        Undangan<span class="text-gold-700">Ku</span>
                        <span class="ml-2 align-middle text-xs tracking-wide text-neutral-400 uppercase">Admin</span>
                    </Link>

                    <nav class="hidden items-center gap-5 md:flex" aria-label="Navigasi admin">
                        <Link
                            v-for="item in NAV"
                            :key="item.route"
                            :href="route(item.route)"
                            class="text-sm font-medium transition-colors duration-[120ms]"
                            :class="isCurrent(item) ? 'text-sage-700' : 'text-neutral-600 hover:text-sage-700'"
                        >{{ item.label }}</Link>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-medium text-neutral-800">{{ page.props.auth.user?.name }}</p>
                        <p class="text-xs text-neutral-600">
                            {{ page.props.auth.user?.is_admin ? 'Admin' : 'Editor' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="min-h-11 rounded-md px-3 text-sm text-neutral-600 ring-1 ring-inset ring-neutral-200 hover:bg-neutral-100"
                        @click="logout"
                    >Keluar</button>
                    <button
                        type="button"
                        class="flex size-11 items-center justify-center rounded-md md:hidden"
                        :aria-expanded="open"
                        aria-label="Buka menu"
                        @click="open = !open"
                    >
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            </div>

            <nav v-show="open" class="flex flex-col gap-1 border-t border-neutral-200 px-5 py-3 md:hidden" aria-label="Navigasi admin (ponsel)">
                <Link
                    v-for="item in NAV"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex min-h-11 items-center rounded-md px-2 text-neutral-800 hover:bg-sage-50"
                    @click="open = false"
                >{{ item.label }}</Link>
            </nav>
        </header>

        <main id="konten">
            <slot />
        </main>

        <UiToast />
    </div>
</template>
