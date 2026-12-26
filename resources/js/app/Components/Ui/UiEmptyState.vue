<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: null },
});
</script>

<template>
    <div class="flex flex-col items-center gap-3 rounded-lg bg-neutral-100 px-6 py-12 text-center">
        <slot name="icon" />
        <p class="font-display text-h3 text-neutral-900">{{ title }}</p>
        <p v-if="description" class="max-w-prose text-neutral-600">{{ description }}</p>
        <div v-if="$slots.action" class="mt-2">
            <slot name="action" />
        </div>
    </div>
</template>
