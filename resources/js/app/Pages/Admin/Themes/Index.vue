<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Copy, ExternalLink, History, Palette, Plus, Wrench } from 'lucide-vue-next';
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
import { THEME_TONE, toneOf } from '../../../Lib/tone';

const props = defineProps({
    themes: { type: Array, default: () => [] },
    filter: { type: String, default: '' },
    statuses: { type: Array, default: () => [] },
    tiers: { type: Array, default: () => [] },
});

const page = usePage();
const sukses = computed(() => page.props.flash?.success);

const pilihanStatus = computed(() => [
    { value: '', label: 'Aktif & draf' },
    ...props.statuses,
]);

/*
 * Thumbnail yang berkasnya hilang tidak boleh menyisakan ikon gambar rusak
 * di tengah kartu — itu terlihat seperti halaman error. Slug tema yang
 * gagal dicatat di sini supaya kartunya memakai penampung biasa.
 */
const thumbnailGagal = ref(new Set());

function tandaiGagal(slug) {
    thumbnailGagal.value = new Set(thumbnailGagal.value).add(slug);
}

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

    <UiPage>
        <UiPageHeader
            title="Tema"
            description="Katalog tema yang bisa dipilih customer. Versi terbit tidak pernah disunting di tempat — builder selalu bekerja di draf."
        >
            <template #actions>
                <UiSelect
                    :model-value="filter"
                    class="w-44"
                    label="Status"
                    :options="pilihanStatus"
                    @update:model-value="saring"
                />
                <UiButton type="button" :icon="Plus" @click="dialogBaru = true">Tema Baru</UiButton>
            </template>
        </UiPageHeader>

        <UiAlert v-if="sukses" tone="success" class="mt-6">{{ sukses }}</UiAlert>

        <UiEmptyState
            v-if="themes.length === 0"
            class="mt-6"
            :icon="Palette"
            title="Belum ada tema di sini"
            description="Buat tema baru, atau longgarkan saringan status."
        >
            <template #action>
                <UiButton type="button" :icon="Plus" @click="dialogBaru = true">Tema Baru</UiButton>
            </template>
        </UiEmptyState>

        <ul v-else class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="theme in themes" :key="theme.slug">
                <UiCard padding="none" interactive class="flex h-full flex-col overflow-hidden">
                    <!-- Rasio tetap: tanpa ini tinggi kartu ikut tinggi gambar
                         dan barisnya jadi bergerigi. -->
                    <div class="aspect-[4/3] shrink-0 bg-neutral-100">
                        <img
                            v-if="theme.thumbnail && !thumbnailGagal.has(theme.slug)"
                            :src="theme.thumbnail"
                            :alt="`Pratinjau tema ${theme.name}`"
                            class="size-full object-cover object-top"
                            loading="lazy"
                            decoding="async"
                            @error="tandaiGagal(theme.slug)"
                        />
                        <div
                            v-else
                            class="flex size-full flex-col items-center justify-center gap-2 text-sm text-neutral-600"
                        >
                            <Palette class="size-7" stroke-width="1.5" aria-hidden="true" />
                            Belum ada thumbnail
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-neutral-900">{{ theme.name }}</p>
                                <p class="text-sm text-neutral-600">
                                    {{ theme.category }} · {{ theme.tierLabel }}
                                </p>
                            </div>
                            <UiBadge dot :tone="toneOf(THEME_TONE, theme.status)">
                                {{ theme.statusLabel }}
                            </UiBadge>
                        </div>

                        <p class="text-sm text-neutral-600">
                            <span v-if="theme.usage > 0">{{ theme.usage }} undangan memakainya</span>
                            <span v-else class="text-neutral-600">Belum dipakai undangan</span>
                            <span v-if="theme.publishedVersion"> · v{{ theme.publishedVersion }} terbit</span>
                            <span v-else class="text-neutral-600"> · belum ada versi terbit</span>
                        </p>

                        <!--
                            Aksi kartu: dua yang utama sebagai tombol, sisanya
                            lebih kalem. Versi lama memakai enam tautan
                            bergaris-bawah dengan bobot yang persis sama, jadi
                            tidak ada yang menonjol dan semuanya ramai.
                        -->
                        <div class="mt-auto flex flex-wrap items-center gap-1 border-t border-neutral-200 pt-3">
                            <!-- Membuka draf yang ada, atau membuatkannya dari versi
                                 terakhir: versi terbit tidak boleh disunting di tempat. -->
                            <UiButton
                                size="sm"
                                variant="secondary"
                                :icon="Wrench"
                                @click="router.post(route('admin.themes.draft', theme.slug))"
                            >Builder</UiButton>

                            <UiButton
                                size="sm"
                                variant="ghost"
                                :icon="History"
                                :href="route('admin.themes.versions', theme.slug)"
                            >Versi</UiButton>

                            <a
                                v-if="theme.demoSlug"
                                :href="`/${theme.demoSlug}`"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-md px-3 text-sm font-medium text-neutral-700 transition-colors duration-[120ms] hover:bg-neutral-50"
                            >
                                <ExternalLink class="size-4" aria-hidden="true" />
                                Demo
                            </a>

                            <div class="flex w-full items-center justify-end gap-1 border-t border-neutral-200 pt-2">
                                <button
                                    type="button"
                                    class="flex size-11 cursor-pointer items-center justify-center rounded-md text-neutral-600 transition-colors duration-[120ms] hover:bg-neutral-100 hover:text-neutral-900"
                                    :aria-label="`Duplikat tema ${theme.name}`"
                                    :title="`Duplikat tema ${theme.name}`"
                                    @click="bukaDuplikat(theme)"
                                >
                                    <Copy class="size-4" aria-hidden="true" />
                                </button>

                                <button
                                    v-if="theme.status !== 'retired'"
                                    type="button"
                                    class="min-h-11 cursor-pointer rounded-md px-3 text-sm text-neutral-600 transition-colors duration-[120ms] hover:bg-neutral-100 hover:text-neutral-900"
                                    @click="pensiunkan(theme)"
                                >Pensiunkan</button>
                                <button
                                    v-else
                                    type="button"
                                    class="min-h-11 cursor-pointer rounded-md px-3 text-sm font-medium text-brand-700 transition-colors duration-[120ms] hover:bg-brand-50"
                                    @click="aktifkan(theme)"
                                >Aktifkan lagi</button>
                            </div>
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
                <div class="flex flex-wrap justify-end gap-2">
                    <UiButton type="button" variant="secondary" @click="dialogBaru = false">Batal</UiButton>
                    <UiButton type="submit" :loading="formBaru.processing">Buat</UiButton>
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
                <div class="flex flex-wrap justify-end gap-2">
                    <UiButton type="button" variant="secondary" @click="dialogDuplikat = false">Batal</UiButton>
                    <UiButton type="submit" :loading="formDuplikat.processing">Duplikat</UiButton>
                </div>
            </form>
        </UiDialog>
    </UiPage>
</template>
