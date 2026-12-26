<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const toast = ref(null);
let timer = null;

// Posisi bawah di mobile (dokumen 05 §5).
watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        const text = success ?? error;

        if (!text) {
            return;
        }

        toast.value = { text, tone: success ? 'success' : 'danger' };
        clearTimeout(timer);
        timer = setTimeout(() => (toast.value = null), 4000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition duration-200" enter-from-class="translate-y-2 opacity-0"
        leave-active-class="transition duration-150" leave-to-class="opacity-0"
    >
        <div
            v-if="toast"
            class="fixed inset-x-4 bottom-4 z-50 rounded-md px-4 py-3 text-sm shadow-lg md:inset-x-auto md:right-6 md:bottom-6 md:max-w-sm"
            :class="toast.tone === 'success' ? 'bg-success text-white' : 'bg-danger text-white'"
            role="status"
            aria-live="polite"
        >
            {{ toast.text }}
        </div>
    </Transition>
</template>
