<script setup>
import { computed } from 'vue';

/*
 * Pembungkus lebar halaman. Sebelum ini ada delapan lebar berbeda
 * (1400, 1200, 1100, 1000, 800, 760, 640, max-w-5xl) dengan lima padding
 * berbeda yang ditulis langsung di tiap halaman — itu yang membuat kolom
 * konten tidak pernah segaris dari satu layar ke layar berikutnya.
 */
const props = defineProps({
    // page = dasbor & etalase, wide = papan kanban, prose = teks panjang,
    // form = formulir satu kolom, full = tanpa batas (builder tema).
    width: { type: String, default: 'page' },
    // snug = layar dasbor, roomy = halaman etalase bernapas.
    density: { type: String, default: 'snug' },
    as: { type: String, default: 'div' },
});

const WIDTHS = {
    page: 'max-w-(--container-page)',
    wide: 'max-w-(--container-wide)',
    prose: 'max-w-(--container-prose)',
    form: 'max-w-(--container-form)',
    full: 'max-w-none',
};

const DENSITIES = {
    snug: 'py-8 md:py-10',
    roomy: 'py-12 md:py-16',
    flush: 'py-0',
};

const classes = computed(() => [
    'mx-auto w-full px-5 md:px-8',
    WIDTHS[props.width] ?? WIDTHS.page,
    DENSITIES[props.density] ?? DENSITIES.snug,
]);
</script>

<template>
    <component :is="as" :class="classes">
        <slot />
    </component>
</template>
