<script setup>
import { useId } from 'vue';

defineProps({
    label: { type: String, required: true },
    options: { type: Array, required: true },
    error: { type: String, default: null },
    hint: { type: String, default: null },
    placeholder: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});

const model = defineModel({ type: [String, Number], default: '' });
const id = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-sm font-medium text-neutral-800">{{ label }}</label>

        <!-- Native select: di ponsel inilah yang paling enak dipakai. -->
        <select
            :id="id"
            v-model="model"
            :disabled="disabled"
            :aria-invalid="error ? 'true' : undefined"
            class="min-h-11 w-full rounded-md bg-white px-3 text-base text-neutral-800 ring-1 ring-inset focus:outline-none disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-600"
            :class="error ? 'ring-danger' : 'ring-neutral-200 focus:ring-brand-800'"
        >
            <option v-if="placeholder" value="" disabled>{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </select>

        <p v-if="hint && !error" class="text-sm text-neutral-600">{{ hint }}</p>
        <p v-if="error" class="text-sm text-danger" aria-live="polite">{{ error }}</p>
    </div>
</template>
