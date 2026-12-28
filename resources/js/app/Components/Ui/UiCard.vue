<script setup>
import { computed } from 'vue';

/*
 * Kartu dasar. Padding jadi prop supaya halaman tidak lagi menambahkan
 * `class="p-5"` versus `p-6` versus `p-4` sendiri-sendiri — itu yang
 * membuat kartu bersebelahan terlihat beda tebal.
 */
const props = defineProps({
    interactive: { type: Boolean, default: false },
    padding: { type: String, default: 'md' },
    // Judul opsional dengan garis pemisah, untuk kartu yang isinya daftar.
    title: { type: String, default: null },
});

const PADDINGS = { none: '', sm: 'p-4', md: 'p-5', lg: 'p-6 md:p-8' };

const body = computed(() => PADDINGS[props.padding] ?? PADDINGS.md);
</script>

<template>
    <div
        class="rounded-lg bg-white ring-1 ring-neutral-200"
        :class="[
            interactive && 'transition-shadow duration-[120ms] ease-out hover:shadow-md',
            !title && body,
        ]"
    >
        <div v-if="title" class="flex items-center justify-between gap-3 border-b border-neutral-200 px-5 py-3.5">
            <h3 class="card-title">{{ title }}</h3>
            <slot name="actions" />
        </div>

        <div :class="title && body">
            <slot />
        </div>
    </div>
</template>
