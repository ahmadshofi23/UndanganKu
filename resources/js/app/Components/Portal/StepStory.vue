<script setup>
import UiButton from '../Ui/UiButton.vue';
import UiCard from '../Ui/UiCard.vue';
import UiInput from '../Ui/UiInput.vue';
import UiTextarea from '../Ui/UiTextarea.vue';

const model = defineModel({ type: Array, required: true });
defineProps({ disabled: { type: Boolean, default: false } });
</script>

<template>
    <div class="flex flex-col gap-5">
        <p class="text-neutral-600">
            Bagian ini boleh dilewati. Kalau diisi, ceritanya tampil sebagai
            linimasa di undangan.
        </p>

        <UiCard v-for="(story, i) in model" :key="i" class="flex flex-col gap-4 p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-h3">Momen {{ i + 1 }}</h3>
                <button v-if="!disabled" type="button" class="min-h-11 text-sm text-danger hover:underline"
                        @click="model.splice(i, 1)">Hapus</button>
            </div>

            <UiInput v-model="story.date_label" label="Waktu" :disabled="disabled"
                     hint="Teks bebas, mis. &quot;Maret 2019&quot; atau &quot;Awal pertemuan&quot;" />
            <UiInput v-model="story.title" label="Judul" :disabled="disabled" required />
            <UiTextarea v-model="story.body" label="Cerita" :rows="3" :maxlength="1000" />
        </UiCard>

        <div v-if="!disabled && model.length < 12">
            <UiButton variant="ghost"
                      @click="model.push({ id: null, date_label: '', title: '', body: '' })">
                Tambah Momen
            </UiButton>
        </div>
    </div>
</template>
