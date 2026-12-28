<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Plus, Send, Trash2, X } from 'lucide-vue-next';
import UiAlert from '../../Components/Ui/UiAlert.vue';
import UiBadge from '../../Components/Ui/UiBadge.vue';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiCard from '../../Components/Ui/UiCard.vue';
import UiSelect from '../../Components/Ui/UiSelect.vue';
import UiTextarea from '../../Components/Ui/UiTextarea.vue';
import UiToast from '../../Components/Ui/UiToast.vue';

const props = defineProps({
    couple: { type: String, default: '' },
    code: { type: String, default: null },
    previewUrl: { type: String, required: true },
    sections: { type: Array, required: true },
    quota: { type: Object, default: null },
    decided: { type: Boolean, required: true },
    status: { type: String, default: null },
    urls: { type: Object, required: true },
});

const panelOpen = ref(false);

const revisionForm = useForm({
    items: [{ section: props.sections[0].key, note: '' }],
});

const approveForm = useForm({});

const options = computed(() =>
    props.sections.map((s) => ({ value: s.key, label: s.label })),
);

// Catatan kosong tidak boleh terkirim: satu baris kosong akan membuat
// seluruh permintaan ditolak dan memakan kesabaran customer, bukan jatahnya.
const sendable = computed(() =>
    revisionForm.items.some((item) => item.note.trim() !== ''),
);

function submitRevision() {
    revisionForm
        .transform((data) => ({
            items: data.items.filter((item) => item.note.trim() !== ''),
        }))
        .post(props.urls.revision, {
            preserveScroll: true,
            onSuccess: () => {
                revisionForm.reset();
                panelOpen.value = false;
            },
        });
}

function approve() {
    if (!confirm('Setujui undangan ini? Setelah disetujui, undangan akan kami terbitkan.')) {
        return;
    }

    approveForm.post(props.urls.approve, { preserveScroll: true });
}
</script>

<template>
    <Head title="Review Undangan" />

    <div class="flex min-h-dvh flex-col bg-neutral-100">
        <header class="sticky top-0 z-30 border-b border-neutral-200 bg-white/95 backdrop-blur-md">
            <div class="mx-auto flex max-w-(--container-page) flex-wrap items-center justify-between gap-3 px-5 py-3.5 md:px-8">
                <div>
                    <p class="font-display text-h3 text-brand-900">Undangan<span class="text-brass-700">Ku</span></p>
                    <p class="text-sm text-neutral-600">
                        Review undangan {{ couple }}
                        <span v-if="code" class="tabular font-mono"> · {{ code }}</span>
                    </p>
                </div>

                <!-- Sisa jatah revisi adalah informasi yang menentukan keputusan,
                     jadi ia diberi badge, bukan kalimat abu-abu di pojok. -->
                <UiBadge v-if="quota && !decided" :tone="quota.exhausted ? 'warning' : 'neutral'">
                    {{ quota.message }}
                </UiBadge>
            </div>
        </header>

        <div v-if="decided" class="border-b border-success/25 bg-success/10">
            <p class="mx-auto max-w-(--container-page) px-5 py-3 text-center text-sm text-success md:px-8" role="status">
                Terima kasih, tanggapan Anda sudah kami terima. Status undangan sekarang:
                <strong>{{ status }}</strong>.
            </p>
        </div>

        <main class="mx-auto w-full max-w-(--container-page) flex-1 px-5 py-8 md:px-8">
            <p class="mx-auto mb-6 max-w-prose text-center text-neutral-700">
                Berikut undangan Anda. Silakan periksa seluruh isinya, lalu setujui
                atau tuliskan bagian mana yang perlu diperbaiki.
            </p>

            <!--
                Undangan ditampilkan dalam bingkai ponsel: hampir semua tamu akan
                membukanya dari ponsel, jadi itu yang perlu customer nilai.
            -->
            <div class="flex justify-center">
                <!-- Bingkai ponsel yang sama dengan katalog, supaya pratinjau
                     terbaca sebagai layar ponsel dan bukan kotak putih. -->
                <div class="w-[375px] max-w-full overflow-hidden rounded-[28px] bg-neutral-900 p-2 shadow-lg">
                    <iframe
                        :src="previewUrl"
                        title="Pratinjau undangan"
                        class="block h-[720px] w-full rounded-[22px] border-0 bg-white"
                    />
                </div>
            </div>
        </main>

        <!-- Panel keputusan, mengambang supaya selalu terjangkau saat menggulir -->
        <div v-if="!decided" class="sticky bottom-0 z-30 border-t border-neutral-200 bg-white/95 shadow-lg backdrop-blur-md">
            <div class="mx-auto max-w-(--container-page) px-5 py-4 md:px-8">
                <div v-if="!panelOpen" class="flex flex-wrap items-center justify-end gap-3">
                    <UiButton variant="secondary" :disabled="quota?.exhausted" @click="panelOpen = true">
                        Minta Revisi
                    </UiButton>
                    <!-- Satu aksi utama per layar: menyetujui adalah akhir alur,
                         jadi hanya ia yang jadi tombol penuh. -->
                    <UiButton :icon="Check" :loading="approveForm.processing" @click="approve">
                        Setujui &amp; Terbitkan
                    </UiButton>
                </div>

                <form v-else class="flex flex-col gap-4" @submit.prevent="submitRevision">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="card-title">Catatan revisi</h2>
                        <button
                            type="button"
                            class="flex size-11 cursor-pointer items-center justify-center rounded-md text-neutral-600 transition-colors duration-[120ms] hover:bg-neutral-100 hover:text-neutral-900"
                            aria-label="Tutup panel revisi"
                            @click="panelOpen = false"
                        >
                            <X class="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    <UiAlert v-if="revisionForm.errors.items" tone="danger">
                        {{ revisionForm.errors.items }}
                    </UiAlert>

                    <UiCard v-for="(item, i) in revisionForm.items" :key="i" class="flex flex-col gap-3" padding="sm">
                        <div class="flex items-start gap-2">
                            <UiSelect v-model="item.section" label="Bagian" :options="options" class="flex-1" />
                            <button
                                v-if="revisionForm.items.length > 1"
                                type="button"
                                class="mt-7 flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-md text-danger transition-colors duration-[120ms] hover:bg-danger/10"
                                :aria-label="`Hapus catatan ${i + 1}`"
                                @click="revisionForm.items.splice(i, 1)"
                            >
                                <Trash2 class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        <UiTextarea v-model="item.note" label="Yang perlu diperbaiki" :rows="2" :maxlength="1000"
                                    hint="Sebutkan sedetail mungkin, mis. &quot;Gelar Dimas kurang S.Kom.&quot;" />
                    </UiCard>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <UiButton v-if="revisionForm.items.length < 20" variant="secondary" :icon="Plus"
                                  @click="revisionForm.items.push({ section: sections[0].key, note: '' })">
                            Tambah Catatan
                        </UiButton>

                        <UiButton type="submit" class="ml-auto" :icon="Send"
                                  :disabled="!sendable" :loading="revisionForm.processing">
                            Kirim Catatan Revisi
                        </UiButton>
                    </div>

                    <p class="text-xs text-neutral-600">
                        Satu kali kirim memakai satu jatah revisi, berapa pun jumlah
                        catatannya. Jadi tuliskan semuanya sekaligus.
                    </p>
                </form>
            </div>
        </div>

        <UiToast />
    </div>
</template>
