<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    href: { type: String, default: null },
    external: { type: Boolean, default: false },
    type: { type: String, default: 'button' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
    // Ikon Lucide di kiri teks. Tombol khusus-ikon tetap wajib aria-label.
    icon: { type: [Object, Function], default: null },
});

/*
 * Masing-masing varian punya tugasnya:
 * primary  — satu per layar, aksi utama
 * secondary— aksi pendamping yang masih sering dipakai
 * ghost    — aksi tersier, tidak bersaing dengan primary
 * subtle   — tombol di dalam toolbar padat
 * danger   — hanya yang merusak, selalu dipisah dari primary
 *
 * Dua varian terakhir untuk DI ATAS bidang tinta (hero, kaki halaman).
 * Tombol primary biasa isinya tinta, jadi di atas tinta ia hilang; di sana
 * hierarkinya dibalik — yang utama justru yang paling terang.
 *
 * Semuanya punya hover, active, dan ring fokus.
 */
const VARIANTS = {
    // Hover-nya LEBIH TERANG, bukan lebih gelap. Tinta sudah hampir hitam;
    // digelapkan lagi tidak ada bedanya di mata.
    primary: 'bg-brand-800 text-white shadow-sm hover:bg-brand-700 active:bg-brand-900',
    secondary: 'bg-white text-neutral-800 ring-1 ring-inset ring-neutral-300 hover:bg-neutral-50 active:bg-neutral-100',
    ghost: 'bg-transparent text-brand-700 hover:bg-brand-50 active:bg-brand-100',
    subtle: 'bg-neutral-100 text-neutral-800 hover:bg-neutral-200 active:bg-neutral-300',
    danger: 'bg-danger text-white shadow-sm hover:brightness-110 active:brightness-95',
    inverse: 'bg-white text-brand-900 shadow-sm hover:bg-brand-50 active:bg-brand-100',
    'ghost-inverse': 'bg-transparent text-white ring-1 ring-inset ring-brand-300/40 hover:bg-brand-700 hover:ring-brand-300/70 active:bg-brand-900',
};

// Target sentuh minimal 44px (dokumen 05 §8), jadi ukuran sm pun tidak lebih
// pendek dari itu.
const SIZES = {
    sm: 'min-h-11 px-4 text-sm',
    md: 'min-h-11 px-5 text-base',
    lg: 'min-h-12 px-7 text-base',
};

const classes = computed(() => [
    'inline-flex cursor-pointer items-center justify-center gap-2 rounded-md font-medium whitespace-nowrap',
    'transition-[background-color,box-shadow,filter] duration-[120ms] ease-out',
    'disabled:pointer-events-none disabled:opacity-50',
    props.block ? 'w-full' : '',
    VARIANTS[props.variant] ?? VARIANTS.primary,
    SIZES[props.size] ?? SIZES.md,
]);

const isBlocked = computed(() => props.disabled || props.loading);
</script>

<template>
    <a v-if="href && external" :href="href" :class="classes" rel="noopener" target="_blank">
        <component :is="icon" v-if="icon" class="size-[18px] shrink-0" aria-hidden="true" />
        <slot />
    </a>

    <Link v-else-if="href" :href="href" :class="classes">
        <component :is="icon" v-if="icon" class="size-[18px] shrink-0" aria-hidden="true" />
        <slot />
    </Link>

    <button v-else :type="type" :class="classes" :disabled="isBlocked" :aria-busy="loading">
        <!-- Status loading tidak hanya dibedakan warna (dokumen 05 §5). -->
        <svg v-if="loading" class="size-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
            <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        <component :is="icon" v-else-if="icon" class="size-[18px] shrink-0" aria-hidden="true" />
        <slot />
    </button>
</template>
