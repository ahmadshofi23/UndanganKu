<script setup>
/*
 * Satu section dasbor: judul kecil, penjelas opsional, aksi di kanan, isi
 * di bawah. Jarak vertikalnya dikunci di sini supaya tidak ada lagi
 * `mt-10` versus `mt-8` versus `mt-6` yang dipilih per halaman.
 */
defineProps({
    title: { type: String, default: null },
    description: { type: String, default: null },
});
</script>

<template>
    <section class="mt-10 first:mt-0">
        <div v-if="title || $slots.actions" class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
            <div class="max-w-2xl">
                <h2 v-if="title" class="text-h2">{{ title }}</h2>
                <p v-if="description" class="mt-1.5 text-sm text-neutral-600">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </div>

        <div :class="(title || $slots.actions) && 'mt-5'">
            <slot />
        </div>
    </section>
</template>
