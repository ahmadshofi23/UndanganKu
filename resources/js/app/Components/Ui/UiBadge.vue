<script setup>
import { computed } from 'vue';

/*
 * Badge status. Warna dari dokumen 05 §1. Opsi `dot` menambah titik
 * berwarna supaya status masih terbaca di cetakan hitam-putih dan oleh
 * mata yang sulit membedakan warna (dokumen 05 §5).
 */
const props = defineProps({
    tone: { type: String, default: 'neutral' },
    dot: { type: Boolean, default: false },
    icon: { type: [Object, Function], default: null },
});

const TONES = {
    neutral: { box: 'bg-neutral-100 text-neutral-700 ring-neutral-200', dot: 'bg-neutral-400' },
    brand: { box: 'bg-brand-50 text-brand-700 ring-brand-200', dot: 'bg-brand-800' },
    brass: { box: 'bg-brass-300/25 text-brass-700 ring-brass-300', dot: 'bg-brass-500' },
    success: { box: 'bg-success/10 text-success ring-success/25', dot: 'bg-success' },
    warning: { box: 'bg-warning/10 text-warning ring-warning/25', dot: 'bg-warning' },
    danger: { box: 'bg-danger/10 text-danger ring-danger/25', dot: 'bg-danger' },
    info: { box: 'bg-info/10 text-info ring-info/25', dot: 'bg-info' },
};

const tone = computed(() => TONES[props.tone] ?? TONES.neutral);
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs leading-none font-medium whitespace-nowrap ring-1 ring-inset"
        :class="tone.box"
    >
        <span v-if="dot" class="size-1.5 shrink-0 rounded-full" :class="tone.dot" aria-hidden="true" />
        <component :is="icon" v-if="icon" class="size-3.5 shrink-0" aria-hidden="true" />
        <slot />
    </span>
</template>
