/*
 * Pemformatan angka dan tanggal. Dulu fungsi `rupiah()` dan `tanggal()`
 * disalin ulang di tujuh halaman dengan opsi yang berbeda-beda, jadi
 * "Rp1.500.000" di satu layar bisa jadi "Rp 1.500.000,00" di layar lain.
 */

const RUPIAH = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const TANGGAL = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

const TANGGAL_PANJANG = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const WAKTU = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const ANGKA = new Intl.NumberFormat('id-ID');

export function rupiah(value) {
    return RUPIAH.format(value ?? 0);
}

export function angka(value) {
    return ANGKA.format(value ?? 0);
}

export function tanggal(value) {
    return value ? TANGGAL.format(new Date(value)) : '—';
}

export function tanggalPanjang(value) {
    return value ? TANGGAL_PANJANG.format(new Date(value)) : '—';
}

export function waktu(value) {
    return value ? WAKTU.format(new Date(value)) : '—';
}

/** "3 hari lagi" / "hari ini" / "sudah lewat" — satu kalimat untuk semua layar. */
export function sisaHari(days) {
    if (days === null || days === undefined) return null;
    if (days < 0) return 'sudah lewat';
    if (days === 0) return 'hari ini';

    return `${days} hari lagi`;
}
