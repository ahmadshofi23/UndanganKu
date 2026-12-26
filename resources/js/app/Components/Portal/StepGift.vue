<script setup>
import UiButton from '../Ui/UiButton.vue';
import UiCard from '../Ui/UiCard.vue';
import UiInput from '../Ui/UiInput.vue';
import UiSelect from '../Ui/UiSelect.vue';
import UiTextarea from '../Ui/UiTextarea.vue';

const model = defineModel({ type: Array, required: true });
defineProps({ disabled: { type: Boolean, default: false } });

const TYPES = [
    { value: 'bank', label: 'Rekening bank' },
    { value: 'ewallet', label: 'E-wallet' },
    { value: 'qris', label: 'QRIS' },
    { value: 'address', label: 'Alamat kirim hadiah' },
];
</script>

<template>
    <div class="flex flex-col gap-5">
        <p class="text-neutral-600">
            Boleh dilewati. Nomor rekening hanya tampil setelah tamu menekan
            tombol, tidak langsung terlihat saat undangan dibuka.
        </p>

        <UiCard v-for="(gift, i) in model" :key="i" class="flex flex-col gap-4 p-5">
            <div class="flex items-center justify-between gap-3">
                <UiSelect v-model="gift.type" label="Jenis" :options="TYPES" class="flex-1" />
                <button v-if="!disabled" type="button" class="mt-6 min-h-11 text-sm text-danger hover:underline"
                        @click="model.splice(i, 1)">Hapus</button>
            </div>

            <template v-if="gift.type === 'bank' || gift.type === 'ewallet'">
                <UiInput v-model="gift.provider" label="Nama bank / e-wallet" :disabled="disabled"
                         hint="mis. BCA, Mandiri, GoPay" />
                <UiInput v-model="gift.account_number" label="Nomor rekening / nomor HP" :disabled="disabled" />
                <UiInput v-model="gift.account_name" label="Atas nama" :disabled="disabled" />
            </template>

            <UiTextarea v-if="gift.type === 'address'" v-model="gift.address"
                        label="Alamat lengkap" :rows="3" :maxlength="500" />

            <p v-if="gift.type === 'qris'" class="text-sm text-neutral-600">
                Unggah gambar QRIS di langkah Foto.
            </p>

            <UiInput v-model="gift.note" label="Catatan (opsional)" :disabled="disabled" />
        </UiCard>

        <div v-if="!disabled && model.length < 6">
            <UiButton variant="ghost"
                      @click="model.push({ id: null, type: 'bank', provider: '', account_number: '', account_name: '', address: '', note: '' })">
                Tambah Tujuan Hadiah
            </UiButton>
        </div>
    </div>
</template>
