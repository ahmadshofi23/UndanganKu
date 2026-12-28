<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

/*
 * Kartu KPI. Dua perubahan penting dari versi lama:
 *
 * 1. Angkanya sans, bukan Cormorant. Serif itu punya angka old-style yang
 *    tingginya naik-turun, jadi deretan KPI terlihat goyah padahal
 *    kotaknya sejajar.
 * 2. Label di atas, angka di bawah. Mata membaca label dulu untuk tahu
 *    angka ini soal apa, dan urutan ini membuat semua kartu punya titik
 *    dasar angka yang sama walau labelnya dua baris.
 */
const props = defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: null },
    tone: { type: String, default: 'neutral' },
    icon: { type: [Object, Function], default: null },
    href: { type: String, default: null },
});

const TONES = {
    neutral: { value: 'text-neutral-900', icon: 'bg-neutral-100 text-neutral-600' },
    sage: { value: 'text-sage-900', icon: 'bg-sage-50 text-sage-700' },
    danger: { value: 'text-danger', icon: 'bg-danger/10 text-danger' },
    success: { value: 'text-success', icon: 'bg-success/10 text-success' },
    warning: { value: 'text-warning', icon: 'bg-warning/10 text-warning' },
};

const tone = computed(() => TONES[props.tone] ?? TONES.neutral);
const as = computed(() => (props.href ? Link : 'div'));
</script>

<template>
    <component
        :is="as"
        :href="href"
        class="flex items-start justify-between gap-3 rounded-lg bg-white p-5 ring-1 ring-neutral-200"
        :class="href && 'cursor-pointer transition-shadow duration-[120ms] ease-out hover:shadow-md'"
    >
        <div class="min-w-0">
            <p class="text-sm font-medium text-neutral-600">{{ label }}</p>
            <p class="numeric mt-1.5 text-[1.75rem]/[1.1] font-semibold" :class="tone.value">{{ value }}</p>
            <p v-if="hint" class="mt-1 text-xs text-neutral-600">{{ hint }}</p>
        </div>

        <span
            v-if="icon"
            class="flex size-9 shrink-0 items-center justify-center rounded-md"
            :class="tone.icon"
            aria-hidden="true"
        >
            <component :is="icon" class="size-[18px]" />
        </span>
    </component>
</template>
