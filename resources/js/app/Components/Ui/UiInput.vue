<script>
// $attrs dipasang manual ke <input>; tanpa ini atribut seperti `disabled`
// ikut menempel ke div pembungkus.
export default { inheritAttrs: false };
</script>

<script setup>
import { useId } from 'vue';

defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: null },
    error: { type: String, default: null },
    type: { type: String, default: 'text' },
    required: { type: Boolean, default: false },
    prefix: { type: String, default: null },
    disabled: { type: Boolean, default: false },
});

const model = defineModel({ type: [String, Number], default: '' });
const id = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <!-- Label di atas, bukan placeholder sebagai label (dokumen 05 §5). -->
        <label :for="id" class="text-sm font-medium text-neutral-800">
            {{ label }}
            <span v-if="required" class="text-danger" aria-hidden="true">*</span>
        </label>

        <div
            class="flex items-center rounded-md ring-1 ring-inset transition-shadow duration-[120ms]"
            :class="[
                error ? 'ring-danger' : 'ring-neutral-200 focus-within:ring-brand-800',
                disabled ? 'bg-neutral-100' : 'bg-white',
            ]"
        >
            <span v-if="prefix" class="pl-3 text-sm text-neutral-600">{{ prefix }}</span>
            <input
                :id="id"
                v-model="model"
                :type="type"
                :required="required"
                :disabled="disabled"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="error ? `${id}-error` : hint ? `${id}-hint` : undefined"
                class="min-h-11 w-full rounded-md bg-transparent px-3 text-base text-neutral-800 placeholder:text-neutral-400 focus:outline-none disabled:text-neutral-600"
                v-bind="$attrs"
            >
            <slot name="suffix" />
        </div>

        <p v-if="hint && !error" :id="`${id}-hint`" class="text-sm text-neutral-600">{{ hint }}</p>
        <!-- Error diumumkan ke screen reader (dokumen 05 §8). -->
        <p v-if="error" :id="`${id}-error`" class="text-sm text-danger" aria-live="polite">{{ error }}</p>
    </div>
</template>
