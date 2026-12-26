<script setup>
import { Head } from '@inertiajs/vue3';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';

defineProps({
    packages: { type: Array, required: true },
});

const TIER_LABEL = { basic: 'Basic', premium: 'Premium', exclusive: 'Exclusive' };

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
}
</script>

<template>
    <Head title="Paket & Harga" />

    <div class="mx-auto max-w-[1200px] px-5 py-12 md:px-8 md:py-16">
        <h1 class="text-h1">Paket &amp; Harga</h1>
        <p class="mt-3 max-w-2xl text-body-lg text-neutral-600">
            Pembayaran lewat transfer dan dikonfirmasi langsung dengan admin kami
            di WhatsApp. Belum ada pembayaran otomatis di website ini.
        </p>

        <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <UiCard v-for="pkg in packages" :key="pkg.slug" class="flex flex-col gap-4 p-6">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-h3">{{ pkg.name }}</h2>
                    <UiBadge tone="sage">Tema {{ TIER_LABEL[pkg.theme_tier] }}</UiBadge>
                </div>

                <p class="tabular font-display text-h1 text-sage-700">{{ rupiah(pkg.price) }}</p>

                <ul class="flex flex-col gap-2 text-sm text-neutral-600">
                    <li>Masa aktif {{ pkg.duration_days }} hari</li>
                    <li>{{ pkg.unlimited_guests ? 'Tamu tanpa batas' : `Hingga ${pkg.max_guests} tamu` }}</li>
                    <li>Maksimal {{ pkg.max_photos }} foto</li>
                    <li>{{ pkg.max_revisions }} kali revisi</li>
                    <li
                        v-for="feature in pkg.features"
                        :key="feature.key"
                        class="flex items-start gap-2"
                        :class="!feature.included && 'text-neutral-400'"
                    >
                        <!-- Tidak hanya dibedakan warna (dokumen 05 §5). -->
                        <span aria-hidden="true">{{ feature.included ? '✓' : '—' }}</span>
                        <span :class="!feature.included && 'line-through'">{{ feature.label }}</span>
                        <span class="sr-only">{{ feature.included ? 'termasuk' : 'tidak termasuk' }}</span>
                    </li>
                </ul>

                <UiButton class="mt-auto" :href="route('order.create', { paket: pkg.slug })">
                    Pesan {{ pkg.name }}
                </UiButton>
            </UiCard>
        </div>
    </div>
</template>
