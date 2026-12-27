<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import UiBadge from '../../../Components/Ui/UiBadge.vue';
import UiButton from '../../../Components/Ui/UiButton.vue';
import UiEmptyState from '../../../Components/Ui/UiEmptyState.vue';
import UiSelect from '../../../Components/Ui/UiSelect.vue';

const props = defineProps({
    theme: { type: Object, required: true },
    versions: { type: Array, required: true },
    dari: { type: Number, default: null },
    ke: { type: Number, default: null },
    diff: { type: Object, default: null },
    target: { type: Number, default: null },
    tertinggal: { type: Array, required: true },
});

const pilihan = computed(() =>
    props.versions.map((v) => ({
        value: v.version,
        label: `v${v.version} · ${v.statusLabel}`,
    })),
);

function banding(dari, ke) {
    router.get(
        route('admin.themes.versions', props.theme.slug),
        { dari, ke },
        { preserveState: true, preserveScroll: true },
    );
}

const nada = {
    added: 'success',
    removed: 'danger',
    variant: 'info',
    enabled: 'warning',
    moved: 'neutral',
    options: 'neutral',
};

const kata = {
    added: 'Ditambah',
    removed: 'Dihapus',
    variant: 'Varian',
    enabled: 'Nyala/mati',
    moved: 'Urutan',
    options: 'Opsi',
};

const adaBeda = computed(
    () => (props.diff?.sections.length ?? 0) + (props.diff?.tokens.length ?? 0) > 0,
);

// --- Pindah versi --------------------------------------------------------
const dipilih = ref([]);
const memindah = ref(false);

const bisaDipindah = computed(() => props.tertinggal.filter((u) => !u.beku));
const semua = computed(
    () =>
        bisaDipindah.value.length > 0 && dipilih.value.length === bisaDipindah.value.length,
);

function togglesSemua() {
    dipilih.value = semua.value ? [] : bisaDipindah.value.map((u) => u.slug);
}

function toggle(slug) {
    dipilih.value = dipilih.value.includes(slug)
        ? dipilih.value.filter((s) => s !== slug)
        : [...dipilih.value, slug];
}

const adaYangTayang = computed(() =>
    props.tertinggal.some((u) => dipilih.value.includes(u.slug) && u.live),
);

function pindah() {
    memindah.value = true;
    router.post(
        route('admin.themes.versions.move', props.theme.slug),
        { slugs: dipilih.value },
        {
            preserveScroll: true,
            onFinish: () => {
                memindah.value = false;
                dipilih.value = [];
            },
        },
    );
}
</script>

