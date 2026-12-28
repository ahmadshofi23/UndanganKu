<script setup>
import { nextTick, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
    size: { type: String, default: 'md' },
});

const open = defineModel('open', { type: Boolean, default: false });
const dialog = ref(null);

const SIZES = { sm: 'max-w-md', md: 'max-w-xl', lg: 'max-w-3xl' };

// <dialog> native memberi fokus terkunci dan Esc menutup secara gratis
// (dokumen 05 §5) — tidak perlu library.
watch(open, async (value) => {
    await nextTick();

    if (value) {
        dialog.value?.showModal();
    } else if (dialog.value?.open) {
        dialog.value.close();
    }
});
</script>

<template>
    <dialog
        ref="dialog"
        class="w-[calc(100%-2rem)] rounded-lg bg-white p-0 shadow-lg backdrop:bg-neutral-900/50 backdrop:backdrop-blur-[2px] open:m-auto"
        :class="SIZES[size] ?? SIZES.md"
        @close="open = false"
        @cancel.prevent="open = false"
    >
        <div class="flex items-start justify-between gap-4 border-b border-neutral-200 px-5 py-4">
            <div class="min-w-0">
                <h2 class="text-h3">{{ title }}</h2>
                <p v-if="description" class="mt-1 text-sm text-neutral-600">{{ description }}</p>
            </div>
            <button
                type="button"
                class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-md text-neutral-600 transition-colors duration-[120ms] hover:bg-neutral-100 hover:text-neutral-900"
                aria-label="Tutup"
                @click="open = false"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
        </div>

        <div class="px-5 py-5">
            <slot />
        </div>

        <div v-if="$slots.footer" class="flex flex-wrap justify-end gap-3 border-t border-neutral-200 bg-neutral-50 px-5 py-4">
            <slot name="footer" />
        </div>
    </dialog>
</template>
