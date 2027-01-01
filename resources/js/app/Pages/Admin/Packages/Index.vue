<script setup>
/*
 * Paket & tier (dokumen 09 §10).
 *
 * Di sinilah tier yang dipilih saat membuat tema mendapat artinya: paket
 * tier X membuka tema tier <= X. Sebelum halaman ini ada, dropdown "Tier"
 * di form tema baru menunjuk ke sesuatu yang hanya pernah disetel oleh
 * PackageSeeder, jadi tidak ada cara mengubahnya tanpa menyentuh kode.
 *
 * Tabelnya ringkas, penyuntingannya di dialog — bukan form inline di dalam
 * sel seperti bunyi dokumennya. Satu paket punya sebelas kolom yang bisa
 * disunting, enam di antaranya centang fitur; dijejalkan ke dalam baris
 * tabel, tidak ada satu pun yang masih terbaca di layar ponsel, dan
 * halaman admin lain di aplikasi ini sudah memakai dialog untuk form.
 */
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Check, Minus, PackageOpen, Pencil, Plus } from 'lucide-vue-next';
import UiAlert from '../../../Components/Ui/UiAlert.vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiTable from '../../../Components/Ui/UiTable.vue';
import { angka, rupiah } from '../../../Lib/format';

const props = defineProps({
    packages: { type: Array, default: () => [] },
    tiers: { type: Array, default: () => [] },
    featureKeys: { type: Array, default: () => [] },
});

const page = usePage();
const sukses = computed(() => page.props.flash?.success);

const KOLOM = [
    { key: 'name', label: 'Paket' },
    { key: 'price', label: 'Harga', align: 'end', numeric: true },
    { key: 'tier', label: 'Tema yang terbuka' },
    { key: 'limits', label: 'Batas' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'end', srOnly: true },
];

const pilihanTier = computed(() =>
    props.tiers.map((tier) => ({
        value: tier.value,
        // "Premium (Basic, Premium)" — tanpa kurungnya, tidak ada di layar
        // yang memberi tahu bahwa paket Premium juga memuat tema Basic.
        label: `${tier.label} (${tier.includes.join(', ')})`,
    })),
);

const KOSONG = {
    name: '',
    price: 0,
    duration_days: 365,
    max_guests: 300,
    max_photos: 12,
    max_revisions: 2,
    theme_tier: 'basic',
    features: {},
    is_active: true,
    sort_order: 0,
};

const dialog = ref(false);
const disunting = ref(null);

const form = useForm({ ...KOSONG, features: fiturKosong() });

function fiturKosong() {
    return Object.fromEntries(props.featureKeys.map((f) => [f.key, false]));
}

function bukaBaru() {
    disunting.value = null;
    form.defaults({ ...KOSONG, features: fiturKosong() });
    form.reset();
    form.clearErrors();
    dialog.value = true;
}

function bukaSunting(item) {
    disunting.value = item;
    form.defaults({
        name: item.name,
        price: item.price,
        duration_days: item.durationDays,
        max_guests: item.maxGuests,
        max_photos: item.maxPhotos,
        max_revisions: item.maxRevisions,
        theme_tier: item.themeTier,
        // Salinan, bukan objek paketnya: tanpa ini membatalkan dialog tetap
        // meninggalkan centang yang sudah terlanjur diubah di tabel.
        features: { ...fiturKosong(), ...item.features },
        is_active: item.isActive,
        sort_order: item.sortOrder,
    });
    form.reset();
    form.clearErrors();
    dialog.value = true;
}

function simpan() {
    const opsi = {
        preserveScroll: true,
        onSuccess: () => {
            dialog.value = false;
        },
    };

    if (disunting.value) {
        form.put(route('admin.packages.update', disunting.value.slug), opsi);
    } else {
        form.post(route('admin.packages.store'), opsi);
    }
}

function batas(item) {
    const tamu = item.maxGuests === 0 ? 'tamu tak terbatas' : `${angka(item.maxGuests)} tamu`;

    return `${tamu} · ${item.maxPhotos} foto · ${item.maxRevisions} revisi · ${item.durationDays} hari`;
}
</script>

