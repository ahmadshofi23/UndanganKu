<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, XCircle } from 'lucide-vue-next';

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

// Ikon, bukan hanya warna hijau/merah.
const icon = computed(() => (toast.value?.tone === 'success' ? CheckCircle2 : XCircle));
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-[cubic-bezier(.2,.8,.2,1)]"
        enter-from-class="translate-y-3 opacity-0"
        leave-active-class="transition duration-150 ease-out"
        leave-to-class="translate-y-1 opacity-0"
    >
        <div
            v-if="toast"
            class="fixed inset-x-4 bottom-4 z-50 flex items-start gap-3 rounded-lg px-4 py-3 text-sm text-white shadow-lg md:inset-x-auto md:right-6 md:bottom-6 md:max-w-sm"
            :class="toast.tone === 'success' ? 'bg-success' : 'bg-danger'"
            role="status"
            aria-live="polite"
        >
            <component :is="icon" class="mt-px size-5 shrink-0" aria-hidden="true" />
            <p class="min-w-0">{{ toast.text }}</p>
        </div>
    </Transition>
</template>
