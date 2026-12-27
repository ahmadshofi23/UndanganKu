<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiCard from '../../../Components/Ui/UiCard.vue';
import UiDialog from '../../../Components/Ui/UiDialog.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiInput from '../../../Components/Ui/UiInput.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';

const props = defineProps({
    themes: { type: Array, default: () => [] },
    filter: { type: String, default: '' },
    statuses: { type: Array, default: () => [] },
    tiers: { type: Array, default: () => [] },
});

const page = usePage();
const sukses = computed(() => page.props.flash?.success);

const TONE = { published: 'success', draft: 'neutral', retired: 'warning' };

const pilihanStatus = computed(() => [
    { value: '', label: 'Aktif & draf' },
    ...props.statuses,
]);

const dialogBaru = ref(false);
const dialogDuplikat = ref(false);
const sumber = ref(null);

const formBaru = useForm({
    name: '',
    category: '',
    tier: 'basic',
    event_type_keys: ['wedding'],
});

const formDuplikat = useForm({ name: '' });

function buat() {
    formBaru.post(route('admin.themes.store'), {
        onSuccess: () => {
            dialogBaru.value = false;
            formBaru.reset();
        },
    });
}

function bukaDuplikat(theme) {
    sumber.value = theme;
    formDuplikat.name = `${theme.name} (salinan)`;
    dialogDuplikat.value = true;
}

function duplikat() {
    formDuplikat.post(route('admin.themes.duplicate', sumber.value.slug), {
        onSuccess: () => {
            dialogDuplikat.value = false;
            formDuplikat.reset();
        },
    });
}

function pensiunkan(theme) {
    const pesan = theme.usage > 0
        ? `Pensiunkan ${theme.name}? ${theme.usage} undangan yang memakainya tetap tayang, `
          + 'tapi tema ini hilang dari katalog.'
        : `Pensiunkan ${theme.name}?`;

    if (window.confirm(pesan)) {
        router.post(route('admin.themes.retire', theme.slug), {}, { preserveScroll: true });
    }
}

function aktifkan(theme) {
    router.post(route('admin.themes.restore', theme.slug), {}, { preserveScroll: true });
}

function saring(value) {
    router.get(route('admin.themes.index'), value ? { status: value } : {}, {
        preserveState: true,
        replace: true,
    });
}
</script>

