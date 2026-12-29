<script setup>
import { Head } from '@inertiajs/vue3';
import { Check, Minus } from 'lucide-vue-next';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import { TIER_LABEL } from '../../Lib/tone';
import { rupiah } from '../../Lib/format';

defineProps({
    packages: { type: Array, required: true },
});
</script>

<template>
    <Head title="Paket & Harga" />

    <div class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
        <p class="eyebrow">Harga</p>
        <h1 class="mt-2 text-h1">Paket &amp; Harga</h1>
        <p class="mt-4 max-w-2xl text-body-lg text-neutral-600">
            Pembayaran lewat transfer dan dikonfirmasi langsung dengan admin kami
            di WhatsApp. Belum ada pembayaran otomatis di website ini.
        </p>

        <div class="mt-10 grid items-start gap-5 md:grid-cols-2 lg:grid-cols-3">
            <UiCard v-for="pkg in packages" :key="pkg.slug" padding="lg" class="flex h-full flex-col">
                <!--
                    Nama paket jadi label kecil, harganya yang besar. Dulu
                    namanya `h2` sehingga ikut mendapat Cormorant dari aturan
                    dasar, dan serif pada 22 px justru terbaca lembek — persis
                    kasus yang dilarang dokumen 05 §2. Lagi pula di kartu
                    harga yang dibandingkan orang adalah angkanya, bukan
                    namanya.
                -->
                <div class="flex items-center justify-between gap-3">
                    <h2 class="eyebrow">{{ pkg.name }}</h2>
                    <UiBadge tone="brand">Tema {{ TIER_LABEL[pkg.theme_tier] ?? pkg.theme_tier }}</UiBadge>
                </div>

                <p class="numeric mt-3 text-[2.25rem]/[1.05] font-semibold text-brand-900">{{ rupiah(pkg.price) }}</p>

                <!--
                    Batas paket dipisah dari daftar fitur: angka ("5 revisi")
                    dan fitur ya/tidak ("Galeri foto") adalah dua jenis
                    informasi, dan mencampurnya membuat daftar sulit dibaca.
                -->
                <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-2.5 border-t border-line pt-5 text-sm">
                    <div>
                        <dt class="text-neutral-600">Masa aktif</dt>
                        <dd class="tabular font-medium text-neutral-900">{{ pkg.duration_days }} hari</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600">Tamu</dt>
                        <dd class="tabular font-medium text-neutral-900">
                            {{ pkg.unlimited_guests ? 'Tanpa batas' : `Hingga ${pkg.max_guests}` }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600">Foto galeri</dt>
                        <dd class="tabular font-medium text-neutral-900">Maks. {{ pkg.max_photos }}</dd>
                    </div>
                    <div>
                        <dt class="text-neutral-600">Revisi</dt>
                        <dd class="tabular font-medium text-neutral-900">{{ pkg.max_revisions }}×</dd>
                    </div>
                </dl>

                <ul class="mt-5 flex flex-col gap-2.5 border-t border-line pt-5 text-sm">
                    <li
                        v-for="feature in pkg.features"
                        :key="feature.key"
                        class="flex items-start gap-2.5"
                    >
                        <!-- Tidak hanya dibedakan warna (dokumen 05 §5): ikon
                             centang versus strip, plus teks untuk pembaca layar. -->
                        <Check v-if="feature.included" class="mt-0.5 size-4 shrink-0 text-success" aria-hidden="true" />
                        <Minus v-else class="mt-0.5 size-4 shrink-0 text-neutral-400" aria-hidden="true" />
                        <span :class="feature.included ? 'text-neutral-800' : 'text-neutral-600'">
                            {{ feature.label }}
                        </span>
                        <span class="sr-only">{{ feature.included ? 'termasuk' : 'tidak termasuk' }}</span>
                    </li>
                </ul>

                <UiButton class="mt-6" block :href="route('order.create', { paket: pkg.slug })">
                    Pesan {{ pkg.name }}
                </UiButton>
            </UiCard>
        </div>
    </div>
</template>
