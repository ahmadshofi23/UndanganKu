<script setup>
import { computed } from 'vue';
import { AlertTriangle, CheckCircle2, Info, XCircle } from 'lucide-vue-next';

/*
 * Pesan tetap di dalam halaman (bukan toast). Warna tidak pernah jadi
 * satu-satunya pembeda — tiap nada punya ikonnya sendiri (dokumen 05 §5).
 */
const props = defineProps({
    tone: { type: String, default: 'info' },
    title: { type: String, default: null },
});

const TONES = {
    info: { box: 'bg-info/8 text-info ring-info/25', icon: Info },
    success: { box: 'bg-success/8 text-success ring-success/25', icon: CheckCircle2 },
    warning: { box: 'bg-warning/8 text-warning ring-warning/25', icon: AlertTriangle },
    danger: { box: 'bg-danger/8 text-danger ring-danger/25', icon: XCircle },
};

const tone = computed(() => TONES[props.tone] ?? TONES.info);

// Hanya galat yang menyela pembaca layar; sisanya cukup diumumkan sopan.
const role = computed(() => (props.tone === 'danger' ? 'alert' : 'status'));
</script>

<template>
    <div
        class="flex gap-3 rounded-md px-4 py-3 ring-1 ring-inset"
        :class="tone.box"
        :role="role"
    >
        <component :is="tone.icon" class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <div class="min-w-0 text-sm">
            <p v-if="title" class="font-semibold">{{ title }}</p>
            <div :class="title && 'mt-0.5'" class="text-neutral-800">
                <slot />
            </div>
        </div>
    </div>
</template>
