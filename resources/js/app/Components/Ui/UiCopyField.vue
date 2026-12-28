<script setup>
import { ref } from 'vue';

const props = defineProps({
    value: { type: String, required: true },
    label: { type: String, default: null },
});

const copied = ref(false);
let timer = null;

async function copy() {
    try {
        await navigator.clipboard.writeText(props.value);
    } catch {
        // Clipboard API butuh konteks aman; di http:// ia menolak.
        // Jangan diam-diam gagal — biarkan teksnya tetap bisa diblok manual.
        return;
    }

    copied.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => (copied.value = false), 2000);
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <span v-if="label" class="text-sm font-medium text-neutral-800">{{ label }}</span>

        <div class="flex items-stretch gap-2">
            <code class="tabular flex min-h-11 flex-1 items-center rounded-md bg-neutral-100 px-3 font-mono text-base break-all text-neutral-900">
                {{ value }}
            </code>
            <button
                type="button"
                class="min-h-11 shrink-0 rounded-md px-4 text-sm font-medium ring-1 ring-inset transition-colors duration-[120ms]"
                :class="copied ? 'bg-success/10 text-success ring-success/25' : 'text-brand-700 ring-neutral-200 hover:bg-brand-50'"
                @click="copy"
            >
                {{ copied ? 'Tersalin ✓' : 'Salin' }}
            </button>
        </div>
    </div>
</template>
