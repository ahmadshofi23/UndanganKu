<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: '' },
    title: { type: String, default: null },
    maxWidth: { type: String, default: 'max-w-[250px]' },
});

/*
 * Gambar yang gagal dimuat harus jatuh ke penampung kosong, bukan
 * meninggalkan ikon gambar rusak dan teks alt di tengah bingkai — itu
 * terlihat seperti halaman yang error, padahal thumbnailnya saja yang
 * belum ada.
 */
const gagal = ref(false);

watch(() => props.src, () => (gagal.value = false));
</script>

<template>
    <!--
        Bingkai HP supaya pengunjung langsung paham produknya dilihat di
        ponsel (dokumen 05 §9). Rasio 375x812 sama dengan lebar rancangan
        halaman undangan.
    -->
    <div class="relative mx-auto w-full" :class="maxWidth">
        <div class="overflow-hidden rounded-[28px] bg-neutral-900 p-2 shadow-lg ring-1 ring-neutral-200">
            <div class="relative aspect-[375/812] overflow-hidden rounded-[22px] bg-neutral-100">
                <!-- Slot untuk isi hidup (mis. iframe pratinjau builder);
                     tanpa slot, bingkai ini menampilkan gambar seperti biasa. -->
                <slot>
                    <img
                        v-if="src && !gagal"
                        :src="src"
                        :alt="alt"
                        loading="lazy"
                        decoding="async"
                        class="size-full object-cover object-top"
                        @error="gagal = true"
                    >
                    <div v-else class="flex size-full items-center justify-center px-4 text-center text-sm text-neutral-400">
                        {{ title ?? 'Pratinjau belum tersedia' }}
                    </div>
                </slot>
            </div>
        </div>
    </div>
</template>
