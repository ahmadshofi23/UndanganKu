<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ExternalLink,
    LayoutDashboard,
    LogOut,
    Menu,
    Palette,
    ShieldCheck,
    ShoppingBag,
    X,
} from 'lucide-vue-next';
import UiToast from '../Components/Ui/UiToast.vue';

/*
 * Cangkang dasbor.
 *
 * Dulu admin hanya punya bilah atas dengan tiga tautan teks, dan isinya
 * dibatasi 1200 px sementara bilahnya melebar penuh — jadi logo dan judul
 * halaman tidak pernah segaris. Sekarang: sidebar tetap di >=1024 px
 * (dokumen 05 §4 memberi 12 kolom di lg ke atas, cukup untuk navigasi
 * tetap), dan laci di bawah itu. Navigasi tidak pernah berpindah tempat
 * antar halaman.
 */
const page = usePage();
const open = ref(false);

const NAV = [
    { label: 'Ringkasan', route: 'admin.dashboard', icon: LayoutDashboard, exact: true },
    { label: 'Pesanan', route: 'admin.orders.index', icon: ShoppingBag, match: 'admin.orders.*' },
    { label: 'Tema', route: 'admin.themes.index', icon: Palette, match: 'admin.themes.*' },
];

const user = computed(() => page.props.auth?.user ?? null);

