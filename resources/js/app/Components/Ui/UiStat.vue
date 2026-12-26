<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: null },
    tone: { type: String, default: 'neutral' },
});

const TONES = { neutral: 'text-neutral-900', danger: 'text-danger', success: 'text-success', warning: 'text-warning' };
</script>

<template>
    <div class="rounded-lg bg-white p-5 ring-1 ring-neutral-200">
        <p class="tabular font-display text-h1" :class="TONES[tone]">{{ value }}</p>
        <p class="mt-1 text-sm font-medium text-neutral-800">{{ label }}</p>
        <p v-if="hint" class="mt-0.5 text-xs text-neutral-600">{{ hint }}</p>
    </div>
</template>
