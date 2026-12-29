<script setup>
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import UiBadge from '../Ui/UiBadge.vue';
import UiCard from '../Ui/UiCard.vue';
import UiPhoneFrame from '../Ui/UiPhoneFrame.vue';
import { TIER_LABEL, TIER_TONE, toneOf } from '../../Lib/tone';

const props = defineProps({
    theme: { type: Object, required: true },
    /*
     * Baku h3 karena kartu ini biasanya duduk di bawah judul section (h2).
     * Di katalog tema kartunya langsung di bawah h1, jadi h3 di sana
     * melompati satu tingkat — pembaca layar membacanya seolah ada judul
     * yang hilang.
     */
    titleLevel: { type: Number, default: 3 },
});

const titleTag = `h${Math.min(Math.max(props.titleLevel, 1), 6)}`;
</script>

<template>
    <UiCard interactive class="flex h-full flex-col gap-4">
        <!-- Latar sedikit lebih gelap dari kartu, supaya bingkai HP terbaca
             sebagai pratinjau produk, bukan gambar yang menempel. -->
        <div class="rounded-md bg-neutral-100 px-4 pt-5">
            <UiPhoneFrame :src="theme.thumbnail" :alt="`Pratinjau tema ${theme.name}`" :title="theme.name" />
        </div>

        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <component :is="titleTag" class="text-h3">{{ theme.name }}</component>
                <p class="mt-0.5 text-sm text-neutral-600 capitalize">{{ theme.category }}</p>
            </div>
            <UiBadge :tone="toneOf(TIER_TONE, theme.tier)">{{ TIER_LABEL[theme.tier] ?? theme.tier }}</UiBadge>
        </div>

        <!--
            Dua aksi dengan bobot berbeda: "Coba Demo" adalah yang kami ingin
            pengunjung lakukan, jadi ia yang jadi tombol utama. Versi lama
            memberi keduanya bobot yang sama dan tidak ada yang menuntun.
        -->
        <div class="mt-auto flex gap-2 pt-1">
            <Link
                :href="theme.detail_url"
                class="flex min-h-11 flex-1 items-center justify-center rounded-md bg-white text-sm font-medium text-neutral-800 ring-1 ring-inset ring-neutral-200 transition-colors duration-[120ms] hover:bg-neutral-50"
            >
                Detail
            </Link>
            <a
                v-if="theme.demo_url"
                :href="theme.demo_url"
                target="_blank"
                rel="noopener"
                class="flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-md bg-brand-800 text-sm font-medium text-white shadow-sm transition-colors duration-[120ms] hover:bg-brand-700"
            >
                <ExternalLink class="size-4" aria-hidden="true" />
                Coba Demo
            </a>
        </div>
    </UiCard>
</template>
