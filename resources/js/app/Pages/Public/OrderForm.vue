<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiInput from '../../Components/Ui/UiInput.vue';
import UiSelect from '../../Components/Ui/UiSelect.vue';
import UiTextarea from '../../Components/Ui/UiTextarea.vue';

const props = defineProps({
    eventTypes: { type: Array, required: true },
    themes: { type: Array, required: true },
    packages: { type: Array, required: true },
    preselect: { type: Object, required: true },
    reservationHours: { type: Number, required: true },
    appUrl: { type: String, required: true },
});

const form = useForm({
    client_name: '',
    phone: '',
    email: '',
    event_type: props.eventTypes[0]?.value ?? '',
    party_a_nickname: '',
    party_b_nickname: '',
    event_date: '',
    theme_slug: props.preselect.theme ?? '',
    package_slug: props.preselect.package ?? (props.packages[0]?.value ?? ''),
    requested_slug: '',
    promo_code: '',
    notes: '',
    website: '',
});

// Hanya tema yang mendukung jenis acara terpilih — daftar yang tidak
// relevan hanya membuat pelanggan memilih sesuatu yang nanti ditolak.
const availableThemes = computed(() =>
    props.themes.filter((theme) => theme.event_types.includes(form.event_type)),
);

watch(availableThemes, (themes) => {
    if (form.theme_slug && !themes.some((theme) => theme.value === form.theme_slug)) {
        form.theme_slug = '';
    }
});

// Alamat diusulkan dari nama panggilan, tapi berhenti mengikuti begitu
// pelanggan mengetiknya sendiri.
const slugTouched = ref(false);

watch([() => form.party_a_nickname, () => form.party_b_nickname], ([a, b]) => {
    if (slugTouched.value) {
        return;
    }

    form.requested_slug = [a, b]
        .filter(Boolean)
        .join('-')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
});

const slugStatus = ref(null);
const slugChecking = ref(false);
let slugTimer = null;

watch(() => form.requested_slug, (slug) => {
    slugStatus.value = null;
    clearTimeout(slugTimer);

    if (!slug || slug.length < 3) {
        return;
    }

    slugChecking.value = true;
    slugTimer = setTimeout(async () => {
        try {
            const response = await fetch(`${route('api.slug-check')}?slug=${encodeURIComponent(slug)}`, {
                headers: { Accept: 'application/json' },
            });
            const body = await response.json();
            slugStatus.value = body.data;
        } catch {
            // Jaringan putus bukan alasan memblokir pengiriman: server
            // memeriksa ulang alamatnya saat form dikirim.
            slugStatus.value = null;
        } finally {
            slugChecking.value = false;
        }
    }, 400);
});

const slugMessage = computed(() => {
    if (slugChecking.value) return { tone: 'muted', text: 'Memeriksa…' };
    if (!slugStatus.value) return null;
    if (slugStatus.value.available) return { tone: 'ok', text: 'Alamat ini tersedia ✓' };

    const reason = slugStatus.value.reason;
    if (reason === 'invalid') return { tone: 'bad', text: 'Gunakan huruf kecil, angka, dan tanda hubung saja' };
    if (reason === 'blocked') return { tone: 'bad', text: 'Alamat ini tidak bisa dipakai, silakan pilih yang lain' };

    return { tone: 'bad', text: `Sudah dipakai. Coba: ${slugStatus.value.suggestions.join(', ')}` };
});

function useSuggestion(suggestion) {
    slugTouched.value = true;
    form.requested_slug = suggestion;
}

function submit() {
    form.post(route('order.store'), { preserveScroll: true });
}

const packageOptions = computed(() =>
    props.packages.map((pkg) => ({ value: pkg.value, label: `${pkg.label} — ${rupiah(pkg.price)}` })),
);

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value);
}
</script>