<template>
    <Head title="Tema" />

    <!-- Pembungkus yang sama dengan halaman admin lain; <main> di layout
         tidak memberi lebar maksimum maupun padding. -->
    <div class="mx-auto max-w-[1200px] px-5 py-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-display text-h2 text-sage-900">Tema</h1>
            <div class="flex items-center gap-2">
                <UiSelect
                    :model-value="filter"
                    class="w-44"
                    label="Status"
                    :options="pilihanStatus"
                    @update:model-value="saring"
                />
                <UiButton type="button" @click="dialogBaru = true">Tema Baru</UiButton>
            </div>
        </div>

        <p v-if="sukses" class="mt-4 rounded-lg bg-sage-50 p-3 text-sm text-sage-900">
            {{ sukses }}
        </p>

        <UiEmptyState
            v-if="themes.length === 0"
            class="mt-6"
            title="Belum ada tema di sini"
            description="Buat tema baru, atau ubah saringan status."
        />

        <ul v-else class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="theme in themes" :key="theme.slug">
                <UiCard class="flex h-full flex-col overflow-hidden">
                    <div class="h-56 bg-neutral-100">
                        <img
                            v-if="theme.thumbnail"
                            :src="theme.thumbnail"
                            :alt="`Pratinjau tema ${theme.name}`"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        />
                        <div
                            v-else
                            class="flex h-full items-center justify-center text-sm text-neutral-400"
                        >
                            Belum ada thumbnail
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-neutral-900">{{ theme.name }}</p>
                                <p class="text-sm text-neutral-500">
                                    {{ theme.category }} · {{ theme.tierLabel }}
                                </p>
                            </div>
                            <UiBadge :tone="TONE[theme.status] ?? 'neutral'">
                                {{ theme.statusLabel }}
                            </UiBadge>
                        </div>

                        <p class="text-sm text-neutral-600">
                            <span v-if="theme.usage > 0">{{ theme.usage }} undangan memakainya</span>
                            <span v-else class="text-neutral-400">Belum dipakai undangan</span>
                            <span v-if="theme.publishedVersion"> · v{{ theme.publishedVersion }} terbit</span>
                            <span v-else class="text-neutral-400"> · belum ada versi terbit</span>
                        </p>

                        <div class="mt-auto flex flex-wrap gap-2 pt-2">
                            <!-- Membuka draf yang ada, atau membuatkannya dari versi
                                 terakhir: versi terbit tidak boleh disunting di tempat. -->
                            <button
                                type="button"
                                class="text-sm font-medium text-sage-700 underline underline-offset-2"
                                @click="router.post(route('admin.themes.draft', theme.slug))"
                            >
                                Builder
                            </button>
                            <Link
                                :href="route('admin.themes.versions', theme.slug)"
                                class="text-sm font-medium text-sage-700 underline underline-offset-2"
                            >
                                Versi
                            </Link>
                            <Link
                                v-if="theme.demoSlug"
                                :href="`/${theme.demoSlug}`"
                                target="_blank"
                                class="text-sm text-sage-700 underline underline-offset-2"
                            >
                                Demo
                            </Link>
                            <button
                                type="button"
                                class="text-sm text-sage-700 underline underline-offset-2"
                                @click="bukaDuplikat(theme)"
                            >
                                Duplikat
                            </button>
                            <button
                                v-if="theme.status !== 'retired'"
                                type="button"
                                class="text-sm text-neutral-500 underline underline-offset-2"
                                @click="pensiunkan(theme)"
                            >
                                Pensiunkan
                            </button>
                            <button
                                v-else
                                type="button"
                                class="text-sm text-sage-700 underline underline-offset-2"
                                @click="aktifkan(theme)"
                            >
                                Aktifkan lagi
                            </button>
                        </div>
                    </div>
                </UiCard>
            </li>
        </ul>

        <UiDialog v-model:open="dialogBaru" title="Tema baru">
            <form class="flex flex-col gap-4" novalidate @submit.prevent="buat">
                <UiInput v-model="formBaru.name" label="Nama tema" required :error="formBaru.errors.name" />
                <UiInput
                    v-model="formBaru.category"
                    label="Kategori"
                    required
                    hint="Dipakai untuk menyaring katalog, mis. floral, minimalis, luxury."
                    :error="formBaru.errors.category"
                />
                <UiSelect
                    v-model="formBaru.tier"
                    label="Tier"
                    :options="tiers"
                    :error="formBaru.errors.tier"
                />
                <p class="text-sm text-neutral-600">
                    Tema lahir sebagai draf berisi satu section sampul. Sisanya disusun di builder.
                </p>
                <div class="flex justify-end gap-2">
                    <UiButton type="button" variant="ghost" @click="dialogBaru = false">Batal</UiButton>
                    <UiButton type="submit" :disabled="formBaru.processing">Buat</UiButton>
                </div>
            </form>
        </UiDialog>

        <UiDialog v-model:open="dialogDuplikat" title="Duplikat tema">
            <form class="flex flex-col gap-4" novalidate @submit.prevent="duplikat">
                <p class="text-sm text-neutral-600">
                    Salinan dari <span class="font-medium">{{ sumber?.name }}</span>, lahir sebagai draf
                    dengan konfigurasi yang sama.
                </p>
                <UiInput
                    v-model="formDuplikat.name"
                    label="Nama salinan"
                    required
                    :error="formDuplikat.errors.name"
                />
                <div class="flex justify-end gap-2">
                    <UiButton type="button" variant="ghost" @click="dialogDuplikat = false">Batal</UiButton>
                    <UiButton type="submit" :disabled="formDuplikat.processing">Duplikat</UiButton>
                </div>
            </form>
        </UiDialog>
    </div>
</template>
