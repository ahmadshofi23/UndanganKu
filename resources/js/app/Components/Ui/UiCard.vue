<script setup>
defineProps({
    interactive: { type: Boolean, default: false },
});
</script>

<template>
    <div
        class="rounded-lg bg-white ring-1 ring-neutral-200"
        :class="interactive && 'transition-shadow duration-[120ms] ease-out hover:shadow-md'"
    >
        <slot />
    </div>
</template>