// Inisial untuk avatar; nama panjang tidak boleh merusak tinggi sidebar.
const initials = computed(() =>
    (user.value?.name ?? '?')
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

function isCurrent(item) {
    return item.exact ? route().current(item.route) : route().current(item.match ?? `${item.route}*`);
}

function logout() {
    router.post(route('logout'));
}

// Laci harus tertutup setelah pindah halaman, kalau tidak ia menutupi
// halaman baru di ponsel.
watch(() => page.url, () => (open.value = false));
</script>

<template>
    <div class="min-h-dvh bg-neutral-50">
        <a
            href="#konten"
            class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:shadow-md"
        >Lompat ke konten</a>

        <!-- Bilah atas: hanya di bawah lg, karena di lg navigasi sudah di sidebar. -->
        <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-neutral-200 bg-white px-4 py-2.5 lg:hidden">
            <Link :href="route('admin.dashboard')" class="font-display text-h3 text-sage-900">
                Undangan<span class="text-gold-700">Ku</span>
            </Link>

            <button
                type="button"
                class="flex size-11 cursor-pointer items-center justify-center rounded-md text-neutral-700 transition-colors duration-[120ms] hover:bg-neutral-100"
                :aria-expanded="open"
                aria-controls="nav-admin"
                aria-label="Buka menu navigasi"
                @click="open = true"
            >
                <Menu class="size-6" aria-hidden="true" />
            </button>
        </header>

        <!-- Tirai laci. Cukup pekat supaya isi di belakangnya tidak bersaing. -->
        <div
            v-if="open"
            class="fixed inset-0 z-40 bg-neutral-900/50 lg:hidden"
            aria-hidden="true"
            @click="open = false"
        />

        <div class="lg:flex">
            <!--
                Sidebar. Di lg ke atas ia `sticky` setinggi layar, jadi
                navigasi dan identitas pengguna tetap terlihat walau tabel
                pesanan digulir panjang.
            -->
            <aside
                id="nav-admin"
                class="fixed inset-y-0 left-0 z-50 flex w-[17rem] max-w-[85vw] flex-col border-r border-neutral-200 bg-white transition-transform duration-200 ease-[cubic-bezier(.2,.8,.2,1)] lg:sticky lg:top-0 lg:z-20 lg:h-dvh lg:max-w-none lg:translate-x-0 lg:transition-none"
                :class="open ? 'translate-x-0' : '-translate-x-full'"
            >
                <div class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-neutral-200 px-5">
                    <Link :href="route('admin.dashboard')" class="flex items-baseline gap-2">
                        <span class="font-display text-h3 text-sage-900">
                            Undangan<span class="text-gold-700">Ku</span>
                        </span>
                        <span class="text-[0.6875rem] font-semibold tracking-[0.08em] text-neutral-400 uppercase">Admin</span>
                    </Link>

                    <button
                        type="button"
                        class="flex size-9 cursor-pointer items-center justify-center rounded-md text-neutral-600 hover:bg-neutral-100 lg:hidden"
                        aria-label="Tutup menu navigasi"
                        @click="open = false"
                    >
                        <X class="size-5" aria-hidden="true" />
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Navigasi admin">
                    <p class="px-2 pb-2 text-[0.6875rem] font-semibold tracking-[0.08em] text-neutral-400 uppercase">
                        Pekerjaan
                    </p>

                    <ul class="flex flex-col gap-0.5">
                        <li v-for="item in NAV" :key="item.route">
                            <!--
                                Halaman aktif ditandai warna, latar, DAN garis
                                kiri — bukan warna saja (dokumen 05 §5).
                            -->
                            <Link
                                :href="route(item.route)"
                                :aria-current="isCurrent(item) ? 'page' : undefined"
                                class="relative flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors duration-[120ms]"
                                :class="isCurrent(item)
                                    ? 'bg-sage-50 text-sage-700 before:absolute before:inset-y-2 before:left-0 before:w-0.5 before:rounded-full before:bg-sage-500'
                                    : 'text-neutral-700 hover:bg-neutral-50 hover:text-neutral-900'"
                            >
                                <component
                                    :is="item.icon"
                                    class="size-[18px] shrink-0"
                                    :class="isCurrent(item) ? 'text-sage-600' : 'text-neutral-400'"
                                    stroke-width="1.75"
                                    aria-hidden="true"
                                />
                                {{ item.label }}
                            </Link>
                        </li>
                    </ul>

                    <p class="px-2 pt-6 pb-2 text-[0.6875rem] font-semibold tracking-[0.08em] text-neutral-400 uppercase">
                        Lainnya
                    </p>

                    <ul class="flex flex-col gap-0.5">
                        <li>
                            <Link
                                :href="route('two-factor.manage')"
                                class="flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium text-neutral-700 transition-colors duration-[120ms] hover:bg-neutral-50 hover:text-neutral-900"
                            >
                                <ShieldCheck class="size-[18px] shrink-0 text-neutral-400" stroke-width="1.75" aria-hidden="true" />
                                Keamanan Akun
                            </Link>
                        </li>
                        <li>
                            <a
                                :href="route('home')"
                                target="_blank"
                                rel="noopener"
                                class="flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium text-neutral-700 transition-colors duration-[120ms] hover:bg-neutral-50 hover:text-neutral-900"
                            >
                                <ExternalLink class="size-[18px] shrink-0 text-neutral-400" stroke-width="1.75" aria-hidden="true" />
                                Lihat Etalase
                            </a>
                        </li>
                    </ul>
                </nav>

                <!--
                    Keluar dipisah dari navigasi biasa dan ditaruh paling
                    bawah, jauh dari tautan yang sering diklik
                    (destructive-nav-separation).
                -->
                <div v-if="user" class="shrink-0 border-t border-neutral-200 p-3">
                    <div class="flex items-center gap-3 rounded-md px-2 py-2">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-sage-100 text-sm font-semibold text-sage-700"
                            aria-hidden="true"
                        >{{ initials }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-neutral-900">{{ user.name }}</span>
                            <span class="block text-xs text-neutral-600">{{ user.is_admin ? 'Admin' : 'Editor' }}</span>
                        </span>
                    </div>

                    <button
                        type="button"
                        class="mt-1 flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-md px-3 text-sm font-medium text-neutral-700 transition-colors duration-[120ms] hover:bg-danger/10 hover:text-danger"
                        @click="logout"
                    >
                        <LogOut class="size-[18px] shrink-0" stroke-width="1.75" aria-hidden="true" />
                        Keluar
                    </button>
                </div>
            </aside>

            <!-- min-w-0 supaya tabel lebar menggulir di dalam kolomnya, bukan
                 mendorong seluruh halaman melebar. -->
            <main id="konten" class="min-w-0 flex-1">
                <slot />
            </main>
        </div>

        <UiToast />
    </div>
</template>
