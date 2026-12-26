<script setup>
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import UiButton from '../Components/Ui/UiButton.vue';

const page = usePage();
const open = ref(false);

const NAV = [
    { label: 'Tema', route: 'themes.index' },
    { label: 'Paket', route: 'packages.index' },
    { label: 'Cek Pesanan', route: 'order.track' },
];

function waLink(text) {
    return `https://wa.me/${page.props.whatsapp}?text=${encodeURIComponent(text)}`;
}
</script>

<template>
    <div class="flex min-h-dvh flex-col">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow-md"
        >
            Lompat ke konten
        </a>

        <header class="sticky top-0 z-40 border-b border-neutral-200 bg-neutral-50/90 backdrop-blur">
            <div class="mx-auto flex max-w-[1200px] items-center justify-between gap-4 px-5 py-3 md:px-8">
                <Link :href="route('home')" class="font-display text-h3 text-sage-900">
                    Undangan<span class="text-gold-700">Ku</span>
                </Link>

                <nav class="hidden items-center gap-6 md:flex" aria-label="Utama">
                    <Link
                        v-for="item in NAV"
                        :key="item.route"
                        :href="route(item.route)"
                        class="text-sm font-medium text-neutral-600 transition-colors duration-[120ms] hover:text-sage-700"
                        :class="route().current(item.route) && 'text-sage-700'"
                    >
                        {{ item.label }}
                    </Link>
                    <UiButton size="sm" :href="route('order.create')">Pesan Undangan</UiButton>
                </nav>

                <button
                    type="button"
                    class="flex size-11 items-center justify-center rounded-md md:hidden"
                    :aria-expanded="open"
                    aria-controls="menu-mobile"
                    aria-label="Buka menu"
                    @click="open = !open"
                >
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path v-if="!open" d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                        <path v-else d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div v-show="open" id="menu-mobile" class="border-t border-neutral-200 px-5 py-3 md:hidden">
                <nav class="flex flex-col gap-1" aria-label="Utama (ponsel)">
                    <Link
                        v-for="item in NAV"
                        :key="item.route"
                        :href="route(item.route)"
                        class="flex min-h-11 items-center rounded-md px-2 text-neutral-800 hover:bg-sage-50"
                        @click="open = false"
                    >
                        {{ item.label }}
                    </Link>
                    <UiButton class="mt-2" :href="route('order.create')">Pesan Undangan</UiButton>
                </nav>
            </div>
        </header>

        <main id="konten" class="flex-1">
            <slot />
        </main>

        <footer class="mt-24 border-t border-neutral-200 bg-neutral-100">
            <div class="mx-auto flex max-w-[1200px] flex-col gap-6 px-5 py-10 md:flex-row md:justify-between md:px-8">
                <div class="max-w-sm">
                    <p class="font-display text-h3 text-sage-900">UndanganKu</p>
                    <p class="mt-2 text-sm text-neutral-600">
                        Undangan digital yang dibuatkan, bukan dikerjakan sendiri.
                    </p>
                </div>

                <nav class="flex flex-col gap-2 text-sm" aria-label="Tautan kaki">
                    <Link :href="route('themes.index')" class="text-neutral-600 hover:text-sage-700">Katalog Tema</Link>
                    <Link :href="route('packages.index')" class="text-neutral-600 hover:text-sage-700">Paket & Harga</Link>
                    <Link :href="route('order.track')" class="text-neutral-600 hover:text-sage-700">Cek Pesanan</Link>
                    <a
                        :href="waLink('Halo, saya ingin bertanya soal undangan digital.')"
                        rel="noopener"
                        target="_blank"
                        class="text-neutral-600 hover:text-sage-700"
                    >Tanya via WhatsApp</a>
                </nav>
            </div>

            <div class="border-t border-neutral-200 px-5 py-4 text-center text-xs text-neutral-400 md:px-8">
                © {{ new Date().getFullYear() }} UndanganKu
            </div>
        </footer>
    </div>
</template>
