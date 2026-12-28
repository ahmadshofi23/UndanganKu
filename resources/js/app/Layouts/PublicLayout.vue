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

        <!--
            Bilah atas memakai tinta, sama seperti hero dan kaki halaman.
            Sebelumnya ia krem dan berdiri tepat di atas hero gelap, jadi
            batasnya terbaca sebagai potongan, bukan sebagai kepala halaman.
        -->
        <header class="surface-ink sticky top-0 z-40 border-b border-brand-700 bg-brand-800/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-(--container-page) items-center justify-between gap-4 px-5 py-3 md:px-8">
                <Link :href="route('home')" class="font-display text-h3 text-white">
                    Undangan<span class="text-brass-300">Ku</span>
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
                            ? 'text-white after:absolute after:inset-x-3 after:bottom-1.5 after:h-0.5 after:rounded-full after:bg-brass-500'
                            : 'text-brand-200 hover:text-white'"
                    >
                        {{ item.label }}
                    </Link>

                    <UiButton class="ml-3" size="sm" variant="inverse" :href="route('order.create')">Pesan Undangan</UiButton>
                </nav>

                <button
                    type="button"
                    class="flex size-11 cursor-pointer items-center justify-center rounded-md text-brand-200 transition-colors duration-[120ms] hover:bg-brand-700 hover:text-white md:hidden"
                    :aria-expanded="open"
                    aria-controls="menu-mobile"
                    :aria-label="open ? 'Tutup menu' : 'Buka menu'"
                    @click="open = !open"
                >
                    <X v-if="open" class="size-6" aria-hidden="true" />
                    <Menu v-else class="size-6" aria-hidden="true" />
                </button>
            </div>

            <div v-show="open" id="menu-mobile" class="border-t border-brand-700 bg-brand-800 px-5 py-3 md:hidden">
                <nav class="flex flex-col gap-1" aria-label="Utama (ponsel)">
                    <Link
                        v-for="item in NAV"
                        :key="item.route"
                        :href="route(item.route)"
                        :aria-current="route().current(item.route) ? 'page' : undefined"
                        class="flex min-h-11 items-center rounded-md px-3 font-medium transition-colors duration-[120ms]"
                        :class="route().current(item.route)
                            ? 'bg-brand-900 text-white'
                            : 'text-brand-200 hover:bg-brand-700 hover:text-white'"
                    >
                        {{ item.label }}
                    </Link>
                    <UiButton class="mt-2" block variant="inverse" :href="route('order.create')">Pesan Undangan</UiButton>
                </nav>
            </div>
        </header>

        <main id="konten" class="flex-1">
            <slot />
        </main>

        <!--
            Kaki halaman memakai bidang tinta. Selain memberi halaman titik
            berhenti yang tegas, ia menutup komposisi: tanpa itu halaman
            etalase berakhir dengan krem yang sama seperti bagian tengahnya
            dan terlihat seperti terpotong.
        -->
        <footer class="surface-ink surface-ink-texture mt-auto">
            <div class="mx-auto grid max-w-(--container-page) gap-10 px-5 py-16 md:grid-cols-[1.5fr_1fr_1fr] md:px-8">
                <div class="max-w-sm">
                    <p class="font-display text-h3 text-white">
                        Undangan<span class="text-brass-300">Ku</span>
                    </p>
                    <p class="mt-2.5 text-sm leading-relaxed text-brand-200">
                        Undangan digital yang dibuatkan, bukan dikerjakan sendiri.
                        Anda kirim datanya, kami yang menyusun.
                    </p>
                    <UiButton
                        class="mt-6"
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
                    <p class="eyebrow text-brass-300">Produk</p>
                    <ul class="mt-4 flex flex-col gap-3 text-sm">
                        <li>
                            <Link :href="route('themes.index')" class="text-brand-200 transition-colors duration-[120ms] hover:text-white">
                                Katalog Tema
                            </Link>
                        </li>
                        <li>
                            <Link :href="route('packages.index')" class="text-brand-200 transition-colors duration-[120ms] hover:text-white">
                                Paket &amp; Harga
                            </Link>
                        </li>
                        <li>
                            <Link :href="route('order.create')" class="text-brand-200 transition-colors duration-[120ms] hover:text-white">
                                Pesan Undangan
                            </Link>
                        </li>
                    </ul>
                </nav>

                <nav aria-label="Bantuan">
                    <p class="eyebrow text-brass-300">Bantuan</p>
                    <ul class="mt-4 flex flex-col gap-3 text-sm">
                        <li>
                            <Link :href="route('order.track')" class="text-brand-200 transition-colors duration-[120ms] hover:text-white">
                                Cek Pesanan
                            </Link>
                        </li>
                        <li>
                            <a
                                :href="waLink('Halo, saya ingin bertanya soal undangan digital.')"
                                rel="noopener"
                                target="_blank"
                                class="text-brand-200 transition-colors duration-[120ms] hover:text-white"
                            >WhatsApp Admin</a>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="border-t border-brand-700">
                <div class="mx-auto max-w-(--container-page) px-5 py-5 text-center text-xs text-brand-300 md:px-8">
                    © {{ new Date().getFullYear() }} UndanganKu. Dibuat di Indonesia.
                </div>
            </div>
        </footer>
    </div>
</template>
