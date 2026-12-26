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
});

const VARIANTS = {
    primary: 'bg-sage-500 text-white hover:bg-sage-700 active:bg-sage-900',
    secondary: 'bg-neutral-100 text-neutral-800 hover:bg-neutral-200 active:bg-neutral-200',
    ghost: 'bg-transparent text-sage-700 ring-1 ring-inset ring-neutral-200 hover:bg-sage-50',
    danger: 'bg-danger text-white hover:brightness-110 active:brightness-95',
};

// Target sentuh minimal 44px (dokumen 05 §8), jadi ukuran sm pun tidak lebih
// pendek dari itu.
const SIZES = {
    sm: 'min-h-11 px-4 text-sm',
    md: 'min-h-11 px-5 text-base',
    lg: 'min-h-12 px-7 text-base',
};

const classes = computed(() => [
    'inline-flex items-center justify-center gap-2 rounded-md font-medium',
    'transition-colors duration-[120ms] ease-out',
    'disabled:cursor-not-allowed disabled:opacity-50',
    VARIANTS[props.variant] ?? VARIANTS.primary,
    SIZES[props.size] ?? SIZES.md,
]);

const isBlocked = computed(() => props.disabled || props.loading);
</script>

<template>
    <a v-if="href && external" :href="href" :class="classes" rel="noopener" target="_blank">
        <slot />
    </a>

    <Link v-else-if="href" :href="href" :class="classes">
        <slot />
    </Link>

    <button v-else :type="type" :class="classes" :disabled="isBlocked" :aria-busy="loading">
        <!-- Status loading tidak hanya dibedakan warna (dokumen 05 §5). -->
        <svg v-if="loading" class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25" />
            <path d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
        </svg>
        <slot />
    </button>
</template>
