<script setup>
import { computed } from 'vue';

const props = defineProps({
    tone: { type: String, default: 'neutral' },
});

// Warna status dari dokumen 05 §1.
const TONES = {
    neutral: 'bg-neutral-100 text-neutral-600 ring-neutral-200',
    sage: 'bg-sage-50 text-sage-700 ring-sage-100',
    gold: 'bg-gold-300/25 text-gold-700 ring-gold-300',
    success: 'bg-success/10 text-success ring-success/25',
    warning: 'bg-warning/10 text-warning ring-warning/25',
    danger: 'bg-danger/10 text-danger ring-danger/25',
    info: 'bg-info/10 text-info ring-info/25',
};

const classes = computed(() => TONES[props.tone] ?? TONES.neutral);
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="classes"
    >
        <slot />
    </span>
</template>
