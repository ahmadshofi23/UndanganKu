<script setup>
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, watch } from 'vue';

/*
 * Impor besar berjalan di antrean, jadi tidak ada respons yang bisa membawa
 * hasilnya. Tanpa penanya berkala, pesan "sedang diproses" adalah jalan
 * buntu: tidak ada yang memberi tahu kapan selesai, dan satu-satunya cara
 * tahu adalah menyegarkan halaman sendiri.
 */
const props = defineProps({
    import: { type: Object, default: null },
    only: { type: Array, required: true },
});

const JEDA = 3000;
let timer = null;

function berhenti() {
    clearInterval(timer);
    timer = null;
}

function mulai() {
    if (timer !== null) return;

    timer = setInterval(() => {
        router.reload({ only: props.only, preserveScroll: true });
    }, JEDA);
}

watch(
    () => props.import?.running ?? false,
    (berjalan) => (berjalan ? mulai() : berhenti()),
    { immediate: true },
);

onBeforeUnmount(berhenti);
</script>

<template>
    <div
        v-if="props.import"
        class="rounded-md px-4 py-3 text-sm"
        :class="{
            'bg-sage-50 text-neutral-800': props.import.running,
            'bg-success/10 text-neutral-800': props.import.status === 'done',
            'bg-danger/10 text-danger': props.import.status === 'failed',
        }"
        aria-live="polite"
    >
        <template v-if="props.import.running">
            <span class="font-medium">{{ props.import.statusLabel }}</span>
            — {{ props.import.total }} baris sedang dimasukkan. Anda boleh menutup halaman
            ini; prosesnya jalan terus.
        </template>

        <template v-else-if="props.import.status === 'done'">
            <span class="font-medium">{{ props.import.imported }} tamu ditambahkan.</span>
            <template v-if="props.import.skipped > 0">
                {{ props.import.skipped }} dilewati karena namanya sudah ada.
            </template>
            <ul
                v-if="props.import.duplicates.length > 0"
                class="mt-1 text-neutral-600"
            >
                <li v-for="nama in props.import.duplicates" :key="nama">{{ nama }}</li>
            </ul>
        </template>

        <template v-else>
            {{ props.import.message ?? 'Impor gagal diselesaikan.' }}
        </template>
    </div>
</template>
