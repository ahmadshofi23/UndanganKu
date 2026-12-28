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
 * Empat varian saja, dan masing-masing punya tugasnya:
 * primary  — satu per layar, aksi utama
 * secondary— aksi pendamping yang masih sering dipakai
 * ghost    — aksi tersier, tidak bersaing dengan primary
 * danger   — hanya yang merusak, selalu dipisah dari primary
 *
 * Semuanya punya hover, active, dan ring fokus. Varian subtle dipakai
 * untuk tombol di dalam toolbar padat.
 */
const VARIANTS = {
    primary: 'bg-sage-500 text-white shadow-sm hover:bg-sage-600 active:bg-sage-700',
    secondary: 'bg-white text-neutral-800 ring-1 ring-inset ring-neutral-200 hover:bg-neutral-50 active:bg-neutral-100',
    ghost: 'bg-transparent text-sage-700 hover:bg-sage-50 active:bg-sage-100',
    subtle: 'bg-neutral-100 text-neutral-800 hover:bg-neutral-200 active:bg-neutral-200',
    danger: 'bg-danger text-white shadow-sm hover:brightness-110 active:brightness-95',
};

// Target sentuh minimal 44px (dokumen 05 §8), jadi ukuran sm pun tidak lebih
// pendek dari itu.
const SIZES = {
    sm: 'min-h-11 px-4 text-sm',
    md: 'min-h-11 px-5 text-base',
    lg: 'min-h-12 px-7 text-base',
};

const classes = computed(() => [
    'inline-flex cursor-pointer items-center justify-center gap-2 rounded-md font-medium',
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
