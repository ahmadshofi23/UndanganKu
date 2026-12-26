<script setup>
import { Head } from '@inertiajs/vue3';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiPhoneFrame from '../../Components/Ui/UiPhoneFrame.vue';
import ThemeCard from '../../Components/Public/ThemeCard.vue';

const props = defineProps({
    theme: { type: Object, required: true },
    packages: { type: Array, required: true },
    related: { type: Array, required: true },
});

const TIER_TONE = { basic: 'neutral', premium: 'sage', exclusive: 'gold' };
const TIER_LABEL = { basic: 'Basic', premium: 'Premium', exclusive: 'Exclusive' };

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
}

function orderUrl(packageSlug = null) {
    return route('order.create', { tema: props.theme.slug, ...(packageSlug ? { paket: packageSlug } : {}) });
}
</script>

<template>
    <Head :title="theme.name" />

    <div class="mx-auto max-w-[1200px] px-5 py-12 md:px-8 md:py-16">
        <div class="grid gap-10 md:grid-cols-[280px_1fr] md:gap-16">
            <UiPhoneFrame :src="theme.thumbnail" :alt="`Pratinjau tema ${theme.name}`" :title="theme.name" />

            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-h1">{{ theme.name }}</h1>
                    <UiBadge :tone="TIER_TONE[theme.tier]">{{ TIER_LABEL[theme.tier] }}</UiBadge>
                </div>
                <p class="mt-2 text-neutral-600 capitalize">{{ theme.category }}</p>

                <div v-if="theme.event_types.length" class="mt-5">
                    <p class="text-sm font-medium text-neutral-800">Cocok untuk</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <UiBadge v-for="type in theme.event_types" :key="type">{{ type }}</UiBadge>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap gap-3">
                    <UiButton v-if="theme.demo_url" size="lg" external :href="theme.demo_url">
                        Coba Demo
                    </UiButton>
                    <UiButton size="lg" variant="ghost" :href="orderUrl()">Pesan Tema Ini</UiButton>
                </div>

                <p class="mt-4 text-sm text-neutral-600">
                    Demo dibuka di tab baru, persis seperti yang akan dilihat tamu Anda.
                </p>
            </div>
        </div>

        <section v-if="packages.length" class="mt-16">
            <h2 class="text-h2">Paket yang bisa memakai tema ini</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <UiCard v-for="pkg in packages" :key="pkg.slug" class="flex flex-col gap-3 p-5">
                    <h3 class="text-h3">{{ pkg.name }}</h3>
                    <p class="tabular font-display text-h2 text-sage-700">{{ rupiah(pkg.price) }}</p>
                    <ul class="flex flex-col gap-1 text-sm text-neutral-600">
                        <li>Aktif {{ pkg.duration_days }} hari</li>
                        <li>Maksimal {{ pkg.max_photos }} foto</li>
                        <li>{{ pkg.max_revisions }} kali revisi</li>
                    </ul>
                    <UiButton class="mt-auto" variant="ghost" :href="orderUrl(pkg.slug)">Pilih {{ pkg.name }}</UiButton>
                </UiCard>
            </div>
        </section>

        <section v-if="related.length" class="mt-16">
            <h2 class="text-h2">Tema lain yang mirip</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <ThemeCard v-for="item in related" :key="item.id" :theme="item" />
            </div>
        </section>
    </div>
</template>
