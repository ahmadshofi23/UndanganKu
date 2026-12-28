<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

/*
 * Kepala halaman dasbor: remah jejak, judul, satu kalimat penjelas, dan
 * aksi di kanan. Dulu tiap halaman menyusun ini sendiri, jadi ada yang
 * punya penjelas dan ada yang tidak, dan tombol aksinya kadang di atas
 * judul kadang di bawah.
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    // [{ label, href? }] — entri terakhir adalah halaman sekarang.
    breadcrumb: { type: Array, default: () => [] },
    eyebrow: { type: String, default: null },
});
</script>

<template>
    <header class="flex flex-col gap-4 border-b border-neutral-200 pb-6">
        <nav v-if="breadcrumb.length" aria-label="Remah jejak">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-neutral-600">
                <li v-for="(crumb, i) in breadcrumb" :key="crumb.label" class="flex items-center gap-1">
                    <ChevronRight v-if="i > 0" class="size-3.5 text-neutral-400" aria-hidden="true" />
                    <Link
                        v-if="crumb.href"
                        :href="crumb.href"
                        class="rounded-sm transition-colors duration-[120ms] hover:text-brand-700"
                    >{{ crumb.label }}</Link>
                    <span v-else class="font-medium text-neutral-800" aria-current="page">{{ crumb.label }}</span>
                </li>
            </ol>
        </nav>

        <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
            <div class="min-w-0 max-w-2xl">
                <p v-if="eyebrow" class="eyebrow mb-1.5">{{ eyebrow }}</p>
                <!-- Slot judul untuk hal yang bukan kalimat, misalnya kode
                     pesanan yang harus tetap monospace. -->
                <slot name="title">
                    <h1 class="text-h1">{{ title }}</h1>
                </slot>
                <p v-if="description" class="mt-2 text-neutral-600">{{ description }}</p>
                <slot name="meta" />
            </div>

            <!-- ms-auto supaya aksi tetap rata kanan walau ia membungkus ke
                 baris sendiri; justify-between saja akan melemparnya ke kiri. -->
            <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2 sm:ms-auto">
                <slot name="actions" />
            </div>
        </div>

        <slot name="toolbar" />
    </header>
</template>