<template>
    <Head title="Paket" />

    <UiPage>
        <UiPageHeader
            title="Paket"
            description="Harga, batas, dan tier tema tiap paket. Mengubah harga tidak mengubah pesanan yang sudah masuk — pesanan menyimpan harga saat dipesan."
        >
            <template #actions>
                <UiButton type="button" :icon="Plus" @click="bukaBaru">Paket Baru</UiButton>
            </template>
        </UiPageHeader>

        <UiAlert v-if="sukses" tone="success" class="mt-6">{{ sukses }}</UiAlert>

        <UiEmptyState
            v-if="packages.length === 0"
            class="mt-6"
            :icon="PackageOpen"
            title="Belum ada paket"
            description="Tanpa paket, halaman harga kosong dan customer tidak bisa memesan."
        >
            <template #action>
                <UiButton type="button" :icon="Plus" @click="bukaBaru">Paket Baru</UiButton>
            </template>
        </UiEmptyState>

        <UiTable
            v-else
            class="mt-6"
            :columns="KOLOM"
            :rows="packages"
            row-key="slug"
            :interactive="false"
        >
            <template #cell-name="{ row }">
                <p class="font-medium text-neutral-900">{{ row.name }}</p>
                <p class="text-sm text-neutral-600">
                    <span v-if="row.orders > 0">{{ angka(row.orders) }} pesanan</span>
                    <span v-else>Belum ada pesanan</span>
                    · urutan {{ row.sortOrder }}
                </p>
            </template>

            <template #cell-price="{ row }">{{ rupiah(row.price) }}</template>

            <template #cell-tier="{ row }">
                <UiBadge>{{ row.themeTierLabel }}</UiBadge>
            </template>

            <template #cell-limits="{ row }">
                <span class="text-sm text-neutral-600">{{ batas(row) }}</span>
            </template>

            <template #cell-status="{ row }">
                <UiBadge dot :tone="row.isActive ? 'success' : 'neutral'">
                    {{ row.isActive ? 'Dijual' : 'Nonaktif' }}
                </UiBadge>
            </template>

            <template #cell-actions="{ row }">
                <UiButton
                    size="sm"
                    variant="secondary"
                    :icon="Pencil"
                    @click="bukaSunting(row)"
                >Sunting</UiButton>
            </template>
        </UiTable>

        <UiCard v-if="packages.length > 0" class="mt-6 flex flex-col gap-3">
            <h2 class="card-title">Fitur per paket</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-neutral-200">
                            <th scope="col" class="py-2 text-left font-medium text-neutral-700">Fitur</th>
                            <th
                                v-for="item in packages"
                                :key="item.slug"
                                scope="col"
                                class="px-3 py-2 text-center font-medium text-neutral-700 whitespace-nowrap"
                            >{{ item.name }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <tr v-for="fitur in featureKeys" :key="fitur.key">
                            <th scope="row" class="py-2 text-left font-normal text-neutral-800">
                                {{ fitur.label }}
                            </th>
                            <td v-for="item in packages" :key="item.slug" class="px-3 py-2 text-center">
                                <Check
                                    v-if="item.features[fitur.key]"
                                    class="mx-auto size-4 text-brand-700"
                                    :aria-label="`${fitur.label} termasuk di paket ${item.name}`"
                                />
                                <Minus
                                    v-else
                                    class="mx-auto size-4 text-neutral-600"
                                    :aria-label="`${fitur.label} tidak termasuk di paket ${item.name}`"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </UiCard>

        <UiDialog
            v-model:open="dialog"
            :title="disunting ? `Sunting ${disunting.name}` : 'Paket baru'"
        >
            <form class="flex flex-col gap-4" novalidate @submit.prevent="simpan">
                <UiInput v-model="form.name" label="Nama paket" required :error="form.errors.name" />

                <UiInput
                    v-model.number="form.price"
                    label="Harga"
                    type="number"
                    prefix="Rp"
                    required
                    hint="Rupiah penuh, tanpa sen. Pesanan lama tidak ikut berubah."
                    :error="form.errors.price"
                />

                <UiSelect
                    v-model="form.theme_tier"
                    label="Tier tema"
                    :options="pilihanTier"
                    hint="Pembeli paket ini boleh memakai tema dengan tier di dalam kurung."
                    :error="form.errors.theme_tier"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <UiInput
                        v-model.number="form.duration_days"
                        label="Masa aktif (hari)"
                        type="number"
                        required
                        :error="form.errors.duration_days"
                    />
                    <UiInput
                        v-model.number="form.max_guests"
                        label="Batas tamu"
                        type="number"
                        required
                        hint="0 = tak terbatas."
                        :error="form.errors.max_guests"
                    />
                    <UiInput
                        v-model.number="form.max_photos"
                        label="Batas foto"
                        type="number"
                        required
                        :error="form.errors.max_photos"
                    />
                    <UiInput
                        v-model.number="form.max_revisions"
                        label="Batas revisi"
                        type="number"
                        required
                        :error="form.errors.max_revisions"
                    />
                </div>

                <fieldset class="flex flex-col gap-2">
                    <legend class="text-sm font-medium text-neutral-800">Fitur</legend>
                    <label
                        v-for="fitur in featureKeys"
                        :key="fitur.key"
                        class="flex items-center gap-3 text-sm text-neutral-800"
                    >
                        <input
                            v-model="form.features[fitur.key]"
                            type="checkbox"
                            class="size-4 cursor-pointer rounded accent-brand-800"
                        >
                        {{ fitur.label }}
                    </label>
                </fieldset>

                <UiInput
                    v-model.number="form.sort_order"
                    label="Urutan tampil"
                    type="number"
                    required
                    hint="Makin kecil makin kiri di halaman harga."
                    :error="form.errors.sort_order"
                />

                <label class="flex items-center gap-3 text-sm text-neutral-800">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 cursor-pointer rounded accent-brand-800"
                    >
                    Dijual di halaman harga
                </label>

                <!-- Paket tidak pernah dihapus: pesanan menunjuk ke sini dan
                     laporan pendapatan per paket membacanya. -->
                <p class="text-sm text-neutral-600">
                    Paket yang tidak dijual lagi dinonaktifkan, bukan dihapus — pesanan lamanya tetap utuh.
                    <span v-if="disunting">Slug <code>{{ disunting.slug }}</code> tidak ikut berubah.</span>
                </p>

                <div class="flex flex-wrap justify-end gap-2">
                    <UiButton type="button" variant="secondary" @click="dialog = false">Batal</UiButton>
                    <UiButton type="submit" :loading="form.processing">
                        {{ disunting ? 'Simpan' : 'Buat' }}
                    </UiButton>
                </div>
            </form>
        </UiDialog>
    </UiPage>
</template>
