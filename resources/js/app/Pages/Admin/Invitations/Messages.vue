<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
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

    <div class="mx-auto max-w-[1200px] px-5 py-8">
        <Link :href="invitation.guests_url" class="text-sm text-sage-700 hover:underline">← Daftar tamu</Link>
        <h1 class="mt-3 text-h1">Pesan WhatsApp</h1>
        <p class="mt-1 max-w-2xl text-sm text-neutral-600">
            Tidak ada kirim massal: tanpa WhatsApp Business API, tautan hanya bisa membuka
            satu percakapan pada satu waktu. {{ pending }} tamu belum ditandai terkirim.
        </p>

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
            <div class="flex flex-col gap-5">
                <UiCard class="flex flex-col gap-4 p-5">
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
                                class="rounded-full bg-sage-50 px-3 py-1.5 font-mono text-xs text-sage-700 ring-1 ring-inset ring-sage-100 hover:bg-sage-100"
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

                <UiCard v-if="previewGuest" class="p-5">
                    <h2 class="text-h3">Pratinjau untuk {{ previewGuest.name }}</h2>
                    <pre class="mt-3 font-sans text-sm whitespace-pre-wrap text-neutral-800">{{ preview }}</pre>
                    <p class="mt-3 text-xs text-neutral-600">
                        Tanggal, tempat, dan nama mempelai diisi server saat pesan dibuat.
                    </p>
                </UiCard>
            </div>

            <UiCard class="flex max-h-[70vh] flex-col overflow-hidden p-0">
                <h2 class="border-b border-neutral-200 px-5 py-4 text-h3">Kirim per Tamu</h2>

                <ul class="divide-y divide-neutral-200 overflow-y-auto">
                    <li v-for="guest in guests" :key="guest.id" class="flex items-center gap-3 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-neutral-900">{{ guest.name }}</p>
                            <p class="text-xs" :class="guest.sent_at ? 'text-success' : 'text-neutral-600'">
                                {{ guest.sent_at ? 'Sudah dikirim' : guest.phone ? 'Belum dikirim' : 'Tanpa nomor' }}
                            </p>
                        </div>

                        <button
                            v-if="guest.whatsapp_url"
                            type="button"
                            class="min-h-11 rounded-md bg-sage-50 px-3 text-sm text-sage-700 ring-1 ring-inset ring-sage-100 hover:bg-sage-100"
                            @click="send(guest)"
                        >Kirim</button>
                        <button
                            v-else
                            type="button"
                            class="min-h-11 rounded-md px-3 text-sm text-neutral-600 ring-1 ring-inset ring-neutral-200 hover:bg-neutral-100"
                            @click="copyMessage(guest.message)"
                        >Salin</button>
                    </li>
                </ul>

                <p v-if="!guests.length" class="px-5 py-6 text-sm text-neutral-600">Belum ada tamu.</p>
            </UiCard>
        </div>
    </div>
</template>