<template>
    <Head title="Pesan Undangan" />

    <div class="section-y mx-auto max-w-(--container-prose) px-5 md:px-8">
        <h1 class="text-h1">Pesan Undangan</h1>
        <p class="mt-4 text-body-lg text-neutral-600">
            Isi sebentar, lalu Anda akan diarahkan ke WhatsApp kami dengan data ini
            sudah terlampir. Tidak ada pembayaran di halaman ini.
        </p>

        <UiCard class="mt-8" padding="lg">
            <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
                <!-- Honeypot: tersembunyi dari manusia, diisi bot. -->
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" v-model="form.website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <UiInput v-model="form.client_name" label="Nama Anda" required :error="form.errors.client_name" autocomplete="name" />
                    <UiInput
                        v-model="form.phone"
                        label="Nomor WhatsApp"
                        type="tel"
                        required
                        hint="Kami hubungi lewat nomor ini"
                        :error="form.errors.phone"
                        autocomplete="tel"
                        placeholder="0812 3456 7890"
                    />
                </div>

                <UiInput v-model="form.email" label="Email (opsional)" type="email" :error="form.errors.email" autocomplete="email" />

                <UiSelect v-model="form.event_type" label="Jenis Acara" :options="eventTypes" :error="form.errors.event_type" />

                <div class="grid gap-5 sm:grid-cols-2">
                    <UiInput
                        v-model="form.party_a_nickname"
                        label="Nama Panggilan (1)"
                        required
                        hint="Nama yang tampil di undangan, mis. “Erna”"
                        :error="form.errors.party_a_nickname"
                    />
                    <UiInput v-model="form.party_b_nickname" label="Nama Panggilan (2)" required :error="form.errors.party_b_nickname" />
                </div>

                <UiInput
                    v-model="form.event_date"
                    label="Tanggal Acara"
                    type="date"
                    required
                    hint="Perkiraan juga boleh"
                    :error="form.errors.event_date"
                />

                <UiSelect
                    v-model="form.package_slug"
                    label="Paket"
                    :options="packageOptions"
                    :error="form.errors.package_slug"
                />

                <UiSelect
                    v-model="form.theme_slug"
                    label="Tema (opsional)"
                    placeholder="Belum menentukan — biar kami bantu pilihkan"
                    :options="availableThemes"
                    :error="form.errors.theme_slug"
                />

                <div>
                    <UiInput
                        v-model="form.requested_slug"
                        label="Alamat Undangan"
                        required
                        :prefix="`${appUrl.replace(/^https?:\/\//, '')}/`"
                        :error="form.errors.requested_slug"
                        @input="slugTouched = true"
                    />
                    <p
                        v-if="slugMessage"
                        class="mt-1.5 text-sm"
                        :class="{ 'text-success': slugMessage.tone === 'ok', 'text-danger': slugMessage.tone === 'bad', 'text-neutral-600': slugMessage.tone === 'muted' }"
                        aria-live="polite"
                    >
                        {{ slugMessage.text }}
                    </p>
                    <div v-if="slugStatus && !slugStatus.available && slugStatus.suggestions.length" class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="suggestion in slugStatus.suggestions"
                            :key="suggestion"
                            type="button"
                            class="min-h-11 rounded-full bg-brand-50 px-4 text-sm text-brand-700 ring-1 ring-inset ring-brand-100 hover:bg-brand-100"
                            @click="useSuggestion(suggestion)"
                        >
                            {{ suggestion }}
                        </button>
                    </div>
                </div>

                <UiInput v-model="form.promo_code" label="Kode Promo (opsional)" :error="form.errors.promo_code" />

                <UiTextarea
                    v-model="form.notes"
                    label="Catatan"
                    hint="Warna favorit, permintaan khusus, apa pun"
                    :maxlength="1000"
                    :error="form.errors.notes"
                />

                <div class="flex flex-col gap-3">
                    <UiButton type="submit" size="lg" :loading="form.processing">Lanjut ke WhatsApp</UiButton>
                    <p class="text-sm text-neutral-600">
                        Alamat undangan kami kunci {{ reservationHours }} jam supaya tidak
                        diambil orang lain selama kita berdiskusi.
                    </p>
                </div>
            </form>
        </UiCard>
    </div>
</template>
