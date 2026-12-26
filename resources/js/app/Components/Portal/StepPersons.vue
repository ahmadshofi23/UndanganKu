<script setup>
import UiCard from '../Ui/UiCard.vue';
import UiInput from '../Ui/UiInput.vue';
import UiTextarea from '../Ui/UiTextarea.vue';

const model = defineModel({ type: Array, required: true });
defineProps({ disabled: { type: Boolean, default: false } });

const ROLES = { bride: 'Mempelai Perempuan', groom: 'Mempelai Laki-laki' };

// Dua baris selalu ada: undangan pernikahan tanpa salah satunya tidak masuk akal.
if (model.value.length < 2) {
    const ada = model.value.map((p) => p.role);

    ['bride', 'groom']
        .filter((role) => !ada.includes(role))
        .forEach((role) =>
            model.value.push({
                id: null, role, full_name: '', nickname: '', title_prefix: '',
                title_suffix: '', child_order: '', father_name: '', mother_name: '',
                instagram: '', bio: '',
            }),
        );
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <UiCard v-for="(person, i) in model" :key="i" class="flex flex-col gap-5 p-5">
            <h3 class="text-h3">{{ ROLES[person.role] }}</h3>

            <div class="grid gap-4 sm:grid-cols-2">
                <UiInput v-model="person.nickname" label="Nama panggilan" :disabled="disabled"
                         hint="Yang tampil besar di sampul, mis. &quot;Erna&quot;" required />
                <UiInput v-model="person.full_name" label="Nama lengkap" :disabled="disabled" required />
                <UiInput v-model="person.title_prefix" label="Gelar depan" :disabled="disabled" hint="mis. dr., H." />
                <UiInput v-model="person.title_suffix" label="Gelar belakang" :disabled="disabled" hint="mis. S.Kom." />
                <UiInput v-model="person.father_name" label="Nama ayah" :disabled="disabled" />
                <UiInput v-model="person.mother_name" label="Nama ibu" :disabled="disabled" />
                <UiInput v-model="person.child_order" label="Urutan anak" :disabled="disabled"
                         hint="mis. &quot;Putri pertama dari dua bersaudara&quot;" class="sm:col-span-2" />
                <UiInput v-model="person.instagram" label="Instagram" :disabled="disabled"
                         hint="Tanpa tanda @" />
            </div>

            <UiTextarea v-model="person.bio" label="Perkenalan singkat (opsional)" :rows="2" :maxlength="600" />
        </UiCard>
    </div>
</template>
