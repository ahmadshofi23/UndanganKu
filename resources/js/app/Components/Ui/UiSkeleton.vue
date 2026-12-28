<script setup>
/*
 * Penahan tempat saat data belum datang. Wajib ada untuk tiap tabel dan
 * daftar (dokumen 05 §5), dan mencegah isi halaman melompat begitu data
 * masuk.
 */
defineProps({
    rows: { type: Number, default: 3 },
    height: { type: String, default: 'h-4' },
});
</script>

<template>
    <div class="flex flex-col gap-3" role="status" aria-live="polite">
        <span class="sr-only">Memuat…</span>
        <div
            v-for="i in rows"
            :key="i"
            class="animate-pulse rounded-sm bg-neutral-200"
            :class="[height, i === rows && rows > 1 ? 'w-2/3' : 'w-full']"
            aria-hidden="true"
        />
    </div>
</template>
