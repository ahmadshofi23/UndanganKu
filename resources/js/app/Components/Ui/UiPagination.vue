<script setup>
import { Link } from '@inertiajs/vue3';

/*
 * Penomoran halaman dari paginator Laravel. Dibuat komponen supaya tombol
 * "‹ Sebelumnya" punya tinggi dan bentuk yang sama dengan tombol lain di
 * halaman — versi lama memakai `py-2.5` tanpa `min-h`, jadi tingginya
 * berbeda dari UiButton di sebelahnya.
 */
defineProps({
    links: { type: Array, required: true },
    // "1–20 dari 134 tamu" — konteks yang hilang kalau hanya ada angka.
    summary: { type: String, default: null },
});
</script>

<template>
    <!-- Satu halaman saja tidak perlu navigasi: Laravel selalu mengirim
         minimal tiga tautan (sebelumnya, 1, berikutnya). -->
    <nav
        v-if="links.length > 3"
        class="flex flex-wrap items-center justify-between gap-3"
        aria-label="Navigasi halaman"
    >
        <p v-if="summary" class="text-sm text-neutral-600">{{ summary }}</p>

        <ul class="flex flex-wrap items-center gap-1 sm:ml-auto">
            <li v-for="link in links" :key="link.label">
                <component
                    :is="link.url ? Link : 'span'"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-disabled="link.url ? undefined : 'true'"
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md px-3 text-sm font-medium transition-colors duration-[120ms]"
                    :class="link.active
                        ? 'bg-brand-800 text-white'
                        : link.url
                            ? 'cursor-pointer text-neutral-700 ring-1 ring-inset ring-neutral-200 hover:bg-neutral-50'
                            : 'text-neutral-400'"
                    v-html="link.label"
                />
            </li>
        </ul>
    </nav>
</template>
