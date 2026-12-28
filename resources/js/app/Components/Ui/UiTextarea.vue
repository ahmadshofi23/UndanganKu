<script setup>
import { computed, useId } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    rows: { type: Number, default: 4 },
    maxlength: { type: Number, default: null },
});

const model = defineModel({ type: String, default: '' });
const id = useId();
const used = computed(() => (model.value ?? '').length);
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-sm font-medium text-neutral-800">{{ label }}</label>

        <textarea
            :id="id"
            v-model="model"
            :rows="rows"
            :maxlength="maxlength"
            :aria-invalid="error ? 'true' : undefined"
            class="w-full rounded-md bg-white px-3 py-2.5 text-base text-neutral-800 ring-1 ring-inset focus:outline-none"
            :class="error ? 'ring-danger' : 'ring-neutral-200 focus:ring-brand-800'"
        />

        <div class="flex justify-between gap-3">
            <p v-if="error" class="text-sm text-danger" aria-live="polite">{{ error }}</p>
            <p v-else-if="hint" class="text-sm text-neutral-600">{{ hint }}</p>
            <span v-else />
            <!-- Penghitung karakter hanya bila ada batas (dokumen 05 §5). -->
            <span v-if="maxlength" class="tabular shrink-0 text-sm text-neutral-600">{{ used }}/{{ maxlength }}</span>
        </div>
    </div>
</template>
