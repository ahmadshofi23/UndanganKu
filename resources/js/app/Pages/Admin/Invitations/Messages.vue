<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, Copy, Send, Users } from 'lucide-vue-next';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiPage from '../../../Components/Ui/UiPage.vue';
import UiPageHeader from '../../../Components/Ui/UiPageHeader.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';
import UiTextarea from '../../../Components/Ui/UiTextarea.vue';

const props = defineProps({
    invitation: { type: Object, required: true },
    template: { type: String, required: true },
    placeholders: { type: Array, required: true },
    categories: { type: Array, required: true },
    selectedCategory: { type: Number, default: null },
    guests: { type: Array, required: true },
});

const draft = ref(props.template);
const categoryOptions = computed(() => props.categories.map((c) => ({ value: c.id, label: c.name })));

/*
 * Pratinjau memakai tamu pertama. Yang dirender di sini hanya perkiraan —
 * pesan yang benar-benar dikirim dibuat ulang di server setelah template
 * disimpan, supaya placeholder selalu terisi data terbaru.
 */
const previewGuest = computed(() => props.guests[0] ?? null);

const preview = computed(() => {
    if (!previewGuest.value) {
        return draft.value;
    }

    return draft.value
        .replaceAll('{nama}', previewGuest.value.name)
        .replaceAll('{link}', previewGuest.value.link);
});

const templateForm = useForm({ category_id: props.selectedCategory, template: '' });

function saveTemplate() {
    if (!props.selectedCategory) {
        return;
    }

    templateForm.category_id = props.selectedCategory;
    templateForm.template = draft.value;
    templateForm.post(route('admin.guests.message.template', props.invitation.slug), { preserveScroll: true });
}

function pickCategory(value) {
    router.get(route('admin.guests.message', props.invitation.slug), { category: value || null }, {
        preserveState: false,
    });
}

function insert(token) {
    draft.value += token;
}

function copyMessage(message) {
    navigator.clipboard?.writeText(message);
}

function markSent(guest) {
    router.post(guest.mark_url, {}, { preserveScroll: true, preserveState: true });
}

function send(guest) {
    // Satu percakapan pada satu waktu: wa.me tidak bisa mengirim serentak,
    // dan menandai terkirim di sini membuat daftar tetap jujur.
    window.open(guest.whatsapp_url, '_blank', 'noopener');
    markSent(guest);
}

const pending = computed(() => props.guests.filter((g) => !g.sent_at).length);
</script>

<template>
    <Head :title="`Pesan — ${invitation.title}`" />

    <UiPage>
        <UiPageHeader
            title="Pesan WhatsApp"
            description="Tidak ada kirim massal: tanpa WhatsApp Business API, tautan hanya bisa membuka satu percakapan pada satu waktu."
            :breadcrumb="[
                { label: 'Pesanan', href: route('admin.orders.index') },
                { label: invitation.title, href: invitation.guests_url },
                { label: 'Pesan' },
            ]"
        >
            <template #meta>
                <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-neutral-100 px-3 py-1.5 text-xs font-medium text-neutral-700">
                    <Users class="size-3.5" aria-hidden="true" />
                    <span class="tabular">{{ pending }}</span> tamu belum ditandai terkirim
                </p>
            </template>
        </UiPageHeader>

        <div class="mt-8 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22.5rem]">
            <div class="flex flex-col gap-5">
                <UiCard title="Template Pesan" class="flex flex-col gap-4">
                    <UiSelect
                        label="Template untuk kategori"
                        placeholder="Template bawaan (semua tamu)"
                        :model-value="selectedCategory ?? ''"
                        :options="categoryOptions"
                        @update:model-value="pickCategory"
                    />

                    <UiTextarea v-model="draft" label="Isi pesan" :rows="14" :maxlength="4000" />

                    <div>
                        <p class="text-sm font-medium text-neutral-800">Sisipkan</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button
                                v-for="item in placeholders"
                                :key="item.token"
                                type="button"
                                class="cursor-pointer rounded-full bg-brand-50 px-3 py-1.5 font-mono text-xs text-brand-700 ring-1 ring-inset ring-brand-200 transition-colors duration-[120ms] hover:bg-brand-100"
                                :title="item.label"
                                @click="insert(item.token)"
                            >{{ item.token }}</button>
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <UiButton :disabled="!selectedCategory" :loading="templateForm.processing" @click="saveTemplate">
                            Simpan Template
                        </UiButton>
                        <p v-if="!selectedCategory" class="text-sm text-neutral-600">
                            Pilih kategori dulu untuk menyimpan template.
                        </p>
                    </div>
                </UiCard>

                <UiCard v-if="previewGuest" :title="`Pratinjau untuk ${previewGuest.name}`">
                    <pre class="rounded-md bg-neutral-50 p-4 font-sans text-sm whitespace-pre-wrap text-neutral-800 ring-1 ring-inset ring-neutral-200">{{ preview }}</pre>
                    <p class="mt-3 text-xs text-neutral-600">
                        Tanggal, tempat, dan nama mempelai diisi server saat pesan dibuat.
                    </p>
                </UiCard>
            </div>

            <!-- Daftar tamu menempel saat template digulir: di layar lebar
                 keduanya dipakai bergantian. -->
            <UiCard padding="none" class="flex max-h-[calc(100dvh-8rem)] flex-col overflow-hidden lg:sticky lg:top-6">
                <h2 class="card-title shrink-0 border-b border-neutral-200 px-5 py-3.5">Kirim per Tamu</h2>

                <ul v-if="guests.length" class="divide-y divide-neutral-200 overflow-y-auto">
                    <li v-for="guest in guests" :key="guest.id" class="flex items-center gap-3 px-4 py-2.5">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-neutral-900">{{ guest.name }}</p>
                            <!-- Sudah/belum dikirim dibedakan ikon juga, bukan
                                 hanya hijau versus abu-abu. -->
                            <p
                                class="mt-0.5 inline-flex items-center gap-1 text-xs"
                                :class="guest.sent_at ? 'text-success' : 'text-neutral-600'"
                            >
                                <Check v-if="guest.sent_at" class="size-3.5" aria-hidden="true" />
                                {{ guest.sent_at ? 'Sudah dikirim' : guest.phone ? 'Belum dikirim' : 'Tanpa nomor' }}
                            </p>
                        </div>

                        <button
                            v-if="guest.whatsapp_url"
                            type="button"
                            class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-md bg-brand-50 px-3 text-sm font-medium text-brand-700 ring-1 ring-inset ring-brand-200 transition-colors duration-[120ms] hover:bg-brand-100"
                            @click="send(guest)"
                        >
                            <Send class="size-4" aria-hidden="true" />
                            Kirim
                        </button>
                        <button
                            v-else
                            type="button"
                            class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-md px-3 text-sm font-medium text-neutral-700 ring-1 ring-inset ring-neutral-200 transition-colors duration-[120ms] hover:bg-neutral-50"
                            @click="copyMessage(guest.message)"
                        >
                            <Copy class="size-4" aria-hidden="true" />
                            Salin
                        </button>
                    </li>
                </ul>

                <div v-else class="p-4">
                    <UiEmptyState
                        :icon="Users"
                        title="Belum ada tamu"
                        description="Tambahkan tamu lebih dulu di halaman daftar tamu."
                    />
                </div>
            </UiCard>
        </div>
    </UiPage>
</template>