<template>
    <div class="mx-auto max-w-[1000px] px-5 py-8">
        <Head :title="`Versi ${theme.name}`" />

        <Link
            :href="route('admin.themes.index')"
            class="text-sm text-neutral-600 underline underline-offset-4"
        >
            ← Daftar tema
        </Link>

        <h1 class="mt-3 font-display text-3xl">Versi {{ theme.name }}</h1>

        <!-- Riwayat ------------------------------------------------------ -->
        <section class="mt-6">
            <h2 class="font-display text-xl">Riwayat</h2>

            <ul class="mt-3 flex flex-col gap-2">
                <li
                    v-for="v in versions"
                    :key="v.version"
                    class="rounded-md border border-neutral-200 px-4 py-3"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">v{{ v.version }}</span>
                        <UiBadge
                            :tone="
                                v.status === 'published'
                                    ? 'success'
                                    : v.status === 'draft'
                                      ? 'gold'
                                      : 'neutral'
                            "
                        >
                            {{ v.statusLabel }}
                        </UiBadge>
                        <span class="text-sm text-neutral-600">
                            {{ v.usage }} undangan<template v-if="v.publishedAt">
                                · terbit {{ v.publishedAt }}</template
                            >
                        </span>
                    </div>
                    <p v-if="v.changelog" class="mt-1 text-sm text-neutral-800">
                        {{ v.changelog }}
                    </p>
                    <p v-else class="mt-1 text-sm text-neutral-600">Belum ada catatan.</p>
                </li>
            </ul>
        </section>

        <!-- Banding ------------------------------------------------------ -->
        <section v-if="versions.length > 1" class="mt-10">
            <h2 class="font-display text-xl">Bandingkan</h2>

            <div class="mt-3 flex flex-wrap items-end gap-3">
                <UiSelect
                    label="Dari versi"
                    :options="pilihan"
                    :model-value="dari"
                    @update:model-value="banding($event, ke)"
                />
                <UiSelect
                    label="Ke versi"
                    :options="pilihan"
                    :model-value="ke"
                    @update:model-value="banding(dari, $event)"
                />
            </div>

            <p v-if="dari === ke" class="mt-4 text-sm text-neutral-600">
                Pilih dua versi yang berbeda.
            </p>

            <p v-else-if="!adaBeda" class="mt-4 text-sm text-neutral-600">
                Tidak ada beda yang terbaca antara v{{ dari }} dan v{{ ke }}.
            </p>

            <template v-else>
                <div v-if="diff.sections.length > 0" class="mt-4">
                    <h3 class="text-sm font-medium text-neutral-800">Section</h3>
                    <ul class="mt-2 flex flex-col gap-1.5">
                        <li
                            v-for="(b, i) in diff.sections"
                            :key="`${b.key}-${b.change}-${i}`"
                            class="flex flex-wrap items-center gap-2 text-sm"
                        >
                            <UiBadge :tone="nada[b.change]">{{ kata[b.change] }}</UiBadge>
                            <span class="font-medium">{{ b.label }}</span>
                            <span class="text-neutral-600">{{ b.detail }}</span>
                        </li>
                    </ul>
                </div>

                <div v-if="diff.tokens.length > 0" class="mt-5">
                    <h3 class="text-sm font-medium text-neutral-800">Token</h3>
                    <ul class="mt-2 flex flex-col gap-1.5">
                        <li
                            v-for="(b, i) in diff.tokens"
                            :key="`${b.label}-${i}`"
                            class="flex flex-wrap items-center gap-2 text-sm"
                        >
                            <span class="font-medium">{{ b.label }}</span>
                            <span class="text-neutral-600">{{ b.from }} → {{ b.to }}</span>
                            <span
                                v-if="b.change === 'color'"
                                class="inline-flex gap-1"
                                aria-hidden="true"
                            >
                                <span
                                    class="size-4 rounded-sm border border-neutral-200"
                                    :style="{ background: b.from }"
                                ></span>
                                <span
                                    class="size-4 rounded-sm border border-neutral-200"
                                    :style="{ background: b.to }"
                                ></span>
                            </span>
                        </li>
                    </ul>
                </div>
            </template>
        </section>

        <!-- Undangan tertinggal ------------------------------------------ -->
        <section class="mt-10">
            <h2 class="font-display text-xl">Undangan di versi lama</h2>

            <UiEmptyState
                v-if="tertinggal.length === 0"
                class="mt-3"
                title="Semua undangan sudah di versi terbit"
                description="Tidak ada yang perlu dipindahkan."
            />

            <template v-else>
                <p class="mt-2 text-sm text-neutral-600">
                    Memindahkan mengubah tampilan undangan yang sudah dibagikan ke tamu.
                    Bandingkan versinya dulu di atas.
                </p>

                <table class="mt-3 w-full text-left text-sm">
                    <thead class="border-b border-neutral-200 text-neutral-600">
                        <tr>
                            <th scope="col" class="w-8 py-2">
                                <input
                                    type="checkbox"
                                    :checked="semua"
                                    :disabled="bisaDipindah.length === 0"
                                    aria-label="Pilih semua undangan"
                                    @change="togglesSemua"
                                />
                            </th>
                            <th scope="col" class="py-2 font-medium">Undangan</th>
                            <th scope="col" class="py-2 font-medium">Status</th>
                            <th scope="col" class="py-2 font-medium">Versi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="u in tertinggal"
                            :key="u.slug"
                            class="border-b border-neutral-100"
                        >
                            <td class="py-2">
                                <input
                                    type="checkbox"
                                    :checked="dipilih.includes(u.slug)"
                                    :disabled="u.beku"
                                    :aria-label="`Pilih ${u.title}`"
                                    @change="toggle(u.slug)"
                                />
                            </td>
                            <td class="py-2">
                                <span class="font-medium">{{ u.title }}</span>
                                <span class="text-neutral-600"> /{{ u.slug }}</span>
                                <p v-if="u.beku" class="text-neutral-600">
                                    Susunan section ditimpa khusus untuk undangan ini, jadi
                                    pindah versi tidak akan mengubah tata letaknya. Hapus
                                    dulu penimpaannya di editor undangan.
                                </p>
                            </td>
                            <td class="py-2">
                                <UiBadge :tone="u.live ? 'success' : 'neutral'">
                                    {{ u.statusLabel }}
                                </UiBadge>
                            </td>
                            <td class="py-2 text-neutral-600">v{{ u.version }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <UiButton
                        :disabled="dipilih.length === 0 || target === null"
                        :loading="memindah"
                        @click="pindah"
                    >
                        Pindahkan {{ dipilih.length }} undangan ke v{{ target }}
                    </UiButton>

                    <p v-if="target === null" class="text-sm text-danger">
                        Tema ini belum punya versi terbit untuk dituju.
                    </p>
                    <p v-else-if="adaYangTayang" class="text-sm text-warning">
                        Ada undangan yang sedang tayang di pilihan ini — tamu akan langsung
                        melihat tampilan barunya.
                    </p>
                </div>
            </template>
        </section>
    </div>
</template>
