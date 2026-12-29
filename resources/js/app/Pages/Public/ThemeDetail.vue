<script setup>
import { Head } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiPhoneFrame from '../../Components/Ui/UiPhoneFrame.vue';
import ThemeCard from '../../Components/Public/ThemeCard.vue';
import { TIER_LABEL, TIER_TONE, toneOf } from '../../Lib/tone';
import { rupiah } from '../../Lib/format';

const props = defineProps({
    theme: { type: Object, required: true },
    packages: { type: Array, required: true },
    related: { type: Array, required: true },
});

function orderUrl(packageSlug = null) {
    return route('order.create', { tema: props.theme.slug, ...(packageSlug ? { paket: packageSlug } : {}) });
}
</script>

<template>
    <Head :title="theme.name" />

    <div class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
        <div class="grid gap-10 md:grid-cols-[17.5rem_minmax(0,1fr)] md:gap-16">
            <div class="rounded-lg bg-neutral-100 px-5 pt-6 pb-2">
                <UiPhoneFrame :src="theme.thumbnail" :alt="`Pratinjau tema ${theme.name}`" :title="theme.name" />
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-h1">{{ theme.name }}</h1>
                    <UiBadge :tone="toneOf(TIER_TONE, theme.tier)">{{ TIER_LABEL[theme.tier] ?? theme.tier }}</UiBadge>
                </div>
                <p class="mt-2 text-neutral-600 capitalize">{{ theme.category }}</p>

                <div v-if="theme.event_types.length" class="mt-5">
                    <p class="text-sm font-medium text-neutral-800">Cocok untuk</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <UiBadge v-for="type in theme.event_types" :key="type">{{ type }}</UiBadge>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap gap-3">
                    <UiButton v-if="theme.demo_url" size="lg" external :icon="ExternalLink" :href="theme.demo_url">
                        Coba Demo
                    </UiButton>
                    <UiButton size="lg" variant="secondary" :href="orderUrl()">Pesan Tema Ini</UiButton>
                </div>

                <p class="mt-4 text-sm text-neutral-600">
                    Demo dibuka di tab baru, persis seperti yang akan dilihat tamu Anda.
                </p>
            </div>
        </div>

        <section v-if="packages.length" class="mt-20">
            <h2 class="text-h2">Paket yang bisa memakai tema ini</h2>
            <div class="mt-8 grid items-start gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <UiCard v-for="pkg in packages" :key="pkg.slug" class="flex h-full flex-col">
                    <h3 class="text-h3">{{ pkg.name }}</h3>
                    <p class="numeric mt-3 text-[1.75rem]/[1.1] font-semibold text-brand-700">{{ rupiah(pkg.price) }}</p>
                    <ul class="mt-4 flex flex-col gap-1.5 border-t border-neutral-200 pt-4 text-sm text-neutral-600">
                        <li>Aktif <span class="tabular">{{ pkg.duration_days }}</span> hari</li>
                        <!--
                            "foto" saja membuat pembeli mengira sampul ikut
                            dihitung. Tidak: jatahnya galeri, dan sampul di
                            luar itu.
                        -->
                        <li>Maksimal <span class="tabular">{{ pkg.max_photos }}</span> foto galeri, di luar sampul</li>
                        <li><span class="tabular">{{ pkg.max_revisions }}</span> kali revisi</li>
                    </ul>
                    <UiButton class="mt-6" block variant="secondary" :href="orderUrl(pkg.slug)">
                        Pilih {{ pkg.name }}
                    </UiButton>
                </UiCard>
            </div>
        </section>

        <section v-if="related.length" class="mt-20">
            <h2 class="text-h2">Tema lain yang mirip</h2>
            <div class="mt-8 grid items-start gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <ThemeCard v-for="item in related" :key="item.id" :theme="item" />
            </div>
        </section>
    </div>
</template>
