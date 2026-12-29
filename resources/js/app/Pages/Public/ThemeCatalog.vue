<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { SearchX } from 'lucide-vue-next';
import UiButton from '../../Components/Ui/UiButton.vue';
import UiEmptyState from '../../Components/Ui/UiEmptyState.vue';
import ThemeCard from '../../Components/Public/ThemeCard.vue';

const props = defineProps({
    themes: { type: Array, required: true },
    filters: { type: Object, required: true },
    facets: { type: Object, required: true },
});

const hasFilter = computed(() => Object.values(props.filters).some(Boolean));

function apply(key, value) {
    router.get(
        route('themes.index'),
        // Memilih nilai yang sedang aktif berarti mematikannya.
        { ...props.filters, [key]: props.filters[key] === value ? null : value },
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

function reset() {
    router.get(route('themes.index'), {}, { preserveScroll: true, replace: true });
}

const GROUPS = [
    { key: 'event_type', label: 'Jenis acara', facet: 'event_types' },
    { key: 'category', label: 'Kategori', facet: 'categories' },
    { key: 'tier', label: 'Tingkat', facet: 'tiers' },
];
</script>

<template>
    <Head title="Pilih Tema" />

    <div class="section-y mx-auto max-w-(--container-page) px-5 md:px-8">
        <p class="eyebrow">Katalog</p>
        <h1 class="mt-2 text-h1">Pilih Tema</h1>
        <p class="mt-4 max-w-2xl text-body-lg text-neutral-600">
            Semua tema bisa dicoba langsung. Buka demonya, gulir sampai bawah,
            coba kirim ucapan — persis seperti yang akan dilihat tamu Anda.
        </p>

        <!--
            Saringan dipisah ke kartunya sendiri dan tiap baris diberi label
            sejajar, supaya tidak terbaca sebagai satu tumpukan chip tanpa
            kelompok.
        -->
        <div class="mt-8 flex flex-col gap-4 rounded-lg bg-white p-5 ring-1 ring-neutral-200">
            <div
                v-for="group in GROUPS"
                :key="group.key"
                class="flex flex-wrap items-center gap-2 sm:flex-nowrap sm:items-start"
            >
                <span class="w-full shrink-0 pt-2.5 text-sm font-medium text-neutral-700 sm:w-28">{{ group.label }}</span>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="facet in facets[group.facet]"
                        :key="facet.value"
                        type="button"
                        :aria-pressed="filters[group.key] === facet.value"
                        class="min-h-11 cursor-pointer rounded-full px-4 text-sm font-medium ring-1 ring-inset transition-colors duration-[120ms]"
                        :class="filters[group.key] === facet.value
                            ? 'bg-brand-800 text-white ring-brand-800'
                            : 'bg-white text-neutral-700 ring-neutral-200 hover:bg-brand-50'"
                        @click="apply(group.key, facet.value)"
                    >
                        {{ facet.label }}
                        <!-- Tanpa opacity: tombolnya berganti jadi putih di atas
                             brand-800 saat terpilih, jadi warna yang diredupkan
                             akan jatuh di bawah 4,5:1 pada salah satu keadaan. -->
                        <span class="tabular">({{ facet.count }})</span>
                    </button>
                </div>
            </div>

            <div v-if="hasFilter" class="border-t border-neutral-200 pt-3">
                <button
                    type="button"
                    class="min-h-11 cursor-pointer text-sm font-medium text-brand-700 underline-offset-2 hover:underline"
                    @click="reset"
                >Hapus semua filter</button>
            </div>
        </div>

        <div v-if="themes.length" class="mt-10 grid items-start gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <ThemeCard v-for="theme in themes" :key="theme.id" :theme="theme" :title-level="2" />
        </div>

        <UiEmptyState
            v-else
            class="mt-10"
            :icon="SearchX"
            title="Belum ada tema yang cocok"
            description="Belum ada tema yang cocok dengan pilihan itu. Coba longgarkan filternya, atau tanyakan ke kami — tema bisa disesuaikan."
        >
            <template #action>
                <UiButton variant="secondary" @click="reset">Hapus filter</UiButton>
            </template>
        </UiEmptyState>
    </div>
</template>
