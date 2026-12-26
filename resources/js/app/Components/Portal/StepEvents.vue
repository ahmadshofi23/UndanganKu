<script setup>
import UiButton from '../Ui/UiButton.vue';
import UiCard from '../Ui/UiCard.vue';
import UiInput from '../Ui/UiInput.vue';
import UiTextarea from '../Ui/UiTextarea.vue';

const model = defineModel({ type: Array, required: true });
defineProps({ disabled: { type: Boolean, default: false } });

function kosong(primary) {
    return {
        id: null, key: 'resepsi', name: 'Resepsi', is_primary: primary,
        starts_at: '', ends_at: '', timezone: 'Asia/Jakarta',
        venue_name: '', address: '', maps_url: '', note: '',
    };
}

if (model.value.length === 0) {
    model.value.push({ ...kosong(true), key: 'akad', name: 'Akad Nikah' });
}

function tambah() {
    model.value.push(kosong(false));
}

// Hitung mundur membaca acara utama, jadi hanya boleh satu.
function jadikanUtama(index) {
    model.value.forEach((event, i) => (event.is_primary = i === index));
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <UiCard v-for="(event, i) in model" :key="i" class="flex flex-col gap-5 p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-h3">{{ event.name || 'Acara' }}</h3>
                <button v-if="model.length > 1 && !disabled" type="button"
                        class="min-h-11 text-sm text-danger hover:underline"
                        @click="model.splice(i, 1)">Hapus</button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <UiInput v-model="event.name" label="Nama acara" :disabled="disabled" required
                         hint="mis. Akad Nikah, Resepsi" />
                <UiInput v-model="event.venue_name" label="Nama tempat" :disabled="disabled" required />
                <UiInput v-model="event.starts_at" label="Mulai" type="datetime-local" :disabled="disabled" required />
                <UiInput v-model="event.ends_at" label="Selesai (opsional)" type="datetime-local" :disabled="disabled" />
                <UiTextarea v-model="event.address" label="Alamat lengkap" :rows="2" class="sm:col-span-2" />
                <UiInput v-model="event.maps_url" label="Tautan Google Maps (opsional)" :disabled="disabled"
                         hint="Buka Maps, tekan Bagikan, lalu tempel tautannya di sini" class="sm:col-span-2" />
                <UiTextarea v-model="event.note" label="Catatan untuk tamu (opsional)" :rows="2"
                            class="sm:col-span-2" />
            </div>

            <label class="flex items-center gap-2 text-sm text-neutral-800">
                <input type="radio" name="acara-utama" class="accent-sage-500"
                       :checked="event.is_primary" :disabled="disabled" @change="jadikanUtama(i)">
                Acara utama — hitung mundur di undangan memakai tanggal ini
            </label>
        </UiCard>

        <div v-if="!disabled">
            <UiButton variant="ghost" @click="tambah">Tambah Acara</UiButton>
        </div>
    </div>
</template>
