<script setup>
/*
 * Cangkang halaman masuk dan verifikasi dua langkah.
 *
 * Ketiga halaman ini (Login, TwoFactorChallenge, TwoFactorSetup) dulu
 * menyusun bingkainya masing-masing dengan lebar kartu dan jarak judul yang
 * berbeda-beda, jadi berpindah dari satu ke yang lain terasa seperti
 * berpindah situs. Sengaja tanpa navigasi: halaman masuk tidak boleh
 * menampilkan menu admin.
 */
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: null },
    width: { type: String, default: 'max-w-sm' },
});
</script>

<template>
    <main class="flex min-h-dvh flex-col items-center justify-center bg-neutral-50 px-5 py-12">
        <div class="w-full" :class="width">
            <div class="text-center">
                <p class="font-display text-h2 text-brand-900">
                    Undangan<span class="text-brass-700">Ku</span>
                </p>
                <div class="rule-brass mx-auto mt-4 max-w-[5rem]" aria-hidden="true" />
                <h1 class="mt-5 text-h3">{{ title }}</h1>
                <p v-if="subtitle" class="mt-1.5 text-sm text-neutral-600">{{ subtitle }}</p>
            </div>

            <div class="mt-7">
                <slot />
            </div>

            <div v-if="$slots.footer" class="mt-5 text-center text-sm text-neutral-600">
                <slot name="footer" />
            </div>
        </div>
    </main>
</template>
