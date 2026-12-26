<script setup>
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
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
        class="w-[calc(100%-2rem)] rounded-lg bg-white p-0 shadow-lg backdrop:bg-neutral-900/40 open:m-auto"
        :class="SIZES[size] ?? SIZES.md"
        @close="open = false"
        @cancel.prevent="open = false"
    >
        <div class="flex items-start justify-between gap-4 border-b border-neutral-200 px-5 py-4">
            <h2 class="text-h3">{{ title }}</h2>
            <button
                type="button"
                class="flex size-9 items-center justify-center rounded-md text-neutral-600 hover:bg-neutral-100"
                aria-label="Tutup"
                @click="open = false"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <div class="px-5 py-5">
            <slot />
        </div>

        <div v-if="$slots.footer" class="flex justify-end gap-3 border-t border-neutral-200 px-5 py-4">
            <slot name="footer" />
        </div>
    </dialog>
</template>
