<script setup>
import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, watch } from 'vue';
import UiAlert from './Ui/UiAlert.vue';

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

// Nada mengikuti keadaan impor, bukan ditulis sebagai kelas per cabang.
const tone = computed(() => {
    if (props.import?.running) return 'info';
    if (props.import?.status === 'failed') return 'danger';

    return 'success';
});
</script>

<template>
    <UiAlert v-if="props.import" :tone="tone">
        <template v-if="props.import.running">
            <span class="font-medium">{{ props.import.statusLabel }}</span>
            — {{ props.import.total }} baris sedang dimasukkan. Anda boleh menutup halaman
            ini; prosesnya jalan terus.
        </template>

        <template v-else-if="props.import.status === 'done'">
            <span class="font-medium"><span class="tabular">{{ props.import.imported }}</span> tamu ditambahkan.</span>
            <template v-if="props.import.skipped > 0">
                {{ props.import.skipped }} dilewati karena namanya sudah ada.
            </template>
            <ul
                v-if="props.import.duplicates.length > 0"
                class="mt-1 list-inside list-disc text-neutral-600"
            >
                <li v-for="nama in props.import.duplicates" :key="nama">{{ nama }}</li>
            </ul>
            <!--
                Daftar kategori berubah tanpa ada yang menyentuh layar
                kategori, jadi perubahannya dikatakan di sini. Kalau
                tidak, salah ketik di satu sel berkas baru ketahuan
                berminggu-minggu kemudian, saat penyaringnya dipakai.
            -->
            <p v-if="props.import.message" class="mt-1 text-neutral-600">
                {{ props.import.message }}
            </p>
        </template>

        <template v-else>
            {{ props.import.message ?? 'Impor gagal diselesaikan.' }}
        </template>
    </UiAlert>
</template>
