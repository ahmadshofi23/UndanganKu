/**
 * Penyimpanan lokal pemindai check-in.
 *
 * Dua hal disimpan di ponsel petugas: daftar tamu, supaya pemindaian
 * dijawab seketika tanpa jaringan, dan antrean catatan kehadiran yang
 * belum sampai ke server.
 *
 * Keduanya dikunci ke satu kode acara. Petugas yang membantu dua acara
 * berbeda di akhir pekan yang sama tidak boleh melihat sisa data acara
 * kemarin.
 */

const kunciDaftar = (kode) => `uk.scan.${kode}.roster`;
const kunciAntrean = (kode) => `uk.scan.${kode}.queue`;

function baca(kunci, bawaan) {
    try {
        const mentah = localStorage.getItem(kunci);
        return mentah === null ? bawaan : JSON.parse(mentah);
    } catch {
        /*
         * localStorage bisa penuh, dimatikan, atau isinya rusak. Petugas
         * tidak bisa berbuat apa-apa soal itu, dan pemindai yang mati
         * karenanya jauh lebih buruk daripada pemindai yang lupa.
         */
        return bawaan;
    }
}

function tulis(kunci, nilai) {
    try {
        localStorage.setItem(kunci, JSON.stringify(nilai));
        return true;
    } catch {
        return false;
    }
}

export function simpanDaftar(kode, daftar) {
    return tulis(kunciDaftar(kode), { at: Date.now(), guests: daftar });
}

export function bacaDaftar(kode) {
    const isi = baca(kunciDaftar(kode), null);
    return isi?.guests ?? null;
}

export function hapusSemua(kode) {
    try {
        localStorage.removeItem(kunciDaftar(kode));
        localStorage.removeItem(kunciAntrean(kode));
    } catch {
        // Tidak ada yang bisa dilakukan; biarkan.
    }
}

export function bacaAntrean(kode) {
    return baca(kunciAntrean(kode), []);
}

/**
 * Masukkan satu catatan ke antrean.
 *
 * Satu tamu hanya boleh punya satu baris: petugas yang memindai ulang
 * karena ragu tidak boleh membuat antrean berisi catatan kembar. Jumlah
 * orang terbesar yang menang, sama dengan aturan di server.
 */
export function antrekan(kode, catatan) {
    const antrean = bacaAntrean(kode);
    const adaIndex = antrean.findIndex((c) => c.token === catatan.token);

    if (adaIndex === -1) {
        antrean.push(catatan);
    } else {
        antrean[adaIndex] = {
            ...antrean[adaIndex],
            headcount: Math.max(antrean[adaIndex].headcount, catatan.headcount),
        };
    }

    tulis(kunciAntrean(kode), antrean);
    return antrean;
}

export function keluarkan(kode, token) {
    const sisa = bacaAntrean(kode).filter((c) => c.token !== token);
    tulis(kunciAntrean(kode), sisa);
    return sisa;
}
