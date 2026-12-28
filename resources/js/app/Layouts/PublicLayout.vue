<script setup>
import { ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, MessageCircle, X } from 'lucide-vue-next';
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

watch(() => page.url, () => (open.value = false));
</script>

<template>
    <div class="flex min-h-dvh flex-col bg-neutral-50">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow-md"
        >
            Lompat ke konten
        </a>

        <header class="sticky top-0 z-40 border-b border-neutral-200 bg-neutral-50/85 backdrop-blur-md">
            <div class="mx-auto flex max-w-(--container-page) items-center justify-between gap-4 px-5 py-3 md:px-8">
                <Link :href="route('home')" class="font-display text-h3 text-sage-900">
                    Undangan<span class="text-gold-700">Ku</span>
                </Link>

                <nav class="hidden items-center gap-1 md:flex" aria-label="Utama">
                    <!--
                        Halaman aktif ditandai garis bawah emas, bukan hanya
                        warna teks yang sedikit lebih gelap — perbedaan warna
                        saja terlalu tipis untuk terbaca sekilas.
                    -->
                    <Link
                        v-for="item in NAV"
                        :key="item.route"
                        :href="route(item.route)"
                        :aria-current="route().current(item.route) ? 'page' : undefined"
                        class="relative flex min-h-11 items-center rounded-md px-3 text-sm font-medium transition-colors duration-[120ms]"
                        :class="route().current(item.route)
                            ? 'text-sage-900 after:absolute after:inset-x-3 after:bottom-1.5 after:h-0.5 after:rounded-full after:bg-gold-500'
                            : 'text-neutral-700 hover:text-sage-700'"
                    >
                        {{ item.label }}
                    </Link>

                    <UiButton class="ml-3" size="sm" :href="route('order.create')">Pesan Undangan</UiButton>
                </nav>

                <button
                    type="button"
                    class="flex size-11 cursor-pointer items-center justify-center rounded-md text-neutral-700 transition-colors duration-[120ms] hover:bg-neutral-100 md:hidden"
                    :aria-expanded="open"
                    aria-controls="menu-mobile"
                    :aria-label="open ? 'Tutup menu' : 'Buka menu'"
                    @click="open = !open"
                >
                    <X v-if="open" class="size-6" aria-hidden="true" />
                    <Menu v-else class="size-6" aria-hidden="true" />
                </button>
            </div>

            <div v-show="open" id="menu-mobile" class="border-t border-neutral-200 bg-neutral-50 px-5 py-3 md:hidden">
                <nav class="flex flex-col gap-1" aria-label="Utama (ponsel)">
                    <Link
                        v-for="item in NAV"
                        :key="item.route"
                        :href="route(item.route)"
                        :aria-current="route().current(item.route) ? 'page' : undefined"
                        class="flex min-h-11 items-center rounded-md px-3 font-medium transition-colors duration-[120ms]"
                        :class="route().current(item.route)
                            ? 'bg-sage-50 text-sage-700'
                            : 'text-neutral-800 hover:bg-neutral-100'"
                    >
                        {{ item.label }}
                    </Link>
                    <UiButton class="mt-2" block :href="route('order.create')">Pesan Undangan</UiButton>
                </nav>
            </div>
        </header>

        <main id="konten" class="flex-1">
            <slot />
        </main>

        <footer class="mt-auto border-t border-neutral-200 bg-neutral-100">
            <div class="mx-auto grid max-w-(--container-page) gap-10 px-5 py-14 md:grid-cols-[1.5fr_1fr_1fr] md:px-8">
                <div class="max-w-sm">
                    <p class="font-display text-h3 text-sage-900">
                        Undangan<span class="text-gold-700">Ku</span>
                    </p>
                    <p class="mt-2.5 text-sm text-neutral-600">
                        Undangan digital yang dibuatkan, bukan dikerjakan sendiri.
                        Anda kirim datanya, kami yang menyusun.
                    </p>
                    <UiButton
                        class="mt-5"
                        size="sm"
                        variant="secondary"
                        external
                        :icon="MessageCircle"
                        :href="waLink('Halo, saya ingin bertanya soal undangan digital.')"
                    >
                        Tanya via WhatsApp
                    </UiButton>
                </div>

                <nav aria-label="Produk">
                    <p class="text-sm font-semibold text-neutral-900">Produk</p>
                    <ul class="mt-3 flex flex-col gap-2.5 text-sm">
                        <li>
                            <Link :href="route('themes.index')" class="text-neutral-600 transition-colors duration-[120ms] hover:text-sage-700">
                                Katalog Tema
                            </Link>
                        </li>
                        <li>
                            <Link :href="route('packages.index')" class="text-neutral-600 transition-colors duration-[120ms] hover:text-sage-700">
                                Paket &amp; Harga
                            </Link>
                        </li>
                        <li>
                            <Link :href="route('order.create')" class="text-neutral-600 transition-colors duration-[120ms] hover:text-sage-700">
                                Pesan Undangan
                            </Link>
                        </li>
                    </ul>
                </nav>

                <nav aria-label="Bantuan">
                    <p class="text-sm font-semibold text-neutral-900">Bantuan</p>
                    <ul class="mt-3 flex flex-col gap-2.5 text-sm">
                        <li>
                            <Link :href="route('order.track')" class="text-neutral-600 transition-colors duration-[120ms] hover:text-sage-700">
                                Cek Pesanan
                            </Link>
                        </li>
                        <li>
                            <a
                                :href="waLink('Halo, saya ingin bertanya soal undangan digital.')"
                                rel="noopener"
                                target="_blank"
                                class="text-neutral-600 transition-colors duration-[120ms] hover:text-sage-700"
                            >WhatsApp Admin</a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="border-t border-neutral-200">
                <div class="mx-auto max-w-(--container-page) px-5 py-5 text-center text-xs text-neutral-600 md:px-8">
                    © {{ new Date().getFullYear() }} UndanganKu. Dibuat di Indonesia.
                </div>
            </div>
        </footer>
    </div>
</template>
