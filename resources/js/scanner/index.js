import Alpine from 'alpinejs';
import { buatPembaca, hentikanKamera, mulaiKamera, punyaKamera, tokenDari } from './camera';
import { antrekan, bacaAntrean, bacaDaftar, hapusSemua, keluarkan, simpanDaftar } from './store';

/**
 * Pemindai check-in petugas penerima tamu.
 *
 * Dibangun dengan satu asumsi: jaringan di gedung resepsi akan hilang,
 * dan itu tidak boleh menghentikan antrean di pintu masuk. Jadi daftar
 * tamu dipegang di ponsel, pencarian dijawab dari sana, dan catatan
 * kehadiran diantrekan lalu dikirim ketika sinyal kembali.
 */
/**
 * Satukan daftar yang tersimpan di ponsel dengan yang dikirim server.
 *
 * Tidak bisa sekadar memakai yang dari server. Petugas yang memuat ulang
 * halaman saat masih ada catatan di antrean akan kehilangan tanda hadir
 * yang belum sampai ke server — tamunya kembali tampak belum datang, dan
 * petugas mencatatnya dua kali.
 *
 * Juga tidak bisa sekadar memakai yang tersimpan: tamu yang baru
 * ditambahkan admin, atau yang dicatat petugas lain di meja sebelah,
 * hanya ada di sisi server.
 *
 * Jadi: keterangan tamu dari server bila ada, dan tanda hadir adalah
 * gabungan keduanya — kehadiran tidak pernah batal terjadi.
 */
function gabungDaftar(tersimpan, dariServer) {
    if (!tersimpan) {
        return dariServer ?? [];
    }

    if (!dariServer) {
        return tersimpan;
    }

    const lokal = new Map(tersimpan.map((g) => [g.token, g]));

    return dariServer.map((g) => {
        const l = lokal.get(g.token);

        if (l === undefined) {
            return g;
        }

        // Yang lebih dulu tercatat yang dipakai: waktu kedatangan tamu,
        // bukan waktu catatannya sampai ke server.
        const waktu = [g.checked_in_at, l.checked_in_at].filter(Boolean).sort()[0] ?? null;

        return {
            ...g,
            checked_in_at: waktu,
            headcount: Math.max(g.headcount ?? 0, l.headcount ?? 0) || null,
        };
    });
}

