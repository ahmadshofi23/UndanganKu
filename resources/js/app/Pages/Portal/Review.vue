<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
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
        <header class="border-b border-neutral-200 bg-white">
            <div class="mx-auto flex max-w-[1100px] flex-wrap items-center justify-between gap-3 px-5 py-4">
                <div>
                    <p class="font-display text-h3 text-sage-900">Undangan<span class="text-gold-700">Ku</span></p>
                    <p class="text-sm text-neutral-600">
                        Review undangan {{ couple }}
                        <span v-if="code" class="font-mono"> · {{ code }}</span>
                    </p>
                </div>

                <p v-if="quota && !decided" class="text-sm text-neutral-600">{{ quota.message }}</p>
            </div>
        </header>

        <div v-if="decided" class="bg-success/10 px-5 py-3 text-center text-sm text-success" role="status">
            Terima kasih, tanggapan Anda sudah kami terima. Status undangan sekarang:
            <strong>{{ status }}</strong>.
        </div>

        <main class="mx-auto w-full max-w-[1100px] flex-1 px-5 py-8">
            <p class="mb-4 text-neutral-700">
                Berikut undangan Anda. Silakan periksa seluruh isinya, lalu setujui
                atau tuliskan bagian mana yang perlu diperbaiki.
            </p>

            <!--
                Undangan ditampilkan dalam bingkai ponsel: hampir semua tamu akan
                membukanya dari ponsel, jadi itu yang perlu customer nilai.
            -->
            <div class="flex justify-center">
                <div class="w-[375px] max-w-full overflow-hidden rounded-[28px] bg-white shadow-lg ring-1 ring-neutral-200">
                    <iframe
                        :src="previewUrl"
                        title="Pratinjau undangan"
                        class="block h-[720px] w-full border-0"
                    />
                </div>
            </div>
        </main>

        <!-- Panel keputusan, mengambang supaya selalu terjangkau saat menggulir -->
        <div v-if="!decided" class="sticky bottom-0 border-t border-neutral-200 bg-white/95 backdrop-blur">
            <div class="mx-auto max-w-[1100px] px-5 py-4">
                <div v-if="!panelOpen" class="flex flex-wrap items-center justify-end gap-3">
                    <UiButton variant="ghost" :disabled="quota?.exhausted" @click="panelOpen = true">
                        Minta Revisi
                    </UiButton>
                    <UiButton :loading="approveForm.processing" @click="approve">
                        Setujui &amp; Terbitkan
                    </UiButton>
                </div>

                <form v-else class="flex flex-col gap-4" @submit.prevent="submitRevision">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-h3">Catatan revisi</h2>
                        <button type="button" class="min-h-11 text-sm text-neutral-600 hover:underline"
                                @click="panelOpen = false">Tutup</button>
                    </div>

                    <p v-if="revisionForm.errors.items" class="rounded-md bg-danger/10 px-4 py-3 text-sm text-danger">
                        {{ revisionForm.errors.items }}
                    </p>

                    <UiCard v-for="(item, i) in revisionForm.items" :key="i" class="flex flex-col gap-3 p-4">
                        <div class="flex items-start gap-3">
                            <UiSelect v-model="item.section" label="Bagian" :options="options" class="flex-1" />
                            <button v-if="revisionForm.items.length > 1" type="button"
                                    class="mt-6 min-h-11 text-sm text-danger hover:underline"
                                    @click="revisionForm.items.splice(i, 1)">Hapus</button>
                        </div>
                        <UiTextarea v-model="item.note" label="Yang perlu diperbaiki" :rows="2" :maxlength="1000"
                                    hint="Sebutkan sedetail mungkin, mis. &quot;Gelar Dimas kurang S.Kom.&quot;" />
                    </UiCard>

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <UiButton v-if="revisionForm.items.length < 20" variant="ghost"
                                  @click="revisionForm.items.push({ section: sections[0].key, note: '' })">
                            Tambah Catatan
                        </UiButton>

                        <UiButton type="submit" :disabled="!sendable" :loading="revisionForm.processing">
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
