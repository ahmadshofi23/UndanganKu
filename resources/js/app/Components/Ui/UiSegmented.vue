<script setup>
/*
 * Pemilih tampilan (Papan / Tabel) dan filter dua-tiga pilihan.
 * Dibuat komponen karena sebelumnya tombol-tombol ini disusun manual dan
 * ukurannya tidak sama dengan tombol lain di layar yang sama.
 */
defineProps({
    // [{ value, label, icon? }]
    options: { type: Array, required: true },
    label: { type: String, required: true },
});

const model = defineModel({ type: [String, Number], default: '' });
</script>

<template>
    <div
        class="inline-flex rounded-md bg-neutral-100 p-1 ring-1 ring-inset ring-neutral-200"
        role="group"
        :aria-label="label"
    >
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            :aria-pressed="model === option.value"
            class="inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-sm px-3.5 text-sm font-medium transition-colors duration-[120ms]"
            :class="model === option.value
                ? 'bg-white text-brand-700 shadow-sm'
                : 'text-neutral-600 hover:text-neutral-900'"
            @click="model = option.value"
        >
            <component :is="option.icon" v-if="option.icon" class="size-4" aria-hidden="true" />
            {{ option.label }}
        </button>
    </div>
</template>