function pemindai({ kode, urlCheckin, urlRekap, csrf, daftarAwal }) {
    return {
        // ------------------------------------------------------- keadaan
        siap: false,
        memindai: false,
        galatKamera: null,
        daring: navigator.onLine,
        antrean: [],
        daftar: [],
        cari: '',
        terpilih: null,
        jumlah: 1,
        kabar: null,
        riwayat: [],

        _stream: null,
        _berhenti: false,
        _terakhir: { teks: null, pada: 0 },

        // -------------------------------------------------------- bangun
        init() {
            this.daftar = gabungDaftar(bacaDaftar(kode), daftarAwal);
            simpanDaftar(kode, this.daftar);

            this.antrean = bacaAntrean(kode);
            this.siap = true;

            window.addEventListener('online', () => {
                this.daring = true;
                this.kirimAntrean();
            });
            window.addEventListener('offline', () => { this.daring = false; });

            // Coba lagi berkala: `online` tidak terpicu untuk sinyal yang
            // ada tapi tidak sampai ke mana-mana, dan itu justru keadaan
            // yang paling sering di gedung resepsi.
            setInterval(() => this.kirimAntrean(), 20000);

            if (this.antrean.length > 0) {
                this.kirimAntrean();
            }

            /*
             * Peramban tanpa BarcodeDetector perlu mengunduh pembaca
             * cadangan. Diambil sekarang, selagi petugas baru masuk dan
             * sinyal biasanya masih ada — bukan nanti saat ia menekan
             * "Nyalakan Kamera" di sudut gedung yang sinyalnya mati.
             */
            if (!('BarcodeDetector' in window)) {
                buatPembaca().catch(() => {});
            }
        },

        destroy() {
            this._berhenti = true;
            hentikanKamera(this._stream);
        },

        // ------------------------------------------------------- memindai
        async nyalakanKamera() {
            if (!punyaKamera()) {
                this.galatKamera = 'Peramban ini tidak bisa membuka kamera. '
                    + 'Pakai pencarian nama di bawah.';
                return;
            }

            try {
                this._stream = await mulaiKamera(this.$refs.video);
                const baca = await buatPembaca();
                this.memindai = true;
                this.galatKamera = null;
                this._berhenti = false;
                this.putaran(baca);
            } catch (e) {
                this.galatKamera = e?.name === 'NotAllowedError'
                    ? 'Izin kamera ditolak. Pakai pencarian nama di bawah.'
                    : 'Kamera tidak bisa dibuka. Pakai pencarian nama di bawah.';
            }
        },

        matikanKamera() {
            this._berhenti = true;
            this.memindai = false;
            hentikanKamera(this._stream);
            this._stream = null;
        },

        async putaran(baca) {
            while (!this._berhenti) {
                try {
                    const teks = await baca(this.$refs.video);

                    if (teks !== null && this.bukanUlangan(teks)) {
                        this.tangani(teks);
                    }
                } catch {
                    // Satu bingkai gagal dibaca bukan alasan menghentikan
                    // pemindaian; bingkai berikutnya datang 100 ms lagi.
                }

                await new Promise((r) => setTimeout(r, 100));
            }
        },

        /*
         * Kamera membaca QR yang sama puluhan kali sedetik. Tanpa jeda
         * ini, satu tamu akan memicu puluhan kali tampilan dan getaran.
         */
        bukanUlangan(teks) {
            const sekarang = Date.now();

            if (teks === this._terakhir.teks && sekarang - this._terakhir.pada < 2500) {
                return false;
            }

            this._terakhir = { teks, pada: sekarang };
            return true;
        },

        tangani(teks) {
            const token = tokenDari(teks);

            if (token === null) {
                this.kabar = { nada: 'galat', teks: 'Ini bukan QR tamu.' };
                this.getar([40, 60, 40]);
                return;
            }

            const tamu = this.daftar.find((g) => g.token === token);

            if (tamu === undefined) {
                this.kabar = { nada: 'galat', teks: 'Tamu tidak ada di daftar undangan ini.' };
                this.getar([40, 60, 40]);
                return;
            }

            this.pilih(tamu);
        },

        pilih(tamu) {
            this.terpilih = tamu;
            // Kuota adalah tebakan terbaik; petugas tinggal mengubahnya
            // kalau yang datang lebih sedikit.
            this.jumlah = tamu.checked_in_at ? (tamu.headcount ?? tamu.quota) : tamu.quota;
            this.kabar = null;
            this.cari = '';
            this.getar(30);
        },

        batal() {
            this.terpilih = null;
        },

        getar(pola) {
            navigator.vibrate?.(pola);
        },

        // -------------------------------------------------------- mencatat
        catat() {
            const tamu = this.terpilih;

            if (tamu === null) {
                return;
            }

            const catatan = {
                token: tamu.token,
                headcount: this.jumlah,
                at: new Date().toISOString(),
            };

            /*
             * Layar berubah sekarang, bukan setelah server menjawab.
             * Tamu sudah berdiri di depan petugas dan antreannya panjang;
             * menunggu jaringan di sini adalah menahan antrean itu.
             */
            this.tandai(tamu.token, catatan);
            this.antrean = antrekan(kode, catatan);
            this.riwayat.unshift({ ...tamu, headcount: this.jumlah, pada: catatan.at });
            this.riwayat = this.riwayat.slice(0, 20);
            this.kabar = { nada: 'sukses', teks: `${tamu.name} tercatat hadir.` };
            this.terpilih = null;
            this.getar(60);

            this.kirimAntrean();
        },

        tandai(token, catatan) {
            this.daftar = this.daftar.map((g) => (g.token === token
                ? { ...g, checked_in_at: g.checked_in_at ?? catatan.at, headcount: catatan.headcount }
                : g));
            simpanDaftar(kode, this.daftar);
        },

        _mengirim: false,

        async kirimAntrean() {
            if (this._mengirim || this.antrean.length === 0) {
                return;
            }

            this._mengirim = true;

            // Satu per satu, bukan sekaligus: koneksi yang hanya cukup
            // untuk satu permintaan tetap memajukan antrean.
            for (const catatan of [...this.antrean]) {
                try {
                    const res = await fetch(urlCheckin, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify(catatan),
                    });

                    if (res.status === 401) {
                        // Sesi habis. Antrean dibiarkan utuh supaya tidak
                        // ada kehadiran yang hilang saat petugas masuk lagi.
                        this.kabar = { nada: 'galat', teks: 'Sesi berakhir. Masuk lagi dengan PIN.' };
                        break;
                    }

                    if (res.ok || res.status === 404 || res.status === 422) {
                        /*
                         * 404 dan 422 dikeluarkan juga: catatan yang
                         * ditolak server tidak akan pernah diterima
                         * berapa kali pun dicoba, dan antrean yang macet
                         * karenanya menahan semua catatan di belakangnya.
                         */
                        this.antrean = keluarkan(kode, catatan.token);
                        continue;
                    }

                    break;
                } catch {
                    // Jaringan mati. Sisanya tetap di antrean.
                    this.daring = false;
                    break;
                }
            }

            this._mengirim = false;
        },

        // ------------------------------------------------------- pencarian
        get hasilCari() {
            const q = this.cari.trim().toLowerCase();

            if (q.length < 2) {
                return [];
            }

            return this.daftar
                .filter((g) => g.name.toLowerCase().includes(q)
                    || (g.table_number ?? '').toLowerCase().includes(q))
                .slice(0, 12);
        },

        get sudahHadir() {
            return this.daftar.filter((g) => g.checked_in_at).length;
        },

        get totalOrang() {
            return this.daftar
                .filter((g) => g.checked_in_at)
                .reduce((n, g) => n + (g.headcount ?? g.quota), 0);
        },

        async segarkanRekap() {
            try {
                const res = await fetch(urlRekap, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    this.daring = true;
                }
            } catch {
                this.daring = false;
            }
        },

        lupakanData() {
            hapusSemua(kode);
        },
    };
}

Alpine.data('pemindai', pemindai);
window.Alpine = Alpine;
Alpine.start();
