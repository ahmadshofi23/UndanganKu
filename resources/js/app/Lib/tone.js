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
    data_received: 'sage',
    in_progress: 'sage',
    in_review: 'gold',
    approved: 'success',
    published: 'success',
    expired: 'neutral',
    cancelled: 'danger',
    archived: 'neutral',
};

/**
 * Nada untuk `status_color` yang dikirim server. Server memakai nama palet
 * ("sage-dark"), komponen memakai nama nada ("sage") — ini jembatannya.
 */
export const COLOR_TONE = {
    info: 'info',
    success: 'success',
    warning: 'warning',
    danger: 'danger',
    gold: 'gold',
    neutral: 'neutral',
    sage: 'sage',
    'sage-dark': 'sage',
    'sage-darkest': 'sage',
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
    premium: 'sage',
    exclusive: 'gold',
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
