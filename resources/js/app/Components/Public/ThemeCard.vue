<script setup>
import { Link } from '@inertiajs/vue3';
import UiBadge from '../Ui/UiBadge.vue';
import UiCard from '../Ui/UiCard.vue';
import UiPhoneFrame from '../Ui/UiPhoneFrame.vue';

defineProps({
    theme: { type: Object, required: true },
});

const TIER_TONE = { basic: 'neutral', premium: 'sage', exclusive: 'gold' };
const TIER_LABEL = { basic: 'Basic', premium: 'Premium', exclusive: 'Exclusive' };
</script>

<template>
    <UiCard interactive class="flex flex-col gap-4 p-4">
        <UiPhoneFrame :src="theme.thumbnail" :alt="`Pratinjau tema ${theme.name}`" :title="theme.name" />

        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="text-h3">{{ theme.name }}</h3>
                <p class="text-sm text-neutral-600 capitalize">{{ theme.category }}</p>
            </div>
            <UiBadge :tone="TIER_TONE[theme.tier]">{{ TIER_LABEL[theme.tier] }}</UiBadge>
        </div>

        <div class="mt-auto flex gap-2">
            <Link
                :href="theme.detail_url"
                class="flex min-h-11 flex-1 items-center justify-center rounded-md text-sm font-medium text-sage-700 ring-1 ring-inset ring-neutral-200 transition-colors duration-[120ms] hover:bg-sage-50"
            >
                Detail
            </Link>
            <a
                v-if="theme.demo_url"
                :href="theme.demo_url"
                target="_blank"
                rel="noopener"
                class="flex min-h-11 flex-1 items-center justify-center rounded-md bg-sage-500 text-sm font-medium text-white transition-colors duration-[120ms] hover:bg-sage-700"
            >
                Coba Demo
            </a>
        </div>
    </UiCard>
</template>
