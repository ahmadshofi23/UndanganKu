<script setup>
import { Inbox } from 'lucide-vue-next';

/*
 * Ikon + kalimat + satu aksi (dokumen 05 §5). Ikon sekarang punya nilai
 * bawaan, karena sebelumnya hampir semua pemakaian melewatkan slot ikon
 * dan hasilnya kotak abu-abu kosong tanpa jangkar visual.
 */
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    icon: { type: [Object, Function], default: () => Inbox },
});
</script>

<template>
    <div class="flex flex-col items-center gap-3 rounded-lg border border-dashed border-neutral-300 bg-neutral-50 px-6 py-14 text-center">
        <span class="flex size-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-400" aria-hidden="true">
            <slot name="icon">
                <component :is="icon" class="size-6" stroke-width="1.75" />
            </slot>
        </span>

        <p class="font-display text-h3 text-neutral-900">{{ title }}</p>
        <p v-if="description" class="max-w-prose text-sm text-neutral-600">{{ description }}</p>

        <div v-if="$slots.action" class="mt-2">
            <slot name="action" />
        </div>
    </div>
</template>
