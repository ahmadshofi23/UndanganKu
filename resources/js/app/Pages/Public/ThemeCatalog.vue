<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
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

    <div class="mx-auto max-w-[1200px] px-5 py-12 md:px-8 md:py-16">
        <h1 class="text-h1">Pilih Tema</h1>
        <p class="mt-3 max-w-2xl text-body-lg text-neutral-600">
            Semua tema bisa dicoba langsung. Buka demonya, gulir sampai bawah,
            coba kirim ucapan — persis seperti yang akan dilihat tamu Anda.
        </p>

        <div class="mt-8 flex flex-col gap-4">
            <div v-for="group in GROUPS" :key="group.key" class="flex flex-wrap items-center gap-2">
                <span class="w-28 shrink-0 text-sm font-medium text-neutral-600">{{ group.label }}</span>
                <button
                    v-for="facet in facets[group.facet]"
                    :key="facet.value"
                    type="button"
                    :aria-pressed="filters[group.key] === facet.value"
                    class="min-h-11 rounded-full px-4 text-sm ring-1 ring-inset transition-colors duration-[120ms]"
                    :class="filters[group.key] === facet.value
                        ? 'bg-sage-500 text-white ring-sage-500'
                        : 'bg-white text-neutral-600 ring-neutral-200 hover:bg-sage-50'"
                    @click="apply(group.key, facet.value)"
                >
                    {{ facet.label }}
                    <span class="tabular opacity-70">({{ facet.count }})</span>
                </button>
            </div>

            <div v-if="hasFilter">
                <button type="button" class="min-h-11 text-sm text-sage-700 underline" @click="reset">
                    Hapus semua filter
                </button>
            </div>
        </div>

        <div v-if="themes.length" class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <ThemeCard v-for="theme in themes" :key="theme.id" :theme="theme" />
        </div>

        <UiEmptyState
            v-else
            class="mt-10"
            title="Belum ada tema yang cocok"
            description="Belum ada tema yang cocok dengan pilihan itu. Coba longgarkan filternya, atau tanyakan ke kami — tema bisa disesuaikan."
        >
            <template #action>
                <UiButton variant="ghost" @click="reset">Hapus filter</UiButton>
            </template>
        </UiEmptyState>
    </div>
</template>
