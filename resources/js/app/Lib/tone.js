/*
 * Satu-satunya tempat yang memetakan status menjadi warna.
 *
 * Sebelumnya tiap halaman punya konstanta TONE sendiri (Board, Detail,
 * Themes/Index, Themes/Builder, TrackOrder, ThemeCard) dan isinya tidak
 * pernah persis sama — status yang sama bisa hijau di satu layar dan abu-abu
 * di layar lain. Itu alasan utama dasbor terlihat tidak satu sistem.
 *
 * Nama nada mengikuti varian UiBadge. Urutan warna status pesanan diambil
 * dari tabel di dokumen 05 §1.
 */

/** Status pesanan (orders.status). */
export const ORDER_TONE = {
    inquiry: 'info',
    paid: 'success',
    waiting_data: 'warning',
    data_received: 'brand',
    in_progress: 'brand',
    in_review: 'brass',
    approved: 'success',
    published: 'success',
    expired: 'neutral',
    cancelled: 'danger',
    archived: 'neutral',
};

/**
 * Nada untuk `status_color` yang dikirim server. Server memakai nama palet
 * ("brand-dark"), komponen memakai nama nada ("brand") — ini jembatannya.
 *
 * Status `published` dulu dikirim sebagai "brand-darkest" dan dipetakan ke
 * nada brand di sini, padahal ORDER_TONE memetakannya ke success. Akibatnya
 * pesanan yang sudah terbit tampil hijau di halaman cek pesanan milik
 * customer tapi hitam di dasbor admin — status yang sama, dua warna.
 * Sekarang enum-nya langsung mengirim "success" dan nama palet itu hilang.
 */
export const COLOR_TONE = {
    info: 'info',
    success: 'success',
    warning: 'warning',
    danger: 'danger',
    brass: 'brass',
    neutral: 'neutral',
    brand: 'brand',
    'brand-dark': 'brand',
};

/** Status tema dan versi tema. */
export const THEME_TONE = {
    published: 'success',
    draft: 'neutral',
    retired: 'warning',
    archived: 'warning',
};

/** Tingkat tema. Emas hanya untuk tingkat tertinggi, supaya tetap berarti. */
export const TIER_TONE = {
    basic: 'neutral',
    premium: 'brand',
    exclusive: 'brass',
};

export const TIER_LABEL = {
    basic: 'Basic',
    premium: 'Premium',
    exclusive: 'Exclusive',
};

/** Urgensi kartu pesanan → garis tepi kiri. */
export const URGENCY_EDGE = {
    danger: 'border-l-4 border-l-danger',
    warning: 'border-l-4 border-l-warning',
    normal: 'border-l-4 border-l-transparent',
};

/**
 * @param {Record<string, string>} map
 * @param {string|null|undefined} key
 * @returns {string} nama nada UiBadge yang pasti ada
 */
export function toneOf(map, key) {
    return map[key] ?? 'neutral';
}
