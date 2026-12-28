<script>
export default { inheritAttrs: false };
</script>

<script setup>
import { useId } from 'vue';
import { Search, X } from 'lucide-vue-next';

/*
 * Kolom cari untuk toolbar dasbor. Dipisah dari UiInput karena di toolbar
 * labelnya harus tersembunyi, dan UiInput sengaja selalu menampilkan label.
 */
defineProps({
    label: { type: String, default: 'Cari' },
    placeholder: { type: String, default: 'Cari…' },
    /*
     * Di toolbar yang berdampingan dengan UiSelect, label harus terlihat —
     * kalau tidak, dasar kolom cari tidak sejajar dengan select di sebelahnya
     * dan barisnya terlihat miring.
     */
    hideLabel: { type: Boolean, default: false },
});

const emit = defineEmits(['cleared']);
const model = defineModel({ type: String, default: '' });
const id = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" :class="hideLabel ? 'sr-only' : 'text-sm font-medium text-neutral-800'">{{ label }}</label>

        <div class="relative">
            <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-neutral-400" aria-hidden="true" />
            <input
                :id="id"
                v-model="model"
                type="search"
                :placeholder="placeholder"
                class="min-h-11 w-full rounded-md bg-white pr-10 pl-9 text-base text-neutral-800 ring-1 ring-inset ring-neutral-200 transition-shadow duration-[120ms] placeholder:text-neutral-400 focus:ring-brand-800 focus:outline-none [&::-webkit-search-cancel-button]:appearance-none"
                v-bind="$attrs"
            >
            <button
                v-if="model"
                type="button"
                class="absolute top-1/2 right-2 flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-sm text-neutral-400 transition-colors duration-[120ms] hover:bg-neutral-100 hover:text-neutral-800"
                aria-label="Kosongkan pencarian"
                @click="model = ''; emit('cleared')"
            >
                <X class="size-4" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
